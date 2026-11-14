import type { NamaIkon } from "../Ikon";
import { FPS } from "../tema";

// Naskah video promosi. Musiknya 120 BPM (alat/buat-musik-promo.mjs), jadi
// satu ketukan 15 bingkai dan satu birama 60 bingkai. Semua waktu di sini
// ditulis dalam ketukan, supaya potongan dan munculnya tulisan jatuh tepat di
// ketukan musik.
export const KETUK = FPS / 2;
export const BIRAMA = KETUK * 4;

// Satu tangkapan yang tampil mulai ketukan `mulai` di dalam adegan.
export type Layar = { src: string; mulai: number };

export type Perangkat =
  | { jenis: "laptop"; alamat: string; layar: Layar[] }
  | { jenis: "hp"; layar: Layar[] }
  // Dua HP berdampingan. HP kedua masuk di ketukan `masukKedua`.
  | { jenis: "duaHp"; kiri: Layar[]; kanan: Layar[]; masukKedua: number; label: [string, string] };

// Kartu kecil yang menempel di samping perangkat, muncul di ketukan `mulai`.
export type Kartu = { ikon: NamaIkon; teks: string; mulai: number; nada?: "biru" | "hijau" | "merah" };

export type Adegan =
  | { jenis: "pembuka"; birama: number }
  | { jenis: "fitur"; birama: number; nomor: string; judul: string; sub: string; perangkat: Perangkat; kartu: Kartu[] }
  | { jenis: "peran"; birama: number }
  | { jenis: "penutup"; birama: number };

export const NAMA_APLIKASI = "Ujian Sekolah";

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
        { src: "08-rumus", mulai: 4 },
        { src: "20-unggah-berkas", mulai: 8 },
        { src: "21-periksa", mulai: 12 },
      ],
    },
    kartu: [
      { ikon: "pensil", teks: "Tulis langsung", mulai: 1 },
      { ikon: "rumus", teks: "Rumus dari Word", mulai: 5 },
      { ikon: "unggah", teks: "Impor Excel", mulai: 9 },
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
        { src: "s3-terputus", mulai: 0 },
        { src: "s3-tersimpan", mulai: 8 },
      ],
    },
    kartu: [
      { ikon: "putus", teks: "Jaringan terputus", mulai: 1, nada: "merah" },
      { ikon: "hp", teks: "Tetap tersimpan di HP", mulai: 4 },
      { ikon: "centang", teks: "Terkirim otomatis", mulai: 9, nada: "hijau" },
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
        { src: "s4-terkunci", mulai: 8 },
      ],
      kanan: [{ src: "p4-terkunci", mulai: 0 }],
      masukKedua: 16,
      label: ["HP siswa", "HP pengawas"],
    },
    kartu: [
      { ikon: "mata", teks: "Nama siswa di layar", mulai: 1 },
      { ikon: "gembok", teks: "Keluar halaman, soal dikunci", mulai: 9 },
      { ikon: "lonceng", teks: "Alarm di HP pengawas", mulai: 17, nada: "merah" },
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
        { src: "p3-token", mulai: 6 },
      ],
    },
    kartu: [
      { ikon: "hadir", teks: "Centang yang hadir", mulai: 1 },
      { ikon: "kunci", teks: "Token per ruang", mulai: 7 },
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
        { src: "14-rekap", mulai: 6 },
        { src: "15-analisis-pg", mulai: 11 },
      ],
    },
    kartu: [
      { ikon: "skor", teks: "Koreksi esai cepat", mulai: 1 },
      { ikon: "rekap", teks: "Rekap nilai", mulai: 7 },
      { ikon: "hitung", teks: "Analisis tiap soal", mulai: 12 },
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
        { src: "b1-ringkasan", mulai: 4 },
        { src: "17-cetak", mulai: 8 },
      ],
    },
    kartu: [
      { ikon: "buku", teks: "Buku nilai", mulai: 1 },
      { ikon: "cetak", teks: "Siap dicetak", mulai: 9 },
    ],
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
        { src: "s0-masuk-ungu", mulai: 3 },
        { src: "s0-masuk-plum", mulai: 5 },
      ],
    },
    kartu: [{ ikon: "palet", teks: "Lima pilihan warna", mulai: 1 }],
  },
  { jenis: "peran", birama: 2 },
  { jenis: "penutup", birama: 3 },
];

// Bingkai awal tiap adegan.
export const AWAL = ADEGAN.reduce<number[]>((daftar, a, i) => [...daftar, i === 0 ? 0 : daftar[i - 1] + ADEGAN[i - 1].birama * BIRAMA], []);
export const DURASI_PROMOSI = ADEGAN.reduce((jumlah, a) => jumlah + a.birama * BIRAMA, 0);
