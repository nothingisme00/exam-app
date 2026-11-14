import type { NamaIkon } from "../Ikon";
import { K, type Kotak, P } from "../kotak";
import { FPS } from "../tema";

// Naskah video promosi, 2 menit 30 detik. Musiknya 100 BPM
// (alat/buat-musik-promo.mjs), jadi satu ketukan 18 bingkai dan satu birama
// 72 bingkai. Semua waktu di sini ditulis dalam ketukan sejak adegan mulai,
// supaya potongan, ketukan jari, dan munculnya tulisan jatuh tepat di ketukan
// musik.
export const KETUK = (FPS * 60) / 100;
export const BIRAMA = KETUK * 4;
// Sesudah birama terakhir, musik dibiarkan berbunyi setengah birama lagi.
export const EKOR = BIRAMA / 2;

export const NAMA_APLIKASI = "Asesmen Digital Sekolah";
export const SLOGAN = "Dari soal, ujian, sampai rapor";

// Satu tangkapan yang tampil mulai ketukan `mulai`. Bawaannya didorong masuk
// seperti pindah halaman. "pudar" untuk perubahan di halaman yang sama.
export type Layar = { src: string; mulai: number; masuk?: "geser" | "pudar" };

export type Perangkat =
  | { jenis: "laptop"; alamat: string; layar: Layar[] }
  | { jenis: "hp"; layar: Layar[] }
  // Dua HP berdampingan. HP kanan masuk di ketukan `masukKedua`.
  | { jenis: "duaHp"; kiri: Layar[]; kanan: Layar[]; masukKedua: number; label: [string, string] };

// Layar mana yang dimaksud sebuah aksi. "utama" untuk laptop dan HP tunggal.
export type Di = "utama" | "kiri" | "kanan";
export type Titik = [number, number];
export type Nada = "biru" | "hijau" | "merah";

// Aksi di atas perangkat. Kotak dalam piksel CSS tangkapan layarnya, kecuali
// yang bertanda `video`, yang sudah dalam koordinat video 1920x1080.
export type Aksi =
  | { jenis: "ketuk"; di?: Di; kotak: Kotak; ketuk: number; video?: boolean }
  | { jenis: "usap"; di?: Di; dari: Titik; ke: Titik; mulai: number }
  | { jenis: "sorot"; di?: Di; kotak: Kotak; mulai: number; sampai: number }
  // Kaca pembesar: potongan tangkapan `src` dengan skala tetap `skala`,
  // muncul tepat di atas bagian aslinya. Letaknya dihitung sendiri.
  | { jenis: "lensa"; di?: Di; src: string; kotak: Kotak; skala: number; label: string; mulai: number; sampai: number; tegas?: boolean }
  | { jenis: "ikon"; ikon: NamaIkon; letak: Titik; mulai: number; sampai?: number; nada?: Nada }
  | { jenis: "sinyal"; dari: Titik; ke: Titik; mulai: number; lama: number }
  | { jenis: "riak"; letak: Titik; mulai: number; sampai: number }
  // Deretan bulatan warna. `pilih` berisi [ketukan, indeks warna].
  | { jenis: "palet"; letak: Titik; mulai: number; pilih: [number, number][] };

// Kartu kecil di kolom kiri, muncul di ketukan `mulai`.
export type Kartu = { ikon: NamaIkon; teks: string; mulai: number; nada?: Nada };

// Transisi masuk ke adegan ini. Lihat Transisi.tsx.
export type JenisTransisi = "diagonal" | "iris" | "tirai" | "kisi" | "pintu";

export type Adegan = { birama: number; transisi?: JenisTransisi } & (
  | { jenis: "pembuka" }
  | {
      jenis: "fitur";
      nomor: string;
      judul: string;
      sub: string;
      perangkat: Perangkat;
      kartu: Kartu[];
      aksi: Aksi[];
    }
  | { jenis: "peran" }
  | { jenis: "penutup" }
);

// Lima warna sekolah, sama dengan merek-700 tiap palet di resources/css/app.css.
export const PALET = ["#2a62b8", "#1e40af", "#4338ca", "#7e22ce", "#a21caf"];
export const PALET_LEBAR = 60;
export const PALET_JARAK = 20;
// Kotak bulatan ke-i dari deretan palet yang pojok kirinya di `letak`.
export const kotakPalet = (letak: Titik, i: number): Kotak => ({
  x: letak[0] + i * (PALET_LEBAR + PALET_JARAK),
  y: letak[1],
  w: PALET_LEBAR,
  h: PALET_LEBAR,
});
const LETAK_PALET: Titik = [1130, 904];

// Tab Ringkasan, yang kedua dari tiga tab sama lebar di bilah `nilaiTab`.
const tabRingkasan: Kotak = { x: K.nilaiTab.x + K.nilaiTab.w / 3, y: K.nilaiTab.y, w: K.nilaiTab.w / 3, h: K.nilaiTab.h };
// Status di bilah atas layar soal, bulatan beserta tulisannya.
const statusKirim: Kotak = { x: 228, y: 14, w: 120, h: 28 };
const statusSimpan: Kotak = { x: 256, y: 14, w: 92, h: 28 };
// Soal dan baris kuncinya di kartu detail bank soal.
const bankSoalKunci: Kotak = { x: 372, y: 232, w: 632, h: 78 };
// Tombol Detail di baris soal kedua bank soal.
const bankDetailTombol: Kotak = { x: 1171, y: 425, w: 62, h: 44 };

export const ADEGAN: Adegan[] = [
  { jenis: "pembuka", birama: 3 },
  {
    jenis: "fitur",
    birama: 7,
    transisi: "diagonal",
    nomor: "Menulis soal",
    judul: "Soal siap tanpa ribet",
    sub: "Ketik seperti mengisi formulir, tempel rumus dari Word, atau unggah dari Excel.",
    perangkat: {
      jenis: "laptop",
      alamat: "/guru/paket/21",
      layar: [
        { src: "06-tulis-pilihan", mulai: 0 },
        { src: "08-rumus", mulai: 4, masuk: "pudar" },
        { src: "20-unggah-berkas", mulai: 12 },
        { src: "21-periksa", mulai: 16 },
        { src: "22-unggah-tersimpan", mulai: 23.5 },
      ],
    },
    kartu: [
      { ikon: "pensil", teks: "Tulis langsung", mulai: 1 },
      { ikon: "rumus", teks: "Rumus dari Word", mulai: 5 },
      { ikon: "unggah", teks: "Impor Excel", mulai: 12 },
      { ikon: "centang", teks: "Diperiksa sebelum disimpan", mulai: 17, nada: "hijau" },
    ],
    aksi: [
      { jenis: "ketuk", kotak: K.tulisRumus, ketuk: 4 },
      { jenis: "lensa", src: "08-rumus", kotak: K.papanRumus, skala: 1.25, label: "Papan rumus", mulai: 5.5, sampai: 10.5 },
      { jenis: "ketuk", kotak: K.tombolUnggah, ketuk: 12 },
      { jenis: "sorot", kotak: K.unggahBerkas, mulai: 13, sampai: 15 },
      { jenis: "ketuk", kotak: K.unggahBaca, ketuk: 16 },
      { jenis: "sorot", kotak: K.periksaSoal1, mulai: 17.5, sampai: 22 },
      { jenis: "ketuk", kotak: K.periksaSimpan, ketuk: 23.5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 5,
    transisi: "iris",
    nomor: "Bank soal",
    judul: "Soal lama dipakai lagi",
    sub: "Soal dari ujian sebelumnya tersimpan sendiri di bank soal guru, tinggal diambil tanpa diketik ulang.",
    perangkat: {
      jenis: "laptop",
      alamat: "/guru/paket/21/bank",
      layar: [
        { src: "23-awal", mulai: 0 },
        { src: "23-bank", mulai: 3 },
        { src: "23-bank-detail", mulai: 6, masuk: "pudar" },
        { src: "23-bank-pilih", mulai: 12, masuk: "pudar" },
        { src: "24-bank-tersimpan", mulai: 15 },
      ],
    },
    kartu: [
      { ikon: "arsip", teks: "Bank soal otomatis", mulai: 3 },
      { ikon: "kunci", teks: "Lihat kunci sebelum ambil", mulai: 7 },
      { ikon: "centang", teks: "Tanpa ketik ulang", mulai: 15, nada: "hijau" },
    ],
    aksi: [
      { jenis: "ketuk", kotak: K.tombolBank, ketuk: 3 },
      { jenis: "ketuk", kotak: bankDetailTombol, ketuk: 6 },
      { jenis: "lensa", src: "23-bank-detail", kotak: bankSoalKunci, skala: 1.2, label: "Kunci jawaban", mulai: 7, sampai: 11 },
      { jenis: "ketuk", kotak: K.bankTutup, ketuk: 12 },
      { jenis: "ketuk", kotak: K.bankAmbil, ketuk: 15 },
      { jenis: "sorot", kotak: K.nomorSoal, mulai: 16, sampai: 18.7 },
    ],
  },
  {
    jenis: "fitur",
    birama: 7,
    transisi: "tirai",
    nomor: "Saat ujian",
    judul: "Jaringan putus? Jawaban tetap aman",
    sub: "Jawaban disimpan di HP siswa dan terkirim sendiri begitu jaringan kembali.",
    perangkat: {
      jenis: "hp",
      layar: [
        { src: "s2-soal", mulai: 0 },
        { src: "s3-soal2", mulai: 5 },
        { src: "s3-terputus", mulai: 8, masuk: "pudar" },
        { src: "s3-tersimpan", mulai: 19.5, masuk: "pudar" },
      ],
    },
    kartu: [
      { ikon: "putus", teks: "Jaringan terputus", mulai: 2, nada: "merah" },
      { ikon: "hp", teks: "Tetap tersimpan di HP", mulai: 9.5 },
      { ikon: "centang", teks: "Terkirim otomatis", mulai: 20.5, nada: "hijau" },
    ],
    aksi: [
      { jenis: "ikon", ikon: "putus", letak: [1680, 420], mulai: 2, sampai: 16, nada: "merah" },
      { jenis: "ketuk", kotak: P.siswaBerikutnya, ketuk: 5 },
      { jenis: "ketuk", kotak: P.siswaJawab2, ketuk: 8 },
      { jenis: "lensa", src: "s3-terputus", kotak: statusKirim, skala: 2.6, label: "Disimpan di HP", mulai: 9.5, sampai: 15 },
      { jenis: "ikon", ikon: "awan", letak: [1680, 420], mulai: 16, nada: "hijau" },
      { jenis: "sinyal", dari: [1500, 420], ke: [1620, 420], mulai: 17, lama: 2.5 },
      { jenis: "lensa", src: "s3-tersimpan", kotak: statusSimpan, skala: 2.6, label: "Terkirim", mulai: 20.5, sampai: 26 },
    ],
  },
  {
    jenis: "fitur",
    birama: 8,
    transisi: "kisi",
    nomor: "Pengawasan",
    judul: "Sulit untuk curang",
    sub: "Nama siswa tercetak di layar soal. Keluar dari halaman ujian, soalnya dikunci sampai pengawas mengizinkan.",
    perangkat: {
      jenis: "duaHp",
      kiri: [
        { src: "s2-soal", mulai: 0 },
        { src: "s4-terkunci", mulai: 10, masuk: "pudar" },
        { src: "s3-tersimpan", mulai: 29, masuk: "pudar" },
      ],
      kanan: [
        { src: "p4-terkunci", mulai: 0 },
        { src: "p4-dewi", mulai: 24.5, masuk: "pudar" },
        { src: "p4-izinkan", mulai: 26, masuk: "pudar" },
        { src: "p5-mengerjakan", mulai: 28, masuk: "pudar" },
      ],
      masukKedua: 16,
      label: ["HP siswa", "HP pengawas"],
    },
    kartu: [
      { ikon: "mata", teks: "Nama siswa di layar", mulai: 2 },
      { ikon: "gembok", teks: "Keluar halaman, soal dikunci", mulai: 10 },
      { ikon: "lonceng", teks: "Alarm di HP pengawas", mulai: 19.5, nada: "merah" },
      { ikon: "centang", teks: "Pengawas mengizinkan lanjut", mulai: 28, nada: "hijau" },
    ],
    aksi: [
      { jenis: "lensa", di: "kiri", src: "s2-soal", kotak: { x: 118, y: 484, w: 128, h: 70 }, skala: 2.5, label: "Tanda air", mulai: 2, sampai: 7.5, tegas: true },
      { jenis: "usap", di: "kiri", dari: [180, 720], ke: [180, 470], mulai: 9 },
      { jenis: "sorot", di: "kiri", kotak: P.siswaNama, mulai: 11, sampai: 15 },
      { jenis: "sinyal", dari: [1250, 250], ke: [1740, 250], mulai: 17, lama: 2.5 },
      { jenis: "riak", letak: [1810, 250], mulai: 19.5, sampai: 24 },
      { jenis: "ikon", ikon: "lonceng", letak: [1810, 250], mulai: 19.5, sampai: 25, nada: "merah" },
      { jenis: "sorot", di: "kanan", kotak: P.pitaKeluar, mulai: 20, sampai: 24 },
      { jenis: "ketuk", di: "kanan", kotak: P.izinkanLanjut, ketuk: 26 },
      { jenis: "ketuk", di: "kanan", kotak: P.izinkanYa, ketuk: 28 },
    ],
  },
  {
    jenis: "fitur",
    birama: 5,
    transisi: "pintu",
    nomor: "Daftar hadir",
    judul: "Token terbit sesudah absen",
    sub: "Pengawas masuk lewat link tanpa akun, mencentang siswa yang hadir, baru token ruangnya terbit.",
    perangkat: {
      jenis: "hp",
      layar: [
        { src: "p1-link-isi", mulai: 0 },
        { src: "p2-hadir", mulai: 3 },
        { src: "p3-token", mulai: 9.5 },
      ],
    },
    kartu: [
      { ikon: "masuk", teks: "Masuk lewat link", mulai: 1 },
      { ikon: "hadir", teks: "Centang yang hadir", mulai: 4.5 },
      { ikon: "kunci", teks: "Token per ruang", mulai: 11 },
    ],
    aksi: [
      { jenis: "ketuk", kotak: P.linkMasuk, ketuk: 3 },
      { jenis: "sorot", kotak: P.hadirKartu, mulai: 4.5, sampai: 8 },
      { jenis: "ketuk", kotak: P.bukaSesi, ketuk: 9.5 },
      { jenis: "lensa", src: "p3-token", kotak: P.token, skala: 1.7, label: "Token ruang", mulai: 11, sampai: 18 },
    ],
  },
  {
    jenis: "fitur",
    birama: 6,
    transisi: "diagonal",
    nomor: "Papan pantau",
    judul: "Ruang terpantau dari HP",
    sub: "Siapa yang mengerjakan, terputus, atau belum masuk terlihat sekilas. Bantuan tinggal satu ketukan.",
    perangkat: {
      jenis: "hp",
      layar: [
        { src: "p3-keadaan", mulai: 0 },
        { src: "p4-daftar", mulai: 8.5, masuk: "pudar" },
        { src: "p5-mengerjakan", mulai: 15, masuk: "pudar" },
        { src: "p5-bantu", mulai: 17.5, masuk: "pudar" },
      ],
    },
    kartu: [
      { ikon: "rekap", teks: "Keadaan tiap siswa", mulai: 2 },
      { ikon: "putus", teks: "Yang terputus naik ke atas", mulai: 9.5, nada: "merah" },
      { ikon: "bantu", teks: "Bantuan satu ketukan", mulai: 17.5 },
    ],
    aksi: [
      { jenis: "lensa", src: "p3-keadaan", kotak: P.keadaan, skala: 1.55, label: "Keadaan siswa", mulai: 2, sampai: 7.5 },
      { jenis: "sorot", kotak: P.kartuEka, mulai: 9.5, sampai: 13 },
      { jenis: "ketuk", kotak: P.izinkanMasuk, ketuk: 14 },
      { jenis: "ketuk", kotak: P.bantuAdi, ketuk: 17.5 },
      { jenis: "sorot", kotak: P.lembarBantu, mulai: 18.5, sampai: 22.5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 7,
    transisi: "iris",
    nomor: "Penilaian",
    judul: "Nilai langsung keluar",
    sub: "Pilihan ganda dinilai otomatis. Esai dikoreksi dengan satu ketukan per jawaban.",
    perangkat: {
      jenis: "laptop",
      alamat: "/guru/hasil/19",
      layar: [
        { src: "13-koreksi", mulai: 0 },
        { src: "13-koreksi-2", mulai: 4.5, masuk: "pudar" },
        { src: "14-rekap", mulai: 9 },
        { src: "15-analisis-pg", mulai: 16.5, masuk: "pudar" },
        { src: "16-lembar", mulai: 22.5 },
      ],
    },
    kartu: [
      { ikon: "skor", teks: "Koreksi esai cepat", mulai: 4 },
      { ikon: "rekap", teks: "Rekap nilai", mulai: 10 },
      { ikon: "hitung", teks: "Analisis tiap soal", mulai: 16.5 },
      { ikon: "paket", teks: "Lembar jawaban per siswa", mulai: 22.5 },
    ],
    aksi: [
      { jenis: "ketuk", kotak: K.skor8, ketuk: 4 },
      { jenis: "lensa", src: "14-rekap", kotak: { ...K.rekapRingkas, w: 400 }, skala: 1.5, label: "Rata-rata kelas", mulai: 10, sampai: 15 },
      { jenis: "ketuk", kotak: K.rekapAnalisis, ketuk: 16.5 },
      { jenis: "sorot", kotak: K.analisisKartu, mulai: 17.5, sampai: 21.5 },
      { jenis: "sorot", kotak: K.lembarSoal, mulai: 23.5, sampai: 26.5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 5,
    transisi: "kisi",
    nomor: "Nilai dan rapor",
    judul: "Dari ujian sampai rapor",
    sub: "Nilai UTS dan UAS masuk buku nilai guru, dikirim ke wali kelas, lalu rapor dicetak.",
    perangkat: {
      jenis: "laptop",
      alamat: "/guru/nilai/1",
      layar: [
        { src: "b1-isi-terisi", mulai: 0 },
        { src: "b1-ringkasan", mulai: 6.5, masuk: "pudar" },
        { src: "b1-kirim-tanya", mulai: 10, masuk: "pudar" },
        { src: "b1-terkirim", mulai: 12.5, masuk: "pudar" },
        { src: "17-cetak", mulai: 15.5 },
      ],
    },
    kartu: [
      { ikon: "buku", teks: "Buku nilai guru", mulai: 2 },
      { ikon: "kirim", teks: "Kirim ke wali kelas", mulai: 10 },
      { ikon: "cetak", teks: "Siap dicetak", mulai: 15.5 },
    ],
    aksi: [
      { jenis: "sorot", kotak: { ...K.nilaiDaftar, h: 372 }, mulai: 2, sampai: 5.5 },
      { jenis: "ketuk", kotak: tabRingkasan, ketuk: 6.5 },
      { jenis: "ketuk", kotak: K.nilaiKirim, ketuk: 10 },
      { jenis: "ketuk", kotak: K.nilaiKirimYa, ketuk: 12.5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 3,
    transisi: "tirai",
    nomor: "Milik sekolah Anda",
    judul: "Warna dan logo sekolah sendiri",
    sub: "Operator mengatur logo, warna, dan nama aplikasi untuk sekolahnya.",
    perangkat: {
      jenis: "laptop",
      alamat: "/masuk",
      layar: [
        { src: "s0-masuk-biru", mulai: 0 },
        { src: "s0-masuk-ungu", mulai: 4, masuk: "pudar" },
        { src: "s0-masuk-plum", mulai: 7.5, masuk: "pudar" },
      ],
    },
    kartu: [{ ikon: "palet", teks: "Lima pilihan warna", mulai: 1 }],
    aksi: [
      { jenis: "palet", letak: LETAK_PALET, mulai: 1, pilih: [[0, 0], [4, 3], [7.5, 4]] },
      { jenis: "ketuk", kotak: kotakPalet(LETAK_PALET, 3), ketuk: 4, video: true },
      { jenis: "ketuk", kotak: kotakPalet(LETAK_PALET, 4), ketuk: 7.5, video: true },
    ],
  },
  { jenis: "peran", birama: 3, transisi: "pintu" },
  { jenis: "penutup", birama: 3, transisi: "iris" },
];

// Bingkai awal tiap adegan.
export const AWAL = ADEGAN.reduce<number[]>((daftar, a, i) => [...daftar, i === 0 ? 0 : daftar[i - 1] + ADEGAN[i - 1].birama * BIRAMA], []);
export const DURASI_PROMOSI = ADEGAN.reduce((jumlah, a) => jumlah + a.birama * BIRAMA, 0) + EKOR;
