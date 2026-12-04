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
use App\Support\KelasRuang;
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
        // paket_ujian.tingkat yang kosong untuk paket campur jenjang. Mapel dan
        // kelas ikut di query yang sama, karena kotak ketiga menulis mapel,
        // bukan jam, keputusan pemilik produk 2 Desember 2026.
        $isi = $this->isiRuang($ruang->pluck('id'));

        // Kelas tiap ruang beserta bagiannya, misalnya X LAYKES A (2) di ruang
        // X LAYKES B, sama dengan absen pengawas. Tanpa itu pengawas bagian
        // kedua tidak tahu harus memilih ruang mana. 4 Desember 2026.
        $kelas = KelasRuang::untuk($ruang);

        $jenjang = $isi->pluck('tingkat')->filter()->unique()->sort()->values()
            ->map(fn (int $angka) => ['tingkat' => $angka, 'nama' => PaketUjian::namaTingkat($angka)])
            ->all();

        [$punyaSaya, $lain] = $ruang->partition(fn (SesiUjian $sesi) => $this->milik($sesi, $saya));

        // Ruang Anda satu kartu per jam, karena pengawas berganti tiap jam.
        $milik = UrutKelas::ruang($punyaSaya)->map(fn (SesiUjian $sesi) => [
            'id' => $sesi->id,
            'ruangan' => $sesi->ruangan,
            'mulai' => $sesi->jadwal_mulai->format('H:i'),
            'selesai' => $sesi->jadwal_selesai->format('H:i'),
            'mapel' => $this->mapel($isi, $sesi->id),
            'kelas' => $kelas[$sesi->id],
            'bisa_dilepas' => $sesi->status === 'terjadwal',
            'bisa_dibuka' => WewenangPengawas::dalamJamTugas($sesi, pemegang: true),
            'bisa_dibuka_mulai' => self::jamBuka($sesi),
            // Jam Buka sesi di papan pantau, ditulis terpisah dari jam daftar
            // hadir di atas. 1 Desember 2026.
            'token_mulai' => BukaRuang::bisaDibukaMulai($sesi)->format('H:i'),
        ])->all();

        // Satu ruang muncul sekali di dropdown, lalu jamnya dipilih sendiri
        // karena pengawas berganti tiap jam. Keputusan pemilik produk 2
        // Desember 2026, dulu tiap jam satu kartu beserta mapelnya. Ruang
        // dikenali lewat nama yang sama persis, sama dengan cetak daftar hadir
        // per ruang.
        $pilihan = $lain->groupBy('ruangan')->map(function (Collection $sesi, $nama) use ($isi, $kelas) {
            $kosong = $sesi->whereNull('pengawas_id');

            return [
                // Nama ruang berupa angka saja jadi kunci angka di groupBy.
                'ruangan' => (string) $nama,
                'tingkat' => $isi->whereIn('sesi_id', $sesi->pluck('id'))->pluck('tingkat')
                    ->filter()->unique()->sort()->values()->all(),
                // Kelas semua jam ruang itu, untuk tulisan pilihan ruang.
                'kelas' => $sesi->flatMap(fn (SesiUjian $satu) => $kelas[$satu->id])
                    ->map(fn (array $satu) => ['nama' => $satu['nama'], 'bagian' => $satu['bagian']])
                    ->unique(fn (array $satu) => $satu['nama'].'|'.$satu['bagian'])
                    ->sort(fn (array $a, array $b) => UrutKelas::banding($a['nama'], $b['nama']) ?: $a['bagian'] <=> $b['bagian'])
                    ->values()
                    ->all(),
                'keadaan' => $kosong->isNotEmpty() ? 'kosong' : 'terisi',
                'pengawas' => $kosong->isEmpty() ? $sesi->pluck('pengawas.nama')->filter()->unique()->join(', ') : null,
                'jam' => $sesi->map(fn (SesiUjian $satu) => $this->pilihanJam($satu, $isi, $kelas))->values()->all(),
            ];
        })->sort(fn (array $a, array $b) => UrutKelas::banding($a['ruangan'], $b['ruangan']))->values()->all();

        return $this->halaman('pilih', $kunci, $saya?->nama, $pilihan, $jenjang, $milik, $this->sesudah($request, $saya, $sekolah, $ruang, $isi, $kelas));
    }

    // Kartu teratas sesudah pengawas menekan Tutup sesi: ruang ruang di jam
    // mulai berikutnya, supaya ia langsung memilih ruang yang dijaga sesudah
    // ini tanpa memilih jenjang, ruang, dan mapel dari awal. Pengawas di
    // sekolah pemilik produk berpindah ruang tiap jam, dan aplikasi tidak tahu
    // ke mana ia pergi berikutnya. Keputusan 2 Desember 2026.
    private function sesudah(Request $request, ?Pengguna $saya, Sekolah $sekolah, Collection $ruang, Collection $isi, array $kelas): ?array
    {
        $selesai = $request->query('selesai');

        if ($saya === null || ! is_string($selesai) || ! ctype_digit($selesai)) {
            return null;
        }

        $tadi = SesiUjian::whereKey((int) $selesai)
            ->where('pengawas_id', $saya->id)
            ->where('status', 'ditutup')
            ->whereHas('tahunAjaran', fn (Builder $tahun) => $tahun->where('sekolah_id', $sekolah->id))
            ->first();

        if ($tadi === null) {
            return null;
        }

        $jam = $ruang->filter(fn (SesiUjian $sesi) => $sesi->jadwal_mulai->gt($tadi->jadwal_mulai))->min('jadwal_mulai');
        $sejam = $jam === null
            ? collect()
            : UrutKelas::ruang($ruang->filter(fn (SesiUjian $sesi) => $sesi->jadwal_mulai->eq($jam)));
        $milik = $sejam->first(fn (SesiUjian $sesi) => $this->milik($sesi, $saya));

        return [
            'ruangan' => $tadi->ruangan,
            'berikutnya' => $jam === null ? null : [
                'mulai' => $jam->format('H:i'),
                'ruang' => $sejam->map(fn (SesiUjian $sesi) => $this->pilihanJam($sesi, $isi, $kelas) + [
                    'ruangan' => $sesi->ruangan,
                ])->values()->all(),
                'milik' => $milik === null ? null : [
                    'id' => $milik->id,
                    'ruangan' => $milik->ruangan,
                    'mapel' => $this->mapel($isi, $milik->id),
                    'kelas' => $kelas[$milik->id],
                    'bisa_dibuka' => WewenangPengawas::dalamJamTugas($milik, pemegang: true),
                    'bisa_dibuka_mulai' => self::jamBuka($milik),
                ],
            ],
        ];
    }

    private function pilihanJam(SesiUjian $sesi, Collection $isi, array $kelas): array
    {
        return [
            'id' => $sesi->id,
            'kelas' => $kelas[$sesi->id],
            'mulai' => $sesi->jadwal_mulai->format('H:i'),
            'selesai' => $sesi->jadwal_selesai->format('H:i'),
            'mapel' => $this->mapel($isi, $sesi->id),
            'keadaan' => $sesi->pengawas_id === null ? 'kosong' : 'terisi',
            'pengawas' => $sesi->pengawas?->nama,
        ];
    }

    // Jenjang dan mapel siswa tiap ruang dalam satu query. Kelas disambung
    // lewat leftJoin supaya ruang yang siswanya tanpa kelas tahun itu tetap
    // membawa mapelnya.
    private function isiRuang(Collection $sesiId): Collection
    {
        return PesertaUjian::whereIn('peserta_ujian.sesi_id', $sesiId)
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'peserta_ujian.sesi_id')
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel', 'mapel.id', '=', 'paket_ujian.mapel_id')
            ->leftJoin('anggota_kelas', 'anggota_kelas.siswa_id', '=', 'peserta_ujian.siswa_id')
            ->leftJoin('kelas', fn ($gabung) => $gabung
                ->on('kelas.id', '=', 'anggota_kelas.kelas_id')
                ->on('kelas.tahun_ajaran_id', '=', 'sesi_ujian.tahun_ajaran_id'))
            ->distinct()
            ->toBase()
            ->get(['peserta_ujian.sesi_id', 'kelas.tingkat', 'mapel.nama as mapel'])
            ->map(fn ($baris) => (object) [
                'sesi_id' => (int) $baris->sesi_id,
                'tingkat' => $baris->tingkat === null ? null : (int) $baris->tingkat,
                'mapel' => $baris->mapel,
            ]);
    }

    private function mapel(Collection $isi, int $sesiId): array
    {
        return $isi->where('sesi_id', $sesiId)->pluck('mapel')->unique()->sort()->values()->all();
    }

    // Untuk kalimat balasan, misalnya Lab 1 pukul 10:00, Bahasa Indonesia.
    private static function sebutRuang(SesiUjian $sesi): string
    {
        $mapel = $sesi->peserta()
            ->join('paket_ujian', 'paket_ujian.id', '=', 'peserta_ujian.paket_id')
            ->join('mapel', 'mapel.id', '=', 'paket_ujian.mapel_id')
            ->distinct()
            ->orderBy('mapel.nama')
            ->pluck('mapel.nama');

        return $sesi->ruangan.' pukul '.$sesi->jadwal_mulai->format('H:i').($mapel->isEmpty() ? '' : ', '.$mapel->join(', '));
    }

    public function pilih(PilihRuangRequest $request): RedirectResponse
    {
        $alamat = $request->alamat;
        $sekolah = $request->sekolah;
        $saya = $request->saya;
        $isian = $request->validated();

        $perangkat = $request->cookie(LinkController::KUKI) ?: Str::random(40);

        // Dikunci per baris supaya dua HP yang menekan bersamaan tidak sama
        // sama menjadi pengawas jam itu.
        [$sesi, $saya] = DB::transaction(function () use ($sekolah, $isian, $saya, $perangkat) {
            $sesi = $this->ruang($sekolah)->whereKey($isian['sesi_id'])->lockForUpdate()->first();

            if ($sesi === null || ! $this->belumLewat($sesi)) {
                throw ValidationException::withMessages(['sesi_id' => 'Ruang ini tidak bisa dipilih.']);
            }

            if ($sesi->pengawas_id !== null && ! $this->milik($sesi, $saya)) {
                throw ValidationException::withMessages([
                    'sesi_id' => self::sebutRuang($sesi).' sudah diawasi '.$sesi->pengawas->nama.'.',
                ]);
            }

            // Satu orang tidak bisa berdiri di dua ruang pada jam yang sama.
            $bentrok = $saya === null ? null : SesiUjian::where('pengawas_id', $saya->id)
                ->whereKeyNot($sesi->id)
                ->where('status', '!=', 'ditutup')
                ->where('jadwal_mulai', '<', $sesi->jadwal_selesai)
                ->where('jadwal_selesai', '>', $sesi->jadwal_mulai)
                ->orderBy('jadwal_mulai')
                ->first();

            if ($bentrok !== null) {
                throw ValidationException::withMessages([
                    'sesi_id' => 'Anda sudah memegang '.self::sebutRuang($bentrok).'.',
                ]);
            }

            $saya ??= Pengguna::create([
                'sekolah_id' => $sekolah->id,
                'peran' => Peran::Pengawas,
                'nama' => trim($isian['nama']),
                'identitas' => 'pengawas-'.Str::lower(Str::random(12)),
                'kata_sandi' => Str::random(40),
            ]);

            $sesi->forceFill([
                'pengawas_id' => $saya->id,
                'perangkat_pengawas' => LinkController::sidik($perangkat),
            ])->save();

            return [$sesi, $saya];
        });

        Auth::login($saya);
        $request->session()->regenerate();

        // Ruang siang boleh dipilih sejak pagi, tetapi papan pantaunya baru
        // terbuka di jam tugas.
        $balik = WewenangPengawas::dalamJamTugas($sesi)
            ? redirect('/pengawas/sesi/'.$sesi->id)
            : redirect($alamat)->with('berhasil', 'Anda memegang '.self::sebutRuang($sesi).'. Bisa dibuka mulai '.self::jamBuka($sesi).'.');

        return $balik->withCookie(cookie(LinkController::KUKI, $perangkat, LinkController::UMUR_KUKI_MENIT));
    }

    // Salah pilih dibetulkan sendiri selama ruangnya belum dibuka. Sesudah
    // token terbit, melepas ruang berarti meninggalkan siswa yang sedang
    // ujian, jadi itu urusan operator lewat Ganti link.
    public function lepas(LepasRuangRequest $request): RedirectResponse
    {
        $alamat = $request->alamat;
        $saya = $request->saya;
        $isian = $request->validated();

        $sesi = SesiUjian::where('pengawas_id', $saya->id)->whereKey($isian['sesi_id'])->first();

        if ($sesi === null) {
            return redirect($alamat);
        }

        if ($sesi->status !== 'terjadwal') {
            return redirect($alamat)->with('pesan', 'Ruang ini sudah dibuka. Hubungi operator.');
        }

        $sesi->forceFill(['pengawas_id' => null, 'perangkat_pengawas' => null])->save();

        return redirect($alamat);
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

    private function halaman(string $keadaan, string $kunci, ?string $nama = null, array $ruang = [], array $jenjang = [], array $milik = [], ?array $sesudah = null): Response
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
            // Terisi sesudah pengawas menekan Tutup sesi, lihat sesudah().
            'sesudah' => $sesudah,
            'hariIni' => today()->translatedFormat('l, j F Y'),
        ]);
    }
}
