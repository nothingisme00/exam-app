<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\PesertaUjianAktif;
use App\Models\Jawaban;
use App\Models\PesertaUjian;
use App\Support\KeadaanPeserta;
use App\Support\KumpulkanPeserta;
use App\Support\NotifikasiPengawas;
use App\Support\PaketSoalUntukPerangkat;
use App\Support\PenerimaJawaban;
use App\Support\PengundiSoal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

// Tiga alamat untuk mesin ujian. Seluruh pemeriksaan hak dan waktu sudah
// dikerjakan middleware PesertaUjianAktif, jadi di sini tidak ada satupun
// pemeriksaan yang diulang.
class UjianController extends Controller
{
    public function mulai(Request $request): JsonResponse
    {
        $peserta = $this->peserta($request);

        // Keluar halaman yang belum sempat terlapor sengaja tidak dicatat di
        // sini. Dulu dicatat tanpa mengunci, jadi keluar saat jaringan mati
        // atau di layar Ketik token ruang tidak pernah membuat alarm pengawas
        // berbunyi. HP tetap terkunci dan sinkron berikutnya yang melaporkan.
        // Keputusan pemilik produk 30 November 2026.
        $peserta->forceFill([
            'status' => 'mengerjakan',
            'token_sesi' => Str::random(32),
            'seed_acak' => $peserta->seed_acak ?? random_int(1, 2000000000),
            'mulai_pada' => $peserta->mulai_pada ?? now(),
            // Milik server dan tidak pernah diperpanjang dari sini. Kalau
            // dihitung ulang saat masuk kembali, siswa bisa memperpanjang
            // waktunya sendiri cukup dengan memuat ulang halaman.
            'waktu_selesai' => $this->waktuSelesai($request, $peserta),
        ])->save();

        PengundiSoal::tetapkan($peserta);

        return response()->json([
            ...$this->keadaan($peserta),
            'peserta_id' => $peserta->id,
            // Disimpan bersama paket, supaya siswa sesudahnya di PC lab yang
            // sama tidak bisa membuka soal dan jawabannya.
            'siswa_id' => $peserta->siswa_id,
            'token_sesi' => $peserta->token_sesi,
            'soal' => PaketSoalUntukPerangkat::susun($peserta),
            'jawaban' => $this->jawabanTersimpan($peserta),
            // Perangkat baru melanjutkan hitungan, bukan mulai dari nol.
            'jumlah_keluar' => $peserta->jumlah_keluar,
        ]);
    }

    // Buka kembali mengembalikan sisa waktu sejak kabar terakhir HP, dengan
    // anggapan HP mati sejak itu. Budi yang menyalakan mode pesawat lalu tetap
    // mengerjakan sampai waktunya habis dulu mendapat sisa waktu itu lagi.
    // Keputusan pemilik produk 30 November 2026: yang dikembalikan hanya waktu
    // ketika halaman ujian di HP tidak berjalan, misalnya HP mati.
    //
    // HP mengirim batas waktu yang diketahuinya, jam server saat kabar
    // terakhirnya diterima, dan berapa detik ujiannya tetap berjalan sejak itu.
    // Batas di server yang lebih lambat dari yang diketahui HP berarti Buka
    // kembali terjadi sejak kabar itu, jadi Izinkan masuk ulang tidak pernah
    // dipotong. Hasilnya tidak pernah melewati waktu dari pengawas, jadi
    // kiriman buatan hanya bisa memotong waktunya sendiri, dan paling cepat
    // semenit lagi supaya jawaban yang tertinggal di HP sempat terkirim.
    private function waktuSelesai(Request $request, PesertaUjian $peserta): Carbon
    {
        $sekarang = $peserta->waktu_selesai;

        if ($sekarang === null) {
            return $this->waktuSelesaiBaru($peserta);
        }

        $diketahui = $request->date('waktu_selesai');
        $kabar = $request->date('kabar_server');

        if ($request->integer('peserta_id') !== $peserta->id
            || $diketahui === null || $kabar === null || $sekarang->lte($diketahui)) {
            return $sekarang;
        }

        $tidakBerjalan = max(0, (int) $kabar->diffInSeconds(now(), false) - max(0, $request->integer('luring_detik')));

        return $diketahui->addSeconds($tidakBerjalan)
            ->setTimezone($sekarang->getTimezone())
            ->max(now()->addMinute())
            ->min($sekarang);
    }

    // Waktu penuh, kecuali siswa terlambat yang oleh pengawas diberi waktu
    // sampai jam selesai sesi. Yang hadir sejak awal tetap penuh walaupun
    // mulainya terlambat, keputusan pemilik produk 4 Oktober 2026.
    private function waktuSelesaiBaru(PesertaUjian $peserta): Carbon
    {
        $penuh = now()->addMinutes($peserta->paket->durasi_menit);

        return $peserta->sampai_jam_sesi ? $penuh->min($peserta->sesi->jadwal_selesai) : $penuh;
    }

    // PRD bagian 9.5: perangkat baru melanjutkan dari jawaban terakhir di
    // server. Nomor versinya ikut, kalau tidak perangkat mulai dari satu dan
    // setiap jawaban yang diganti di sana kalah baru lalu diabaikan diam diam.
    // Skor sengaja tidak ikut, karena membocorkan benar atau salahnya.
    private function jawabanTersimpan(PesertaUjian $peserta): array
    {
        return $peserta->jawaban()
            ->get(['soal_id', 'pilihan_ids', 'teks', 'ragu', 'versi_lokal'])
            ->map(fn (Jawaban $satu) => [
                'soal_id' => $satu->soal_id,
                'pilihan_ids' => $satu->pilihan_ids ?? [],
                'teks' => $satu->teks,
                'ragu' => $satu->ragu,
                'versi_lokal' => $satu->versi_lokal,
            ])
            ->all();
    }

    public function sinkron(Request $request): JsonResponse
    {
        $peserta = $this->peserta($request);

        $diterima = PenerimaJawaban::terapkan($peserta, $this->perubahan($request));

        // Dipakai papan pantau pengawas untuk menandai perangkat yang sudah
        // lebih dari dua menit tidak terdengar kabarnya.
        $keluar = $this->jumlahKeluar($request, $peserta);
        $baruTerkunci = ! $peserta->terkunci && $keluar > $peserta->jumlah_keluar;

        // Keluar halaman mengunci siswa sampai pengawas menekan Izinkan
        // lanjut, keputusan pemilik produk 12 November 2026. Membukanya lewat
        // izinkan masuk ulang di PengawasController.
        // Laporan gladi di Simulasi menghitung HP yang sempat terputus lalu
        // pulih, di simpan yang sama tanpa query sendiri. 28 November 2026.
        $peserta->forceFill([
            'terakhir_sinkron' => now(),
            'terkunci' => $peserta->terkunci || $baruTerkunci,
            'jumlah_keluar' => $keluar,
            'jumlah_terputus' => $peserta->jumlah_terputus + (KeadaanPeserta::sempatTerputus($peserta) ? 1 : 0),
        ])->save();

        // HP pengawas dikabari sesudah balasan siswa terkirim, supaya HP siswa
        // tidak ikut menunggu layanan push. Hanya saat baru terkunci.
        if ($baruTerkunci) {
            defer(fn () => NotifikasiPengawas::kirimKeluar($peserta));
        }

        // Kunci ikut supaya HP menyusul kalau tulisan kuncinya di perangkat
        // hilang, misalnya muat ulang lewat browser yang kabar keluarnya sampai
        // tetapi halamannya dibongkar sebelum sempat menyimpan. Hanya di sini,
        // karena siswa yang baru masuk lewat mulai selalu terbuka. 20 November
        // 2026.
        return response()->json([
            ...$this->keadaan($peserta),
            'terkunci' => (bool) $peserta->terkunci,
            'diterima' => $diterima,
        ]);
    }

    // Wajib idempoten. Perangkat yang konfirmasinya hilang di jalan akan
    // mengirim ulang, dan kiriman kedua tidak boleh mengubah apapun.
    public function kumpulkan(Request $request): JsonResponse
    {
        $peserta = $this->peserta($request);

        if ($peserta->status === 'dikumpulkan') {
            // Pengerjaannya ditutup pengawas atau penutup otomatis lebih dulu.
            // Jawaban yang belum pernah sampai tidak boleh dibalas berhasil,
            // karena perangkat lalu menghapusnya. Kode berhenti membuat
            // perangkat menyimpannya dan menyuruh memanggil pengawas.
            if (PenerimaJawaban::adaYangBelumTersimpan($peserta, $this->perubahan($request))) {
                return PesertaUjianAktif::tolak('sudah_dikumpulkan');
            }

            return response()->json([...$this->keadaan($peserta), 'diterima' => []]);
        }

        $diterima = PenerimaJawaban::terapkan($peserta, $this->perubahan($request));

        // Ikut tersimpan bersama status dikumpulkan, tanpa query sendiri.
        $peserta->jumlah_keluar = $this->jumlahKeluar($request, $peserta);
        $peserta->jumlah_terputus += KeadaanPeserta::sempatTerputus($peserta) ? 1 : 0;

        // Status dan waktunya sudah diperbarui di model yang sama, jadi tidak
        // perlu dibaca ulang dari database.
        KumpulkanPeserta::tutup($peserta);

        return response()->json([...$this->keadaan($peserta), 'diterima' => $diterima]);
    }

    private function peserta(Request $request): PesertaUjian
    {
        return $request->attributes->get('peserta');
    }

    private function perubahan(Request $request): array
    {
        $isi = $request->input('perubahan', []);

        return is_array($isi) ? $isi : [];
    }

    // PRD 12: berapa kali halaman ujian ditinggalkan, dihitung perangkat.
    // Selalu diambil yang terbesar, karena kiriman bisa diulang atau tiba
    // tidak berurutan. Dibatasi supaya angka buatan tidak meluap dari kolom.
    private function jumlahKeluar(Request $request, PesertaUjian $peserta): int
    {
        return max($peserta->jumlah_keluar, min((int) $request->input('keluar', 0), 999));
    }

    // Waktu server dipakai perangkat menghitung ulang selisih jamnya, dan
    // waktu selesai selalu ikut supaya perpanjangan dari pengawas terbawa
    // sendiri tanpa alamat tersendiri.
    private function keadaan(PesertaUjian $peserta): array
    {
        return [
            'waktu_server' => now()->toIso8601String(),
            'waktu_selesai' => $peserta->waktu_selesai?->toIso8601String(),
            'status' => $peserta->status,
        ];
    }
}
