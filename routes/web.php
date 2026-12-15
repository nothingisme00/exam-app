<?php

use App\Http\Controllers\Api\PengawasController;
use App\Http\Controllers\Api\UjianController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DuaLangkahController;
use App\Http\Controllers\Guru\AkunController;
use App\Http\Controllers\Guru\BankSoalController;
use App\Http\Controllers\Guru\BukuNilaiController;
use App\Http\Controllers\Guru\HasilController;
use App\Http\Controllers\Guru\ImporSoalController;
use App\Http\Controllers\Guru\JadwalUlanganController;
use App\Http\Controllers\Guru\PaketUjianController;
use App\Http\Controllers\Guru\RaporController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\Operator\AkunController as OperatorAkunController;
use App\Http\Controllers\Operator\CadanganController;
use App\Http\Controllers\Operator\HapusDataImporController;
use App\Http\Controllers\Operator\HasilUjianController;
use App\Http\Controllers\Operator\ImporGuruController;
use App\Http\Controllers\Operator\ImporMapelController;
use App\Http\Controllers\Operator\ImporSiswaController;
use App\Http\Controllers\Operator\KartuController;
use App\Http\Controllers\Operator\KelasController;
use App\Http\Controllers\Operator\LanggananController as OperatorLanggananController;
use App\Http\Controllers\Operator\MapelController;
use App\Http\Controllers\Operator\PaketUjianController as OperatorPaketController;
use App\Http\Controllers\Operator\PapanSetoranController;
use App\Http\Controllers\Operator\PengaturanController as OperatorPengaturanController;
use App\Http\Controllers\Operator\RaporController as OperatorRaporController;
use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Controllers\Operator\SimulasiController;
use App\Http\Controllers\Operator\SiswaController;
use App\Http\Controllers\Operator\StafController;
use App\Http\Controllers\Operator\TahunAjaranController;
use App\Http\Controllers\Operator\TampilanController;
use App\Http\Controllers\Operator\UnduhDataController;
use App\Http\Controllers\PembaruanController;
use App\Http\Controllers\Pengawas\JagaController as PengawasJagaController;
use App\Http\Controllers\Pengawas\LinkController as PengawasLinkController;
use App\Http\Controllers\Pengawas\ModeController as PengawasModeController;
use App\Http\Controllers\Pengawas\PesanController as PengawasPesanController;
use App\Http\Controllers\Pengawas\PindahRuangController as PengawasPindahRuangController;
use App\Http\Controllers\Pengawas\SesiController as PengawasSesiController;
use App\Http\Controllers\PerawatanController;
use App\Http\Controllers\Siswa\UjianController as SiswaUjianController;
use App\Http\Controllers\Superadmin\JejakController;
use App\Http\Controllers\Superadmin\LanggananController;
use App\Http\Controllers\Superadmin\PaketController;
use App\Http\Controllers\Superadmin\PengaturanController;
use App\Http\Controllers\Superadmin\SekolahController;
use App\Http\Controllers\TandaTanganController;
use App\Http\Controllers\TelegramController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('mula');

Route::middleware('guest')->group(function () {
    // no-store supaya tombol kembali selalu bertanya ke server, bukan memakai
    // salinan di tembolok browser. Tanpa itu siswa yang layar soalnya dikunci
    // bisa kembali sampai halaman masuk, padahal server akan mengalihkannya ke
    // beranda lalu ke layar terkunci. Laporan 18 November 2026.
    Route::get('masuk', [LoginController::class, 'create'])->name('masuk')->middleware('cache.headers:no_store');
    Route::post('masuk', [LoginController::class, 'store']);
    // Kode dari HP superadmin. Lima tebakan semenit, dan sesi menunggunya
    // habis dalam lima menit, jadi sejuta kemungkinan tidak bisa dicoba habis.
    Route::get('masuk/kode', [DuaLangkahController::class, 'minta']);
    Route::post('masuk/kode', [DuaLangkahController::class, 'masuk'])->middleware('throttle:5,1,kode');
});

// Di luar middleware dua-langkah, karena di sinilah kodenya dinyalakan.
Route::middleware(['auth', 'peran:superadmin', 'dua-langkah:penyiapan'])->prefix('superadmin')->group(function () {
    Route::get('dua-langkah', [DuaLangkahController::class, 'siapkan']);
    Route::post('dua-langkah', [DuaLangkahController::class, 'nyalakan'])->middleware('throttle:5,1,kode');
});

Route::middleware('auth')->group(function () {
    Route::get('perawatan', PerawatanController::class);
    Route::post('keluar', [LoginController::class, 'destroy'])->name('keluar');

});

// Pesan Ada yang baru, diperiksa layar yang terbuka tiap menit. Di luar
// langganan dan perawatan, karena isinya hanya kalimat.
Route::get('pembaruan', PembaruanController::class)->middleware(['auth', 'peran:operator,guru', 'throttle:10,1,pembaruan']);

// Tanda tangan kepala sekolah di kartu ujian dan rapor, dari cakram privat.
Route::get('tanda-tangan-kepala', TandaTanganController::class)->middleware(['auth', 'peran:operator,guru']);

Route::middleware(['auth', 'peran:siswa'])->prefix('siswa')->group(function () {
    Route::get('/', [SiswaUjianController::class, 'beranda'])->name('siswa.beranda');
    Route::get('ujian', [SiswaUjianController::class, 'ujian']);
    Route::get('selesai', [SiswaUjianController::class, 'selesai']);
});

// Link pengawas dibuka orang yang belum masuk, jadi di luar kelompok auth.
// Jam tugas, HP pertama, dan link yang sudah diganti diperiksa di dalamnya.
//
// Sejak 18 November 2026 linknya pendek, /p/k7m2pq untuk satu ruang dan
// /j/h4tw8r untuk link bersama, lewat LinkPengawas. Alamat panjang lama tetap
// ada supaya link yang sudah terkirim lewat WA tetap jalan. Kuncinya cuma enam
// huruf, jadi membuka link juga dibatasi per IP supaya tidak bisa ditebak.
//
// Satu sekolah keluar lewat satu IP, dan saat briefing pagi semua pengawasnya
// membuka link bersamaan. Sampai 27 November 2026 kirimannya throttle:10,1
// tanpa awalan, yaitu satu hitungan per IP untuk seluruh sekolah, dan pengawas
// ke 11 dalam semenit ditolak. Membuka 120 dan mengirim 60 semenit tetap
// membuat 887 juta kunci mustahil ditebak.
foreach (['p', 'pengawas/masuk'] as $awal) {
    Route::get($awal.'/{kunci}', [PengawasLinkController::class, 'buka'])->middleware('throttle:120,1,link-pengawas');
    Route::post($awal.'/{kunci}', [PengawasLinkController::class, 'klaim'])->middleware('throttle:60,1,isi-link-pengawas');
}

// Link pengawas bersama: satu link untuk semua pengawas sekolah itu, yang
// membukanya mengetik nama lalu memilih ruangnya sendiri.
foreach (['j', 'pengawas/jaga'] as $awal) {
    Route::get($awal.'/{kunci}', [PengawasJagaController::class, 'buka'])->middleware('throttle:120,1,link-pengawas');
    Route::post($awal.'/{kunci}', [PengawasJagaController::class, 'pilih'])->middleware('throttle:60,1,isi-link-pengawas');
    Route::post($awal.'/{kunci}/lepas', [PengawasJagaController::class, 'lepas'])->middleware('throttle:60,1,isi-link-pengawas');
}

// Pengawas adalah guru, operator, atau akun pengawas dari link. Kelompok ini
// terbuka untuk semua yang sudah masuk dan penyaringnya ada di
// WewenangPengawas.
//
// Sengaja tanpa middleware langganan dan perawatan, termasuk halaman cari
// peserta milik operator. Pertolongan pada pagi hari ujian tidak boleh
// terkunci hanya karena tanggal langganan terlewat.
Route::middleware('auth')->prefix('pengawas')->group(function () {
    Route::get('/', [PengawasSesiController::class, 'index'])->name('pengawas.beranda');
    Route::get('peserta', [PengawasSesiController::class, 'cari']);
    Route::get('hari-ini', [PengawasSesiController::class, 'hariIni']);
    Route::post('link-bersama', [PengawasSesiController::class, 'linkBersama']);
    // Sakelar mode pengawas di Pengaturan operator, 27 November 2026.
    Route::put('mode', PengawasModeController::class);
    Route::get('sesi/{sesi}', [PengawasSesiController::class, 'lihat']);
    Route::post('sesi/{sesi}/buka', [PengawasSesiController::class, 'buka']);
    Route::post('sesi/{sesi}/tutup', [PengawasSesiController::class, 'tutup']);
    Route::post('sesi/{sesi}/pulihkan', [PengawasSesiController::class, 'pulihkan']);
    Route::post('sesi/{sesi}/link', [PengawasSesiController::class, 'link']);
    Route::get('sesi/{sesi}/daftar-hadir', [PengawasSesiController::class, 'daftarHadir']);
    Route::get('sesi/{sesi}/daftar-hadir/semua-hari', [PengawasSesiController::class, 'daftarHadirRuang']);
    Route::get('daftar-hadir/{tanggal}', [PengawasSesiController::class, 'daftarHadirHari'])->where('tanggal', '\d{4}-\d{2}-\d{2}');
    Route::get('absen-pengawas/{tanggal}', [PengawasSesiController::class, 'absenPengawasHari'])->where('tanggal', '\d{4}-\d{2}-\d{2}');
    // Pindah ruang siswa yang sedang mengerjakan, operator saja, 3 Desember 2026.
    Route::get('peserta/{peserta}/pindah', [PengawasPindahRuangController::class, 'pilihan']);
    Route::post('peserta/{peserta}/pindah', [PengawasPindahRuangController::class, 'pindah']);
    Route::post('sesi/{sesi}/notifikasi', [PengawasSesiController::class, 'notifikasi']);
    // Pesan operator ke pengawas, 3 Desember 2026.
    Route::post('pesan', [PengawasPesanController::class, 'kirimSemua']);
    Route::post('sesi/{sesi}/pesan', [PengawasPesanController::class, 'kirimRuang']);
    Route::post('sesi/{sesi}/pesan/baca', [PengawasPesanController::class, 'baca']);
});

// Superadmin adalah pemilik sistem, bukan warga sekolah manapun. Dia tidak
// punya satupun alamat yang menyentuh soal, jawaban, atau nilai.
Route::middleware(['auth', 'peran:superadmin', 'dua-langkah'])->prefix('superadmin')->group(function () {
    Route::get('/', [DashboardController::class, 'superadmin'])->name('superadmin.beranda');

    Route::get('paket', [PaketController::class, 'index']);
    Route::post('paket', [PaketController::class, 'store']);
    Route::put('paket/{paket}', [PaketController::class, 'update']);
    Route::delete('paket/{paket}', [PaketController::class, 'destroy']);

    Route::get('jejak', [JejakController::class, 'index']);
    Route::get('pengaturan', [PengaturanController::class, 'index']);
    Route::put('pengaturan', [PengaturanController::class, 'update']);
    // Kode cadangan hanya tampil sekali, tepat sesudah dibuat.
    Route::get('dua-langkah/cadangan', [DuaLangkahController::class, 'cadangan']);
    Route::post('dua-langkah/cadangan', [DuaLangkahController::class, 'buatCadangan']);

    Route::get('langganan', [LanggananController::class, 'index']);

    Route::get('sekolah', [SekolahController::class, 'index']);
    Route::post('sekolah', [SekolahController::class, 'store']);
    Route::get('sekolah/{sekolah}', [SekolahController::class, 'lihat']);
    Route::put('sekolah/{sekolah}', [SekolahController::class, 'update']);
    Route::put('sekolah/{sekolah}/arsip', [SekolahController::class, 'arsip']);
    Route::delete('sekolah/{sekolah}', [SekolahController::class, 'destroy']);
    Route::post('sekolah/{sekolah}/langganan', [LanggananController::class, 'store']);
    Route::put('sekolah/{sekolah}/paket', [SekolahController::class, 'paket']);
    Route::delete('sekolah/{sekolah}/langganan/{langganan}', [LanggananController::class, 'destroy']);
    Route::post('sekolah/{sekolah}/operator', [SekolahController::class, 'operatorBaru']);
    Route::put('sekolah/{sekolah}/operator/{operator}/kata-sandi', [SekolahController::class, 'kataSandiOperator']);
    Route::put('sekolah/{sekolah}/operator/{operator}/aktif', [SekolahController::class, 'matikanOperator']);
});

// Membayar langganan sengaja tanpa middleware langganan, karena sekolah yang
// masanya sudah habis justru yang paling perlu membayar.
Route::post('operator/langganan/bayar', [OperatorLanggananController::class, 'bayar'])
    ->middleware(['auth', 'peran:operator', 'perawatan', 'throttle:10,1,bayar']);

// Mengunduh cadangan data sekolah juga tanpa middleware langganan, karena
// sekolah yang masanya habis paling butuh datanya.
Route::middleware(['auth', 'peran:operator', 'perawatan'])->prefix('operator/cadangan')->group(function () {
    Route::post('unduh', [CadanganController::class, 'unduh'])->middleware('throttle:5,1,cadangan');
    Route::get('sebelum-pulih', [CadanganController::class, 'unduhSebelumPulih']);
});

// Kabar lunas dari payment gateway. Tanpa akun, dan dikecualikan dari CSRF di
// bootstrap/app.php. Pengamannya tanda tangan di PembayaranGateway::kabarSah.
Route::post('bayar/kabar', [OperatorLanggananController::class, 'kabar'])->middleware('throttle:60,1,kabar');

Route::middleware(['auth', 'peran:operator', 'langganan', 'perawatan'])->prefix('operator')->group(function () {
    Route::get('/', [DashboardController::class, 'operator'])->name('operator.beranda');

    Route::get('paket', [OperatorPaketController::class, 'index']);
    Route::get('paket/{paket}', [OperatorPaketController::class, 'lihat']);
    Route::put('paket/{paket}', [OperatorPaketController::class, 'update']);
    Route::delete('paket/{paket}', [OperatorPaketController::class, 'destroy']);
    Route::post('paket/{paket}/kunci', [OperatorPaketController::class, 'kunci']);
    Route::post('paket/{paket}/kembalikan', [OperatorPaketController::class, 'kembalikan']);
    Route::post('paket/{paket}/buang-jawaban', [OperatorPaketController::class, 'buangJawaban']);
    Route::get('paket/{paket}/unduh/{jenis}', [OperatorPaketController::class, 'unduh']);

    Route::get('sesi', [SesiUjianController::class, 'index']);
    Route::post('sesi', [SesiUjianController::class, 'store']);

    // Wajib di atas sesi/{sesi}, kalau tidak kata jadwalkan dibaca sebagai
    // nomor sesi.
    Route::get('sesi/jadwalkan', [SesiUjianController::class, 'jadwalkan']);
    Route::post('sesi/jadwalkan', [SesiUjianController::class, 'simpanJadwal']);
    Route::post('sesi/batalkan', [SesiUjianController::class, 'batalkan']);
    Route::get('sesi/susulan', [SesiUjianController::class, 'susulan']);
    Route::post('sesi/susulan', [SesiUjianController::class, 'simpanSusulan']);

    Route::get('sesi/{sesi}', [SesiUjianController::class, 'lihat']);
    Route::put('sesi/{sesi}', [SesiUjianController::class, 'update']);
    Route::delete('sesi/{sesi}', [SesiUjianController::class, 'destroy']);
    Route::post('sesi/{sesi}/peserta', [SesiUjianController::class, 'tambahPeserta']);
    Route::delete('sesi/{sesi}/peserta/{peserta}', [SesiUjianController::class, 'hapusPeserta']);
    Route::post('sesi/{sesi}/bagi', [SesiUjianController::class, 'bagiKelas']);

    Route::get('setoran', [PapanSetoranController::class, 'index']);
    Route::post('setoran', [PapanSetoranController::class, 'simpan']);
    Route::delete('setoran/{jenis}', [PapanSetoranController::class, 'hapus']);

    // Nilai seluruh sekolah satu jenis ujian, dari menu Hasil ujian.
    Route::get('hasil', [HasilUjianController::class, 'index']);
    Route::get('hasil/unduh', [HasilUjianController::class, 'unduh']);
    Route::get('hasil/cetak', [HasilUjianController::class, 'cetak']);
    Route::get('hasil/cetak-mapel', [HasilUjianController::class, 'cetakMapel']);
    Route::get('hasil/unduh-mapel', [HasilUjianController::class, 'unduhMapel']);
    Route::get('hasil/{paket}/cetak', [HasilUjianController::class, 'cetakPaket']);
    Route::get('hasil/{paket}/unduh', [HasilUjianController::class, 'unduhPaket']);

    Route::get('rapor', [OperatorRaporController::class, 'index']);
    Route::post('rapor/lepaskan/{buku}', [OperatorRaporController::class, 'lepaskan']);

    // Tahun ajaran dan tampilan sekolah berbagi satu layar Pengaturan sejak
    // 4 Oktober 2026, jadi keduanya tidak punya GET sendiri lagi.
    Route::get('pengaturan', [OperatorPengaturanController::class, 'index']);
    // Kata sandi operator sendiri, dari kartu Akun saya di Pengaturan.
    Route::put('akun/kata-sandi', [OperatorAkunController::class, 'kataSandi']);
    // Simulasi gladi bersih, dari bagian Simulasi di Pengaturan. Sekolah
    // latihannya selalu dibaca dari sekolah operator, tidak pernah dari kiriman.
    Route::get('simulasi', [SimulasiController::class, 'index']);
    Route::post('simulasi', [SimulasiController::class, 'store']);
    Route::post('simulasi/ulangi', [SimulasiController::class, 'ulangi']);
    Route::post('simulasi/ruang/{sesi}/pulihkan', [SimulasiController::class, 'pulihkan']);
    Route::delete('simulasi', [SimulasiController::class, 'destroy']);
    Route::get('simulasi/kartu', [SimulasiController::class, 'kartu']);
    Route::get('simulasi/laporan', [SimulasiController::class, 'laporan']);
    Route::get('simulasi/akun-guru', [SimulasiController::class, 'akunGuru']);

    Route::get('cadangan', [CadanganController::class, 'index']);
    Route::post('cadangan/periksa', [CadanganController::class, 'periksa']);
    Route::delete('cadangan/periksa', [CadanganController::class, 'batal']);
    Route::post('cadangan/pulihkan', [CadanganController::class, 'pulihkan']);

    Route::post('tahun-ajaran', [TahunAjaranController::class, 'store']);
    Route::put('tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'update']);
    Route::post('tahun-ajaran/{tahunAjaran}/aktifkan', [TahunAjaranController::class, 'aktifkan']);
    Route::delete('tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'destroy']);

    Route::get('mapel', [MapelController::class, 'index']);
    Route::post('mapel', [MapelController::class, 'store']);
    // Impor wajib di atas mapel/{mapel}, kalau tidak kata impor dibaca
    // sebagai nomor mapel.
    Route::get('mapel/impor', [ImporMapelController::class, 'formulir']);
    Route::post('mapel/impor', [ImporMapelController::class, 'baca']);
    Route::post('mapel/impor/simpan', [ImporMapelController::class, 'simpan']);
    Route::get('mapel/impor/template', [ImporMapelController::class, 'template']);
    Route::delete('mapel/impor', [HapusDataImporController::class, 'mapel']);
    Route::put('mapel/{mapel}', [MapelController::class, 'update']);
    Route::put('mapel/{mapel}/jenjang', [MapelController::class, 'jenjang']);
    Route::delete('mapel/{mapel}', [MapelController::class, 'destroy']);

    // Kelas tidak punya layarnya sendiri sejak 4 Oktober 2026, jadi di sini
    // tidak ada GET. Daftar dan ketiga tombolnya ada di layar Siswa.
    Route::post('kelas', [KelasController::class, 'store']);
    Route::put('kelas/{kelas}', [KelasController::class, 'update']);
    Route::delete('kelas/{kelas}', [KelasController::class, 'destroy']);

    // Akun guru, wali kelas, dan impor wajib di atas staf/{staf}, kalau tidak
    // kata impor dibaca sebagai nomor akun.
    Route::get('staf', [StafController::class, 'index']);
    Route::post('staf', [StafController::class, 'store']);
    Route::get('staf/akun-guru', [StafController::class, 'tabelAkun']);
    Route::get('staf/wali-kelas', [KelasController::class, 'wali']);
    Route::put('staf/wali-kelas', [KelasController::class, 'simpanWali']);
    Route::get('staf/impor', [ImporGuruController::class, 'formulir']);
    Route::post('staf/impor', [ImporGuruController::class, 'baca']);
    Route::post('staf/impor/simpan', [ImporGuruController::class, 'simpan']);
    Route::get('staf/impor/template', [ImporGuruController::class, 'template']);
    Route::delete('staf/impor', [HapusDataImporController::class, 'guru']);
    Route::get('staf/{staf}', [StafController::class, 'show']);
    Route::put('staf/{staf}', [StafController::class, 'update']);
    Route::put('staf/{staf}/kata-sandi', [StafController::class, 'kataSandi']);

    Route::get('siswa', [SiswaController::class, 'index']);
    Route::post('siswa', [SiswaController::class, 'store']);
    Route::get('siswa/impor', [ImporSiswaController::class, 'formulir']);
    Route::post('siswa/impor', [ImporSiswaController::class, 'baca']);
    Route::post('siswa/impor/simpan', [ImporSiswaController::class, 'simpan']);
    Route::get('siswa/impor/template', [ImporSiswaController::class, 'template']);
    Route::delete('siswa/impor', [HapusDataImporController::class, 'siswa']);
    Route::post('siswa/pindah', [SiswaController::class, 'pindah']);
    Route::get('siswa/unduh', [SiswaController::class, 'unduh']);
    Route::put('siswa/{siswa}', [SiswaController::class, 'update']);
    Route::put('siswa/{siswa}/kata-sandi', [SiswaController::class, 'kataSandi']);
    Route::delete('siswa/{siswa}', [SiswaController::class, 'destroy']);

    // kartu/semua wajib di atas kartu/{kelas}.
    Route::get('kartu/semua', [KartuController::class, 'semua']);
    Route::get('kartu/{kelas}', [KartuController::class, 'cetak']);

    Route::put('tampilan', [TampilanController::class, 'update']);
    Route::post('tampilan/logo', [TampilanController::class, 'logo']);
    Route::delete('tampilan/logo', [TampilanController::class, 'hapusLogo']);
    Route::post('tampilan/logo-kedua', [TampilanController::class, 'logoKedua']);
    Route::delete('tampilan/logo-kedua', [TampilanController::class, 'hapusLogoKedua']);
    Route::post('tampilan/tanda-tangan', [TampilanController::class, 'tandaTangan']);
    Route::delete('tampilan/tanda-tangan', [TampilanController::class, 'hapusTandaTangan']);

    Route::get('unduh-data', UnduhDataController::class);
});

Route::middleware(['auth', 'peran:guru', 'langganan', 'perawatan'])->prefix('guru')->group(function () {
    Route::get('/', [DashboardController::class, 'guru'])->name('guru.beranda');

    Route::get('paket', [PaketUjianController::class, 'index']);
    Route::get('paket/baru', [PaketUjianController::class, 'baru']);
    Route::post('paket', [PaketUjianController::class, 'store']);
    Route::get('paket/template/{jenis}', [ImporSoalController::class, 'template']);
    Route::get('paket/{paket}', [PaketUjianController::class, 'lihat']);
    Route::put('paket/{paket}', [PaketUjianController::class, 'ubah']);
    Route::put('paket/{paket}/kkm', [PaketUjianController::class, 'kkm']);
    Route::post('paket/{paket}/salin', [PaketUjianController::class, 'salin']);
    Route::post('paket/{paket}/soal', [PaketUjianController::class, 'tulisSoal']);
    // POST, bukan PUT, karena kirimannya bisa membawa berkas gambar.
    Route::post('paket/{paket}/soal/{soal}', [PaketUjianController::class, 'ubahSoal']);
    Route::delete('paket/{paket}/soal/{soal}', [PaketUjianController::class, 'hapusSoal']);
    Route::post('paket/{paket}/soal/{soal}/salin', [PaketUjianController::class, 'salinSoal']);
    Route::post('paket/{paket}/kembalikan-soal', [PaketUjianController::class, 'kembalikanSoal']);
    Route::post('paket/{paket}/cerita', [PaketUjianController::class, 'simpanCerita']);
    Route::post('paket/{paket}/cerita/{stimulus}', [PaketUjianController::class, 'simpanCerita']);
    Route::delete('paket/{paket}/cerita/{stimulus}', [PaketUjianController::class, 'hapusCerita']);
    Route::get('paket/{paket}/unggah', [ImporSoalController::class, 'formulir']);
    Route::post('paket/{paket}/unggah', [ImporSoalController::class, 'baca']);
    Route::post('paket/{paket}/impor', [ImporSoalController::class, 'simpan']);
    Route::get('paket/{paket}/unduh/{jenis}', [ImporSoalController::class, 'unduh']);
    Route::get('paket/{paket}/bank', [BankSoalController::class, 'lihat']);
    Route::post('paket/{paket}/bank', [BankSoalController::class, 'salin']);
    Route::put('paket/{paket}/susun', [PaketUjianController::class, 'susun']);
    Route::post('paket/{paket}/ajukan', [PaketUjianController::class, 'ajukan']);
    Route::delete('paket/{paket}', [PaketUjianController::class, 'destroy']);

    // Ulangan harian dijadwalkan gurunya sendiri, tanpa operator.
    Route::get('paket/{paket}/jadwal', [JadwalUlanganController::class, 'lihat']);
    Route::post('paket/{paket}/jadwal', [JadwalUlanganController::class, 'simpan']);
    Route::delete('paket/{paket}/jadwal/{sesi}', [JadwalUlanganController::class, 'batal']);
    Route::put('paket/{paket}/tampilkan-nilai', [JadwalUlanganController::class, 'tampilkanNilai']);

    Route::get('akun', [AkunController::class, 'index']);
    Route::put('akun/kata-sandi', [AkunController::class, 'kataSandi']);

    Route::get('hasil', [HasilController::class, 'index']);
    Route::get('hasil/{paket}/rekap', [HasilController::class, 'rekap']);
    Route::get('hasil/{paket}/unduh', [HasilController::class, 'unduh']);
    Route::get('hasil/{paket}/cetak', [HasilController::class, 'cetak']);
    Route::post('hasil/{paket}/perbaiki-kunci', [HasilController::class, 'perbaikiKunci']);
    Route::get('hasil/{paket}/koreksi', [HasilController::class, 'mulaiKoreksi']);
    Route::get('hasil/{paket}/koreksi/{soal}', [HasilController::class, 'koreksi']);
    Route::post('hasil/{paket}/koreksi/{soal}', [HasilController::class, 'simpanSkor']);
    Route::post('hasil/{paket}/rilis', [HasilController::class, 'rilis']);
    Route::get('hasil/{paket}/peserta/{peserta}', [HasilController::class, 'lembar']);

    Route::get('nilai', [BukuNilaiController::class, 'index']);
    Route::post('nilai', [BukuNilaiController::class, 'ambil']);
    Route::get('nilai/{buku}', [BukuNilaiController::class, 'lihat']);
    Route::put('nilai/{buku}/aturan', [BukuNilaiController::class, 'aturan']);
    Route::post('nilai/{buku}/kolom', [BukuNilaiController::class, 'tambahKolom']);
    Route::put('nilai/{buku}/kolom/{kolom}', [BukuNilaiController::class, 'ubahKolom']);
    Route::delete('nilai/{buku}/kolom/{kolom}', [BukuNilaiController::class, 'hapusKolom']);
    Route::post('nilai/{buku}/isi', [BukuNilaiController::class, 'isi']);
    Route::post('nilai/{buku}/capaian', [BukuNilaiController::class, 'capaian']);
    Route::post('nilai/{buku}/kirim', [BukuNilaiController::class, 'kirim']);

    Route::get('rapor/{kelas}', [RaporController::class, 'lihat']);
    Route::get('rapor/{kelas}/cetak', [RaporController::class, 'cetak']);
    Route::post('rapor/{kelas}/kembalikan/{buku}', [RaporController::class, 'kembalikan']);
    Route::put('rapor/{kelas}/siswa/{siswa}', [RaporController::class, 'simpanSiswa']);
});

// Tujuh alamat mesin ujian. Ditulis di berkas web supaya identitas siswa tetap
// dipegang sesi Laravel beserta penangkal CSRF bawaannya, persis seperti
// halaman lain. Yang membedakannya hanya balasan berupa JSON.
Route::middleware('auth')->prefix('api')->group(function () {
    // Pembatas di depan, supaya kiriman yang ditolak middleware peserta, misalnya
    // tebakan token, tetap terhitung. Dihitung per akun, bukan per IP sekolah,
    // lewat BatasKiriman yang memakai satu query, bukan throttle bawaan Laravel
    // yang memakai enam. Namanya wajib beda, supaya salah ketik token tidak
    // memakan jatah kiriman jawaban.
    Route::post('ujian/mulai', [UjianController::class, 'mulai'])
        ->middleware(['batas:mulai,10', 'peserta:mulai']);

    Route::post('ujian/sinkron', [UjianController::class, 'sinkron'])
        // 20 semenit, karena HP yang terkunci bertanya tiap 4 detik
        // (JEDA_TERKUNCI_DETIK di ujian/mesin.js). HP biasa paling cepat tiap 5
        // detik dan hanya kalau ada yang dikirim.
        ->middleware(['batas:sinkron,20', 'peserta:lanjut']);

    Route::post('ujian/kumpulkan', [UjianController::class, 'kumpulkan'])
        ->middleware('peserta:kumpulkan');

    Route::get('pengawas/sesi/{sesi}/pantau', [PengawasController::class, 'pantau']);
    Route::post('pengawas/peserta/{peserta}/izinkan-masuk-ulang', [PengawasController::class, 'izinkanMasukUlang']);
    Route::post('pengawas/peserta/{peserta}/buka-kembali', [PengawasController::class, 'bukaKembali']);
    Route::post('pengawas/peserta/{peserta}/kumpulkan', [PengawasController::class, 'kumpulkan']);
});

// Tanda server hidup untuk pemantau. Menggantikan halaman /up bawaan Laravel
// yang memuat skrip CDN pihak ketiga tanpa versi tetap. Tanpa kelompok web,
// supaya ketukan pemantau tiap menit tidak membuat baris sesi. Wajib di atas
// alamat masuk sekolah, yang kalau tidak menelan /up.
Route::get('up', fn () => response('OK', 200, ['Content-Type' => 'text/plain']))
    ->withoutMiddleware('web');

// Perintah dari Telegram pemilik aplikasi. Tanpa kelompok web dan tanpa
// pembatas laju, karena keduanya memakai database, dan perintah status justru
// paling dibutuhkan saat database mati. Pengamannya rahasia tajuk dan nomor
// chat di TelegramController.
Route::post('telegram/kabar', [TelegramController::class, 'kabar'])
    ->withoutMiddleware('web');

// Alamat masuk tiap sekolah, misalnya namadomain.id/gim. Wajib tetap paling
// akhir, supaya alamat aplikasi seperti /masuk dan /siswa selalu menang.
// Kode sekolah juga ditolak superadmin kalau sama dengan awal alamat yang
// sudah ada. Pengikat {sekolahMasuk} ada di AppServiceProvider, karena di sini
// tidak terpasang selama daftar alamat di-cache.
Route::get('{sekolahMasuk}', [LoginController::class, 'create'])
    ->middleware(['guest', 'cache.headers:no_store'])
    ->where('sekolahMasuk', '[A-Za-z0-9-]{2,30}');
