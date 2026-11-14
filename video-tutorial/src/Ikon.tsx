import React from "react";

// Ikon garis 24x24 yang digambar langsung, tanpa pustaka ikon, sama seperti
// di aplikasinya. Tiap ikon berupa satu atau beberapa lintasan.
const LINTASAN = {
  masuk: ["M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4", "M4 12h11", "M11 8l4 4-4 4"],
  beranda: ["M4 4h6v6H4z", "M14 4h6v6h-6z", "M4 14h6v6H4z", "M14 14h6v6h-6z"],
  paket: ["M7 3h8l4 4v14H7z", "M15 3v4h4", "M10 12h6", "M10 16h6"],
  buku: ["M4 5a2 2 0 0 1 2-2h5v17H6a2 2 0 0 0-2 2z", "M20 5a2 2 0 0 0-2-2h-5v17h5a2 2 0 0 1 2 2z"],
  kelas: ["M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6z", "M3 20a6 6 0 0 1 12 0", "M17 11a2.5 2.5 0 1 0 0-5", "M17.5 14.5A5 5 0 0 1 21 19"],
  pensil: ["M4 20l1-4L16 5l3 3L8 19z", "M14 7l3 3"],
  rumus: ["M4 12h3l3 7 4-15h6", "M15 13l5 6", "M20 13l-5 6"],
  ubah: ["M4 12a8 8 0 0 1 14-5l2 2", "M20 4v5h-5", "M20 12a8 8 0 0 1-14 5l-2-2", "M4 20v-5h5"],
  unduh: ["M12 4v11", "M7 11l5 5 5-5", "M4 20h16"],
  unggah: ["M12 16V5", "M7 9l5-5 5 5", "M4 20h16"],
  tabel: ["M3 5h18v14H3z", "M3 10h18", "M3 15h18", "M9 5v14"],
  arsip: ["M3 5h18v4H3z", "M5 9v10h14V9", "M10 13h4"],
  mata: ["M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z", "M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"],
  centang: ["M4 12.5l5 5L20 6.5"],
  hitung: ["M5 4h14v16H5z", "M8 8h8", "M8 12h2", "M12 12h2", "M8 16h2", "M12 16h4"],
  kirim: ["M21 3L3 10.5l7 2.5 2.5 7z", "M21 3L10 13"],
  gembok: ["M6 11h12v10H6z", "M8.5 11V7.5a3.5 3.5 0 0 1 7 0V11", "M12 15v3"],
  hp: ["M7 2h10a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1z", "M10.5 18.5h3"],
  hadir: ["M8 4h8v3H8z", "M8 5H5v16h14V5h-3", "M8.5 14l2.5 2.5 4.5-5"],
  bantu: ["M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18z", "M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z", "M5.6 5.6l3.6 3.6", "M14.8 14.8l3.6 3.6", "M18.4 5.6l-3.6 3.6", "M9.2 14.8l-3.6 3.6"],
  esai: ["M4 6h16", "M4 10h16", "M4 14h16", "M4 18h9"],
  skor: ["M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"],
  papanKetik: ["M3 6h18v12H3z", "M7 10h1", "M11 10h1", "M15 10h1", "M8 14h8"],
  rekap: ["M4 20V10", "M10 20V4", "M16 20v-7", "M3 20h18"],
  cetak: ["M7 8V3h10v5", "M5 8h14a2 2 0 0 1 2 2v7h-4", "M7 17H3v-7a2 2 0 0 1 2-2", "M7 14h10v7H7z"],
  rilis: ["M4 10v4h3l7 5V5L7 10z", "M17 9a4 4 0 0 1 0 6", "M19.5 6.5a8 8 0 0 1 0 11"],
  ujian: ["M3 5h18v11H3z", "M9 20h6", "M12 16v4", "M8 9.5l2.5 2.5L16 8"],
  kunci: ["M14 10a4 4 0 1 0-3.5 4H12l2 2h2v2h2v2h3v-3l-6.3-6.3A4 4 0 0 0 14 10z", "M9.5 9.5h.01"],
  putus: ["M2 8.5a15 15 0 0 1 20 0", "M5.5 12a10 10 0 0 1 13 0", "M9 15.5a5 5 0 0 1 6 0", "M12 19h.01", "M3 3l18 18"],
  wifi: ["M2 8.5a15 15 0 0 1 20 0", "M5.5 12a10 10 0 0 1 13 0", "M9 15.5a5 5 0 0 1 6 0", "M12 19h.01"],
  awan: ["M7 18a4.5 4.5 0 0 1-.6-9A6 6 0 0 1 17.8 8 5 5 0 0 1 17 18z"],
  lonceng: ["M6 16V11a6 6 0 0 1 12 0v5l2 2H4z", "M10 20a2 2 0 0 0 4 0"],
  palet: ["M12 21a9 9 0 1 1 9-9c0 2-1.5 3-3.5 3H15a2 2 0 0 0-1.5 3.3A1.6 1.6 0 0 1 12 21z", "M7.5 11h.01", "M10 7h.01", "M14.5 7h.01"],
  perisai: ["M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z", "M8.5 12l2.5 2.5 4.5-5"],
} as const;

export type NamaIkon = keyof typeof LINTASAN;

// `gores` 0 sampai 1 membuat ikonnya tergambar garis demi garis.
export const Ikon: React.FC<{ nama: NamaIkon; ukuran?: number; warna?: string; tebal?: number; gores?: number }> = ({
  nama,
  ukuran = 48,
  warna = "#ffffff",
  tebal = 1.8,
  gores = 1,
}) => (
  <svg
    width={ukuran}
    height={ukuran}
    viewBox="0 0 24 24"
    fill="none"
    stroke={warna}
    strokeWidth={tebal}
    strokeLinecap="round"
    strokeLinejoin="round"
  >
    {LINTASAN[nama].map((d) => (
      <path key={d} d={d} pathLength={1} strokeDasharray={1} strokeDashoffset={1 - gores} />
    ))}
  </svg>
);
