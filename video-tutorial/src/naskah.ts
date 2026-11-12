import { K, tengah as c } from "./kotak";
import { PENUH, Rancangan, susun } from "./langkah";

// Tulisan caption mengikuti tulisan tombol di layar persis, supaya guru bisa
// mencocokkan dengan aplikasinya sendiri. Detik tiap kejadian dihitung
// `susun` di langkah.ts.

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

const beranda: Rancangan = {
  nomor: 2,
  judul: "Beranda",
  kursorAwal: { x: 683, y: 520 },
  langkah: [
    { layar: "02-beranda", caption: "Sesudah masuk, Anda tiba di Beranda", lama: 3.6 },
    {
      kamera: { x: 660, y: 240, z: 1.35 },
      kursor: { x: 902, y: 155 },
      sorot: K.berandaKartu,
      caption: "Pekerjaan yang perlu dikerjakan muncul di sini, lengkap dengan tombolnya",
      lama: 5,
    },
    {
      kamera: { x: 1182, y: 350, z: 1.35 },
      kursor: { x: 1182, y: 330 },
      sorot: K.berandaKalender,
      caption: "Kalender menandai batas setor soal dan jadwal ujian",
      lama: 4.6,
    },
    {
      kamera: PENUH,
      kursor: K.menuPaket,
      klik: true,
      sorot: K.menuPaket,
      redup: false,
      label: "Paket ujian",
      caption: "Untuk menulis soal, buka menu Paket ujian",
    },
  ],
};

const buatPaket: Rancangan = {
  nomor: 3,
  judul: "Buat paket",
  kursorAwal: { x: 700, y: 420 },
  langkah: [
    { layar: "03-paket", caption: "Semua paket ujian Anda ada di sini", lama: 3.4 },
    {
      kamera: { ...c(K.paketBaru), z: 1.4 },
      kursor: K.paketBaru,
      klik: true,
      layar: "04-baru",
      sorot: K.paketBaru,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Paket baru",
    },
    {
      kamera: { x: 827, y: 260, z: 1.35 },
      kursor: K.baruMapel,
      klik: true,
      layar: "04-baru-mapel",
      caption: "Pilih mata pelajaran",
    },
    {
      kamera: { x: 827, y: 330, z: 1.35 },
      kursor: K.baruUas,
      klik: true,
      caption: "Pilih jenis ujian, misalnya UAS",
    },
    {
      kursor: { x: 1000, y: 390 },
      sorot: K.baruKetentuan,
      caption: "Jumlah soal dan durasi sudah ditetapkan operator",
      lama: 4.8,
    },
    {
      kamera: { x: 760, y: 540, z: 1.35 },
      kursor: K.baruKelas,
      klik: true,
      layar: "04-baru-kelas",
      caption: "Pilih kelas yang akan ujian",
    },
    { sorot: K.baruNama, caption: "Nama paket terisi sendiri", lama: 3.8 },
    {
      kamera: { x: 760, y: 640, z: 1.35 },
      kursor: K.baruSimpan,
      klik: true,
      sorot: K.baruSimpan,
      redup: false,
      label: "Klik di sini",
      caption: "Tekan Buat paket lalu tulis soal",
    },
  ],
};

const SOAL_PG = "Isi pilihan jawaban A sampai E";

const tulisSoal: Rancangan = {
  nomor: 4,
  judul: "Tulis soal",
  kursorAwal: { x: 683, y: 600 },
  langkah: [
    { layar: "06-tulis-kosong", caption: "Halaman ini tempat menulis soal", lama: 3.4 },
    {
      kamera: { x: 560, y: 250, z: 1.35 },
      kursor: K.tulisPg,
      klik: true,
      sorot: K.tulisJenis,
      caption: "Pilih jenis soal: Pilihan ganda, PG kompleks, atau Esai",
      lama: 4.8,
    },
    {
      kamera: { x: 639, y: 380, z: 1.35 },
      kursor: K.tulisSoal,
      klik: true,
      ketik: { kotak: K.tulisSoal, teks: "Hasil dari 12 × 5 adalah ...", banyakBaris: true },
      layar: "06-tulis-soal",
      caption: "Ketik pertanyaannya",
    },
    {
      kamera: { x: 620, y: 590, z: 1.35 },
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
      kamera: { x: 700, y: 560, z: 1.25 },
      kursor: K.radioB,
      klik: true,
      layar: "06-tulis-kunci",
      caption: "Klik huruf jawaban yang benar",
    },
    {
      sorot: K.barisB,
      label: "Jawaban benar",
      caption: "Klik huruf jawaban yang benar",
      lama: 3,
    },
    {
      kamera: { x: 1150, y: 520, z: 1.35 },
      kursor: { x: 1150, y: 500 },
      sorot: K.pratinjau,
      caption: "Pratinjau menunjukkan tampilannya di HP siswa",
      lama: 4.6,
    },
    {
      layar: "06-tulis-bawah",
      kamera: { x: 760, y: 470, z: 1.35 },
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
      kamera: { x: 1150, y: 260, z: 1.4 },
      kursor: c(K.nomor1),
      sorot: K.nomorSoal,
      caption: "Nomor yang sudah tersimpan berubah hijau",
      lama: 4.6,
    },
    { kamera: PENUH, caption: "Formulirnya kosong lagi, siap untuk soal berikutnya", lama: 4 },
  ],
};

const esaiDanUbah: Rancangan = {
  nomor: 5,
  judul: "Rumus, esai, dan ubah soal",
  kursorAwal: c(K.nomor1),
  langkah: [
    { layar: "07-tersimpan", caption: "Untuk pangkat dan simbol, ada papan Rumus", lama: 3.4 },
    {
      kamera: { ...c(K.tulisRumus), z: 1.4 },
      kursor: K.tulisRumus,
      klik: true,
      layar: "08-rumus",
      sorot: K.tulisRumus,
      redup: false,
      label: "Rumus",
      caption: "Tekan Rumus",
    },
    {
      kamera: { x: 639, y: 400, z: 1.35 },
      kursor: K.tombolPangkat,
      sorot: K.papanRumus,
      caption: "Klik simbolnya, langsung masuk ke soal",
      lama: 4.6,
    },
    {
      kamera: { x: 640, y: 260, z: 1.35 },
      kursor: K.tulisEsai,
      klik: true,
      layar: "08-esai-kosong",
      caption: "Untuk soal esai, pilih Esai",
    },
    {
      kamera: { x: 639, y: 390, z: 1.35 },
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
      kamera: { x: 760, y: 440, z: 1.35 },
      kursor: K.esaiSimpan,
      klik: true,
      layar: "08-esai-tersimpan",
      sorot: K.esaiSimpan,
      redup: false,
      caption: "Simpan dengan Soal selanjutnya",
    },
    {
      kamera: { x: 1150, y: 260, z: 1.4 },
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
      kamera: { x: 760, y: 240, z: 1.35 },
      kursor: c(K.ubahSimpan),
      sorot: K.ubahTombol,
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
      kamera: { x: 639, y: 540, z: 1.3 },
      sorot: K.daftarSoal,
      caption: "Semua soal juga terlihat di Daftar soal",
      lama: 4.4,
    },
  ],
};

const KIRIM_LAGI = "Periksa jumlahnya, lalu tekan Kirim lagi";

const kirim: Rancangan = {
  nomor: 6,
  judul: "Kirim ke operator",
  kursorAwal: { x: 900, y: 500 },
  langkah: [
    { layar: "11-penuh", caption: "Tulis soal sampai jumlahnya lengkap", lama: 3.4 },
    {
      kamera: { x: 640, y: 700, z: 1.35 },
      kursor: { x: 480, y: 735 },
      sorot: K.bilahBawah,
      caption: "Jumlah soal yang sudah ditulis terlihat di bawah",
      lama: 4.6,
    },
    {
      kamera: { ...c(K.kirimTombol), z: 1.4 },
      kursor: K.kirimTombol,
      klik: true,
      layar: "11-kirim-tanya",
      sorot: K.kirimTombol,
      redup: false,
      label: "Kirim",
      caption: "Kalau sudah lengkap, tekan Kirim",
    },
    {
      kamera: { x: 683, y: 384, z: 1.3 },
      kursor: { x: 760, y: 420 },
      sorot: K.kirimKartu,
      redup: false,
      caption: KIRIM_LAGI,
      lama: 3.6,
    },
    { kursor: K.kirimYa, klik: true, layar: "11-terkirim", caption: KIRIM_LAGI, lama: 2.4 },
    {
      kamera: { x: 830, y: 175, z: 1.3 },
      kursor: { x: 1000, y: 200 },
      sorot: K.barisUas,
      caption: "Paket sampai di operator. Statusnya jadi Diajukan",
      lama: 4.6,
    },
    { kamera: PENUH, caption: "Operator memeriksa lalu mengunci paketnya", lama: 3.8 },
  ],
};

const koreksi: Rancangan = {
  nomor: 7,
  judul: "Koreksi esai",
  kursorAwal: { x: 400, y: 420 },
  langkah: [
    { layar: "12-hasil", caption: "Sesudah ujian, buka menu Hasil", lama: 3.4 },
    {
      kamera: { ...c(K.hasilKoreksi), z: 1.4 },
      kursor: K.hasilKoreksi,
      klik: true,
      layar: "13-koreksi",
      sorot: K.hasilKoreksi,
      redup: false,
      label: "Koreksi esai",
      caption: "Tekan Koreksi esai",
    },
    { kamera: { x: 827, y: 230, z: 1.35 }, sorot: K.koreksiSoal, caption: "Soalnya di atas", lama: 3.6 },
    {
      kamera: { x: 827, y: 380, z: 1.35 },
      kursor: { x: 830, y: 395 },
      sorot: K.koreksiJawaban,
      caption: "Jawaban siswa di bawahnya, tanpa nama supaya adil",
      lama: 4.6,
    },
    {
      kamera: { x: 827, y: 520, z: 1.35 },
      sorot: K.koreksiSkor,
      caption: "Pilih skor dari 0 sampai 10",
      lama: 3.6,
    },
    {
      kursor: K.skor8,
      klik: true,
      layar: "13-koreksi-2",
      caption: "Klik skornya. Jawaban berikutnya langsung muncul",
      lama: 4.6,
    },
    {
      tuts: "6",
      layar: "13-koreksi-3",
      layarSetelah: 1.6,
      caption: "Lebih cepat lagi: tekan angkanya di papan ketik",
      lama: 4.8,
    },
    {
      kamera: { x: 827, y: 690, z: 1.35 },
      kursor: { x: 830, y: 640 },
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
  nomor: 8,
  judul: "Rekap dan rilis nilai",
  kursorAwal: { x: 600, y: 420 },
  langkah: [
    { layar: "12-hasil-selesai", caption: BUKA_REKAP, lama: 2.6 },
    {
      kamera: { ...c(K.hasilRekap), z: 1.4 },
      kursor: K.hasilRekap,
      klik: true,
      layar: "14-rekap",
      sorot: K.hasilRekap,
      redup: false,
      label: "Rekap nilai",
      caption: BUKA_REKAP,
    },
    {
      kamera: { x: 827, y: 330, z: 1.2 },
      kursor: { x: 1100, y: 330 },
      sorot: K.rekapTabel,
      caption: "Nilai tiap siswa beserta rata rata kelas",
      lama: 4.6,
    },
    {
      kamera: { ...c(K.rekapAnalisis), z: 1.35 },
      kursor: K.rekapAnalisis,
      klik: true,
      layar: "15-analisis-pg",
      caption: "Buka Analisis soal",
    },
    {
      kamera: { x: 827, y: 320, z: 1.25 },
      sorot: K.analisisKartu,
      caption: "Terlihat soal yang terlalu sulit atau kuncinya keliru",
      lama: 4.8,
    },
    { layar: "14-rekap", kamera: { x: 1000, y: 600, z: 1.3 }, caption: LIHAT, lama: 2.4 },
    { kursor: K.rekapLihatEka, klik: true, layar: "16-lembar", caption: LIHAT },
    {
      kamera: { x: 827, y: 300, z: 1.3 },
      sorot: K.lembarSoal,
      caption: "Lengkap dengan jawaban siswa dan kuncinya",
      lama: 4.6,
    },
    { layar: "14-rekap", kamera: { ...c(K.rekapCetak), z: 1.4 }, caption: CETAK, lama: 2.6 },
    { kursor: K.rekapCetak, klik: true, layar: "17-cetak", caption: CETAK },
    { kamera: { x: 683, y: 360, z: 1.15 }, kursor: { x: 325, y: 94 }, caption: "Daftar nilai siap dicetak", lama: 4.2 },
    { layar: "12-hasil-selesai", kamera: { ...c(K.hasilRilis), z: 1.4 }, caption: RILIS, lama: 2.6 },
    { kursor: K.hasilRilis, klik: true, layar: "12-rilis-tanya", caption: RILIS },
    {
      kamera: { x: 683, y: 384, z: 1.3 },
      kursor: c(K.rilisYa),
      sorot: K.rilisKartu,
      redup: false,
      caption: "Baca keterangannya, lalu tekan Rilis",
      lama: 4.6,
    },
  ],
};

export const ADEGAN = [masuk, beranda, buatPaket, tulisSoal, esaiDanUbah, kirim, koreksi, rekap].map(susun);
