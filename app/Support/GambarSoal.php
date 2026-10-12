<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Gambar soal ikut terunduh ke HP siswa saat ujian dimulai. Foto langsung dari
// kamera guru bisa tiga megabita sebuah, dan lima ratus siswa mengunduhnya
// serentak di jaringan sekolah adalah cara paling cepat membuat hari ujian
// gagal. Karena itu setiap gambar dikecilkan dan diubah ke WebP saat diunggah.
class GambarSoal
{
    public const LEBAR_MAKSIMAL = 800;

    // Batas sisi menjaga memori GD, karena PNG polos raksasa bisa hanya
    // beberapa kilobita tetapi dibuka utuh di memori. Lima ribu piksel masih
    // menerima foto HP 12 MP.
    private const SISI_MAKSIMAL = 5000;

    // Dipakai setiap pintu unggah gambar.
    public const ATURAN = ['image', 'max:4096', 'dimensions:max_width='.self::SISI_MAKSIMAL.',max_height='.self::SISI_MAKSIMAL];

    public const PESAN_SISI = 'Gambarnya terlalu besar. Sisi terpanjangnya paling banyak 5000 piksel.';

    private const CAKRAM = 'public';

    private const FOLDER = 'soal';

    public static function simpan(UploadedFile $berkas): string
    {
        return self::simpanIsi(file_get_contents($berkas->getRealPath())) ?? abort(422, 'Gambar tidak terbaca.');
    }

    // Dipakai juga gambar yang ditempel di template Excel. Gambar itu tidak
    // lewat ATURAN, jadi sisinya diperiksa di sini sebelum dibuka GD. Null
    // kalau gambarnya tidak terbaca, misalnya EMF yang ikut tersalin dari
    // Word, atau terlalu besar.
    public static function simpanIsi(string $isi): ?string
    {
        $ukuran = rescue(fn () => getimagesizefromstring($isi), false, false);

        if ($ukuran === false || max($ukuran[0], $ukuran[1]) > self::SISI_MAKSIMAL) {
            return null;
        }

        $sumber = rescue(fn () => imagecreatefromstring($isi), false, false);

        if ($sumber === false) {
            return null;
        }

        $lebarAsli = imagesx($sumber);
        $tinggiAsli = imagesy($sumber);

        if ($lebarAsli > self::LEBAR_MAKSIMAL) {
            // Paling kecil satu piksel. Gambar pipih bisa jatuh ke nol.
            $tinggi = max(1, (int) round($tinggiAsli * self::LEBAR_MAKSIMAL / $lebarAsli));
            $kecil = imagescale($sumber, self::LEBAR_MAKSIMAL, $tinggi);
            imagedestroy($sumber);
            $sumber = $kecil;
        }

        // imagewebp menolak gambar berpalet warna, yaitu GIF dan PNG yang
        // disimpan Excel untuk gambar tempelan. Gambar yang dikecilkan di atas
        // sudah berwarna penuh, yang kecil belum.
        imagepalettetotruecolor($sumber);

        ob_start();
        imagewebp($sumber, null, 80);
        $isi = ob_get_clean();
        imagedestroy($sumber);

        // Nama diambil dari sidik isi hasil WebP-nya, bukan dari berkas
        // unggahan, supaya gambar sama yang dikirim dalam format berbeda ikut
        // menyatu. Polanya sama dengan sidik_teks untuk soal kembar.
        $nama = self::FOLDER.'/'.hash('sha256', $isi).'.webp';

        // Yang isinya sama persis cukup disimpan sekali. Guru matematika
        // menempel gambar rumus yang sama di banyak paket, dan dulu tiap
        // unggahan jadi berkas baru yang ikut dicadangkan tiap malam.
        if (! Storage::disk(self::CAKRAM)->exists($nama)) {
            Storage::disk(self::CAKRAM)->put($nama, $isi);
        }

        return $nama;
    }

    public static function hapus(?string $nama): void
    {
        if ($nama) {
            Storage::disk(self::CAKRAM)->delete($nama);
        }
    }

    // Nama yang dikirim balik dari layar tidak dipercaya. Hanya bentuk nama
    // buatan simpan di atas yang diterima, dan berkasnya harus ada, supaya
    // soal tidak bisa menunjuk logo sekolah lain atau keluar lewat ../.
    //
    // Dua bentuk diterima sekaligus: sidik sha256 yang dipakai sekarang, dan
    // ULID dari sebelum 4 Oktober 2026. Tanpa yang kedua, seluruh gambar soal
    // yang sudah tersimpan dianggap tidak sah dan hilang dari layar.
    public static function sah(mixed $nama): bool
    {
        return is_string($nama)
            && preg_match('#^'.self::FOLDER.'/([0-9a-f]{64}|[0-9A-Z]{26})\.webp$#', $nama) === 1
            && Storage::disk(self::CAKRAM)->exists($nama);
    }

    public static function alamat(?string $nama): ?string
    {
        return $nama ? Storage::disk(self::CAKRAM)->url($nama) : null;
    }
}
