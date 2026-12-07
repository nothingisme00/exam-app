<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\PesertaUjian;
use App\Models\SesiUjian;
use App\Support\CatatanAudit;
use App\Support\UjianBeruntun;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

// SATU PINTU untuk semua alamat ujian. Kepemilikan, token sesi, status, dan
// waktu diperiksa di sini dan tidak pernah ditulis ulang di dalam controller.
// Pemeriksaan yang tersebar adalah cara paling umum sebuah celah lolos.
//
// Server hanya mengirim kode penolakan. Perangkat yang menerjemahkannya jadi
// kalimat, karena kalimat untuk siswa harus menenangkan sedangkan kodenya
// harus tepat.
class PesertaUjianAktif
{
    // Tutup sesi ikut memakainya, supaya kiriman terakhir perangkat yang
    // masih di jalan tidak didahului penutupan dari server.
    public const KELONGGARAN_DETIK = 60;

    public function handle(Request $request, Closure $next, string $tahap = 'lanjut'): Response
    {
        // Setiap permintaan berjalan utuh di dalam kunci baris peserta. Tanpa
        // itu dua mulai yang bertabrakan sama sama lolos pemeriksaan perangkat
        // kedua, lalu token dan undian soal tersimpan dari permintaan yang
        // berbeda dan HP menampilkan soal yang tidak dinilai.
        //
        // Sinkron dan kumpulkan ikut sejak 19 November 2026. Dulu kiriman yang
        // sudah lolos pemeriksaan tetap menulis jawaban sesudah pengawas atau
        // penutup otomatis mengumpulkan dan menilai, jadi jawabannya tersimpan
        // tanpa pernah ikut nilai, melanggar PRD 9.4. Sekarang yang datang
        // kedua menunggu, lalu membaca keadaan terbaru.
        return DB::transaction(fn () => $this->periksa($request, $next, $tahap));
    }

    private function periksa(Request $request, Closure $next, string $tahap): Response
    {
        $siswa = $request->user();

        if ($siswa === null || $siswa->peran !== Peran::Siswa) {
            return self::tolak('bukan_peserta');
        }

        $peserta = $tahap === 'mulai'
            ? $this->lewatTokenRuangan($request, $siswa)
            : $this->lewatTokenSesi($request, $siswa->id);

        if (is_string($peserta)) {
            return self::tolak($peserta);
        }

        if ($kode = $this->periksaKeadaan($peserta, $tahap)) {
            return self::tolak($kode);
        }

        $request->attributes->set('peserta', $peserta);

        return $next($request);
    }

    public static function tolak(string $kode): JsonResponse
    {
        return response()->json(['kode' => $kode], 422);
    }

    // Jam selesai ruang menahan siswa yang belum mulai, PRD 7.4. Untuk dia
    // jadwal susulan. Dipakai juga papan pantau, supaya Tandai hadir dan
    // Izinkan dari rumah tidak ditawarkan untuk siswa yang sudah tidak bisa
    // mulai. Keputusan pemilik produk 21 November 2026.
    public static function masihBisaMulai(SesiUjian $sesi): bool
    {
        return now()->lte($sesi->jadwal_selesai);
    }

    private function lewatTokenRuangan(Request $request, Pengguna $siswa): PesertaUjian|string
    {
        $token = (string) $request->input('token');

        // Dicari dari kepesertaan siswa ini, bukan dari token. Token hanya
        // enam angka acak, dan dua ruang yang berjalan bersamaan di sekolah
        // manapun bisa saja mendapat token yang sama.
        //
        // Siswa yang diizinkan operator mengerjakan dari rumah tidak melihat
        // papan tulis, jadi masuk tanpa token. Token kosong tidak pernah sah
        // untuk siswa lain. Ruangnya tetap harus sudah dibuka, supaya jamnya
        // sama dengan teman seruangnya.
        //
        // HP menyebut ujian yang dipilih siswa lewat tujuan. Siswa dari rumah
        // yang punya dua ujian sehari tidak membawa token pembeda, dan selama
        // ruang pagi belum ditutup dulu kepesertaan pagi yang sudah
        // dikumpulkan yang terambil. Bukan peserta_id, karena isian itu milik
        // hitungan keluar dari isi perangkat, yang bisa milik ujian lain.
        // Kiriman lama tanpa tujuan tetap seperti dulu, dan sejak satu siswa
        // boleh beberapa ujian di satu jadwal (7 Desember 2026) yang belum
        // dikumpulkan dan paling awal diambil lebih dulu, bukan acak.
        $peserta = PesertaUjian::where('siswa_id', $siswa->id)
            ->when($request->filled('tujuan'), fn ($isi) => $isi->whereKey($request->integer('tujuan')))
            ->when($token === '' && ! $request->filled('tujuan'), fn ($isi) => $isi->where('dari_rumah', true))
            ->whereHas('sesi', fn ($sesi) => $sesi
                ->when($token !== '', fn ($isi) => $isi->where('token', $token))
                ->where('status', 'berjalan'))
            ->orderByRaw("status = 'dikumpulkan'")
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($peserta === null) {
            $ruangSekolahnya = SesiUjian::where('token', $token)
                ->where('status', 'berjalan')
                ->whereHas('tahunAjaran', fn ($tahun) => $tahun->where('sekolah_id', $siswa->sekolah_id))
                ->exists();

            return $ruangSekolahnya ? 'bukan_peserta' : 'token_salah';
        }

        // Ujian kedua di jadwal susulan yang sama boleh dimulai tanpa token
        // begitu ujian sebelumnya dikumpulkan, dan tidak boleh sebelum itu.
        // Aturannya di UjianBeruntun.
        $urutan = UjianBeruntun::untuk($peserta);

        if ($urutan['antre']) {
            return 'ujian_sebelumnya';
        }

        if ($token === '' && ! $peserta->dari_rumah && ! $urutan['lanjutan']) {
            return 'token_salah';
        }

        // Token bisa dipotret lalu dikirim ke teman di rumah. Yang
        // membuktikan siswa ada di ruangan adalah centang dari pengawas.
        // Ujian lanjutan mewarisi bukti dari ujian pertamanya.
        if (! $peserta->hadir && ! $urutan['lanjutan']) {
            return 'belum_hadir';
        }

        // Siswa tidak boleh masuk sendiri dari perangkat kedua. Percobaannya
        // ditolak lalu dicatat supaya langsung terlihat di layar pengawas,
        // yang menekan tombol izinkan masuk ulang kalau memang HP-nya rusak.
        if ($peserta->status === 'mengerjakan' && $peserta->token_sesi !== null) {
            CatatanAudit::catat(
                $request,
                'perangkat_baru',
                'peserta_ujian',
                $peserta->id,
                $peserta->paket->sekolah_id,
                ['sesi_id' => $peserta->sesi_id],
            );

            return 'sesi_pindah';
        }

        return $peserta;
    }

    // Identitas siswa dipegang sesi Laravel, tetapi identitas saja tidak cukup.
    // Aturan satu perangkat aktif butuh sesuatu yang bisa dimatikan sepihak
    // oleh server, dan itulah token sesi.
    private function lewatTokenSesi(Request $request, int $siswaId): PesertaUjian|string
    {
        $token = $request->header('X-Token-Sesi');

        // Tanpa header sama sekali berarti perangkatnya yang keliru, bukan
        // sesinya yang berpindah. Dua keadaan itu ditangani berbeda di layar
        // siswa, jadi kodenya tidak boleh tertukar.
        if (! $token) {
            return 'token_salah';
        }

        $peserta = PesertaUjian::where('siswa_id', $siswaId)->where('token_sesi', $token)->lockForUpdate()->first();

        if ($peserta !== null) {
            return $peserta;
        }

        $pindah = PesertaUjian::where('siswa_id', $siswaId)
            ->where('status', 'mengerjakan')
            ->whereNotNull('token_sesi')
            ->exists();

        return $pindah ? 'sesi_pindah' : 'token_salah';
    }

    private function periksaKeadaan(PesertaUjian $peserta, string $tahap): ?string
    {
        $sudahKumpul = $peserta->status === 'dikumpulkan';

        // Mengumpulkan wajib idempoten, jadi kiriman ulang dari perangkat yang
        // konfirmasinya hilang di jalan tetap dibiarkan lewat.
        if ($sudahKumpul) {
            return $tahap === 'kumpulkan' ? null : 'sudah_dikumpulkan';
        }

        $sesi = $peserta->sesi;

        if (now()->lt($sesi->jadwal_mulai)) {
            return 'di_luar_jadwal';
        }

        // Jam selesai sesi hanya menahan siswa yang belum mulai. Sesudah
        // mulai, yang menentukan waktu miliknya sendiri. Dulu jam sesi ikut
        // memotong, jadi siswa yang waktunya melewati jam sesi, termasuk yang
        // dibuka kembali, ditolak saat mengirim dan mengumpulkan, dan jawaban
        // terakhirnya tertahan di HP. Siswa yang waktunya berakhir tepat di
        // jam sesi juga kehilangan kelonggaran satu menitnya.
        if ($peserta->waktu_selesai === null) {
            return self::masihBisaMulai($sesi) ? null : 'di_luar_jadwal';
        }

        $batas = $peserta->waktu_selesai->copy()->addSeconds(self::KELONGGARAN_DETIK);

        return now()->gt($batas) ? 'waktu_habis' : null;
    }
}
