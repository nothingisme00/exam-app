<?php

namespace App\Support;

use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
            .' - '.$lain->jadwal_selesai->format('H:i').'. Pilih ruang atau jam lain.';
    }

    // Jadwal ikut agama dan jurusan siswa, keputusan pemilik produk 29 November
    // 2026. Baris jadwal dibuat sekali saat Jadwalkan ujian, jadi dulu siswa
    // yang agamanya diubah tetap di daftar hadir Agama Islam dan mengerjakan
    // soalnya. Dipanggil Ubah siswa, impor siswa yang melengkapi, ganti
    // kategori mapel, dan migrasi untuk data lama. Pintu baru yang mengubah
    // agama atau jurusan siswa wajib ikut memanggilnya.
    //
    // Yang diubah hanya siswa yang belum masuk di ruang yang belum dibuka, sama
    // dengan bagian Peserta di rinci jadwal. Ruang yang jamnya sudah lewat
    // tanpa pernah dibuka tidak dibaca sama sekali, sama dengan sudahIkut,
    // karena siswanya ikut jadwal susulan (audit 29 November 2026). Dulu siswa
    // bisa dipindah ke ruang kemarin. Agama atau jurusan yang kosong
    // tidak dianggap berbeda, supaya sekolah yang belum mengisinya tidak
    // kehilangan jadwal. Siswa pindah ke ruang tempat teman sekelasnya duduk
    // untuk ujian agama atau jurusannya. Kalau di kelasnya hanya dia, ia tetap
    // di ruangnya dengan paket baru asal paket itu dijadwalkan di jam yang
    // sama. Ruang yang jadi kosong dihapus, sama dengan Batalkan.
    public static function ikutiSasaran(Collection $siswa): array
    {
        $hasil = ['masuk' => [], 'keluar' => [], 'tertahan' => []];
        $tahun = $siswa->isEmpty() ? null : TahunAjaran::aktif($siswa->first()->sekolah_id);

        if ($tahun === null) {
            return $hasil;
        }

        $siswa = $siswa->keyBy('id');
        $bersasaran = fn ($q) => $q->where(fn ($q) => $q->whereNotNull('agama')->orWhereNotNull('jurusan'));

        return DB::transaction(function () use ($siswa, $tahun, $hasil, $bersasaran) {
            $salah = PesertaUjian::whereIn('siswa_id', $siswa->keys())
                ->where('status', 'belum_masuk')
                ->whereHas('sesi', fn ($q) => $q->where('tahun_ajaran_id', $tahun->id)
                    ->where('status', '!=', 'ditutup')
                    ->where('jadwal_selesai', '>', now()))
                ->whereHas('paket.mapel', $bersasaran)
                ->with('paket.mapel')
                ->get()
                ->filter(fn (PesertaUjian $satu) => self::berbeda($satu->paket->mapel, $siswa[$satu->siswa_id]));

            // Dikunci seperti Hapus jadwal, supaya pengawas yang menekan Buka
            // sesi di detik yang sama antre.
            $ruang = SesiUjian::whereKey($salah->pluck('sesi_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $kunci = function (int $id) use ($ruang) {
                return $ruang[$id] ??= SesiUjian::whereKey($id)->lockForUpdate()->firstOrFail();
            };
            $lepas = collect();

            foreach ($salah as $satu) {
                $sesi = $ruang[$satu->sesi_id];
                $satu->setRelation('sesi', $sesi);

                if ($sesi->status !== 'terjadwal') {
                    $hasil['tertahan'][] = ['nama' => $siswa[$satu->siswa_id]->nama, 'mapel' => $satu->paket->mapel->nama, 'ruang' => $sesi->ruangan];
                } elseif (PesertaUjian::whereKey($satu->id)->where('status', 'belum_masuk')->delete() === 1) {
                    $lepas->push($satu);
                }
            }

            $kelas = DB::table('anggota_kelas')
                ->join('kelas', 'kelas.id', '=', 'anggota_kelas.kelas_id')
                ->where('kelas.tahun_ajaran_id', $tahun->id)
                ->whereIn('anggota_kelas.siswa_id', $siswa->keys())
                ->get(['anggota_kelas.siswa_id', 'kelas.id', 'kelas.tingkat'])
                ->keyBy('siswa_id');

            $calon = PaketUjian::where('tahun_ajaran_id', $tahun->id)
                ->where('status', 'terkunci')
                ->whereHas('mapel', $bersasaran)
                ->with('mapel')
                ->get();

            // Ruang tiap paket yang berisi teman sekelas terbanyak, berkunci
            // paket dan kelas. Dibaca sesudah baris yang salah dihapus.
            $teman = PesertaUjian::join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
                ->join('anggota_kelas as ak', 'ak.siswa_id', '=', 'peserta_ujian.siswa_id')
                ->whereIn('peserta_ujian.paket_id', $calon->modelKeys())
                ->whereIn('ak.kelas_id', $kelas->pluck('id')->unique())
                ->where('s.status', 'terjadwal')
                ->where('s.jadwal_selesai', '>', now())
                ->groupBy('peserta_ujian.paket_id', 'peserta_ujian.sesi_id', 'ak.kelas_id', 's.jadwal_mulai')
                ->orderByDesc('jumlah')
                ->orderBy('s.jadwal_mulai')
                ->toBase()
                ->get(['peserta_ujian.paket_id', 'peserta_ujian.sesi_id', 'ak.kelas_id', DB::raw('count(*) as jumlah')])
                ->groupBy(fn ($satu) => $satu->paket_id.'|'.$satu->kelas_id)
                ->map(fn ($isi) => (int) $isi->first()->sesi_id);
            $lepasTiapSiswa = $lepas->groupBy('siswa_id');

            // Jam tiap paket dijadwalkan, untuk siswa tanpa teman sekelas.
            $jamPaket = $lepas->isEmpty() ? collect() : PesertaUjian::join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
                ->whereIn('peserta_ujian.paket_id', $calon->modelKeys())
                ->where('s.status', 'terjadwal')
                ->where('s.jadwal_selesai', '>', now())
                ->distinct()
                ->toBase()
                ->get(['peserta_ujian.paket_id', 's.jadwal_mulai'])
                ->mapWithKeys(fn ($satu) => [$satu->paket_id.'|'.Carbon::parse($satu->jadwal_mulai)->getTimestamp() => true]);

            // Satu siswa satu ujian per mapel dan jenis ujian, sama dengan
            // sudahIkut, yang juga menghitung siswa yang baru ditambahkan di sini.
            $sudah = [];
            $ujian = fn (PaketUjian $paket) => $paket->adalahUlangan() ? 'paket'.$paket->id : $paket->mapel_id.'|'.$paket->jenis_ujian;
            $bolehMasuk = function (PaketUjian $paket, Pengguna $orang) use (&$sudah, $ujian) {
                $sudah[$ujian($paket)] ??= array_flip(self::sudahIkut($paket));

                return ! isset($sudah[$ujian($paket)][$orang->id]);
            };
            $masukkan = function (SesiUjian $sesi, PaketUjian $paket, Pengguna $orang) use (&$sudah, &$hasil, $ujian) {
                $sesi->peserta()->create(['siswa_id' => $orang->id, 'paket_id' => $paket->id, 'status' => 'belum_masuk']);
                $sudah[$ujian($paket)][$orang->id] = true;
                $hasil['masuk'][] = ['nama' => $orang->nama, 'mapel' => $paket->mapel->nama, 'ruang' => $sesi->ruangan];
            };

            foreach ($siswa as $orang) {
                $kelasnya = $kelas->get($orang->id);
                $masuk = collect();

                foreach ($calon as $paket) {
                    $tempat = $kelasnya === null || ! SasaranMapel::berlaku($paket->mapel, $orang) ? null
                        : $teman->get($paket->id.'|'.$kelasnya->id);

                    if ($tempat === null || ! $bolehMasuk($paket, $orang)) {
                        continue;
                    }

                    $sesi = $kunci($tempat);

                    if ($sesi->status === 'terjadwal' && self::sibuk([$orang->id], $sesi->jadwal_mulai, $sesi->jadwal_selesai) === null) {
                        $masukkan($sesi, $paket, $orang);
                        $masuk->push($paket);
                    }
                }

                foreach ($lepasTiapSiswa->get($orang->id, []) as $lama) {
                    $sejenis = fn (PaketUjian $paket) => $paket->jenis_ujian === $lama->paket->jenis_ujian
                        && ($paket->mapel->agama !== null) === ($lama->paket->mapel->agama !== null);

                    // Tiap paket yang baru dimasuki menggantikan satu baris lama
                    // yang sejenis.
                    if (($ke = $masuk->search($sejenis)) !== false) {
                        $masuk->forget($ke);

                        continue;
                    }

                    if (! self::tetapDiRuangnya($lama, $orang, $kelasnya?->tingkat, $calon->filter($sejenis), $jamPaket, $bolehMasuk, $masukkan)) {
                        $hasil['keluar'][] = ['nama' => $orang->nama, 'mapel' => $lama->paket->mapel->nama];
                    }
                }
            }

            foreach ($lepas->pluck('sesi')->unique('id') as $sesi) {
                if (! $sesi->peserta()->exists()) {
                    $sesi->delete();
                }
            }

            return $hasil;
        });
    }

    // Data lama: siswa yang agama atau jurusannya terlanjur diubah sebelum 29
    // November 2026. Dipakai migrasi pada hari itu.
    public static function ikutiSasaranSemua(TahunAjaran $tahun): array
    {
        $id = PesertaUjian::join('sesi_ujian as s', 's.id', '=', 'peserta_ujian.sesi_id')
            ->join('paket_ujian as p', 'p.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel as m', 'm.id', '=', 'p.mapel_id')
            ->join('pengguna as g', 'g.id', '=', 'peserta_ujian.siswa_id')
            ->where('s.tahun_ajaran_id', $tahun->id)
            ->where('s.status', '!=', 'ditutup')
            ->where('s.jadwal_selesai', '>', now())
            ->where('peserta_ujian.status', 'belum_masuk')
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereNotNull('g.agama')->whereColumn('m.agama', '!=', 'g.agama'))
                ->orWhere(fn ($q) => $q->whereNotNull('g.jurusan')->whereColumn('m.jurusan', '!=', 'g.jurusan')))
            ->distinct()
            ->pluck('peserta_ujian.siswa_id');

        return self::ikutiSasaran(Pengguna::whereIn('id', $id)->get());
    }

    // Kabar sesudah menyimpan, diawali kalimat milik layarnya. Siswa yang
    // keluar tanpa pengganti atau tertahan di ruang yang sudah dibuka jadi
    // kartu kuning, karena operator perlu bertindak.
    public static function kabar(array $hasil, string $awal): array
    {
        $masuk = collect($hasil['masuk'])->groupBy('nama');
        $keluar = collect($hasil['keluar'])->groupBy('nama');
        $tertahan = collect($hasil['tertahan']);

        $kabarMasuk = match (true) {
            $masuk->isEmpty() => null,
            $masuk->count() === 1 => $masuk->keys()->first().' masuk daftar hadir '
                .self::rangkai($masuk->first()->map(fn ($satu) => $satu['mapel'].' di '.$satu['ruang'])).'.',
            default => 'Jadwal '.$masuk->count().' siswa ikut agama atau jurusannya.',
        };

        $pesan = array_filter([
            match (true) {
                $keluar->isEmpty() => null,
                $keluar->count() === 1 => $keluar->keys()->first().' keluar dari daftar hadir '
                    .self::rangkai($keluar->first()->pluck('mapel')).'. Ujian penggantinya belum dijadwalkan.',
                default => self::sebutNama($keluar->keys()).' keluar dari daftar hadir yang tidak sesuai. Ujian penggantinya belum dijadwalkan.',
            },
            match (true) {
                $tertahan->isEmpty() => null,
                $tertahan->count() === 1 => $tertahan[0]['ruang'].' sudah dibuka, jadi '.$tertahan[0]['nama']
                    .' tetap ujian '.$tertahan[0]['mapel'].' di sana.',
                default => self::sebutNama($tertahan->pluck('nama')->unique()).' tetap di ujian lamanya karena ruangnya sudah dibuka.',
            },
        ]);

        return array_filter([
            'berhasil' => trim($awal.' '.$kabarMasuk),
            'pesan' => $pesan === [] ? null : implode(' ', $pesan),
        ]);
    }

    // Agama atau jurusan siswa terisi tetapi berbeda dengan mapelnya.
    private static function berbeda(Mapel $mapel, Pengguna $siswa): bool
    {
        return ($mapel->agama !== null && $siswa->agama !== null && $mapel->agama !== $siswa->agama)
            || ($mapel->jurusan !== null && $siswa->jurusan !== null && $mapel->jurusan !== $siswa->jurusan);
    }

    // Siswa tanpa teman sekelas yang seagama tetap di ruangnya, dengan paket
    // sejenis yang dijadwalkan di jam yang sama. Lebih dari satu paket berarti
    // yang jenjangnya sama, dan kalau tetap ganda tidak menebak. Ulangan
    // harian tidak, karena ruangnya milik guru. Jam selesai ruang mundur kalau
    // paketnya lebih lama, sama dengan simpanJadwal.
    private static function tetapDiRuangnya(PesertaUjian $lama, Pengguna $orang, ?int $tingkat, Collection $calon, Collection $jamPaket, callable $bolehMasuk, callable $masukkan): bool
    {
        $sesi = $lama->sesi;
        $ganti = $lama->paket->adalahUlangan() ? collect() : $calon->filter(fn (PaketUjian $paket) => SasaranMapel::berlaku($paket->mapel, $orang)
            && isset($jamPaket[$paket->id.'|'.$sesi->jadwal_mulai->getTimestamp()]));

        if ($ganti->count() > 1) {
            $ganti = $ganti->where('tingkat', $tingkat);
        }

        $paket = $ganti->count() === 1 ? $ganti->first() : null;

        if ($paket === null || ! $bolehMasuk($paket, $orang)) {
            return false;
        }

        $selesai = $sesi->jadwal_mulai->copy()->addMinutes($paket->durasi_menit);

        if (self::sibuk([$orang->id], $sesi->jadwal_mulai, $selesai) !== null
            || ($selesai->gt($sesi->jadwal_selesai) && self::ruangTerpakai($sesi->tahun_ajaran_id, $sesi->ruangan, $sesi->jadwal_mulai, $selesai, $sesi->id) !== null)) {
            return false;
        }

        if ($selesai->gt($sesi->jadwal_selesai)) {
            $sesi->update(['jadwal_selesai' => $selesai]);
        }

        $masukkan($sesi, $paket, $orang);

        return true;
    }

    // "A dan B", atau "A, B, dan 3 siswa lain".
    private static function sebutNama(Collection $nama): string
    {
        return $nama->count() <= 2
            ? $nama->implode(' dan ')
            : $nama->take(2)->implode(', ').', dan '.($nama->count() - 2).' siswa lain';
    }

    // "a", "a dan b", "a, b, dan c".
    private static function rangkai(Collection $isi): string
    {
        return $isi->count() <= 2 ? $isi->implode(' dan ') : $isi->slice(0, -1)->implode(', ').', dan '.$isi->last();
    }
}
