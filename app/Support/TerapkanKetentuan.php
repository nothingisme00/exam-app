<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

// Ketentuan jenis ujian diterapkan ke paket yang sudah ada, keputusan pemilik
// produk 17 November 2026. Ini membatalkan sebagian keputusan 5 Oktober bahwa
// ketentuan hanya nilai bawaan paket baru. Operator memilihnya tiap kali
// menyimpan ketentuan.
//
// Paket yang ujiannya sudah berjalan tidak pernah disentuh: ada siswa yang
// sudah mulai, atau ruangnya sudah dibuka. Sejak 30 November 2026 paket yang
// baru dijadwalkan tetapi ruangnya belum dibuka ikut berubah, dan jam selesai
// ruangnya ikut, keputusan pemilik produk. Dulu satu siswa terjadwal saja
// sudah membuat durasinya tidak bisa diganti tanpa membatalkan jadwal.
class TerapkanKetentuan
{
    public static function paketIkut(int $tahunAjaranId, string $jenis): Builder
    {
        return self::dasar($tahunAjaranId)
            ->where('jenis_ujian', $jenis)
            ->whereIn('status', ['draf', 'diajukan', 'terkunci'])
            ->whereDoesntHave('peserta', fn (Builder $q) => self::sudahBerjalan($q));
    }

    // Jumlah paket yang ikut, yang dilewati karena ujiannya sudah berjalan,
    // dan yang angkanya berbeda dari ketentuan sekarang, per jenis ujian,
    // untuk kartu pertanyaan di layar Setoran soal. Yang berbeda membuat
    // kartu Terapkan tetap muncul walaupun ketentuannya tidak diubah.
    public static function jumlahPerJenis(int $tahunAjaranId): array
    {
        $ketentuan = PeriodeSetoran::where('tahun_ajaran_id', $tahunAjaranId)->get()->keyBy('jenis_ujian');

        $ikut = self::dasar($tahunAjaranId)
            ->whereIn('status', ['draf', 'diajukan', 'terkunci'])
            ->whereDoesntHave('peserta', fn (Builder $q) => self::sudahBerjalan($q))
            ->get(['id', 'jenis_ujian', 'tingkat', 'jumlah_soal_ditulis', 'jumlah_soal_dikerjakan', 'durasi_menit'])
            ->groupBy('jenis_ujian');

        $dilewati = self::dasar($tahunAjaranId)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->whereHas('peserta', fn (Builder $q) => self::sudahBerjalan($q))
            ->groupBy('jenis_ujian')
            ->selectRaw('jenis_ujian, count(*) as jumlah')
            ->pluck('jumlah', 'jenis_ujian');

        return collect(PaketUjian::JENIS_UJIAN)->mapWithKeys(function (string $jenis) use ($ikut, $dilewati, $ketentuan) {
            $paket = $ikut->get($jenis, collect());
            $satu = $ketentuan->get($jenis);

            return [$jenis => [
                'ikut' => $paket->count(),
                'dilewati' => (int) $dilewati->get($jenis, 0),
                'beda' => $satu ? $paket->filter(fn (PaketUjian $p) => self::berbeda($p, $satu))->count() : 0,
            ]];
        })->all();
    }

    // Angkanya sama dengan yang diterima paket baru, termasuk durasi menurut
    // jenjang paketnya, kecuali durasi kosong yang tidak menghapus durasi
    // paket, karena paket terkunci tanpa durasi tidak bisa diujikan. Paket
    // diajukan dan terkunci yang soalnya jadi tidak cukup dikembalikan ke guru
    // dengan kolom yang sama seperti tombol Kembalikan. Paket terkunci yang
    // masih cukup dihitung ulang bobotnya.
    //
    // Paket yang sudah dijadwalkan tidak bisa kembali ke guru, jadi kalau
    // soalnya jadi kurang, atau jam selesai ruangnya jadi bentrok dengan
    // jadwal lain, paket itu dilewati utuh dan alasannya dikabarkan.
    public static function terapkan(PeriodeSetoran $ketentuan, string $sebutan): array
    {
        return DB::transaction(function () use ($ketentuan, $sebutan) {
            $hasil = ['diubah' => 0, 'dikembalikan' => 0, 'ditahan' => []];

            $semua = self::paketIkut($ketentuan->tahun_ajaran_id, $ketentuan->jenis_ujian)
                ->lockForUpdate()
                ->get();

            foreach ($semua as $paket) {
                $durasi = $ketentuan->durasiUntuk($paket->tingkat);

                $paket->fill([
                    'jumlah_soal_ditulis' => $ketentuan->jumlah_soal_ditulis,
                    'jumlah_soal_dikerjakan' => $ketentuan->jumlah_soal_dikerjakan,
                    ...($durasi !== null ? ['durasi_menit' => $durasi] : []),
                ]);

                if ($paket->peserta()->exists()) {
                    $ruang = self::jamRuang($paket);
                    $alasan = self::alasanKembali($paket) ?? $ruang['alasan'];

                    if ($alasan !== null) {
                        $hasil['ditahan'][] = $paket->nama.': '.$alasan;

                        continue;
                    }

                    $paket->save();
                    BobotOtomatis::terapkan($paket);

                    foreach ($ruang['selesai'] as $id => $selesai) {
                        SesiUjian::whereKey($id)->update(['jadwal_selesai' => $selesai]);
                    }

                    $hasil['diubah']++;

                    continue;
                }

                $paket->save();
                $hasil['diubah']++;

                if ($paket->status === 'draf') {
                    continue;
                }

                if ($alasan = self::alasanKembali($paket)) {
                    $paket->update([
                        'status' => 'draf',
                        'disetujui_oleh' => null,
                        'dikunci_pada' => null,
                        'catatan_panitia' => 'Ketentuan '.$sebutan.' berubah. '.$alasan,
                        'dikembalikan_pada' => now(),
                    ]);
                    $hasil['dikembalikan']++;
                } elseif ($paket->status === 'terkunci') {
                    BobotOtomatis::terapkan($paket);
                }
            }

            return $hasil;
        });
    }

    // Dipakai juga ujian:hapus-soal-kembar untuk paket diajukan yang soalnya
    // jadi kurang sesudah soal kembarnya dihapus.
    public static function alasanKembali(PaketUjian $paket): ?string
    {
        $jumlah = $paket->soal()->count();

        if ($paket->jumlah_soal_ditulis !== null && $jumlah < $paket->jumlah_soal_ditulis) {
            return 'Tulis '.$paket->jumlah_soal_ditulis.' soal dulu, baru '.$jumlah.'.';
        }

        return KunciPaket::alasanIsi($paket);
    }

    // Jam selesai tiap ruang paket yang sudah dijadwalkan, dihitung dari
    // durasi barunya. Ruang berisi beberapa ujian selesai ikut ujian paling
    // lama, aturan yang sama dengan Jadwalkan ujian. Ruang yang jadi lebih
    // lama diperiksa bentroknya dengan jadwal lain di ruang itu dan ujian lain
    // siswanya, aturan JadwalSiswa yang sama. Ruangnya dikunci supaya tidak
    // dibuka di tengah jalan.
    private static function jamRuang(PaketUjian $paket): array
    {
        $hasil = ['alasan' => null, 'selesai' => []];

        if (! $paket->isDirty('durasi_menit')) {
            return $hasil;
        }

        $ruang = SesiUjian::whereIn('id', $paket->peserta()->select('sesi_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($ruang as $sesi) {
            if ($sesi->status !== 'terjadwal') {
                return ['alasan' => $sesi->ruangan.' sudah dibuka.', 'selesai' => []];
            }

            $durasiLain = PesertaUjian::where('sesi_id', $sesi->id)
                ->where('peserta_ujian.paket_id', '!=', $paket->id)
                ->join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
                ->max('p.durasi_menit');
            $selesai = $sesi->jadwal_mulai->copy()->addMinutes(max($paket->durasi_menit, (int) $durasiLain));

            if ($selesai->gt($sesi->jadwal_selesai)) {
                $alasan = JadwalSiswa::ruangTerpakai($sesi->tahun_ajaran_id, $sesi->ruangan, $sesi->jadwal_mulai, $selesai, $sesi->id)
                    ?? JadwalSiswa::sibuk($sesi->peserta()->pluck('siswa_id')->all(), $sesi->jadwal_mulai, $selesai, $sesi->id);

                if ($alasan !== null) {
                    return ['alasan' => $alasan, 'selesai' => []];
                }
            }

            $hasil['selesai'][$sesi->id] = $selesai;
        }

        return $hasil;
    }

    private static function berbeda(PaketUjian $paket, PeriodeSetoran $ketentuan): bool
    {
        $durasi = $ketentuan->durasiUntuk($paket->tingkat);

        return $paket->jumlah_soal_ditulis !== $ketentuan->jumlah_soal_ditulis
            || $paket->jumlah_soal_dikerjakan !== $ketentuan->jumlah_soal_dikerjakan
            || ($durasi !== null && $paket->durasi_menit !== $durasi);
    }

    // Siswa sudah mulai atau mengumpulkan, atau ruangnya sudah dibuka.
    private static function sudahBerjalan(Builder $peserta): void
    {
        $peserta->where(fn (Builder $q) => $q
            ->where('status', '!=', 'belum_masuk')
            ->orWhereHas('sesi', fn (Builder $s) => $s->where('status', '!=', 'terjadwal')));
    }

    // Ulangan harian tidak punya ketentuan operator, dan jenisnya memang
    // tidak ada di JENIS_UJIAN, tetapi disaring juga supaya jelas.
    private static function dasar(int $tahunAjaranId): Builder
    {
        return PaketUjian::where('tahun_ajaran_id', $tahunAjaranId)->bukanUlangan();
    }
}
