import type { NamaIkon } from "../Ikon";
import { K, type Kotak, P } from "../kotak";
import { FPS } from "../tema";

// Naskah video promosi. Musiknya 120 BPM (alat/buat-musik-promo.mjs), jadi
// satu ketukan 15 bingkai dan satu birama 60 bingkai. Semua waktu di sini
// ditulis dalam ketukan sejak adegan mulai, supaya potongan, ketukan jari,
// dan munculnya tulisan jatuh tepat di ketukan musik.
export const KETUK = FPS / 2;
export const BIRAMA = KETUK * 4;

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

// Aksi di atas perangkat. Kotak dalam piksel CSS tangkapan layarnya, kecuali
// yang bertanda `video`, yang sudah dalam koordinat video 1920x1080.
export type Aksi =
  | { jenis: "ketuk"; di?: Di; kotak: Kotak; ketuk: number; video?: boolean }
  | { jenis: "usap"; di?: Di; dari: Titik; ke: Titik; mulai: number }
  | { jenis: "sorot"; di?: Di; kotak: Kotak; mulai: number; sampai?: number }
  // Kaca pembesar: potongan tangkapan `src` dengan skala tetap `skala`.
  // `letak` pojok kiri atas kartunya di video.
  | { jenis: "lensa"; di?: Di; src: string; kotak: Kotak; skala: number; letak: Titik; mulai: number; sampai?: number; tegas?: boolean }
  | { jenis: "ikon"; ikon: NamaIkon; letak: Titik; mulai: number; sampai?: number; nada?: Nada }
  | { jenis: "sinyal"; dari: Titik; ke: Titik; mulai: number; lama: number }
  | { jenis: "riak"; letak: Titik; mulai: number; sampai: number }
  // Deretan bulatan warna. `pilih` berisi [ketukan, indeks warna].
  | { jenis: "palet"; letak: Titik; mulai: number; pilih: [number, number][] };

export type Nada = "biru" | "hijau" | "merah";

// Kartu kecil di kolom kiri, muncul di ketukan `mulai`.
export type Kartu = { ikon: NamaIkon; teks: string; mulai: number; nada?: Nada };

export type Adegan =
  | { jenis: "pembuka"; birama: number }
  | {
      jenis: "fitur";
      birama: number;
      nomor: string;
      judul: string;
      sub: string;
      perangkat: Perangkat;
      kartu: Kartu[];
      aksi: Aksi[];
    }
  | { jenis: "peran"; birama: number }
  | { jenis: "penutup"; birama: number };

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
const LETAK_PALET: Titik = [1120, 900];

// Tab Ringkasan, yang kedua dari tiga tab sama lebar di bilah `nilaiTab`.
const tabRingkasan: Kotak = { x: K.nilaiTab.x + K.nilaiTab.w / 3, y: K.nilaiTab.y, w: K.nilaiTab.w / 3, h: K.nilaiTab.h };
// Bulatan status beserta tulisannya di bilah atas layar soal.
const statusSiswa: Kotak = { x: P.siswaStatus.x - 22, y: P.siswaStatus.y - 8, w: P.siswaStatus.w + 30, h: P.siswaStatus.h + 16 };

export const ADEGAN: Adegan[] = [
  { jenis: "pembuka", birama: 2 },
  {
    jenis: "fitur",
    birama: 4,
    nomor: "Menulis soal",
    judul: "Soal siap tanpa ribet",
    sub: "Ketik seperti mengisi formulir, tempel rumus dari Word, atau unggah dari Excel.",
    perangkat: {
      jenis: "laptop",
      alamat: "/guru/paket/21",
      layar: [
        { src: "06-tulis-pilihan", mulai: 0 },
        { src: "08-rumus", mulai: 3, masuk: "pudar" },
        { src: "20-unggah-berkas", mulai: 8 },
        { src: "21-periksa", mulai: 12 },
      ],
    },
    kartu: [
      { ikon: "pensil", teks: "Tulis langsung", mulai: 1 },
      { ikon: "rumus", teks: "Rumus dari Word", mulai: 4 },
      { ikon: "unggah", teks: "Impor Excel", mulai: 8 },
    ],
    aksi: [
      { jenis: "ketuk", kotak: K.tulisRumus, ketuk: 3 },
      { jenis: "lensa", src: "08-rumus", kotak: K.papanRumus, skala: 1, letak: [690, 850], mulai: 4, sampai: 7.5 },
      { jenis: "ketuk", kotak: K.tombolUnggah, ketuk: 7.5 },
      { jenis: "ketuk", kotak: K.unggahBaca, ketuk: 11.5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 4,
    nomor: "Saat ujian",
    judul: "Jaringan putus? Jawaban tetap aman",
    sub: "Jawaban disimpan di HP siswa dan terkirim sendiri begitu jaringan kembali.",
    perangkat: {
      jenis: "hp",
      layar: [
        { src: "s2-soal", mulai: 0 },
        { src: "s3-soal2", mulai: 3 },
        { src: "s3-terputus", mulai: 5, masuk: "pudar" },
        { src: "s3-tersimpan", mulai: 11, masuk: "pudar" },
      ],
    },
    kartu: [
      { ikon: "putus", teks: "Jaringan terputus", mulai: 1, nada: "merah" },
      { ikon: "hp", teks: "Tetap tersimpan di HP", mulai: 6 },
      { ikon: "centang", teks: "Terkirim otomatis", mulai: 11, nada: "hijau" },
    ],
    aksi: [
      { jenis: "ikon", ikon: "putus", letak: [1600, 210], mulai: 1, sampai: 9, nada: "merah" },
      { jenis: "ketuk", kotak: P.siswaBerikutnya, ketuk: 3 },
      { jenis: "ketuk", kotak: P.siswaJawab2, ketuk: 5 },
      { jenis: "lensa", src: "s3-terputus", kotak: statusSiswa, skala: 2.2, letak: [770, 160], mulai: 6, sampai: 10.5 },
      { jenis: "ikon", ikon: "awan", letak: [1600, 210], mulai: 9, nada: "hijau" },
      { jenis: "sinyal", dari: [1420, 175], ke: [1600, 210], mulai: 9.5, lama: 1.5 },
      { jenis: "lensa", src: "s3-tersimpan", kotak: statusSiswa, skala: 2.2, letak: [770, 160], mulai: 11.5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 6,
    nomor: "Pengawasan",
    judul: "Sulit untuk curang",
    sub: "Nama siswa tercetak di layar soal. Keluar dari halaman ujian, soalnya langsung dikunci.",
    perangkat: {
      jenis: "duaHp",
      kiri: [
        { src: "s2-soal", mulai: 0 },
        { src: "s4-terkunci", mulai: 8, masuk: "pudar" },
      ],
      kanan: [{ src: "p4-terkunci", mulai: 0 }],
      masukKedua: 13,
      label: ["HP siswa", "HP pengawas"],
    },
    kartu: [
      { ikon: "mata", teks: "Nama siswa di layar", mulai: 2 },
      { ikon: "gembok", teks: "Keluar halaman, soal dikunci", mulai: 8 },
      { ikon: "lonceng", teks: "Alarm di HP pengawas", mulai: 16, nada: "merah" },
    ],
    aksi: [
      { jenis: "lensa", di: "kiri", src: "s2-soal", kotak: { x: 118, y: 474, w: 128, h: 80 }, skala: 2.4, letak: [770, 600], mulai: 2, sampai: 6, tegas: true },
      { jenis: "usap", di: "kiri", dari: [180, 720], ke: [180, 470], mulai: 6.5 },
      { jenis: "sorot", di: "kiri", kotak: P.siswaNama, mulai: 9, sampai: 13 },
      { jenis: "sinyal", dari: [1240, 300], ke: [1740, 250], mulai: 14, lama: 2 },
      { jenis: "riak", letak: [1770, 250], mulai: 16, sampai: 24 },
      { jenis: "ikon", ikon: "lonceng", letak: [1770, 250], mulai: 16, nada: "merah" },
      { jenis: "sorot", di: "kanan", kotak: P.pitaKeluar, mulai: 17 },
    ],
  },
  {
    jenis: "fitur",
    birama: 3,
    nomor: "Daftar hadir",
    judul: "Token terbit sesudah absen",
    sub: "Pengawas mencentang siswa yang hadir. Yang tidak di ruangan tidak bisa ikut dari rumah.",
    perangkat: {
      jenis: "hp",
      layar: [
        { src: "p2-hadir", mulai: 0 },
        { src: "p3-token", mulai: 4 },
      ],
    },
    kartu: [
      { ikon: "hadir", teks: "Centang yang hadir", mulai: 1 },
      { ikon: "kunci", teks: "Token per ruang", mulai: 5 },
    ],
    aksi: [
      { jenis: "sorot", kotak: P.hadirKartu, mulai: 1, sampai: 3 },
      { jenis: "ketuk", kotak: P.bukaSesi, ketuk: 3.5 },
      { jenis: "lensa", src: "p3-token", kotak: P.token, skala: 1.5, letak: [760, 640], mulai: 5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 4,
    nomor: "Penilaian",
    judul: "Nilai langsung keluar",
    sub: "Pilihan ganda dinilai otomatis. Esai dikoreksi dengan satu ketukan per jawaban.",
    perangkat: {
      jenis: "laptop",
      alamat: "/guru/hasil/19",
      layar: [
        { src: "13-koreksi", mulai: 0 },
        { src: "14-rekap", mulai: 5 },
        { src: "15-analisis-pg", mulai: 10, masuk: "pudar" },
      ],
    },
    kartu: [
      { ikon: "skor", teks: "Koreksi esai cepat", mulai: 2 },
      { ikon: "rekap", teks: "Rekap nilai", mulai: 5 },
      { ikon: "hitung", teks: "Analisis tiap soal", mulai: 10 },
    ],
    aksi: [
      { jenis: "ketuk", kotak: K.skor8, ketuk: 2 },
      { jenis: "lensa", src: "14-rekap", kotak: { ...K.rekapRingkas, w: 400 }, skala: 1.3, letak: [690, 830], mulai: 6, sampai: 9 },
      { jenis: "ketuk", kotak: K.rekapAnalisis, ketuk: 9.5 },
    ],
  },
  {
    jenis: "fitur",
    birama: 3,
    nomor: "Nilai dan rapor",
    judul: "Dari ujian sampai rapor",
    sub: "Nilai UTS dan UAS masuk buku nilai guru, lalu rapor dicetak wali kelas.",
    perangkat: {
      jenis: "laptop",
      alamat: "/guru/nilai/1",
      layar: [
        { src: "b1-isi-terisi", mulai: 0 },
        { src: "b1-ringkasan", mulai: 2.5, masuk: "pudar" },
        { src: "17-cetak", mulai: 7 },
      ],
    },
    kartu: [
      { ikon: "buku", teks: "Buku nilai", mulai: 1 },
      { ikon: "cetak", teks: "Siap dicetak", mulai: 7 },
    ],
    aksi: [{ jenis: "ketuk", kotak: tabRingkasan, ketuk: 2.5 }],
  },
  {
    jenis: "fitur",
    birama: 2,
    nomor: "Milik sekolah Anda",
    judul: "Warna dan logo sekolah sendiri",
    sub: "Operator mengatur logo, warna, dan nama aplikasi untuk sekolahnya.",
    perangkat: {
      jenis: "laptop",
      alamat: "/masuk",
      layar: [
        { src: "s0-masuk-biru", mulai: 0 },
        { src: "s0-masuk-ungu", mulai: 2.5, masuk: "pudar" },
        { src: "s0-masuk-plum", mulai: 5, masuk: "pudar" },
      ],
    },
    kartu: [{ ikon: "palet", teks: "Lima pilihan warna", mulai: 1 }],
    aksi: [
      { jenis: "palet", letak: LETAK_PALET, mulai: 1, pilih: [[0, 0], [2.5, 3], [5, 4]] },
      { jenis: "ketuk", kotak: kotakPalet(LETAK_PALET, 3), ketuk: 2.5, video: true },
      { jenis: "ketuk", kotak: kotakPalet(LETAK_PALET, 4), ketuk: 5, video: true },
    ],
  },
  { jenis: "peran", birama: 2 },
  { jenis: "penutup", birama: 3 },
];

// Bingkai awal tiap adegan.
export const AWAL = ADEGAN.reduce<number[]>((daftar, a, i) => [...daftar, i === 0 ? 0 : daftar[i - 1] + ADEGAN[i - 1].birama * BIRAMA], []);
export const DURASI_PROMOSI = ADEGAN.reduce((jumlah, a) => jumlah + a.birama * BIRAMA, 0);
