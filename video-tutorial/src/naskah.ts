import type { IsiAlur } from "./Alur";
import { K, Kotak, P, tengah as c } from "./kotak";
import type { JenisLembar } from "./Excel";
import { Naskah, PENUH, Rancangan, susun } from "./langkah";
import { BAB_LENGKAP, LAMBAT } from "./naskahSoalLengkap";

// Tulisan caption mengikuti tulisan tombol di layar persis, supaya guru bisa
// mencocokkan dengan aplikasinya sendiri. Detik tiap kejadian dihitung
// `susun` di langkah.ts. Daftar videonya ada di paling bawah.

const masuk: Rancangan = {
  nomor: 1,
  judul: "Masuk",
  kursorAwal: { x: 980, y: 640 },
  langkah: [
    { layar: "01-masuk", caption: "Buka aplikasinya di browser laptop atau HP", lama: 3.6 },
    {
      kamera: { x: 683, y: 400, z: 1.35 },
      kursor: K.masukUsername,
      klik: true,
      ketik: { kotak: K.masukUsername, teks: "budi" },
      caption: "Ketik username yang diberikan operator",
    },
    {
      kursor: K.masukSandi,
      klik: true,
      ketik: { kotak: K.masukSandi, teks: "pantaibaru58", sandi: true },
      layar: "01-masuk-isi",
      caption: "Lalu ketik kata sandinya",
    },
    {
      kursor: K.masukTombol,
      klik: true,
      sorot: K.masukTombol,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Masuk",
    },
  ],
};

// Gabungan dua kotak, untuk sorotan yang meliputi dua tombol bersebelahan.
const gabung = (a: Kotak, b: Kotak): Kotak => ({
  x: Math.min(a.x, b.x),
  y: Math.min(a.y, b.y),
  w: Math.max(a.x + a.w, b.x + b.w) - Math.min(a.x, b.x),
  h: Math.max(a.y + a.h, b.y + b.h) - Math.min(a.y, b.y),
});
// Kamera laptop yang memusat di satu kotak.
const pusat = (k: Kotak, z = 1.35) => ({ ...c(k), z });
// Kamera HP: hanya letak tegaknya yang berubah.
const hp = (y: number) => ({ x: 180, y, z: 1 });

const beranda: Rancangan = {
  nomor: 2,
  judul: "Beranda",
  kursorAwal: { x: 683, y: 520 },
  langkah: [
    { layar: "02-beranda", caption: "Sesudah masuk, Anda tiba di Beranda", lama: 3.6 },
    {
      kamera: pusat(K.berandaKartu),
      kursor: { x: 700, y: 170 },
      sorot: K.berandaKartu,
      caption: "Tugas pertama Anda muncul di sini: buat paket soal sebelum batasnya",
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
      kamera: pusat(K.berandaKartu),
      kursor: K.berandaBuatPaket,
      klik: true,
      sorot: K.berandaBuatPaket,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Buat paket",
    },
  ],
};

const buatPaket: Rancangan = {
  nomor: 1,
  judul: "Buat paket",
  kursorAwal: { x: 700, y: 420 },
  langkah: [
    { layar: "04-baru", caption: "Halaman Paket baru terbuka", lama: 3.2 },
    {
      kamera: { x: 827, y: 330, z: 1.35 },
      kursor: K.baruJenjang,
      klik: true,
      layar: "04-baru-jenjang",
      caption: "Pilih jenjangnya dulu, misalnya Kelas XII",
    },
    {
      kursor: { x: 960, y: 470 },
      sorot: K.baruKelas,
      caption: "Semua kelasnya langsung tercentang. Lepas centang kelas yang tidak ikut ujian",
      lama: 5.4,
    },
    {
      kursor: K.baruMapel,
      klik: true,
      layar: "04-baru-mapel",
      caption: "Pilih mata pelajarannya",
    },
    {
      layar: "04-baru-bawah",
      kamera: { x: 827, y: 470, z: 1.35 },
      kursor: { x: 900, y: 430 },
      sorot: K.baruUas,
      caption: "Pilih jenis ujiannya, misalnya UAS",
      lama: 4,
    },
    { sorot: K.baruKetentuan, caption: "Jumlah soal dan durasi sudah ditetapkan operator", lama: 4.8 },
    { sorot: K.baruNama, caption: "Nama paket terisi sendiri", lama: 3.6 },
    {
      kamera: pusat(K.baruSimpan, 1.3),
      kursor: K.baruSimpan,
      klik: true,
      layar: "06-tulis-kosong",
      sorot: K.baruSimpan,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Buat paket di bawah",
    },
    { kamera: PENUH, caption: "Paketnya jadi. Halaman tulis soal langsung terbuka", lama: 4.2 },
  ],
};

const SOAL_PG = "Isi pilihan jawaban A sampai E";

const tulisSoal: Rancangan = {
  nomor: 1,
  judul: "Tulis soal",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "06-tulis-kosong", caption: "Halaman ini tempat menulis soal", lama: 3.4 },
    {
      kamera: { x: 639, y: 360, z: 1.35 },
      kursor: K.tulisPg,
      klik: true,
      sorot: K.tulisJenis,
      caption: "Pilih jenis soal: Pilihan ganda, PG kompleks, atau Esai",
      lama: 4.8,
    },
    {
      kamera: { x: 639, y: 460, z: 1.35 },
      kursor: K.tulisSoal,
      klik: true,
      ketik: { kotak: K.tulisSoal, teks: "Hasil dari 12 × 5 adalah ...", banyakBaris: true },
      layar: "06-tulis-soal",
      caption: "Ketik pertanyaannya",
    },
    {
      kamera: { x: 639, y: 660, z: 1.35 },
      kursor: K.pilihan(0),
      klik: true,
      ketik: { kotak: K.pilihan(0), teks: "50" },
      caption: SOAL_PG,
      lama: 2.6,
    },
    { kursor: K.pilihan(1), klik: true, ketik: { kotak: K.pilihan(1), teks: "60" }, caption: SOAL_PG, lama: 2.6 },
    { kursor: K.pilihan(2), klik: true, ketik: { kotak: K.pilihan(2), teks: "70" }, caption: SOAL_PG, lama: 2.6 },
    {
      kursor: K.pilihan(3),
      klik: true,
      ketik: { kotak: K.pilihan(3), teks: "17" },
      layar: "06-tulis-pilihan",
      caption: SOAL_PG,
      lama: 2.6,
    },
    {
      kamera: { x: 700, y: 640, z: 1.25 },
      kursor: K.radioB,
      klik: true,
      layar: "06-tulis-kunci",
      caption: "Klik huruf jawaban yang benar",
    },
    { sorot: K.barisB, label: "Jawaban benar", caption: "Klik huruf jawaban yang benar", lama: 3 },
    {
      kamera: pusat(K.pratinjau),
      kursor: { x: 1150, y: 600 },
      sorot: K.pratinjau,
      caption: "Pratinjau menunjukkan tampilannya di HP siswa",
      lama: 4.6,
    },
    {
      layar: "06-tulis-bawah",
      kamera: { x: 700, y: 470, z: 1.35 },
      caption: "Di bawah formulir ada tombol Soal selanjutnya",
      lama: 3.4,
    },
    {
      kursor: K.simpanBawah,
      klik: true,
      layar: "07-tersimpan",
      sorot: K.simpanBawah,
      redup: false,
      label: "Simpan",
      caption: "Tekan Soal selanjutnya untuk menyimpan",
    },
    {
      kamera: pusat(K.nomorSoal, 1.4),
      kursor: c(K.nomor1),
      sorot: K.nomorSoal,
      caption: "Nomor yang sudah tersimpan berubah hijau",
      lama: 4.6,
    },
    { kamera: PENUH, caption: "Formulirnya kosong lagi, siap untuk soal berikutnya", lama: 4 },
  ],
};

const esaiDanUbah: Rancangan = {
  nomor: 2,
  judul: "Rumus, esai, dan ubah soal",
  kursorAwal: c(K.nomor1),
  langkah: [
    { layar: "07-tersimpan", caption: "Untuk pangkat dan simbol, ada papan Rumus", lama: 3.4 },
    {
      kamera: pusat(K.tulisRumus, 1.4),
      kursor: K.tulisRumus,
      klik: true,
      layar: "08-rumus",
      sorot: K.tulisRumus,
      redup: false,
      label: "Rumus",
      caption: "Tekan Rumus",
    },
    {
      kamera: { x: 639, y: 470, z: 1.35 },
      kursor: K.tombolPangkat,
      sorot: K.papanRumus,
      caption: "Klik simbolnya, langsung masuk ke soal",
      lama: 4.6,
    },
    {
      kursor: K.tutupRumus,
      klik: true,
      layar: "07-tersimpan",
      caption: "Tekan Tutup rumus kalau sudah selesai",
      lama: 3.6,
    },
    {
      kamera: { x: 639, y: 360, z: 1.35 },
      kursor: K.tulisEsai,
      klik: true,
      layar: "08-esai-kosong",
      caption: "Untuk soal esai, pilih Esai",
    },
    {
      kamera: { x: 639, y: 470, z: 1.35 },
      kursor: K.tulisSoal,
      klik: true,
      ketik: {
        kotak: K.tulisSoal,
        teks: "Jelaskan langkah menghitung luas persegi panjang yang panjangnya 8 cm dan lebarnya 5 cm.",
        banyakBaris: true,
      },
      layar: "08-esai-isi",
      caption: "Esai cukup pertanyaannya. Skornya diberi guru sesudah ujian",
    },
    {
      kursor: K.esaiSimpan,
      klik: true,
      layar: "08-esai-tersimpan",
      sorot: K.esaiSimpan,
      redup: false,
      caption: "Simpan dengan Soal selanjutnya",
    },
    {
      kamera: pusat(K.nomorSoal, 1.4),
      kursor: K.nomor1,
      klik: true,
      layar: "09-ubah",
      sorot: K.nomor1,
      redup: false,
      label: "Soal 1",
      caption: "Mau mengubah soal? Klik nomornya",
    },
    {
      layar: "09-ubah-bawah",
      kamera: { x: 700, y: 445, z: 1.35 },
      kursor: c(K.ubahSimpan),
      sorot: gabung(K.ubahBatal, K.ubahSimpan),
      caption: "Ubah isinya, lalu tekan Simpan perubahan",
      lama: 4.8,
    },
    {
      kursor: K.ubahBatal,
      klik: true,
      layar: "10-daftar",
      caption: "Atau tekan Batal kalau tidak jadi",
      lama: 3.4,
    },
    {
      kamera: pusat(K.daftarSoal, 1.3),
      sorot: K.daftarSoal,
      caption: "Semua soal juga terlihat di Daftar soal",
      lama: 4.4,
    },
  ],
};

const unduhTemplate: Rancangan = {
  nomor: 1,
  judul: "Unduh template",
  kursorAwal: { x: 700, y: 520 },
  langkah: [
    { layar: "08-esai-tersimpan", caption: "Soal juga bisa disiapkan di Excel, tanpa internet", lama: 4 },
    {
      kamera: pusat(K.tombolUnggah, 1.4),
      kursor: K.tombolUnggah,
      klik: true,
      layar: "20-unggah",
      sorot: K.tombolUnggah,
      redup: false,
      label: "Klik di sini",
      caption: "Di halaman paket, tekan Unggah Excel",
    },
    {
      kamera: { x: 827, y: 300, z: 1.3 },
      sorot: K.unggahTemplate,
      caption: "Unduh templatenya dulu. Ada tiga: Pilihan ganda, PG kompleks, dan Esai",
      lama: 5.4,
    },
    {
      kursor: K.unggahPg,
      klik: true,
      sorot: K.unggahPg,
      redup: false,
      caption: "Tekan jenis soal yang mau ditulis. Berkasnya langsung terunduh",
      lama: 4.6,
    },
  ],
};

const unggahBerkas: Rancangan = {
  nomor: 3,
  judul: "Unggah dan periksa",
  kursorAwal: { x: 1000, y: 620 },
  langkah: [
    { layar: "20-unggah", caption: "Sesudah diisi, kembali ke halaman Unggah Excel", lama: 3.6 },
    {
      kamera: { x: 827, y: 420, z: 1.3 },
      kursor: K.unggahKotak,
      klik: true,
      layar: "20-unggah-berkas",
      sorot: K.unggahKotak,
      redup: false,
      caption: "Ketuk kotak Pilih berkas Excel, lalu pilih berkas yang sudah diisi",
      lama: 5,
    },
    {
      sorot: K.unggahBerkas,
      caption: "Nama berkasnya muncul di bawah. Sekali unggah boleh sampai tiga berkas",
      lama: 5,
    },
    {
      kursor: K.unggahBaca,
      klik: true,
      layar: "21-periksa",
      sorot: K.unggahBaca,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Baca berkas",
    },
    {
      kamera: { x: 827, y: 377, z: 1.25 },
      kursor: { x: 1000, y: 420 },
      sorot: K.periksaSoal1,
      caption: "Periksa soalnya satu per satu. Kuncinya ditandai hijau",
      lama: 5,
    },
    {
      layar: "21-periksa-gambar",
      kamera: pusat(K.periksaGambar, 1.3),
      sorot: K.periksaGambar,
      caption: "Gambar yang ditempel di Excel ikut terbaca",
      lama: 4.4,
    },
    {
      kamera: { x: 1000, y: 640, z: 1.3 },
      kursor: K.periksaSimpan,
      klik: true,
      layar: "22-unggah-tersimpan",
      sorot: K.periksaSimpan,
      redup: false,
      label: "Simpan",
      caption: "Kalau sudah benar, tekan Simpan 5 soal",
    },
    {
      kamera: pusat(K.nomorSoal, 1.4),
      sorot: K.nomorSoal,
      caption: "Lima soal dari Excel masuk ke paket",
      lama: 4.4,
    },
  ],
};

const bankSoal: Rancangan = {
  nomor: 1,
  judul: "Bank soal",
  kursorAwal: { x: 700, y: 500 },
  langkah: [
    { layar: "23-awal", caption: "Mulai ujian berikutnya, soal lama bisa dipakai lagi tanpa diketik ulang", lama: 4.8 },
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
    {
      kamera: { x: 827, y: 330, z: 1.25 },
      sorot: K.bankPaket,
      caption: "Soal Anda dikelompokkan menurut paket asalnya",
      lama: 4.6,
    },
    {
      kursor: K.bankSoal2,
      klik: true,
      layar: "23-bank-detail",
      caption: "Ketuk teks soal untuk melihat isinya",
    },
    {
      kamera: pusat(K.bankDetail, 1.25),
      sorot: K.bankKunci,
      redup: false,
      caption: "Pilihan dan kunci jawabannya terlihat",
      lama: 4.4,
    },
    { kursor: K.bankTutup, klik: true, layar: "23-bank", caption: "Tekan Tutup", lama: 3 },
    {
      kamera: { x: 827, y: 420, z: 1.25 },
      kursor: K.bankCentang1,
      klik: true,
      layar: "23-bank-pilih",
      caption: "Centang soal yang mau diambil",
    },
    {
      kamera: { x: 827, y: 580, z: 1.25 },
      sorot: K.bankBilah,
      caption: "Jumlah soal paket sesudah diambil terlihat di bawah",
      lama: 4.4,
    },
    {
      kursor: K.bankAmbil,
      klik: true,
      layar: "24-bank-tersimpan",
      sorot: K.bankAmbil,
      redup: false,
      caption: "Tekan Ambil 5 soal",
    },
    { kamera: PENUH, caption: "Soalnya disalin ke paket ini. Soal aslinya tidak berubah", lama: 4.4 },
  ],
};

const KIRIM_LAGI = "Periksa jumlahnya, lalu tekan Kirim sekali lagi";

const kirim: Rancangan = {
  nomor: 1,
  judul: "Kirim ke operator",
  kursorAwal: { x: 900, y: 500 },
  langkah: [
    { layar: "11-penuh", caption: "Tulis soal sampai jumlahnya lengkap", lama: 3.4 },
    {
      kamera: pusat(K.nomorSoal, 1.4),
      sorot: K.nomorSoal,
      caption: "Papan nomor menunjukkan 20 dari 20 soal",
      lama: 4.4,
    },
    {
      kamera: { x: 683, y: 600, z: 1.3 },
      sorot: K.bilahBawah,
      caption: "Jumlah tiap jenis soal terlihat di bawah",
      lama: 4.2,
    },
    {
      kamera: pusat(K.kirimTombol, 1.4),
      kursor: K.kirimTombol,
      klik: true,
      layar: "11-kirim-tanya",
      sorot: K.kirimTombol,
      redup: false,
      label: "Kirim",
      caption: "Kalau sudah lengkap, tekan Kirim",
    },
    { kamera: pusat(K.kirimKartu, 1.35), kursor: c(K.kirimYa), sorot: K.kirimKartu, redup: false, caption: KIRIM_LAGI, lama: 4 },
    { kursor: K.kirimYa, klik: true, layar: "11-terkirim", caption: KIRIM_LAGI, lama: 2.4 },
    {
      kamera: pusat(K.barisUas, 1.35),
      sorot: K.barisUas,
      caption: "Paket sampai di operator. Statusnya jadi Diajukan",
      lama: 4.4,
    },
    { kamera: PENUH, caption: "Operator memeriksa lalu mengunci paketnya", lama: 3.8 },
    { caption: "Selama diperiksa, isi paket tidak bisa diubah", lama: 3.8 },
    {
      kursor: K.menuPaket,
      sorot: K.menuPaket,
      redup: false,
      label: "Paket ujian",
      caption: "Semua paket Anda ada di menu Paket ujian",
      lama: 4.2,
    },
  ],
};

const mengawas: Rancangan = {
  nomor: 1,
  judul: "Mengawas ujian",
  perangkat: "hp",
  tahap: ["Buka link", "Daftar hadir", "Token", "Pantau siswa", "Bantu siswa", "Tutup sesi"],
  kursorAwal: { x: 300, y: 620 },
  langkah: [
    { layar: "p1-link", tahap: 0, kamera: hp(330), caption: "Operator mengirim link pengawas. Buka link itu di HP Anda", lama: 4.8 },
    {
      kursor: P.linkNama,
      klik: true,
      ketik: { kotak: P.linkNama, teks: "Rina Wulandari" },
      layar: "p1-link-isi",
      caption: "Ketik nama Anda",
    },
    { kursor: P.linkMasuk, klik: true, layar: "p2-hadir", caption: "Tekan Masuk sebagai pengawas" },
    {
      tahap: 1,
      kamera: hp(300),
      sorot: P.hadirKartu,
      caption: "Semua siswa di ruang ini sudah tercentang hadir",
      lama: 4.4,
    },
    {
      kamera: hp(440),
      sorot: P.centangSemua,
      redup: false,
      caption: "Tombol ini menghapus atau mengembalikan semua centang sekaligus",
      lama: 4.6,
    },
    {
      layar: "p2-hadir-bawah",
      kamera: hp(470),
      sorot: P.hadirJoko,
      caption: "Ada kursi kosong? Hapus centang siswa yang tidak datang",
      lama: 4.2,
    },
    {
      kursor: P.hadirCentangJoko,
      klik: true,
      layar: "p2-hadir-centang",
      caption: "Ada kursi kosong? Hapus centang siswa yang tidak datang",
      lama: 3.2,
    },
    {
      kamera: hp(640),
      kursor: P.bukaSesi,
      klik: true,
      layar: "p3-token",
      caption: "Tekan Buka sesi. Tokennya terbit sesudah ini",
      lama: 4.4,
    },
    {
      tahap: 2,
      kamera: hp(220),
      sorot: P.token,
      caption: "Tulis token ini di papan tulis. Siswa mengetiknya untuk mulai",
      lama: 5.2,
    },
    { sorot: P.perbesar, redup: false, kursor: P.perbesar, caption: "Perbesar menampilkan token selayar penuh", lama: 4 },
    {
      tahap: 3,
      layar: "p3-keadaan",
      kamera: hp(180),
      sorot: P.keadaan,
      caption: "Keadaan siswa terangkum di sini: Terputus, Belum masuk, Mengerjakan, Selesai",
      lama: 5.4,
    },
    {
      layar: "p4-daftar",
      kamera: hp(180),
      sorot: P.kartuEka,
      caption: "Kartu merah berarti HP siswa terputus. Yang perlu ditolong selalu naik ke atas",
      lama: 5.4,
    },
    {
      tahap: 4,
      kursor: P.izinkanMasuk,
      sorot: P.izinkanMasuk,
      redup: false,
      caption: "Kalau siswa pindah HP, tekan Izinkan masuk ulang",
      lama: 4.4,
    },
    {
      kamera: hp(460),
      sorot: P.kartuJoko,
      caption: "Siswa yang datang terlambat: pilih waktunya untuk menandai hadir",
      lama: 5,
    },
    {
      layar: "p5-mengerjakan",
      kamera: hp(170),
      sorot: P.kartuAdi,
      caption: "Kartu hijau berarti siswa sedang mengerjakan",
      lama: 4,
    },
    {
      layar: "p4-terkunci",
      kamera: hp(180),
      sorot: P.pitaKeluar,
      caption: "Kalau siswa keluar dari halaman ujian, HP Anda langsung berbunyi dan muncul pita merah",
      lama: 5.6,
    },
    {
      layar: "p4-dewi",
      kamera: hp(270),
      sorot: P.kartuDewi,
      caption: "Soal siswa itu terkunci. Kartunya bergaris merah",
      lama: 4.6,
    },
    {
      kursor: P.izinkanLanjut,
      klik: true,
      layar: "p4-izinkan",
      kamera: hp(370),
      caption: "Datangi siswanya, lalu tekan Izinkan lanjut",
      lama: 4.4,
    },
    {
      kursor: P.izinkanYa,
      sorot: P.izinkanKartu,
      redup: false,
      caption: "Tekan Izinkan lanjut sekali lagi. HP siswa terbuka sendiri",
      lama: 4.8,
    },
    {
      layar: "p5-mengerjakan",
      kamera: hp(170),
      kursor: P.bantuAdi,
      caption: "Tombol Bantu membuka pilihan lain untuk satu siswa",
      lama: 3.4,
    },
    {
      kursor: P.bantuAdi,
      klik: true,
      layar: "p5-bantu",
      kamera: hp(590),
      caption: "Tombol Bantu membuka pilihan lain untuk satu siswa",
      lama: 3.2,
    },
    {
      sorot: P.kumpulkan,
      caption: "Kumpulkan sekarang mengakhiri ujian siswa itu. Cocokkan dulu jumlah jawabannya",
      lama: 5.8,
    },
    {
      tahap: 5,
      layar: "p6-akhiri",
      sorot: P.cetakHadir,
      kamera: hp(620),
      caption: "Di paling bawah ada Cetak daftar hadir",
      lama: 4,
    },
    {
      kursor: P.tutupSesi,
      klik: true,
      layar: "p6-tutup-tanya",
      kamera: hp(370),
      caption: "Sesudah semua siswa selesai, tekan Tutup sesi",
      lama: 4.2,
    },
    {
      kursor: P.tutupYa,
      sorot: P.tutupKartu,
      redup: false,
      caption: "Sesudah ditutup, siswa tidak bisa masuk lagi",
      lama: 4.6,
    },
  ],
};

const koreksi: Rancangan = {
  nomor: 1,
  judul: "Koreksi esai",
  kursorAwal: { x: 400, y: 420 },
  langkah: [
    { layar: "12-hasil", caption: "Sesudah ujian selesai, buka menu Hasil", lama: 3.6 },
    {
      kamera: pusat(K.hasilKoreksi, 1.4),
      kursor: K.hasilKoreksi,
      klik: true,
      layar: "13-koreksi",
      sorot: K.hasilKoreksi,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Koreksi esai",
    },
    { kamera: pusat(K.koreksiSoal), sorot: K.koreksiSoal, caption: "Soalnya di atas", lama: 3.6 },
    {
      kamera: { x: 827, y: 380, z: 1.35 },
      sorot: { ...K.koreksiJawaban, h: 140 },
      caption: "Jawaban siswa di bawahnya, tanpa nama supaya adil",
      lama: 4.4,
    },
    {
      kamera: pusat(K.koreksiSkor),
      sorot: K.koreksiSkor,
      caption: "Pilih skor dari 0 sampai 10",
      lama: 3.8,
    },
    {
      kursor: K.skor8,
      klik: true,
      layar: "13-koreksi-2",
      caption: "Klik skornya. Jawaban berikutnya langsung muncul",
      lama: 4.4,
    },
    {
      tuts: "6",
      layar: "13-koreksi-3",
      layarSetelah: 1.6,
      caption: "Lebih cepat lagi: tekan angkanya di papan ketik",
      lama: 4.6,
    },
    {
      kamera: { x: 683, y: 600, z: 1.3 },
      sorot: K.koreksiKemajuan,
      caption: "Berapa yang sudah dinilai terlihat di bawah",
      lama: 4.2,
    },
    { kamera: PENUH, caption: "Nilai dihitung sendiri sesudah semua esai diberi skor", lama: 4.2 },
  ],
};

const BUKA_REKAP = "Sesudah semua esai dinilai, buka Rekap nilai";
const LIHAT = "Lihat jawaban menampilkan jawaban satu siswa";
const CETAK = "Untuk arsip dan tanda tangan, tekan Cetak daftar nilai";
const RILIS = "Kalau nilainya sudah siap dibagikan, tekan Rilis nilai";

const rekap: Rancangan = {
  nomor: 1,
  judul: "Rekap dan rilis nilai",
  kursorAwal: { x: 700, y: 400 },
  langkah: [
    { layar: "12-hasil-selesai", caption: BUKA_REKAP, lama: 2.6 },
    {
      kamera: pusat(K.hasilRekap, 1.4),
      kursor: K.hasilRekap,
      klik: true,
      layar: "14-rekap",
      sorot: K.hasilRekap,
      redup: false,
      label: "Klik di sini",
      caption: BUKA_REKAP,
    },
    {
      kamera: { x: 827, y: 300, z: 1.25 },
      sorot: K.rekapRingkas,
      caption: "Rata rata kelas di atas, nilai tiap siswa di bawahnya",
      lama: 4.8,
    },
    {
      kamera: pusat(K.rekapAnalisis),
      kursor: K.rekapAnalisis,
      klik: true,
      layar: "15-analisis-pg",
      caption: "Buka Analisis soal",
    },
    {
      kamera: { x: 827, y: 380, z: 1.2 },
      sorot: K.analisisKartu,
      caption: "Terlihat pilihan mana yang paling banyak dipilih siswa di tiap soal",
      lama: 5.2,
    },
    { layar: "14-rekap", kamera: { x: 1000, y: 600, z: 1.3 }, caption: LIHAT, lama: 2.4 },
    { kursor: K.rekapLihatEka, klik: true, layar: "16-lembar", caption: LIHAT },
    {
      kamera: { x: 827, y: 330, z: 1.25 },
      sorot: K.lembarSoal,
      caption: "Lengkap dengan jawaban siswa dan kuncinya",
      lama: 4.8,
    },
    { layar: "14-rekap", kamera: pusat(K.rekapCetak, 1.4), caption: CETAK, lama: 2.6 },
    { kursor: K.rekapCetak, klik: true, layar: "17-cetak", caption: CETAK },
    { kamera: { x: 683, y: 360, z: 1.15 }, kursor: { x: 325, y: 94 }, caption: "Daftar nilai siap dicetak", lama: 4.2 },
    { layar: "12-hasil-selesai", kamera: pusat(K.hasilRilis, 1.4), caption: RILIS, lama: 2.6 },
    { kursor: K.hasilRilis, klik: true, layar: "12-rilis-tanya", caption: RILIS },
    {
      kamera: pusat(K.rilisKartu, 1.35),
      kursor: c(K.rilisYa),
      sorot: K.rilisKartu,
      redup: false,
      caption: "Baca keterangannya, lalu tekan Rilis",
      lama: 5,
    },
  ],
};

const tabAturan = { x: K.nilaiTab.x + (K.nilaiTab.w * 2) / 3, y: K.nilaiTab.y, w: K.nilaiTab.w / 3, h: K.nilaiTab.h };

const bukuNilai: Rancangan = {
  nomor: 1,
  judul: "Buku nilai",
  kursorAwal: { x: 700, y: 400 },
  langkah: [
    {
      layar: "b1-nilai",
      sorot: K.menuNilai,
      redup: false,
      kursor: K.menuNilai,
      caption: "Nilai rapor diisi di menu Nilai",
      lama: 4,
    },
    {
      kamera: pusat(K.nilaiAmbil, 1.35),
      kursor: K.nilaiAmbil,
      klik: true,
      layar: "b1-ambil",
      caption: "Tekan Ambil buku nilai",
    },
    {
      kamera: pusat(K.nilaiKartu, 1.3),
      sorot: K.nilaiKartu,
      redup: false,
      caption: "Pilih mata pelajaran dan kelas yang Anda ajar",
      lama: 4.6,
    },
    { kursor: K.nilaiAmbilYa, klik: true, layar: "b1-isi", caption: "Tekan Ambil" },
    {
      kamera: { x: 827, y: 320, z: 1.3 },
      sorot: K.nilaiKolom,
      caption: "Pilih kolomnya, misalnya Harian 1 untuk nilai harian pertama",
      lama: 4.6,
    },
    {
      kamera: { x: 827, y: 450, z: 1.3 },
      kursor: K.nilaiKotak1,
      klik: true,
      ketik: { kotak: K.nilaiKotak1, teks: "85" },
      layar: "b1-isi-terisi",
      caption: "Ketik nilai tiap siswa. Enter pindah ke siswa berikutnya",
      lama: 4.6,
    },
    { caption: "Tersimpan sendiri, tidak ada tombol simpan", lama: 3.6 },
    {
      layar: "b1-uts",
      kamera: { x: 827, y: 330, z: 1.3 },
      sorot: K.nilaiDariUjian,
      caption: "Nilai UTS dan UAS masuk sendiri dari ujian",
      lama: 4.6,
    },
    {
      kamera: pusat(K.nilaiTab, 1.35),
      kursor: tabAturan,
      klik: true,
      layar: "b1-aturan",
      caption: "Buka Aturan",
    },
    {
      kamera: { x: 827, y: 400, z: 1.2 },
      sorot: K.nilaiCapaian,
      caption: "Isi bobot dan tiga kalimat capaian sesuai rentang nilainya",
      lama: 5.4,
    },
    {
      kursor: K.nilaiSimpanAturan,
      klik: true,
      sorot: K.nilaiSimpanAturan,
      redup: false,
      caption: "Tekan Simpan aturan",
    },
    {
      layar: "b1-ringkasan",
      kamera: { x: 827, y: 380, z: 1.2 },
      caption: "Ringkasan menunjukkan nilai akhir dan kalimat capaian tiap siswa",
      lama: 5,
    },
    {
      kamera: { x: 960, y: 620, z: 1.3 },
      kursor: K.nilaiKirim,
      klik: true,
      layar: "b1-kirim-tanya",
      sorot: K.nilaiKirim,
      redup: false,
      caption: "Untuk rapor tengah semester, tekan Kirim tengah semester",
    },
    {
      kamera: pusat(K.nilaiKirimKartu, 1.35),
      kursor: c(K.nilaiKirimYa),
      sorot: K.nilaiKirimKartu,
      redup: false,
      caption: "Nilainya dibekukan untuk rapor. Buku ini tetap bisa diisi",
      lama: 4.8,
    },
    { kursor: K.nilaiKirimYa, klik: true, layar: "b1-terkirim", caption: "Tekan Kirim", lama: 3 },
    {
      kamera: { x: 960, y: 620, z: 1.3 },
      sorot: gabung(K.nilaiTerkirim, K.nilaiKirimAkhir),
      caption: "Sesudah UAS, tekan Kirim akhir semester dengan cara yang sama",
      lama: 5,
    },
  ],
};

export type Bagian = { jenis: "adegan"; naskah: Naskah } | { jenis: "excel"; lembar?: JenisLembar };

export type Video = {
  nomor: number;
  berkas: string;
  judul: string;
  peta: number; // titik yang menyala di peta perjalanan pembuka
  alur: IsiAlur[];
  bagian: Bagian[];
  ringkas: string[];
};

const adegan = (r: Rancangan): Bagian => ({ jenis: "adegan", naskah: susun(r) });

export const VIDEO: Video[] = [
  {
    nomor: 1,
    berkas: "01-masuk-dan-beranda",
    judul: "Masuk dan Beranda",
    peta: 0,
    alur: [
      { ikon: "masuk", teks: "Masuk dengan username" },
      { ikon: "beranda", teks: "Mengenal Beranda" },
      { ikon: "paket", teks: "Menu Paket ujian" },
    ],
    bagian: [adegan(masuk), adegan(beranda)],
    ringkas: [
      "Ketik username dan kata sandi, lalu tekan Masuk",
      "Beranda menampilkan pekerjaan Anda",
      "Menulis soal dimulai dari menu Paket ujian",
    ],
  },
  {
    nomor: 2,
    berkas: "02-membuat-paket-ujian",
    judul: "Membuat paket ujian",
    peta: 0,
    alur: [
      { ikon: "buku", teks: "Pilih mata pelajaran" },
      { ikon: "kelas", teks: "Pilih kelas" },
      { ikon: "paket", teks: "Paket siap ditulis" },
    ],
    bagian: [adegan(buatPaket)],
    ringkas: [
      "Paket ujian, lalu Paket baru",
      "Pilih mata pelajaran, jenis ujian, dan kelas",
      "Tekan Buat paket lalu tulis soal",
    ],
  },
  {
    nomor: 3,
    berkas: "03-menulis-soal",
    judul: "Menulis soal",
    peta: 0,
    alur: [
      { ikon: "pensil", teks: "Pilihan ganda dan esai" },
      { ikon: "rumus", teks: "Pangkat dan simbol" },
      { ikon: "ubah", teks: "Mengubah soal" },
    ],
    bagian: [adegan(tulisSoal), adegan(esaiDanUbah)],
    ringkas: [
      "Pilih jenis soal, ketik soal dan pilihannya",
      "Klik huruf jawaban yang benar",
      "Soal selanjutnya menyimpan soalnya",
      "Klik nomor soal untuk mengubahnya",
    ],
  },
  {
    nomor: 4,
    berkas: "04-unggah-soal-dari-excel",
    judul: "Unggah soal dari Excel",
    peta: 0,
    alur: [
      { ikon: "unduh", teks: "Unduh template" },
      { ikon: "tabel", teks: "Isi di Excel" },
      { ikon: "unggah", teks: "Unggah dan periksa" },
    ],
    bagian: [adegan(unduhTemplate), { jenis: "excel" }, adegan(unggahBerkas)],
    ringkas: [
      "Tekan Unggah Excel, lalu unduh templatenya",
      "Isi kolom ISI. Gambar cukup ditempel",
      "Pilih berkasnya, lalu tekan Baca berkas",
      "Periksa soalnya, lalu tekan Simpan",
    ],
  },
  {
    nomor: 5,
    berkas: "05-ambil-soal-dari-bank",
    judul: "Ambil soal dari bank",
    peta: 0,
    alur: [
      { ikon: "arsip", teks: "Buka bank soal" },
      { ikon: "mata", teks: "Lihat soal dan kuncinya" },
      { ikon: "centang", teks: "Centang lalu ambil" },
    ],
    bagian: [adegan(bankSoal)],
    ringkas: [
      "Di halaman paket, tekan Ambil dari bank",
      "Ketuk teks soal untuk melihat kuncinya",
      "Centang soalnya, lalu tekan Ambil",
    ],
  },
  {
    nomor: 6,
    berkas: "06-kirim-ke-operator",
    judul: "Kirim ke operator",
    peta: 1,
    alur: [
      { ikon: "hitung", teks: "Lengkapi jumlah soal" },
      { ikon: "kirim", teks: "Tekan Kirim" },
      { ikon: "gembok", teks: "Operator mengunci" },
    ],
    bagian: [adegan(kirim)],
    ringkas: [
      "Lengkapi jumlah soalnya dulu",
      "Tekan Kirim, lalu Kirim sekali lagi",
      "Operator memeriksa dan mengunci paketnya",
    ],
  },
  {
    nomor: 7,
    berkas: "07-mengawas-ujian",
    judul: "Mengawas ujian",
    peta: 2,
    alur: [
      { ikon: "hp", teks: "Buka link di HP" },
      { ikon: "hadir", teks: "Daftar hadir dan token" },
      { ikon: "bantu", teks: "Menolong siswa" },
    ],
    bagian: [adegan(mengawas)],
    ringkas: [
      "Buka link dari operator, ketik nama Anda",
      "Hapus centang yang tidak datang, lalu Buka sesi",
      "Tulis tokennya di papan tulis",
      "Siswa Terkunci dibuka dengan Izinkan lanjut",
      "Sesudah semua selesai, tekan Tutup sesi",
    ],
  },
  {
    nomor: 8,
    berkas: "08-koreksi-esai",
    judul: "Koreksi esai",
    peta: 3,
    alur: [
      { ikon: "esai", teks: "Baca jawaban siswa" },
      { ikon: "skor", teks: "Beri skor 0 sampai 10" },
      { ikon: "papanKetik", teks: "Cepat lewat papan ketik" },
    ],
    bagian: [adegan(koreksi)],
    ringkas: [
      "Sesudah ujian selesai, buka Hasil lalu Koreksi esai",
      "Klik skornya, atau tekan angkanya di papan ketik",
      "Nilai dihitung sesudah semua esai diberi skor",
    ],
  },
  {
    nomor: 9,
    berkas: "09-rekap-dan-rilis-nilai",
    judul: "Rekap dan rilis nilai",
    peta: 3,
    alur: [
      { ikon: "rekap", teks: "Rekap dan analisis" },
      { ikon: "cetak", teks: "Cetak daftar nilai" },
      { ikon: "rilis", teks: "Rilis ke siswa" },
    ],
    bagian: [adegan(rekap)],
    ringkas: [
      "Rekap nilai menampilkan nilai tiap siswa",
      "Analisis soal menunjukkan jawaban yang banyak dipilih",
      "Cetak daftar nilai untuk arsip",
      "Tekan Rilis nilai kalau sudah siap dibagikan",
    ],
  },
];

// Tiga video utama berlatar putih: dua untuk guru dan satu untuk pengawas.
// Babnya memakai rancangan yang sama dengan sembilan video di atas, hanya
// disambung. `judul` tiap bab tampil di kartu bab dan bilah caption.
export type Bab = { judul: string; bagian: Bagian };

export type VideoUtama = {
  id: string;
  label: string;
  judul: string;
  peta: number;
  alur: IsiAlur[];
  bab: Bab[];
  ringkas: string[];
  berikut?: { nomor: number; judul: string };
};

const bab = (r: Rancangan): Bab => ({ judul: r.judul, bagian: adegan(r) });

// Video panjang khusus pembuatan soal, tempo diperlambat. Naskahnya di
// naskahSoalLengkap.ts.
const babLengkap: Bab[] = BAB_LENGKAP.map((b) =>
  "lembar" in b
    ? { judul: b.judul, bagian: { jenis: "excel", lembar: b.lembar } }
    : { judul: b.judul, bagian: { jenis: "adegan", naskah: susun(b, LAMBAT) } },
);

export const VIDEO_UTAMA: VideoUtama[] = [
  {
    id: "Guru1Soal",
    label: "Panduan guru · Video 1 dari 2",
    judul: "Menyiapkan soal",
    peta: 0,
    alur: [
      { ikon: "pensil", teks: "Buat paket dan tulis soal" },
      { ikon: "unggah", teks: "Unggah Excel dan bank soal" },
      { ikon: "kirim", teks: "Kirim ke operator" },
    ],
    bab: [
      bab(masuk),
      bab(beranda),
      bab(buatPaket),
      bab(tulisSoal),
      bab(esaiDanUbah),
      bab(unduhTemplate),
      { judul: "Isi template", bagian: { jenis: "excel" } },
      bab(unggahBerkas),
      bab(kirim),
      { judul: "Nanti: ambil dari bank", bagian: adegan(bankSoal) },
    ],
    ringkas: [
      "Tugas pertama muncul di Beranda",
      "Buat paket untuk mapel dan kelasnya",
      "Tulis soal, atau unggah dari Excel",
      "Lengkapi jumlahnya, lalu tekan Kirim",
      "Ujian berikutnya, soal lama bisa diambil dari bank",
    ],
    berikut: { nomor: 2, judul: "Mengolah nilai" },
  },
  {
    id: "Guru2Nilai",
    label: "Panduan guru · Video 2 dari 2",
    judul: "Mengolah nilai",
    peta: 3,
    alur: [
      { ikon: "esai", teks: "Koreksi esai" },
      { ikon: "rekap", teks: "Rekap dan analisis" },
      { ikon: "buku", teks: "Buku nilai dan rapor" },
    ],
    bab: [bab(koreksi), bab(rekap), bab(bukuNilai)],
    ringkas: [
      "Sesudah ujian selesai, buka Hasil lalu Koreksi esai",
      "Klik skornya, atau tekan angkanya di papan ketik",
      "Rekap nilai dan cetak daftar nilai untuk arsip",
      "Tekan Rilis nilai kalau sudah siap dibagikan",
      "Di menu Nilai, isi buku nilai lalu kirim ke wali kelas",
    ],
  },
  {
    id: "GuruSoalLengkap",
    label: "Panduan lengkap guru",
    judul: "Membuat soal ujian",
    peta: 0,
    alur: [
      { ikon: "kunci", teks: "Akun dari operator" },
      { ikon: "pensil", teks: "Menulis soal di aplikasi" },
      { ikon: "unggah", teks: "Template Excel sampai kirim" },
    ],
    bab: babLengkap,
    ringkas: [
      "Masuk dengan username dan kata sandi dari operator",
      "Buat paket untuk mapel dan jenjangnya",
      "Tulis soal: pilihan ganda, PG kompleks, atau esai",
      "Atau isi template Excel lalu unggah, sampai 3 berkas",
      "Periksa dan perbaiki sebelum disimpan",
      "Sesudah lengkap, tekan Kirim ke operator",
    ],
  },
  {
    id: "Pengawas",
    label: "Panduan pengawas",
    judul: VIDEO[6].judul,
    peta: 2,
    alur: VIDEO[6].alur,
    bab: [bab(mengawas)],
    ringkas: VIDEO[6].ringkas,
  },
];
