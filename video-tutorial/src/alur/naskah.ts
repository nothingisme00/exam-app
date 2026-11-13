import type { NamaIkon } from "../Ikon";

// Semua tulisan dan lama tiap adegan video alur guru. Mengubah kalimat atau
// memperlama adegan cukup di sini. Gerak di dalam adegan memakai detik yang
// tetap, jadi `lama` hanya menambah waktu diam di akhir, jangan dikurangi di
// bawah angka sekarang.

export type IdAdegan =
  | "paketBaru"
  | "tulisSoal"
  | "tigaCara"
  | "kirim"
  | "menuAwas"
  | "daftarHadir"
  | "token"
  | "papanPantau"
  | "keluarHalaman"
  | "tutupSesi"
  | "koreksi"
  | "rekap"
  | "bukuNilai"
  | "rapor";

export type NaskahAdegan = { id: IdAdegan; judul: string; teks: string; lama: number };

export type NaskahBagian = {
  nomor: number;
  nama: string;
  ikon: NamaIkon;
  sekilas: string;
  ringkas: string[];
  adegan: NaskahAdegan[];
};

export const JUDUL_VIDEO = "Alur kerja guru";
export const LAMA_PETA = 5.4;
export const LAMA_PEMBUKA = 6.4;

export const BAGIAN: NaskahBagian[] = [
  {
    nomor: 1,
    nama: "Soal",
    ikon: "pensil",
    sekilas: "Buat paket, tulis soal, kirim",
    ringkas: ["Buat paket baru", "Tulis soal sampai jumlahnya terpenuhi", "Tekan Kirim ke operator"],
    adegan: [
      {
        id: "paketBaru",
        judul: "Buat paket baru",
        teks: "Pilih jenjang, mata pelajaran, kelas, dan jenis ujian. Jumlah soal dan durasi sudah diisi operator.",
        lama: 11,
      },
      {
        id: "tulisSoal",
        judul: "Tulis soal",
        teks: "Ketik pertanyaan, isi pilihan, tandai jawaban benar, lalu tekan Soal selanjutnya.",
        lama: 13,
      },
      {
        id: "tigaCara",
        judul: "Tiga cara mengisi soal",
        teks: "Ketik langsung, unggah dari Excel, atau ambil soal Anda dari paket lama.",
        lama: 9,
      },
      {
        id: "kirim",
        judul: "Kirim ke operator",
        teks: "Sesudah jumlah soal terpenuhi, tekan Kirim. Operator memeriksa lalu mengunci paketnya.",
        lama: 11,
      },
    ],
  },
  {
    nomor: 2,
    nama: "Ujian",
    ikon: "ujian",
    sekilas: "Buka sesi, pantau, tutup sesi",
    ringkas: ["Isi daftar hadir, lalu Buka sesi", "Tulis token di papan tulis", "Pantau siswa, lalu Tutup sesi"],
    adegan: [
      {
        id: "menuAwas",
        judul: "Buka menu Pengawasan",
        teks: "Menu ini muncul di hari Anda mengawas. Pilih ruang Anda.",
        lama: 8,
      },
      {
        id: "daftarHadir",
        judul: "Isi daftar hadir",
        teks: "Semua nama sudah tercentang. Hapus centang siswa yang tidak ada, lalu tekan Buka sesi.",
        lama: 10.5,
      },
      {
        id: "token",
        judul: "Tulis token di papan tulis",
        teks: "Siswa mengetik token itu di HP untuk mulai mengerjakan.",
        lama: 9.5,
      },
      {
        id: "papanPantau",
        judul: "Pantau dari papan pantau",
        teks: "Warna kartu menunjukkan keadaan tiap siswa, tanpa perlu berkeliling.",
        lama: 11,
      },
      {
        id: "keluarHalaman",
        judul: "Kalau siswa keluar halaman",
        teks: "Soalnya terkunci dan alarm berbunyi di HP Anda. Tekan Izinkan lanjut kalau siswa boleh meneruskan.",
        lama: 12.5,
      },
      {
        id: "tutupSesi",
        judul: "Tutup sesi",
        teks: "Sesudah semua siswa selesai, tekan Tutup sesi.",
        lama: 8,
      },
    ],
  },
  {
    nomor: 3,
    nama: "Nilai",
    ikon: "rekap",
    sekilas: "Koreksi esai, rekap, rapor",
    ringkas: ["Koreksi esai dari menu Hasil", "Lihat rekap dan cetak daftar nilai", "Isi buku nilai, kirim ke wali kelas"],
    adegan: [
      {
        id: "koreksi",
        judul: "Koreksi esai",
        teks: "Jawaban tampil tanpa nama. Tekan angka skornya, jawaban berikutnya langsung muncul.",
        lama: 12,
      },
      {
        id: "rekap",
        judul: "Lihat rekap nilai",
        teks: "Pilihan ganda dinilai otomatis. Lihat nilai tiap siswa, soal yang bermasalah, lalu cetak daftar nilai.",
        lama: 11.5,
      },
      {
        id: "bukuNilai",
        judul: "Isi buku nilai",
        teks: "Nilai UTS dan UAS masuk sendiri. Anda mengetik nilai harian, nilai akhir langsung terhitung.",
        lama: 11.5,
      },
      {
        id: "rapor",
        judul: "Kirim ke wali kelas",
        teks: "Wali kelas mengumpulkan semua buku nilai, lalu mencetak rapor.",
        lama: 10,
      },
    ],
  },
];
