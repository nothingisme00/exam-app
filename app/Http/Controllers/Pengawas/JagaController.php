<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengawas\LepasRuangRequest;
use App\Http\Requests\Pengawas\PilihRuangRequest;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Support\BukaRuang;
use App\Support\LinkPengawas;
use App\Support\UrutKelas;
use App\Support\WewenangPengawas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

// Link pengawas bersama, seperti lembar jaga di meja piket. Satu link untuk
// semua pengawas sekolah itu: pembukanya mengetik nama lalu memilih sendiri
// ruang yang diawasinya. Link per ruang di LinkController tetap ada.
//
// Ruang yang dipilih mengisi pengawas_id dan perangkat_pengawas yang sama
// dengan link per ruang, jadi wewenang, jejak, dan Ganti link operator tidak
// perlu tahu dari pintu mana pengawasnya datang.
class JagaController extends Controller
{
    public function buka(Request $request, string $kunci): Response|RedirectResponse
    {
        $sekolah = $this->sekolah($kunci);

        if ($sekolah === null) {
            return $this->halaman('mati', $kunci);
        }

        if ($this->operatorSekolah($request, $sekolah)) {
            return redirect('/pengawas');
        }

        // Operator mematikan mode pengawas. Kunci linknya tidak dihapus, jadi
        // link yang sama berlaku lagi begitu mode pengawas dinyalakan.
        if (! $sekolah->pakaiPengawas()) {
            return $this->halaman('tanpa_pengawas', $kunci);
        }

        // Ruang Anda tetap tampil sampai tertutup sendiri, supaya pengawasnya
        // bisa kembali ke papan pantau dan menekan Tutup sesi sesudah jam
        // selesai. Ruang lain hilang begitu jamnya lewat.
        $saya = $this->akunPerangkat($request, $sekolah);
        $ruang = $this->ruang($sekolah)->get()->filter(fn (SesiUjian $sesi) => $this->milik($sesi, $saya)
            ? now()->lte(WewenangPengawas::akhirPegang($sesi))
            : $this->belumLewat($sesi));

        // HP yang dikenali lewat kukinya dimasukkan lagi, sama dengan link per
        // ruang. Pengawas yang memilih ruang siang sejak pagi sesi masuknya
        // sudah habis, dan dulu Buka ruang ini berujung layar masuk padahal
        // akun pengawas tidak punya kata sandi. Audit 21 November 2026.
        if ($saya !== null && ! $request->user()?->is($saya)) {
            Auth::login($saya);
            $request->session()->regenerate();
        }

        // Pengawas memilih jenjang dulu supaya tidak salah ketuk ruang jenjang
        // lain. Dibaca dari kelas siswa di tahun ajaran ruang itu, bukan
        // paket_ujian.tingkat yang kosong untuk paket campur jenjang.
        $tingkat = PesertaUjian::whereIn('peserta_ujian.sesi_id', $ruang->pluck('id'))
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'peserta_ujian.sesi_id')
            ->join('anggota_kelas', 'anggota_kelas.siswa_id', '=', 'peserta_ujian.siswa_id')
            ->join('kelas', fn ($gabung) => $gabung
                ->on('kelas.id', '=', 'anggota_kelas.kelas_id')
                ->on('kelas.tahun_ajaran_id', '=', 'sesi_ujian.tahun_ajaran_id'))
            ->distinct()
            ->orderBy('kelas.tingkat')
            ->get(['peserta_ujian.sesi_id', 'kelas.tingkat']);

        $jenjang = $tingkat->pluck('tingkat')->unique()->values()
            ->map(fn (int $angka) => ['tingkat' => $angka, 'nama' => PaketUjian::namaTingkat($angka)])
            ->all();
        $tingkat = $tingkat->groupBy('sesi_id');

        // Satu ruang muncul sekali, dan memilihnya berarti mengawasi semua jam
        // ruang itu hari ini, keputusan pemilik produk 2 Desember 2026. Dulu
        // tiap jam satu kartu beserta mapelnya. Ruang dikenali lewat nama yang
        // sama persis, sama dengan cetak daftar hadir per ruang.
        $milik = [];
        $pilihan = [];
        $jam = fn (Collection $sesi) => $sesi->map(fn (SesiUjian $satu) => $satu->jadwal_mulai->format('H:i'))->values()->all();

        foreach ($ruang->groupBy('ruangan') as $nama => $sesi) {
            [$punyaSaya, $lain] = $sesi->partition(fn (SesiUjian $satu) => $this->milik($satu, $saya));
            $kosong = $lain->whereNull('pengawas_id');

            if ($punyaSaya->isNotEmpty()) {
                $pertama = $punyaSaya->first();

                $milik[] = [
                    'id' => $pertama->id,
                    'ruangan' => $nama,
                    'mulai' => $pertama->jadwal_mulai->format('H:i'),
                    'selesai' => $punyaSaya->max('jadwal_selesai')->format('H:i'),
                    'jam' => $jam($punyaSaya),
                    // Jam yang papan pantaunya sudah terbuka. Jam sesudahnya
                    // dibuka dari sini lagi begitu jam ini ditutup.
                    'buka' => $punyaSaya->first(fn (SesiUjian $satu) => WewenangPengawas::dalamJamTugas($satu, pemegang: true))?->id,
                    'bisa_dibuka_mulai' => self::jamBuka($pertama),
                    // Jam Buka sesi di papan pantau, ditulis terpisah dari jam
                    // daftar hadir di atas. 1 Desember 2026.
                    'token_mulai' => BukaRuang::bisaDibukaMulai($pertama)->format('H:i'),
                    'bisa_dilepas' => $punyaSaya->every(fn (SesiUjian $satu) => $satu->status === 'terjadwal'),
                ];
            }

            // Ruang yang semua jamnya sudah milik HP ini cukup di Ruang Anda.
            if ($kosong->isEmpty() && $punyaSaya->isNotEmpty()) {
                continue;
            }

            $tampil = $kosong->isNotEmpty() ? $kosong : $lain;

            $pilihan[] = [
                'id' => $tampil->first()->id,
                'ruangan' => $nama,
                'mulai' => $tampil->first()->jadwal_mulai->format('H:i'),
                'selesai' => $tampil->max('jadwal_selesai')->format('H:i'),
                'jam' => $jam($tampil),
                'tingkat' => $sesi->flatMap(fn (SesiUjian $satu) => $tingkat->get($satu->id, collect())->pluck('tingkat'))
                    ->unique()->sort()->values()->all(),
                'keadaan' => $kosong->isNotEmpty() ? 'kosong' : 'terisi',
                'pengawas' => $kosong->isEmpty() ? $lain->pluck('pengawas.nama')->filter()->unique()->join(', ') : null,
            ];
        }

        $urut = fn (array $a, array $b) => UrutKelas::banding($a['ruangan'], $b['ruangan']);
        usort($milik, $urut);
        usort($pilihan, $urut);

        return $this->halaman('pilih', $kunci, $saya?->nama, $pilihan, $jenjang, $milik);
    }

    public function pilih(PilihRuangRequest $request): RedirectResponse
    {
        $alamat = $request->alamat;
        $sekolah = $request->sekolah;
        $saya = $request->saya;
        $isian = $request->validated();

        $perangkat = $request->cookie(LinkController::KUKI) ?: Str::random(40);

        // Semua jam ruang itu dikunci per baris supaya dua HP yang menekan
        // bersamaan tidak sama sama menjadi pengawasnya. sesi_id tetap satu
        // jam, jadi halaman lama yang masih terbuka di HP ikut mengambil semua
        // jam ruangnya.
        [$sesi, $saya, $jumlah] = DB::transaction(function () use ($sekolah, $isian, $saya, $perangkat) {
            $dipilih = $this->ruang($sekolah)->whereKey($isian['sesi_id'])->first();

            $semua = $dipilih === null ? collect() : $this->ruang($sekolah)
                ->where('ruangan', $dipilih->ruangan)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn (SesiUjian $satu) => $this->belumLewat($satu));

            if ($semua->isEmpty()) {
                throw ValidationException::withMessages(['sesi_id' => 'Ruang ini tidak bisa dipilih.']);
            }

            // Jam yang dipegang orang lain, misalnya lewat link per ruang,
            // dilewati. Jam lain tetap diambil.
            $ambil = $semua->filter(fn (SesiUjian $satu) => $satu->pengawas_id === null || $this->milik($satu, $saya))->values();

            if ($ambil->isEmpty()) {
                throw ValidationException::withMessages([
                    'sesi_id' => $dipilih->ruangan.' sudah diawasi '.$semua->pluck('pengawas.nama')->filter()->unique()->join(', ').'.',
                ]);
            }

            // Satu orang tidak bisa berdiri di dua ruang pada jam yang sama.
            // Satu jam yang bentrok menolak seluruh ruang, supaya tidak ada jam
            // yang tertinggal tanpa pengawas tanpa disadari.
            $bentrok = $saya === null ? null : SesiUjian::where('pengawas_id', $saya->id)
                ->whereKeyNot($semua->modelKeys())
                ->where('status', '!=', 'ditutup')
                ->where(function (Builder $kueri) use ($ambil) {
                    foreach ($ambil as $satu) {
                        $kueri->orWhere(fn (Builder $jam) => $jam
                            ->where('jadwal_mulai', '<', $satu->jadwal_selesai)
                            ->where('jadwal_selesai', '>', $satu->jadwal_mulai));
                    }
                })
                ->orderBy('jadwal_mulai')
                ->first();

            if ($bentrok !== null) {
                throw ValidationException::withMessages([
                    'sesi_id' => 'Anda sudah memegang '.$bentrok->ruangan.' pukul '.$bentrok->jadwal_mulai->format('H:i').'.',
                ]);
            }

            $saya ??= Pengguna::create([
                'sekolah_id' => $sekolah->id,
                'peran' => Peran::Pengawas,
                'nama' => trim($isian['nama']),
                'identitas' => 'pengawas-'.Str::lower(Str::random(12)),
                'kata_sandi' => Str::random(40),
            ]);

            SesiUjian::whereKey($ambil->modelKeys())->update([
                'pengawas_id' => $saya->id,
                'perangkat_pengawas' => LinkController::sidik($perangkat),
            ]);

            return [$ambil->sortBy('jadwal_mulai')->first(), $saya, $ambil->count()];
        });

        Auth::login($saya);
        $request->session()->regenerate();

        // Ruang siang boleh dipilih sejak pagi, tetapi papan pantaunya baru
        // terbuka di jam tugas.
        $balik = WewenangPengawas::dalamJamTugas($sesi)
            ? redirect('/pengawas/sesi/'.$sesi->id)
            : redirect($alamat)->with('berhasil', $sesi->ruangan.' Anda pegang'.($jumlah > 1 ? ' untuk '.$jumlah.' jam' : '')
                .'. Bisa dibuka mulai '.self::jamBuka($sesi).'.');

        return $balik->withCookie(cookie(LinkController::KUKI, $perangkat, LinkController::UMUR_KUKI_MENIT));
    }

    // Salah pilih dibetulkan sendiri selama ruangnya belum dibuka. Sesudah
    // token terbit, melepas ruang berarti meninggalkan siswa yang sedang
    // ujian, jadi itu urusan operator lewat Ganti link. Semua jam ruang itu
    // dilepas sekaligus, atau tidak sama sekali kalau salah satunya dibuka.
    public function lepas(LepasRuangRequest $request): RedirectResponse
    {
        $alamat = $request->alamat;
        $saya = $request->saya;
        $isian = $request->validated();

        $sesi = SesiUjian::where('pengawas_id', $saya->id)->whereKey($isian['sesi_id'])->first();

        if ($sesi === null) {
            return redirect($alamat);
        }

        $dibuka = DB::transaction(function () use ($sesi, $saya) {
            $semua = SesiUjian::where('pengawas_id', $saya->id)
                ->where('ruangan', $sesi->ruangan)
                ->whereDate('jadwal_mulai', $sesi->jadwal_mulai)
                ->where('status', '!=', 'ditutup')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($semua->contains(fn (SesiUjian $satu) => $satu->status !== 'terjadwal')) {
                return true;
            }

            SesiUjian::whereKey($semua->modelKeys())->update(['pengawas_id' => null, 'perangkat_pengawas' => null]);

            return false;
        });

        return $dibuka
            ? redirect($alamat)->with('pesan', 'Ruang ini sudah dibuka. Hubungi operator.')
            : redirect($alamat);
    }

    public static function jamBuka(SesiUjian $sesi): string
    {
        return $sesi->jadwal_mulai->copy()
            ->subMinutes(WewenangPengawas::JEDA_SEBELUM_MULAI_MENIT)
            ->format('H:i');
    }

    public static function sekolah(string $kunci): ?Sekolah
    {
        return Sekolah::where('kunci_pengawas', $kunci)->where('aktif', true)->first();
    }

    public static function operatorSekolah(Request $request, Sekolah $sekolah): bool
    {
        $orang = $request->user();

        return $orang?->peran === Peran::Operator && $orang->sekolah_id === $sekolah->id;
    }

    // Ruang ujian sekolah itu hari ini yang belum ditutup. Ruang ulangan
    // harian dijaga gurunya sendiri.
    private static function ruang(Sekolah $sekolah): Builder
    {
        return SesiUjian::bukanUlangan()
            ->whereHas('tahunAjaran', fn (Builder $tahun) => $tahun->where('sekolah_id', $sekolah->id))
            ->whereDate('jadwal_mulai', today())
            ->where('status', '!=', 'ditutup')
            ->with('pengawas:id,nama')
            ->orderBy('jadwal_mulai');
    }

    private function belumLewat(SesiUjian $sesi): bool
    {
        return now()->lte(WewenangPengawas::akhirTugas($sesi));
    }

    private function milik(SesiUjian $sesi, ?Pengguna $saya): bool
    {
        return $saya !== null && $sesi->pengawas_id === $saya->id;
    }

    // HP yang sudah pernah memilih ruang hari ini dikenali lewat kukinya dan
    // tidak ditanya nama lagi, jadi satu pengawas bisa memegang sesi pagi dan
    // sesi siang dengan nama yang sama.
    public static function akunPerangkat(Request $request, Sekolah $sekolah): ?Pengguna
    {
        $orang = $request->user();

        if ($orang?->peran === Peran::Pengawas && $orang->sekolah_id === $sekolah->id) {
            return $orang;
        }

        $kuki = $request->cookie(LinkController::KUKI);

        if (! is_string($kuki) || $kuki === '') {
            return null;
        }

        // Dibaca utuh, bukan lewat pengawas:id,nama milik daftar ruang, karena
        // akun ini dipakai untuk masuk.
        $sesi = self::ruang($sekolah)
            ->where('perangkat_pengawas', LinkController::sidik($kuki))
            ->whereNotNull('pengawas_id')
            ->first();

        return $sesi === null ? null : Pengguna::find($sesi->pengawas_id);
    }

    private function halaman(string $keadaan, string $kunci, ?string $nama = null, array $ruang = [], array $jenjang = [], array $milik = []): Response
    {
        return Inertia::render('Pengawas/Jaga', [
            'keadaan' => $keadaan,
            'alamat' => LinkPengawas::bersama($kunci),
            'nama' => $nama,
            // Pilihan dropdown, satu per ruang.
            'ruang' => $ruang,
            // Ruang yang dipegang HP ini, satu kartu per ruang.
            'milik' => $milik,
            'jenjang' => $jenjang,
            'hariIni' => today()->translatedFormat('l, j F Y'),
        ]);
    }
}
