<?php

namespace App\Support;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\PeriodeSetoran;
use App\Models\TahunAjaran;

// Tagihan setoran soal, satu baris per paket. Targetnya ditulis operator saat
// membuat paket, yaitu jumlah soal yang harus ditulis guru. Keputusan pemilik
// produk 27 September 2026, menggantikan satu angka minimal untuk semua guru.
//
// Ditaruh di sini, bukan di controller, karena papan pantau dan tahapan di
// beranda operator harus memakai aturan yang sama persis. Dua tempat yang
// menghitung sendiri sendiri pasti berbeda suatu hari.
class SetoranSoal
{
    public static function tagihan(TahunAjaran $tahun): array
    {
        $semua = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('jumlah_soal_ditulis')
            ->with(['pembuat:id,nama', 'mapel:id,nama,jurusan,agama', 'kelas:kelas.id'])
            ->withCount(['soal', 'soal as esai_count' => fn ($soal) => $soal->where('jenis', 'esai')])
            // Paket terbaru dibuat paling atas, permintaan pemilik produk 21
            // November 2026. Menambah soal tidak menaikkan paketnya.
            ->orderByDesc('id')
            ->get();
        $siswa = SasaranMapel::jumlahSiswaPaket($semua);
        $tenggat = self::tenggat($tahun->id);

        return $semua
            ->map(fn (PaketUjian $paket) => [
                'id' => $paket->id,
                'guru_id' => $paket->dibuat_oleh,
                'guru' => $paket->pembuat?->nama ?? 'Guru sudah dihapus',
                'mapel' => $paket->mapel->nama,
                'paket' => $paket->nama,
                'jenis_ujian' => $paket->jenis_ujian,
                'tingkat' => PaketUjian::namaTingkat($paket->tingkat),
                // Kolom Jenjang diurutkan lewat angkanya, karena tulisan romawi
                // menaruh Kelas IX sebelum Kelas VII.
                'tingkat_angka' => $paket->tingkat,
                'jumlah_soal' => $paket->soal_count,
                'minimal' => $paket->jumlah_soal_ditulis,
                'kurang' => max(0, $paket->jumlah_soal_ditulis - $paket->soal_count),
                'status' => self::status($paket->soal_count, $paket->jumlah_soal_ditulis),
                // Untuk perkiraan kertas yang dihemat, lihat hitungKertas di setoran.js.
                'siswa' => $siswa[$paket->id],
                'dikerjakan' => $paket->jumlah_soal_dikerjakan,
                'esai' => $paket->esai_count,
                'terlambat' => self::terlambat($paket, $tenggat),
            ])
            ->all();
    }

    // Mapel yang belum ada paketnya, permintaan pemilik produk 22 November
    // 2026, supaya persen setoran ikut menghitung guru yang belum membuat
    // paket. Yang diharapkan satu paket untuk tiap jenis ujian bertarget, tiap
    // jenjang yang punya kelas, dan tiap mapel yang diujikan di jenjang itu
    // (Mapel::diujikanDi) serta punya siswa yang cocok (SasaranMapel). Paket
    // apapun statusnya, bertarget atau tidak, mengisi tempatnya.
    //
    // Bentuk barisnya sama dengan tagihan supaya ringkas, saring, urutkan, dan
    // hitungKertas di setoran.js langsung menghitungnya. Dipakai Setoran soal
    // dan beranda operator, dan keduanya wajib satu aturan.
    public static function belumAdaPaket(TahunAjaran $tahun): array
    {
        $periode = PeriodeSetoran::where('tahun_ajaran_id', $tahun->id)
            ->whereIn('jenis_ujian', PaketUjian::JENIS_UJIAN)
            ->whereNotNull('jumlah_soal_ditulis')
            ->orderBy('jenis_ujian')
            ->get();

        if ($periode->isEmpty()) {
            return [];
        }

        $kelas = Kelas::where('tahun_ajaran_id', $tahun->id)->get(['id', 'tingkat']);
        $perKelas = SasaranMapel::ringkasKelas($kelas->pluck('id'));
        $perTingkat = [];

        foreach ($kelas as $satu) {
            $isi = $perKelas[$satu->id];
            $jumlah = $perTingkat[$satu->tingkat] ?? ['jumlah' => 0, 'jurusan' => [], 'agama' => []];
            $jumlah['jumlah'] += $isi['jumlah'];

            foreach (['jurusan', 'agama'] as $kolom) {
                foreach ($isi[$kolom] as $nama => $banyak) {
                    $jumlah[$kolom][$nama] = ($jumlah[$kolom][$nama] ?? 0) + $banyak;
                }
            }

            $perTingkat[$satu->tingkat] = $jumlah;
        }

        ksort($perTingkat);

        $mapel = Mapel::where('sekolah_id', $tahun->sekolah_id)->orderBy('nama')->get(['id', 'nama', 'jurusan', 'agama', 'tingkat']);
        $terisi = PaketUjian::where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('tingkat')
            ->get(['jenis_ujian', 'tingkat', 'mapel_id'])
            ->mapWithKeys(fn (PaketUjian $paket) => [$paket->jenis_ujian.'|'.$paket->tingkat.'|'.$paket->mapel_id => true]);

        $hasil = [];

        foreach ($periode as $satu) {
            foreach ($perTingkat as $tingkat => $ringkas) {
                foreach ($mapel as $isi) {
                    $siswa = SasaranMapel::jumlahCocok($ringkas, $isi);

                    if (! $isi->diujikanDi($tingkat) || $siswa === 0 || isset($terisi[$satu->jenis_ujian.'|'.$tingkat.'|'.$isi->id])) {
                        continue;
                    }

                    $hasil[] = [
                        'id' => 'kosong-'.$satu->jenis_ujian.'-'.$tingkat.'-'.$isi->id,
                        'tanpa_paket' => true,
                        'guru_id' => null,
                        'guru' => null,
                        'mapel_id' => $isi->id,
                        'mapel' => $isi->nama,
                        'paket' => null,
                        'jenis_ujian' => $satu->jenis_ujian,
                        'tingkat' => PaketUjian::namaTingkat($tingkat),
                        'tingkat_angka' => $tingkat,
                        'jumlah_soal' => 0,
                        'minimal' => $satu->jumlah_soal_ditulis,
                        'kurang' => $satu->jumlah_soal_ditulis,
                        'status' => 'belum',
                        'siswa' => $siswa,
                        'dikerjakan' => $satu->jumlah_soal_dikerjakan,
                        'esai' => 0,
                        'terlambat' => false,
                    ];
                }
            }
        }

        return $hasil;
    }

    // Tenggat tiap jenis ujian di satu tahun ajaran, untuk terlambat.
    public static function tenggat(int $tahunAjaranId): array
    {
        return PeriodeSetoran::where('tahun_ajaran_id', $tahunAjaranId)
            ->get(['jenis_ujian', 'tenggat'])
            ->mapWithKeys(fn (PeriodeSetoran $satu) => [$satu->jenis_ujian => $satu->tenggat])
            ->all();
    }

    // Guru tetap boleh mengirim sesudah tenggat, keputusan pemilik produk 20
    // November 2026, hanya ditandai. Yang dibandingkan hari kiriman pertama,
    // jadi hari tenggat sendiri masih tepat waktu. Ulangan harian tidak punya
    // tenggat, jadi tidak pernah terlambat.
    public static function terlambat(PaketUjian $paket, array $tenggat): bool
    {
        $batas = $tenggat[$paket->jenis_ujian] ?? null;

        return $paket->diajukan_pada !== null && $batas !== null
            && $paket->diajukan_pada->toDateString() > $batas->toDateString();
    }

    public static function status(int $jumlah, int $minimal): string
    {
        if ($jumlah === 0) {
            return 'belum';
        }

        return $jumlah >= $minimal ? 'sudah' : 'sebagian';
    }
}
