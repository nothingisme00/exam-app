// Letak tombol dan isian di tangkapan layar, dalam piksel CSS 1366x768.
// Diukur lewat getBoundingClientRect saat tangkapan diambil.
export type Kotak = { x: number; y: number; w: number; h: number };

export const K = {
  masukUsername: { x: 517, y: 306, w: 332, h: 50 },
  masukSandi: { x: 517, y: 404, w: 332, h: 50 },
  masukTombol: { x: 517, y: 470, w: 332, h: 48 },

  berandaKartu: { x: 328, y: 112, w: 662, h: 240 },
  berandaKalender: { x: 1038, y: 112, w: 288, h: 473 },
  menuPaket: { x: 8, y: 128, w: 272, h: 40 },
  menuHasil: { x: 8, y: 172, w: 272, h: 40 },

  paketBaru: { x: 1200, y: 18, w: 142, h: 44 },
  baruMapel: { x: 509, y: 170, w: 636, h: 50 },
  baruUas: { x: 758, y: 276, w: 73, h: 50 },
  baruKetentuan: { x: 509, y: 338, w: 636, h: 68 },
  baruKelas: { x: 509, y: 498, w: 103, h: 44 },
  baruNama: { x: 509, y: 598, w: 636, h: 50 },
  baruSimpan: { x: 509, y: 672, w: 227, h: 48 },

  tulisJenis: { x: 354, y: 198, w: 349, h: 44 },
  tulisPg: { x: 354, y: 198, w: 135, h: 44 },
  tulisEsai: { x: 638, y: 198, w: 65, h: 44 },
  tulisRumus: { x: 838, y: 266, w: 86, h: 44 },
  tulisSoal: { x: 354, y: 318, w: 570, h: 98 },
  pilihan: (urut: number) => ({ x: 418, y: 482 + urut * 58, w: 402, h: 50 }),
  barisB: { x: 350, y: 535, w: 578, h: 60 },
  radioB: { x: 358, y: 555, w: 20, h: 20 },
  nomorSoal: { x: 974, y: 172, w: 352, h: 160 },
  pratinjau: { x: 974, y: 348, w: 352, h: 364 },
  nomor1: { x: 992, y: 226, w: 28, h: 28 },
  nomor2: { x: 1024, y: 226, w: 28, h: 28 },
  simpanBawah: { x: 757, y: 504, w: 167, h: 48 },
  papanRumus: { x: 354, y: 318, w: 570, h: 144 },
  tombolPangkat: { x: 354, y: 318, w: 44, h: 44 },
  esaiSimpan: { x: 757, y: 467, w: 167, h: 48 },
  ubahBatal: { x: 649, y: 194, w: 81, h: 50 },
  ubahSimpan: { x: 738, y: 194, w: 186, h: 50 },
  ubahTombol: { x: 645, y: 190, w: 283, h: 58 },
  daftarSoal: { x: 328, y: 384, w: 622, h: 285 },

  kirimTombol: { x: 1245, y: 708, w: 81, h: 48 },
  bilahBawah: { x: 300, y: 700, w: 300, h: 62 },
  kirimKartu: { x: 459, y: 297, w: 448, h: 174 },
  kirimYa: { x: 800, y: 395, w: 81, h: 50 },
  barisUas: { x: 420, y: 113, w: 815, h: 113 },

  hasilKoreksi: { x: 852, y: 160, w: 124, h: 44 },
  hasilRekap: { x: 984, y: 142, w: 117, h: 44 },
  hasilRilis: { x: 1111, y: 142, w: 98, h: 44 },
  koreksiSoal: { x: 483, y: 172, w: 688, h: 104 },
  koreksiJawaban: { x: 495, y: 300, w: 664, h: 140 },
  koreksiSkor: { x: 505, y: 500, w: 616, h: 56 },
  skor8: { x: 957, y: 504, w: 48, h: 48 },
  koreksiKemajuan: { x: 651, y: 700, w: 358, h: 56 },

  rekapRingkas: { x: 355, y: 172, w: 945, h: 104 },
  rekapTabel: { x: 355, y: 358, w: 945, h: 410 },
  rekapAnalisis: { x: 530, y: 112, w: 177, h: 44 },
  rekapCetak: { x: 896, y: 202, w: 191, h: 44 },
  rekapLihatEka: { x: 1141, y: 693, w: 140, h: 44 },
  analisisKartu: { x: 355, y: 78, w: 944, h: 478 },
  lembarSoal: { x: 483, y: 112, w: 688, h: 375 },
  cetakLembar: { x: 283, y: 131, w: 800, h: 500 },
  rilisKartu: { x: 459, y: 285, w: 448, h: 198 },
  rilisYa: { x: 809, y: 407, w: 72, h: 50 },
} as const;

export const tengah = (k: Kotak) => ({ x: k.x + k.w / 2, y: k.y + k.h / 2 });
