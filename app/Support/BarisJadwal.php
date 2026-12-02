<?php

namespace App\Support;

use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// Satu baris per ruang untuk tabel kelas kali jam, dibaca layar lewat
// susunJadwalHari di resources/js/jadwal.js. Dipakai daftar Jadwal ujian dan
// beranda Pengawasan operator sejak 2 Desember 2026, supaya keduanya menyusun
// kelas, jenjang, dan mapel dengan cara yang sama.
//
// Sesinya wajib sudah memuat pengawas:id,nama dan peserta_count, dan urut
// jadwal_mulai, karena layar mengelompokkan menurut hari.
class BarisJadwal
{
    public static function untuk(Collection $sesi): Collection
    {
        if ($sesi->isEmpty()) {
            return collect();
        }

        // Paket dan mapel tiap jadwal dari siswanya, satu query untuk semua
        // jadwal. Memuat peserta.paket.mapel akan membaca seluruh baris
        // peserta. Paketnya dipakai tombol Batalkan ujian.
        $paket = PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel', 'mapel.id', '=', 'paket_ujian.mapel_id')
            ->groupBy('peserta_ujian.sesi_id', 'paket_ujian.id', 'paket_ujian.nama', 'paket_ujian.tingkat', 'mapel.nama', 'mapel.agama')
            ->orderBy('mapel.nama')
            ->orderBy('paket_ujian.nama')
            ->toBase()
            ->get(['peserta_ujian.sesi_id', 'paket_ujian.id', 'paket_ujian.nama', 'paket_ujian.tingkat', 'mapel.nama as mapel', 'mapel.agama', DB::raw('count(*) as siswa')])
            ->groupBy('sesi_id');

        // Kelas yang duduk di tiap ruang, kolom pertama daftar sejak 28
        // November 2026, karena nama ruang belum tentu nama kelasnya. Kelasnya
        // di tahun ajaran jadwal itu, dipilah per mapel dan jenjang kelas, dan
        // siswa tanpa kelas tahun itu tetap terhitung dengan jenjang kosong.
        // Urutan kelas diatur layar, karena urutan alami PHP mengabaikan spasi
        // dan menaruh XII DKV 1 sebelum X TKJ 1.
        $kelasTahun = DB::table('anggota_kelas')
            ->join('kelas', 'kelas.id', '=', 'anggota_kelas.kelas_id')
            ->select('anggota_kelas.siswa_id', 'kelas.nama', 'kelas.tingkat', 'kelas.tahun_ajaran_id');

        $kelas = PesertaUjian::whereIn('sesi_id', $sesi->pluck('id'))
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'peserta_ujian.sesi_id')
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel', 'mapel.id', '=', 'paket_ujian.mapel_id')
            ->leftJoinSub($kelasTahun, 'kk', fn ($gabung) => $gabung
                ->on('kk.siswa_id', '=', 'peserta_ujian.siswa_id')
                ->on('kk.tahun_ajaran_id', '=', 'sesi_ujian.tahun_ajaran_id'))
            ->groupBy('peserta_ujian.sesi_id', 'mapel.nama', 'mapel.agama', 'kk.tingkat', 'kk.nama')
            ->orderBy('mapel.nama')
            ->orderByRaw('kk.tingkat nulls last')
            ->orderBy('kk.nama')
            ->toBase()
            // Nomor siswanya ikut, supaya layar menghitung siswa satu hari dan
            // satu jenjang sekali walaupun ia ikut beberapa sesi.
            ->get(['peserta_ujian.sesi_id', 'mapel.nama as mapel', 'mapel.agama', 'kk.tingkat', 'kk.nama', DB::raw('count(*) as siswa'), DB::raw('json_agg(peserta_ujian.siswa_id) as siswa_id')])
            ->groupBy('sesi_id');

        $nomorSesi = NomorSesi::untuk($sesi);

        return $sesi->map(fn (SesiUjian $satu) => [
            'id' => $satu->id,
            'ruangan' => $satu->ruangan,
            'nomor_sesi' => $nomorSesi[$satu->id],
            'pengawas' => $satu->pengawas?->nama,
            'hari' => $satu->jadwal_mulai->translatedFormat('l, j F Y'),
            // Alamat cetak daftar hadir semua ruang hari itu.
            'tanggal' => $satu->jadwal_mulai->toDateString(),
            'jam' => $satu->jadwal_mulai->format('H:i').' - '.$satu->jadwal_selesai->format('H:i'),
            'mulai' => $satu->jadwal_mulai->format('Y-m-d H:i'),
            'kelas' => $kelas->get($satu->id, collect())
                ->whereNotNull('nama')
                ->groupBy('nama')
                ->map(fn ($isi, $nama) => ['nama' => $nama, 'siswa' => (int) $isi->sum('siswa')])
                ->values()
                ->all(),
            'mapel' => $paket->get($satu->id, collect())->pluck('mapel')->unique()->values()->all(),
            // Isi ruang satu butir per mapel per jenjang kelas siswa, untuk
            // tabel per jenjang (29 November 2026). Kelasnya hanya siswa isi
            // itu, jadi ruang campur Islam dan Kristen atau dua jenjang menulis
            // siswa masing masing. Mapel agama ditulis nama agamanya saja.
            'isi' => $kelas->get($satu->id, collect())
                ->groupBy(fn ($baris) => $baris->mapel.'|'.$baris->tingkat)
                ->map(fn ($isi) => [
                    'mapel' => $isi->first()->mapel,
                    'label' => $isi->first()->agama ?? $isi->first()->mapel,
                    'tingkat' => $isi->first()->tingkat === null ? null : (int) $isi->first()->tingkat,
                    'siswa' => (int) $isi->sum('siswa'),
                    'siswa_id' => $isi->flatMap(fn ($baris) => json_decode($baris->siswa_id))->sort()->values()->all(),
                    'kelas' => $isi->whereNotNull('nama')
                        ->map(fn ($baris) => ['nama' => $baris->nama, 'siswa' => (int) $baris->siswa])
                        ->values()
                        ->all(),
                ])
                ->values()
                ->all(),
            // Jenjang paket untuk Batalkan dari tabel per jenjang.
            'paket' => $paket->get($satu->id, collect())
                ->map(fn ($isi) => ['id' => $isi->id, 'nama' => $isi->nama, 'siswa' => (int) $isi->siswa, 'tingkat' => $isi->tingkat === null ? null : (int) $isi->tingkat])
                ->values()
                ->all(),
            'status' => $satu->status,
            'waktu_habis' => TutupSesi::waktuHabis($satu),
            'jumlah_peserta' => $satu->peserta_count,
        ]);
    }
}
