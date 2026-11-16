import type { JenisLembar } from "./Excel";
import { K, type Kotak, tengah } from "./kotak";
import { PENUH, type Rancangan } from "./langkah";

// Naskah video GuruSoalLengkap: tutorial membuat soal dari akun yang
// diberikan operator sampai paket terkirim. Tangkapannya berawalan L dan
// diambil alat/bagian-soal-lengkap.mjs dalam satu cerita yang runtut. Tempo
// diperlambat lewat `lambat` di susun (lihat LAMBAT), jadi angka `lama` di
// sini ditulis seperti video biasa.
//
// Satu caption satu kalimat dan satu tindakan. Tulisannya mengikuti tulisan
// tombol di layar persis, supaya guru bisa mencocokkannya.

export const LAMBAT = 1.4;

const pusat = (k: Kotak, z = 1.35) => ({ ...tengah(k), z });
const gabung = (a: Kotak, b: Kotak): Kotak => ({
  x: Math.min(a.x, b.x),
  y: Math.min(a.y, b.y),
  w: Math.max(a.x + a.w, b.x + b.w) - Math.min(a.x, b.x),
  h: Math.max(a.y + a.h, b.y + b.h) - Math.min(a.y, b.y),
});

const akun: Rancangan = {
  nomor: 1,
  judul: "Akun dari operator",
  kursorAwal: { x: 900, y: 600 },
  langkah: [
    { layar: "La1-lembar-akun", caption: "Akun guru dibuat oleh operator sekolah", lama: 4.4 },
    {
      kamera: pusat(K.lAkunTabel, 1.7),
      sorot: K.lAkunBudi,
      redup: false,
      label: "Akun Anda",
      caption: "Operator membagikan lembar ini: nama, username, dan kata sandi",
      lama: 5.4,
    },
    { caption: "Username dan kata sandinya dibuat sistem, jadi Anda tidak perlu membuatnya", lama: 5 },
    { caption: "Simpan baik-baik dan jangan dibagikan ke orang lain", lama: 4.4 },
    { kamera: PENUH, layar: "La2-rinci-guru", caption: "Lupa kata sandi? Hubungi operator sekolah", lama: 4.4 },
    {
      kamera: pusat(K.lSandiBaru, 1.5),
      kursor: K.lSandiBaru,
      sorot: K.lSandiBaru,
      redup: false,
      caption: "Operator membuka data Anda, lalu menekan Buat kata sandi baru",
      lama: 5,
    },
    { klik: true, kursor: K.lSandiBaru, layar: "La2-sandi-baru", caption: "Operator menekan Buat kata sandi", lama: 3 },
    {
      kamera: pusat(K.lKartuSandi, 1.6),
      sorot: K.lKartuSandi,
      caption: "Kata sandi baru langsung muncul. Yang lama tidak berlaku lagi",
      lama: 5.4,
    },
  ],
};

const masuk: Rancangan = {
  nomor: 1,
  judul: "Masuk ke aplikasi",
  kursorAwal: { x: 980, y: 640 },
  langkah: [
    { layar: "01-masuk", caption: "Buka aplikasinya di browser laptop atau HP", lama: 4 },
    {
      kamera: { x: 683, y: 400, z: 1.35 },
      kursor: K.masukUsername,
      klik: true,
      ketik: { kotak: K.masukUsername, teks: "budi" },
      caption: "Ketik username dari operator",
    },
    {
      kursor: K.masukSandi,
      klik: true,
      ketik: { kotak: K.masukSandi, teks: "pantaibaru58", sandi: true },
      layar: "01-masuk-isi",
      caption: "Lalu kata sandinya",
    },
    {
      kursor: K.masukTombol,
      klik: true,
      sorot: K.masukTombol,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Masuk",
    },
    {
      kamera: PENUH,
      layar: "02-beranda",
      caption: "Perangkat ini diingat. Kata sandi baru diketik lagi saat ganti HP atau laptop",
      lama: 5.4,
    },
  ],
};

const akunSaya: Rancangan = {
  nomor: 1,
  judul: "Akun saya",
  kursorAwal: { x: 600, y: 600 },
  langkah: [
    { layar: "02-beranda", caption: "Data akun Anda ada di menu Akun saya", lama: 3.6 },
    {
      kursor: K.lMenuAkun,
      klik: true,
      layar: "La4-akun",
      sorot: K.lMenuAkun,
      redup: false,
      label: "Klik di sini",
      caption: "Menu Akun saya ada di kiri bawah",
    },
    { kamera: pusat(K.lAkunData, 1.4), sorot: K.lAkunData, caption: "Nama dan username Anda tertulis di sini", lama: 4.4 },
    {
      kursor: K.lAkunSekarang,
      klik: true,
      ketik: { kotak: K.lAkunSekarang, teks: "pantaibaru58", sandi: true },
      caption: "Ingin mengganti kata sandi? Ketik kata sandi sekarang",
    },
    {
      kursor: K.lAkunBaru,
      klik: true,
      ketik: { kotak: K.lAkunBaru, teks: "mejabiru2026", sandi: true },
      layar: "La4-akun-isi",
      caption: "Lalu kata sandi barunya, 8 sampai 20 huruf",
    },
    {
      kursor: K.lAkunSimpan,
      sorot: K.lAkunSimpan,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Simpan kata sandi baru. Mengganti kata sandi tidak wajib",
      lama: 5,
    },
  ],
};

const beranda: Rancangan = {
  nomor: 1,
  judul: "Beranda",
  kursorAwal: { x: 683, y: 520 },
  langkah: [
    { layar: "02-beranda", caption: "Beranda berisi pekerjaan yang perlu Anda lakukan", lama: 4 },
    {
      kamera: pusat(K.berandaKartu),
      kursor: { x: 700, y: 170 },
      sorot: K.berandaKartu,
      caption: "Tugas pertama Anda: membuat paket soal sebelum batasnya",
      lama: 5.4,
    },
    {
      kamera: pusat(K.berandaKalender),
      kursor: { x: 1182, y: 400 },
      sorot: K.berandaKalender,
      caption: "Kalender menandai batas pengumpulan soal",
      lama: 4.4,
    },
    {
      kamera: PENUH,
      kursor: K.menuPaket,
      sorot: K.menuPaket,
      redup: false,
      caption: "Semua paket Anda nanti terkumpul di menu Paket ujian",
      lama: 4.6,
    },
    {
      kamera: pusat(K.berandaKartu),
      kursor: K.berandaBuatPaket,
      klik: true,
      layar: "04-baru",
      sorot: K.berandaBuatPaket,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Buat paket",
    },
  ],
};

const paketBaru: Rancangan = {
  nomor: 1,
  judul: "Membuat paket soal",
  kursorAwal: { x: 700, y: 420 },
  langkah: [
    { layar: "04-baru", caption: "Satu paket berisi soal untuk satu mapel dan satu jenjang", lama: 4.6 },
    {
      kamera: { x: 827, y: 330, z: 1.35 },
      kursor: K.baruJenjang,
      klik: true,
      layar: "04-baru-jenjang",
      caption: "Pilih jenjangnya dulu, misalnya Kelas XII",
    },
    {
      kursor: K.baruMapel,
      klik: true,
      layar: "04-baru-mapel",
      caption: "Pilih mata pelajarannya",
    },
    {
      kursor: { x: 960, y: 470 },
      sorot: K.baruKelas,
      caption: "Kelasnya langsung tercentang. Lepas centang kelas yang tidak ikut",
      lama: 5.4,
    },
    {
      layar: "04-baru-bawah",
      kamera: { x: 827, y: 470, z: 1.35 },
      kursor: { x: 900, y: 430 },
      sorot: K.baruUas,
      caption: "Pilih jenis ujiannya, misalnya UAS",
      lama: 4,
    },
    { kamera: pusat(K.baruKetentuan, 1.6), sorot: K.baruKetentuan, caption: "Angka-angka ini ditetapkan operator", lama: 4 },
    { caption: "Target soal: jumlah soal yang perlu Anda tulis", lama: 4.4 },
    { caption: "Dikerjakan siswa: jumlah soal yang muncul untuk tiap siswa", lama: 4.4 },
    { caption: "Kalau target lebih banyak, selisihnya jadi soal pengacak yang diundi untuk tiap siswa", lama: 5.4 },
    { kamera: { x: 827, y: 470, z: 1.35 }, sorot: K.baruNama, caption: "Nama paket terisi sendiri", lama: 3.6 },
    {
      kamera: pusat(K.baruSimpan, 1.3),
      kursor: K.baruSimpan,
      klik: true,
      layar: "L06-kosong",
      sorot: K.baruSimpan,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Buat paket",
    },
  ],
};

const halamanPaket: Rancangan = {
  nomor: 1,
  judul: "Mengenal halaman paket",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "L06-kosong", caption: "Paketnya jadi. Inilah halaman menulis soal", lama: 4 },
    { kamera: pusat(K.lJenis, 1.4), sorot: K.lJenis, caption: "Di kiri: pilih jenis soal, lalu tulis soalnya di bawahnya", lama: 5 },
    { kamera: pusat(K.lNomor, 1.5), sorot: K.lNomor, caption: "Di kanan: papan nomor soal. Hijau berarti sudah tersimpan", lama: 5 },
    { kamera: pusat(K.lPratinjau, 1.3), sorot: K.lPratinjau, caption: "Di bawahnya: pratinjau tampilan soal di HP siswa", lama: 4.6 },
    {
      kamera: pusat(gabung(K.lTombolBank, K.lTombolUnggah), 1.5),
      sorot: gabung(K.lTombolBank, K.lTombolUnggah),
      caption: "Di atas ada Ambil dari bank dan Unggah Excel. Keduanya dibahas nanti",
      lama: 5.4,
    },
    {
      kamera: { x: 683, y: 600, z: 1.3 },
      sorot: K.lBilah,
      redup: false,
      caption: "Tombol Kirim ada di bawah. Alasan kalau belum bisa dikirim tertulis di sampingnya",
      lama: 5.6,
    },
  ],
};

const PILIHAN = "Isi pilihan jawaban A sampai E";

const pilihanGanda: Rancangan = {
  nomor: 1,
  judul: "Menulis pilihan ganda",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "L06-kosong", caption: "Pilihan ganda sudah terpilih", lama: 3.4 },
    {
      kamera: pusat(K.lSoal, 1.35),
      kursor: K.lSoal,
      klik: true,
      ketik: { kotak: K.lSoal, teks: "Hasil dari 12 × 5 adalah ...", banyakBaris: true },
      layar: "L06-soal",
      caption: "Ketik pertanyaannya",
    },
    {
      kamera: { x: 639, y: 600, z: 1.35 },
      kursor: K.lPilihan0,
      klik: true,
      ketik: { kotak: K.lPilihan0, teks: "50" },
      caption: PILIHAN,
      lama: 2.6,
    },
    { kursor: K.lPilihan1, klik: true, ketik: { kotak: K.lPilihan1, teks: "60" }, caption: PILIHAN, lama: 2.4 },
    { kursor: K.lPilihan2, klik: true, ketik: { kotak: K.lPilihan2, teks: "70" }, caption: PILIHAN, lama: 2.4 },
    { kursor: K.lPilihan3, klik: true, ketik: { kotak: K.lPilihan3, teks: "65" }, caption: PILIHAN, lama: 2.4 },
    {
      kursor: K.lPilihan4,
      klik: true,
      ketik: { kotak: K.lPilihan4, teks: "56" },
      layar: "L06-pilihan",
      caption: PILIHAN,
      lama: 2.4,
    },
    { caption: "Pilihan yang tidak dipakai boleh dibiarkan kosong, minimal dua", lama: 4.6 },
    {
      kursor: K.lKunciB,
      klik: true,
      layar: "L06-kunci",
      sorot: K.lKunciB,
      redup: false,
      label: "Jawaban benar",
      caption: "Klik bulatan di depan jawaban yang benar",
      lama: 4.6,
    },
    {
      kamera: pusat(K.lPratinjauIsi, 1.2),
      kursor: { x: 1150, y: 640 },
      sorot: K.lPratinjauIsi,
      caption: "Pratinjau menunjukkan tampilannya di HP siswa. Urutan pilihannya diacak untuk tiap siswa",
      lama: 6,
    },
    {
      layar: "L06-bawah",
      kamera: pusat(K.lSimpan, 1.4),
      kursor: K.lSimpan,
      sorot: K.lSimpan,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Soal selanjutnya",
      lama: 4,
    },
    { klik: true, kursor: K.lSimpan, layar: "L07-tersimpan", caption: "Tekan Soal selanjutnya", lama: 2.6 },
    {
      kamera: pusat(K.lNomor1, 1.6),
      sorot: K.lNomor1,
      caption: "Soal tersimpan. Nomor 1 jadi hijau dan formulir siap untuk soal berikutnya",
      lama: 5.4,
    },
    { kamera: PENUH, tuts: "Ctrl + Enter", caption: "Bisa juga tekan Ctrl dan Enter bersamaan untuk menyimpan", lama: 5 },
  ],
};

const gambarRumus: Rancangan = {
  nomor: 1,
  judul: "Gambar dan rumus",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "L07-tersimpan", caption: "Soal nomor 2 memakai gambar", lama: 3.6 },
    {
      kamera: pusat(K.lSoal, 1.35),
      kursor: K.lSoal,
      klik: true,
      ketik: { kotak: K.lSoal, teks: "Perhatikan gambar segitiga siku-siku berikut. Luasnya adalah ...", banyakBaris: true },
      caption: "Ketik pertanyaannya seperti biasa",
    },
    {
      layar: "L08-gambar-tombol",
      kamera: pusat(K.lTambahGambar, 1.4),
      kursor: K.lTambahGambar,
      sorot: K.lTambahGambar,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Tambah gambar, lalu pilih gambarnya",
      lama: 4.6,
    },
    { klik: true, kursor: K.lTambahGambar, layar: "L08-gambar", caption: "Tekan Tambah gambar, lalu pilih gambarnya", lama: 2.6 },
    {
      kamera: pusat(K.lGambarSoal, 1.4),
      sorot: K.lGambarSoal,
      caption: "Gambarnya muncul. Gambar besar dikecilkan sendiri supaya ringan di HP siswa",
      lama: 5.6,
    },
    { kamera: pusat(K.lPratinjauGambar, 1.3), sorot: K.lPratinjauGambar, caption: "Di HP siswa, gambarnya tampil di bawah pertanyaan", lama: 4.6 },
    { kamera: PENUH, tuts: "Ctrl + V", caption: "Gambar yang sudah disalin juga bisa langsung ditempel", lama: 5 },
    { caption: "Isi pilihan dan kuncinya, lalu tekan Soal selanjutnya", lama: 4.4 },
    {
      layar: "L09-rumus",
      kamera: pusat(K.lPapanRumus, 1.4),
      sorot: K.lPapanRumus,
      caption: "Untuk rumus, tekan tombol Rumus. Papan simbol terbuka",
      lama: 5,
    },
    {
      kursor: K.lPangkat,
      klik: true,
      sorot: K.lPangkat,
      redup: false,
      label: "Pangkat",
      caption: "Tekan x², ketik pangkatnya, lalu tekan x² lagi untuk kembali",
      lama: 5.6,
    },
    { layar: "L09-rumus-isi", kamera: { x: 760, y: 340, z: 1.35 }, caption: "Hasilnya: Nilai dari 2³ + 1", lama: 4.4 },
    { kamera: PENUH, caption: "Rumus yang disalin dari Word juga tetap rapi saat ditempel", lama: 5 },
  ],
};

const pgkEsai: Rancangan = {
  nomor: 1,
  judul: "PG kompleks dan esai",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "L09-rumus-isi", caption: "Soal nomor 4 jawabannya lebih dari satu", lama: 3.8 },
    {
      kamera: pusat(K.lJenis, 1.4),
      kursor: K.lPgk,
      klik: true,
      layar: "L10-pgk",
      sorot: K.lPgk,
      redup: false,
      label: "Klik di sini",
      caption: "Pilih PG kompleks",
    },
    { kamera: PENUH, layar: "L10-pgk-kunci", caption: "Tulis soal dan pilihannya seperti biasa", lama: 4.2 },
    {
      kamera: pusat(K.lKunciPgk, 1.3),
      sorot: K.lKunciPgk,
      caption: "Lalu centang semua jawaban yang benar, di sini A, C, dan E",
      lama: 5.6,
    },
    { caption: "Nilainya dihitung sebanding dengan jawaban yang tepat", lama: 4.6 },
    { kamera: PENUH, layar: "L10-pgk-atas", caption: "Tekan Soal selanjutnya untuk menyimpan", lama: 3.6 },
    {
      kamera: pusat(K.lJenis, 1.4),
      kursor: K.lEsai,
      klik: true,
      sorot: K.lEsai,
      redup: false,
      label: "Klik di sini",
      caption: "Untuk soal uraian, pilih Esai",
    },
    {
      kamera: pusat(K.lSoal, 1.35),
      kursor: K.lSoal,
      klik: true,
      ketik: { kotak: K.lSoal, teks: "Jelaskan langkah menghitung luas persegi panjang yang panjangnya 8 cm dan lebarnya 5 cm.", banyakBaris: true },
      layar: "L10-esai",
      caption: "Ketik pertanyaannya. Esai tidak punya pilihan maupun kunci",
    },
    {
      layar: "L10-esai-tersimpan",
      layarSetelah: 0.6,
      kamera: pusat(K.lNomor5, 1.6),
      sorot: K.lNomor5,
      caption: "Tekan Soal selanjutnya. Kelima soal sudah tersimpan",
      lama: 5,
    },
    { kamera: PENUH, caption: "Jawaban esai diberi skor 0 sampai 10 oleh guru sesudah ujian", lama: 5 },
  ],
};

const ubahSoal: Rancangan = {
  nomor: 1,
  judul: "Mengubah soal",
  kursorAwal: { x: 900, y: 500 },
  langkah: [
    { layar: "L10-esai-tersimpan", caption: "Soal yang sudah tersimpan masih bisa diubah", lama: 4 },
    {
      kamera: pusat(K.lNomor2, 1.6),
      kursor: K.lNomor2,
      klik: true,
      layar: "L11-ubah",
      sorot: K.lNomor2,
      redup: false,
      label: "Klik di sini",
      caption: "Klik nomornya di papan nomor, misalnya nomor 2",
    },
    { kamera: pusat(K.lLabelUbah, 1.5), sorot: K.lLabelUbah, caption: "Soal nomor 2 terbuka di formulir untuk diubah", lama: 4.8 },
    {
      layar: "L11-ubah-bawah",
      kamera: pusat(gabung(K.lBatal, K.lSimpanUbah), 1.4),
      sorot: gabung(K.lBatal, K.lSimpanUbah),
      redup: false,
      caption: "Sesudah diubah, tekan Simpan perubahan. Tidak jadi? Tekan Batal",
      lama: 5.6,
    },
    { kursor: K.lBatal, klik: true, layar: "L11-daftar", caption: "Kali ini tekan Batal", lama: 3 },
    { kamera: pusat(K.lDaftar, 1.25), sorot: K.lDaftar, caption: "Di bawah formulir ada daftar soal beserta kuncinya", lama: 5 },
    { sorot: K.lDaftar2, caption: "Klik barisnya untuk membuka soal itu. Panahnya untuk menggeser urutan", lama: 5.6 },
  ],
};

const template: Rancangan = {
  nomor: 1,
  judul: "Template Excel",
  kursorAwal: { x: 683, y: 500 },
  langkah: [
    { layar: "L10-esai-tersimpan", caption: "Soal juga bisa disiapkan di Excel, bahkan tanpa internet", lama: 4.6 },
    {
      kamera: pusat(K.lTombolUnggah, 1.5),
      kursor: K.lTombolUnggah,
      klik: true,
      layar: "L12-unggah",
      sorot: K.lTombolUnggah,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Unggah Excel",
    },
    { kamera: pusat(K.lTemplate, 1.35), sorot: K.lTemplate, caption: "Langkah 1: unduh template sesuai jenis soalnya", lama: 4.6 },
    { sorot: K.lTemplatePg, redup: false, caption: "Pilihan ganda", lama: 2.6 },
    { sorot: K.lTemplatePgk, redup: false, caption: "PG kompleks", lama: 2.6 },
    { sorot: K.lTemplateEsai, redup: false, caption: "Esai", lama: 2.6 },
    { kamera: PENUH, caption: "Buka berkasnya di Excel. Begini cara mengisinya", lama: 4 },
  ],
};

const unggah: Rancangan = {
  nomor: 1,
  judul: "Unggah dan periksa",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "L12-unggah", caption: "Sesudah template terisi, kembali ke halaman Unggah Excel", lama: 4.2 },
    {
      kamera: pusat(K.lKotakBerkas, 1.35),
      kursor: K.lKotakBerkas,
      sorot: K.lKotakBerkas,
      caption: "Langkah 2: klik kotak ini, atau seret berkasnya ke sini",
      lama: 5,
    },
    { klik: true, kursor: K.lKotakBerkas, layar: "L14-tiga-berkas", caption: "Pilih berkasnya", lama: 2.6 },
    {
      kamera: pusat(K.lDaftarBerkas, 1.4),
      sorot: K.lDaftarBerkas,
      caption: "Sampai 3 berkas sekaligus, misalnya PG, PG kompleks, dan esai",
      lama: 5.4,
    },
    {
      kursor: K.lBaca,
      klik: true,
      layar: "L14-periksa",
      sorot: K.lBaca,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Baca berkas",
    },
    { kamera: pusat(K.lTerbaca, 1.5), sorot: K.lTerbaca, caption: "Kalau semuanya benar, tertulis Semua soal terbaca", lama: 4.6 },
    { kamera: pusat(K.lSoalImpor1, 1.3), sorot: K.lSoalImpor1, caption: "Periksa tiap soal. Kuncinya ditandai hijau", lama: 4.8 },
    {
      layar: "L14-periksa-pgk",
      kamera: pusat(K.lSoalPgk, 1.3),
      sorot: gabung(K.lJudulPgk, K.lSoalPgk),
      caption: "Soal dikelompokkan per berkas, lengkap dengan jenisnya",
      lama: 5,
    },
    {
      kamera: PENUH,
      kursor: K.lSimpanImpor,
      klik: true,
      layar: "L14-tersimpan",
      sorot: K.lSimpanImpor,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Simpan 10 soal di bawah",
    },
    { kamera: pusat(K.lNomorSetelahImpor, 1.5), sorot: K.lNomorSetelahImpor, caption: "Soal dari Excel langsung masuk ke paket", lama: 4.8 },
  ],
};

const perbaiki: Rancangan = {
  nomor: 1,
  judul: "Kalau ada yang salah",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "L14-salah", caption: "Kadang ada isian Excel yang keliru", lama: 3.8 },
    { kamera: pusat(K.lKotakSalah, 1.4), sorot: K.lKotakSalah, caption: "Daftar yang perlu diperbaiki muncul di kotak kuning", lama: 5 },
    { kamera: PENUH, sorot: K.lSimpanImpor, redup: false, caption: "Simpan belum bisa ditekan sebelum semuanya beres", lama: 4.6 },
    {
      layar: "L14-perbaiki",
      kamera: pusat(K.lSoalSalah, 1.2),
      sorot: K.lPesanSalah,
      caption: "Soal yang salah langsung terbuka. Kuncinya E, padahal pilihan E kosong",
      lama: 6,
    },
    {
      kursor: K.lKunciImporB,
      sorot: K.lKunciImporB,
      redup: false,
      label: "Kunci benar",
      caption: "Perbaiki di sini, misalnya pilih B sebagai kunci, lalu tekan Selesai",
      lama: 5.4,
    },
    { sorot: K.lBuang, redup: false, caption: "Soal yang tidak jadi dipakai bisa dibuang", lama: 4.4 },
    { kamera: PENUH, kursor: K.lKunciImporB, klik: true, layar: "L14-diperbaiki", caption: "Semua soal terbaca. Sekarang bisa disimpan", lama: 4.6 },
  ],
};

const bank: Rancangan = {
  nomor: 1,
  judul: "Mengambil dari bank soal",
  kursorAwal: { x: 700, y: 500 },
  langkah: [
    { layar: "23-awal", caption: "Soal dari ujian sebelumnya tersimpan di bank soal Anda", lama: 4.8 },
    {
      kamera: pusat(K.tombolBank, 1.4),
      kursor: K.tombolBank,
      klik: true,
      layar: "23-bank",
      sorot: K.tombolBank,
      redup: false,
      label: "Klik di sini",
      caption: "Di halaman paket, tekan Ambil dari bank",
    },
    { kamera: { x: 827, y: 330, z: 1.25 }, sorot: K.bankPaket, caption: "Soal Anda dikelompokkan menurut paket asalnya", lama: 4.6 },
    { kursor: K.bankSoal2, klik: true, layar: "23-bank-detail", caption: "Klik teks soal untuk melihat isinya" },
    { kamera: pusat(K.bankDetail, 1.25), sorot: K.bankKunci, redup: false, caption: "Pilihan dan kunci jawabannya terlihat", lama: 4.4 },
    { kursor: K.bankTutup, klik: true, layar: "23-bank", caption: "Tekan Tutup", lama: 3 },
    {
      kamera: { x: 827, y: 420, z: 1.25 },
      kursor: K.bankCentang1,
      klik: true,
      layar: "23-bank-pilih",
      caption: "Centang soal yang mau diambil",
    },
    { kamera: { x: 827, y: 580, z: 1.25 }, sorot: K.bankBilah, caption: "Jumlah soal paket sesudah diambil terlihat di bawah", lama: 4.4 },
    {
      kursor: K.bankAmbil,
      klik: true,
      layar: "24-bank-tersimpan",
      sorot: K.bankAmbil,
      redup: false,
      caption: "Tekan Ambil soal",
    },
    { kamera: PENUH, caption: "Soalnya disalin ke paket ini. Soal aslinya tidak berubah", lama: 4.6 },
  ],
};

const kirim: Rancangan = {
  nomor: 1,
  judul: "Mengirim ke operator",
  kursorAwal: { x: 900, y: 500 },
  langkah: [
    { layar: "L16-belum", caption: "Terakhir, kirim paketnya ke operator", lama: 3.8 },
    { kamera: pusat(K.lNomorBelum, 1.5), sorot: K.lNomorBelum, caption: "Papan nomor menunjukkan berapa soal yang sudah ditulis", lama: 4.8 },
    {
      kamera: { x: 683, y: 650, z: 1.4 },
      sorot: gabung(K.lAlasanKirim, K.lKirim),
      redup: false,
      caption: "Selama jumlahnya belum cukup, Kirim belum bisa ditekan dan alasannya tertulis",
      lama: 6,
    },
    { kamera: pusat(K.lNomorPenuh, 1.5), layar: "L16-penuh", sorot: K.lNomorPenuh, caption: "Sesudah lengkap, semua nomornya hijau", lama: 4.4 },
    {
      kamera: { x: 683, y: 650, z: 1.4 },
      kursor: K.lKirim,
      klik: true,
      layar: "L16-kirim-tanya",
      sorot: K.lKirim,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Kirim",
    },
    { kamera: pusat(K.lKirimKartu, 1.5), sorot: K.lKirimKartu, caption: "Selama diperiksa operator, isinya dikunci", lama: 4.8 },
    {
      kursor: K.lKirimYa,
      klik: true,
      layar: "L16-terkirim",
      sorot: K.lKirimYa,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Kirim sekali lagi",
    },
    { kamera: pusat(K.lBarisUas, 1.4), sorot: K.lBarisUas, caption: "Paketnya terkirim. Statusnya jadi Diajukan", lama: 5 },
    {
      kamera: PENUH,
      layar: "L16-dikembalikan",
      caption: "Kalau ada yang perlu diperbaiki, operator mengembalikan paketnya",
      lama: 4.8,
    },
    { kamera: pusat(K.lCatatan, 1.4), sorot: K.lCatatan, caption: "Catatannya muncul di atas halaman paket", lama: 4.8 },
    { kamera: PENUH, caption: "Perbaiki soalnya, lalu tekan Kirim lagi", lama: 4.6 },
  ],
};

// Satu bab satu adegan. Bab Excel memakai tiruan lembar di Excel.tsx.
export type BabLengkap = Rancangan | { judul: string; lembar: JenisLembar };

export const BAB_LENGKAP: BabLengkap[] = [
  akun,
  masuk,
  akunSaya,
  beranda,
  paketBaru,
  halamanPaket,
  pilihanGanda,
  gambarRumus,
  pgkEsai,
  ubahSoal,
  template,
  { judul: "Template pilihan ganda", lembar: "pgLengkap" },
  { judul: "Template PG kompleks", lembar: "pgk" },
  { judul: "Template esai", lembar: "esai" },
  { judul: "Soal dengan cerita", lembar: "cerita" },
  unggah,
  perbaiki,
  bank,
  kirim,
];
