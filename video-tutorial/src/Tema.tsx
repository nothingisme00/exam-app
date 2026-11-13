import React, { createContext, useContext } from "react";
import { HURUF, HURUF_SANS, WARNA } from "./tema";

// Warna yang berbeda antara latar biru (bawaan, dipakai video lama) dan latar
// putih (tiga video utama). Komponen membaca dari sini, bukan menulis putih
// langsung, supaya satu komponen bisa tampil di kedua latar.
export type Tema = {
  putih: boolean;
  huruf: string;
  teks: string; // tulisan di atas latar
  redup: (tembus: number) => string; // garis dan isian tipis di atas latar
  keping: string; // benda pejal di atas latar, misalnya bulatan nomor
  diKeping: string; // tulisan dan ikon di atas keping
  mati: string; // bulatan yang belum menyala
  ikonMati: string;
  bayang: (asli: string) => string; // bayangan kartu dan jendela
  bayangKeping: (asli: string) => string;
};

const BIRU: Tema = {
  putih: false,
  huruf: HURUF,
  teks: "#ffffff",
  redup: (tembus) => `rgba(255,255,255,${tembus})`,
  keping: "#ffffff",
  diKeping: WARNA.merek700,
  mati: WARNA.merek800,
  ikonMati: "#ffffff",
  bayang: (asli) => asli,
  bayangKeping: (asli) => asli,
};

const PUTIH: Tema = {
  putih: true,
  huruf: HURUF_SANS,
  teks: WARNA.tinta,
  redup: (tembus) => `rgba(71,85,105,${tembus})`,
  keping: WARNA.merek700,
  diKeping: "#ffffff",
  mati: "#ffffff",
  ikonMati: "#94a3b8",
  bayang: () => "0 20px 56px rgba(15, 23, 42, 0.13), 0 0 0 2px #e2e8f0",
  bayangKeping: () => "0 16px 40px rgba(42, 98, 184, 0.28)",
};

const Konteks = createContext<Tema>(BIRU);

export const useTema = () => useContext(Konteks);

export const TemaPutih: React.FC<{ children: React.ReactNode }> = ({ children }) => (
  <Konteks.Provider value={PUTIH}>{children}</Konteks.Provider>
);
