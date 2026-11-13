// Letak tombol dan isian di tangkapan layar, dalam piksel CSS.
// Layar laptop 1366x768, layar HP pengawas 360x740.
// Diukur lewat getBoundingClientRect saat tangkapan diambil 13 November 2026.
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
  baruJenjang: { x: 754, y: 497, w: 121, h: 43 },
  baruKelas: { x: 509, y: 582, w: 410, h: 44 },
  // Dua berikut diukur di tangkapan yang sudah digulir 126 piksel.
  baruNama: { x: 509, y: 588, w: 636, h: 50 },
  baruSimpan: { x: 509, y: 662, w: 227, h: 48 },

  tombolBank: { x: 328, y: 112, w: 153, h: 44 },
  tombolUnggah: { x: 489, y: 112, w: 139, h: 44 },
  tulisJenis: { x: 354, y: 198, w: 349, h: 44 },
  tulisPg: { x: 354, y: 198, w: 135, h: 44 },
  tulisEsai: { x: 638, y: 198, w: 65, h: 44 },
  tulisRumus: { x: 838, y: 266, w: 86, h: 44 },
  tutupRumus: { x: 794, y: 266, w: 130, h: 44 },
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
  ubahBatal: { x: 649, y: 490, w: 81, h: 50 },
  ubahSimpan: { x: 738, y: 490, w: 186, h: 50 },
  ubahTombol: { x: 645, y: 486, w: 283, h: 58 },
  daftarSoal: { x: 340, y: 308, w: 598, h: 256 },

  unggahTemplate: { x: 509, y: 222, w: 636, h: 66 },
  unggahPg: { x: 509, y: 222, w: 207, h: 66 },
  unggahKotak: { x: 509, y: 340, w: 636, h: 144 },
  unggahBerkas: { x: 509, y: 497, w: 636, h: 43 },
  unggahBaca: { x: 509, y: 560, w: 136, h: 48 },
  periksaPita: { x: 419, y: 164, w: 816, h: 50 },
  periksaSoal1: { x: 419, y: 231, w: 816, h: 293 },
  periksaKunci: { x: 460, y: 320, w: 130, h: 30 },
  periksaGambar: { x: 471, y: 304, w: 221, h: 160 },
  periksaSimpan: { x: 1087, y: 708, w: 148, h: 48 },

  bankPaket: { x: 421, y: 180, w: 812, h: 114 },
  bankSoal2: { x: 469, y: 413, w: 764, h: 68 },
  bankCentang1: { x: 441, y: 358, w: 20, h: 20 },
  bankDetail: { x: 347, y: 156, w: 672, h: 457 },
  bankKunci: { x: 373, y: 366, w: 620, h: 46 },
  bankTutup: { x: 763, y: 537, w: 87, h: 50 },
  bankDaftar: { x: 421, y: 352, w: 812, h: 340 },
  bankBilah: { x: 410, y: 704, w: 190, h: 56 },
  bankAmbil: { x: 1101, y: 708, w: 134, h: 48 },

  kirimTombol: { x: 1245, y: 708, w: 81, h: 48 },
  bilahBawah: { x: 316, y: 700, w: 300, h: 62 },
  kirimKartu: { x: 459, y: 297, w: 448, h: 174 },
  kirimYa: { x: 800, y: 395, w: 81, h: 50 },
  barisUas: { x: 421, y: 114, w: 812, h: 113 },

  hasilKoreksi: { x: 852, y: 160, w: 124, h: 44 },
  hasilRekap: { x: 986, y: 142, w: 117, h: 44 },
  hasilRilis: { x: 1111, y: 142, w: 98, h: 44 },
  koreksiSoal: { x: 483, y: 172, w: 688, h: 104 },
  koreksiJawaban: { x: 509, y: 358, w: 636, h: 98 },
  koreksiSkor: { x: 503, y: 528, w: 620, h: 60 },
  skor8: { x: 957, y: 534, w: 48, h: 48 },
  koreksiKemajuan: { x: 725, y: 698, w: 212, h: 60 },

  rekapRingkas: { x: 355, y: 172, w: 945, h: 104 },
  rekapTabel: { x: 355, y: 294, w: 945, h: 474 },
  rekapAnalisis: { x: 530, y: 112, w: 177, h: 44 },
  rekapCetak: { x: 896, y: 202, w: 191, h: 44 },
  rekapLihatEka: { x: 1141, y: 558, w: 140, h: 44 },
  analisisKartu: { x: 355, y: 100, w: 944, h: 522 },
  lembarSoal: { x: 483, y: 113, w: 688, h: 368 },
  rilisKartu: { x: 459, y: 297, w: 448, h: 174 },
  rilisYa: { x: 809, y: 395, w: 72, h: 50 },
} as const;

// Layar HP pengawas.
export const P = {
  linkNama: { x: 34, y: 318, w: 292, h: 50 },
  linkMasuk: { x: 34, y: 384, w: 292, h: 48 },

  hadirHitung: { x: 34, y: 226, w: 292, h: 72 },
  hadirJoko: { x: 16, y: 395, w: 328, h: 56 },
  hadirCentangJoko: { x: 34, y: 411, w: 24, h: 24 },
  bukaSesi: { x: 16, y: 680, w: 328, h: 48 },

  token: { x: 16, y: 161, w: 328, h: 130 },
  perbesar: { x: 217, y: 104, w: 127, h: 44 },
  keadaan: { x: 16, y: 381, w: 328, h: 130 },

  kartuEka: { x: 16, y: 89, w: 328, h: 196 },
  izinkanMasuk: { x: 34, y: 226, w: 188, h: 44 },
  kartuJoko: { x: 16, y: 381, w: 328, h: 176 },
  kartuAdiBawah: { x: 16, y: 567, w: 328, h: 170 },

  kartuDewi: { x: 16, y: 87, w: 328, h: 209 },
  izinkanLanjut: { x: 34, y: 238, w: 133, h: 44 },
  izinkanKartu: { x: 16, y: 261, w: 328, h: 218 },
  izinkanYa: { x: 34, y: 351, w: 292, h: 48 },

  kartuAdi: { x: 18, y: 88, w: 324, h: 168 },
  bantuAdi: { x: 248, y: 196, w: 78, h: 44 },
  lembarBantu: { x: 0, y: 434, w: 360, h: 306 },
  kumpulkan: { x: 18, y: 628, w: 324, h: 86 },

  cetakHadir: { x: 16, y: 608, w: 328, h: 50 },
  tutupSesi: { x: 16, y: 666, w: 328, h: 50 },
  tutupKartu: { x: 16, y: 260, w: 328, h: 220 },
  tutupYa: { x: 34, y: 350, w: 292, h: 50 },
} as const;

export const tengah = (k: Kotak) => ({ x: k.x + k.w / 2, y: k.y + k.h / 2 });
