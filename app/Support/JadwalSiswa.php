<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Support\Carbon;

// Satu pintu aturan siapa yang boleh ditempel di daftar nama pintu ruang
// ujian. Dipakai Jadwalkan ujian, Jadwal susulan, rinci jadwal, dan jadwal
// ulangan harian guru. Audit 21 November 2026: dulu server menerima apa saja
// yang dikirim layar, jadi siswa yang sudah mengumpulkan bisa mengerjakan lagi
// dan satu ruang bisa punya dua jadwal bertumpuk.
class JadwalSiswa
{
    // Siswa yang tidak bisa dijadwalkan lagi untuk paket ini: sudah mulai atau
    // mengumpulkan, atau masih punya jadwal yang belum lewat. Siswa yang tidak
    // datang di ruang yang sudah ditutup bisa dijadwalkan lagi untuk susulan.
    //
    // UTS dan UAS dihitung per mapel dan jenis ujian di semester itu, bukan
    // per paket, sejak 25 November 2026. Dulu siswa yang sudah mengumpulkan
    // paket UTS Matematika A masih bisa dijadwalkan paket B, dan nilai B
    // menimpa A di rapor. Ulangan harian tetap per paket, karena satu mapel
    // memang punya banyak ulangan.
    public static function sudahIkut(PaketUjian $paket): array
    {
        return PesertaUjian::query()
            ->when(
                $paket->adalahUlangan(),
                fn ($q) => $q->where('peserta_ujian.paket_id', $paket->id),
                fn ($q) => $q->whereIn('peserta_ujian.paket_id', PaketUjian::select('id')
                    ->where('tahun_ajaran_id', $paket->tahun_ajaran_id)
                    ->where('mapel_id', $paket->mapel_id)
                    ->where('jenis_ujian', $paket->jenis_ujian)),
            )
            ->join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
            ->where(fn ($q) => $q->whereIn('peserta_ujian.status', ['mengerjakan', 'dikumpulkan'])
                ->orWhere('s.status', 'berjalan')
                ->orWhere(fn ($q) => $q->where('s.status', 'terjadwal')->where('s.jadwal_selesai', '>', now())))
            ->distinct()
            ->pluck('peserta_ujian.siswa_id')
            ->all();
    }

    // Kalimat penolakan kalau ada siswa yang sudah punya ujian lain di jam yang
    // bertumpuk, atau null. Siswa yang tidak datang di ruang yang sudah ditutup
    // tidak dihitung, karena kursinya memang kosong.
    public static function sibuk(array $siswaId, Carbon $mulai, Carbon $selesai, ?int $kecualiSesi = null): ?string
    {
        $nama = PesertaUjian::join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
            ->join('pengguna as g', 'g.id', '=', 'peserta_ujian.siswa_id')
            ->whereIn('peserta_ujian.siswa_id', $siswaId)
            ->where('s.jadwal_mulai', '<', $selesai)
            ->where('s.jadwal_selesai', '>', $mulai)
            ->when($kecualiSesi, fn ($q) => $q->where('s.id', '!=', $kecualiSesi))
            ->where(fn ($q) => $q->where('s.status', '!=', 'ditutup')->orWhere('peserta_ujian.status', '!=', 'belum_masuk'))
            ->distinct()
            ->orderBy('g.nama')
            ->pluck('g.nama');

        if ($nama->isEmpty()) {
            return null;
        }

        return $nama->first()
            .($nama->count() > 1 ? ' dan '.($nama->count() - 1).' siswa lain' : '')
            .' sudah ada ujian lain di jam itu.';
    }

    // Kalimat penolakan kalau ruang itu sudah punya jadwal lain yang jamnya
    // bertumpuk, atau null. Jam mulai yang persis sama tidak dihitung, karena
    // di Jadwalkan ujian itu berarti menumpang jadwal yang sama dengan satu
    // token.
    public static function ruangTerpakai(int $tahunId, string $ruangan, Carbon $mulai, Carbon $selesai, ?int $kecualiSesi = null): ?string
    {
        $lain = SesiUjian::where('tahun_ajaran_id', $tahunId)
            ->where('ruangan', $ruangan)
            ->where('jadwal_mulai', '!=', $mulai)
            ->where('jadwal_mulai', '<', $selesai)
            ->where('jadwal_selesai', '>', $mulai)
            ->when($kecualiSesi, fn ($q) => $q->whereKeyNot($kecualiSesi))
            ->orderBy('jadwal_mulai')
            ->first();

        return $lain === null ? null : $ruangan.' sudah dipakai jam '.$lain->jadwal_mulai->format('H:i')
            .' sampai '.$lain->jadwal_selesai->format('H:i').'. Pilih ruang atau jam lain.';
    }
}
