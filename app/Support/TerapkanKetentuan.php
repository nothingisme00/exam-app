<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

// Ketentuan jenis ujian diterapkan ke paket yang sudah ada, keputusan pemilik
// produk 17 November 2026. Ini membatalkan sebagian keputusan 5 Oktober bahwa
// ketentuan hanya nilai bawaan paket baru. Operator memilihnya tiap kali
// menyimpan ketentuan.
//
// Paket yang sudah punya peserta tidak pernah disentuh, sama dengan aturan
// Kembalikan ke guru. Isinya sudah dipakai, dan mengubah durasi atau jumlah
// soal di tengah jadwal membuat siswa satu ruang tidak lagi sebanding.
class TerapkanKetentuan
{
    public static function paketIkut(int $tahunAjaranId, string $jenis): Builder
    {
        return self::dasar($tahunAjaranId)
            ->where('jenis_ujian', $jenis)
            ->whereIn('status', ['draf', 'diajukan', 'terkunci'])
            ->whereDoesntHave('peserta');
    }

    // Jumlah paket yang ikut dan yang dilewati karena sudah punya peserta,
    // per jenis ujian, untuk kartu pertanyaan di layar Setoran soal.
    public static function jumlahPerJenis(int $tahunAjaranId): array
    {
        $ikut = self::dasar($tahunAjaranId)
            ->whereIn('status', ['draf', 'diajukan', 'terkunci'])
            ->whereDoesntHave('peserta')
            ->groupBy('jenis_ujian')
            ->selectRaw('jenis_ujian, count(*) as jumlah')
            ->pluck('jumlah', 'jenis_ujian');

        $dilewati = self::dasar($tahunAjaranId)
            ->whereIn('status', ['terkunci', 'selesai'])
            ->whereHas('peserta')
            ->groupBy('jenis_ujian')
            ->selectRaw('jenis_ujian, count(*) as jumlah')
            ->pluck('jumlah', 'jenis_ujian');

        return collect(PaketUjian::JENIS_UJIAN)->mapWithKeys(fn (string $jenis) => [$jenis => [
            'ikut' => (int) $ikut->get($jenis, 0),
            'dilewati' => (int) $dilewati->get($jenis, 0),
        ]])->all();
    }

    // Angkanya sama dengan yang diterima paket baru, termasuk durasi menurut
    // jenjang paketnya, kecuali durasi kosong yang tidak menghapus durasi
    // paket, karena paket terkunci tanpa durasi tidak bisa diujikan. Paket
    // diajukan dan terkunci yang soalnya jadi tidak cukup dikembalikan ke guru
    // dengan kolom yang sama seperti tombol Kembalikan. Paket terkunci yang
    // masih cukup dihitung ulang bobotnya.
    public static function terapkan(PeriodeSetoran $ketentuan, string $sebutan): array
    {
        return DB::transaction(function () use ($ketentuan, $sebutan) {
            $hasil = ['diubah' => 0, 'dikembalikan' => 0];

            $semua = self::paketIkut($ketentuan->tahun_ajaran_id, $ketentuan->jenis_ujian)
                ->lockForUpdate()
                ->get();

            foreach ($semua as $paket) {
                $durasi = $ketentuan->durasiUntuk($paket->tingkat);

                $paket->update([
                    'jumlah_soal_ditulis' => $ketentuan->jumlah_soal_ditulis,
                    'jumlah_soal_dikerjakan' => $ketentuan->jumlah_soal_dikerjakan,
                    ...($durasi !== null ? ['durasi_menit' => $durasi] : []),
                ]);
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

    // Ulangan harian tidak punya ketentuan operator, dan jenisnya memang
    // tidak ada di JENIS_UJIAN, tetapi disaring juga supaya jelas.
    private static function dasar(int $tahunAjaranId): Builder
    {
        return PaketUjian::where('tahun_ajaran_id', $tahunAjaranId)->bukanUlangan();
    }
}
