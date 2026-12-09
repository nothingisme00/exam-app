<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Sekolah;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Tampilan satu sekolah yang diatur operatornya, keputusan pemilik produk
// 30 September 2026. Nilai bawaan dan cara membacanya ada di satu tempat,
// supaya tidak ada layar yang menebak sendiri arti isian yang kosong.
class TampilanSekolah
{
    public const BAWAAN = [
        'warna' => 'biru',
        'logo' => null,
        // Logo di kiri kartu ujian, misalnya Tut Wuri Handayani. Sengaja
        // tidak ikut merek, karena merek dikirim ke semua halaman.
        'logo_kedua' => null,
        // Jalur tanda tangan kepala sekolah di cakram privat, lihat TandaTangan.
        'ttd_kepala' => null,
        // Kosong berarti nama aplikasi dari Pengaturan superadmin, bukan nama
        // sekolah, karena aplikasinya dipakai banyak sekolah.
        'nama_aplikasi' => '',
        'sebutan_uts' => 'UTS',
        'sebutan_uas' => 'UAS',
        // Nama panjang untuk judul kartu ujian, misalnya Penilaian Akhir
        // Semester di sekolah yang menyebutnya PAS.
        'nama_lengkap_uts' => 'Ujian Tengah Semester',
        'nama_lengkap_uas' => 'Ujian Akhir Semester',
        // Dua pesan ini tidak tampil sama sekali kalau kosong.
        'tata_tertib' => '',
        'pesan_guru' => '',
        'pesan_selesai' => 'Terima kasih. Anda boleh meninggalkan ruangan setelah diizinkan pengawas.',
        'pesan_masuk' => 'Siswa memakai username dan kata sandi yang tertulis di kartu ujian. Kartu hilang, mintalah kartu baru ke pengawas.',
        // Tanda tangan rapor, PRD bagian 7.11.
        'kepala_sekolah' => '',
        'nip_kepala_sekolah' => '',
        // Kepala sekolah swasta sering tidak punya NIP. Nomornya tetap di
        // nip_kepala_sekolah supaya isian lama tidak hilang.
        'sebutan_nomor_kepala' => 'NIP',
        'kota' => '',
    ];

    // NIP pegawai negeri, NIY dan NIPY pegawai yayasan, NUPTK pendidik.
    public const SEBUTAN_NOMOR_KEPALA = ['NIP', 'NIY', 'NIPY', 'NUPTK'];

    // Paletnya ada di resources/css/app.css. Hijau, merah, kuning, jingga,
    // dan toska sengaja tidak ada, karena di layar ini artinya sudah dipakai:
    // hijau tersimpan, merah bahaya dan terlambat, kuning ragu.
    public const WARNA = [
        'biru' => 'Biru',
        'laut' => 'Biru tua',
        'nila' => 'Nila',
        'ungu' => 'Ungu',
        'plum' => 'Plum',
    ];

    public static function isi(?Sekolah $sekolah): array
    {
        return [...self::BAWAAN, ...($sekolah?->tampilan ?? [])];
    }

    // Sekolah untuk layar yang dibuka sebelum masuk. Alamat seperti /gim
    // sudah diikat ke sekolahnya di routes/web.php. Tanpa alamat itu, hanya
    // pemasangan bersekolah tunggal yang pasti tahu sekolahnya.
    public static function tamu(Request $request): ?Sekolah
    {
        if ($request->route('sekolahMasuk')) {
            return $request->route('sekolahMasuk');
        }

        $aktif = Sekolah::sungguhan()->where('aktif', true)->limit(2)->get();

        return $aktif->count() === 1 ? $aktif->first() : null;
    }

    // Alamat yang dibagikan ke siswa. Sekolah yang belum diberi kode oleh
    // superadmin memakai layar masuk biasa.
    public static function alamatMasuk(Sekolah $sekolah): string
    {
        return url($sekolah->kode ?? 'masuk');
    }

    // Kepala bilah samping dan warna layar. Superadmin bukan warga sekolah
    // manapun, jadi yang tampil untuknya nama aplikasi.
    public static function merek(?Sekolah $sekolah): array
    {
        $isi = self::isi($sekolah);
        $aplikasi = Pengaturan::ambil('nama_aplikasi');

        return [
            'nama' => $sekolah ? $sekolah->nama : $aplikasi,
            'aplikasi' => $isi['nama_aplikasi'] ?: $aplikasi,
            'warna' => $isi['warna'],
            'logo' => self::alamatBerkas($isi['logo']),
        ];
    }

    // Dua logo kop lembar cetak dan Excel, keputusan pemilik produk 9 Desember
    // 2026. Sekolah latihan sengaja tanpa logo, jadi kopnya logo sekolah asli.
    // Jalurnya untuk Excel, alamatnya untuk lembar cetak.
    public static function logoKop(Sekolah $sekolah): array
    {
        $isi = self::isi($sekolah->adalahLatihan() ? Sekolah::find($sekolah->latihan_untuk_id) : $sekolah);

        return [
            'logo' => self::alamatBerkas($isi['logo']),
            'logoKedua' => self::alamatBerkas($isi['logo_kedua']),
            'jalurLogo' => $isi['logo'],
            'jalurLogoKedua' => $isi['logo_kedua'],
        ];
    }

    public static function alamatBerkas(?string $jalur): ?string
    {
        return $jalur ? Storage::disk('public')->url($jalur) : null;
    }

    // Logo ikut terunduh oleh ratusan siswa di pagi hari ujian, jadi
    // dikecilkan sampai sisi terpanjangnya 256 piksel dan diubah ke WebP,
    // sama seperti gambar soal. Latar transparan dijaga, kalau tidak logo
    // berlatar kosong jadi kotak hitam di bilah bertinta gelap.
    public const SISI_LOGO = 256;

    public static function simpanLogo(Sekolah $sekolah, UploadedFile $berkas, string $kunci = 'logo'): void
    {
        $sumber = imagecreatefromstring(file_get_contents($berkas->getRealPath()));

        abort_if($sumber === false, 422, 'Gambar tidak terbaca.');

        $skala = min(1, self::SISI_LOGO / max(imagesx($sumber), imagesy($sumber)));
        // Paling kecil satu piksel. Logo pipih bisa jatuh ke nol saat dikecilkan.
        $logo = imagecreatetruecolor(
            max(1, (int) round(imagesx($sumber) * $skala)),
            max(1, (int) round(imagesy($sumber) * $skala)),
        );
        imagealphablending($logo, false);
        imagesavealpha($logo, true);
        imagecopyresampled($logo, $sumber, 0, 0, 0, 0, imagesx($logo), imagesy($logo), imagesx($sumber), imagesy($sumber));

        ob_start();
        imagewebp($logo, null, 90);
        $nama = 'logo/'.Str::ulid().'.webp';
        Storage::disk('public')->put($nama, ob_get_clean());

        // Nama berkas selalu baru, jadi HP yang menyimpan logo lama di
        // tembolok langsung mengambil yang baru. Berkas lamanya dibuang.
        $lama = $sekolah->tampilan[$kunci] ?? null;
        $sekolah->update(['tampilan' => [...$sekolah->tampilan, $kunci => $nama]]);

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }
    }

    public static function hapusLogo(Sekolah $sekolah, string $kunci = 'logo'): void
    {
        $lama = $sekolah->tampilan[$kunci] ?? null;
        $sekolah->update(['tampilan' => Arr::except($sekolah->tampilan, $kunci)]);

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }
    }

    // Sekolah lain menyebut UTS dan UAS dengan nama lain, misalnya PTS dan
    // PAS. Yang tersimpan di database tetap UTS dan UAS, jadi yang berganti
    // hanya tulisannya di layar. Ulangan harian tidak bisa diganti sekolah.
    public static function sebutan(?Sekolah $sekolah): array
    {
        $isi = self::isi($sekolah);

        return ['UTS' => $isi['sebutan_uts'], 'UAS' => $isi['sebutan_uas'], PaketUjian::ULANGAN => 'Ulangan harian'];
    }

    public static function namaLengkap(?Sekolah $sekolah): array
    {
        $isi = self::isi($sekolah);

        return ['UTS' => $isi['nama_lengkap_uts'], 'UAS' => $isi['nama_lengkap_uas']];
    }
}
