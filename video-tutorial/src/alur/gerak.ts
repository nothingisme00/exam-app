import { interpolate } from "remotion";
import { HALUS, JEPIT, MEMANTUL, MENDARAT } from "../tema";

// Pembantu gerak video alur guru. Semua menerima `d`, detik sejak adegan
// mulai, supaya tiap adegan bisa ditulis sebagai garis waktu dalam detik.

// 0 ke 1 mulai detik `mulai`, mendarat pelan.
export const masuk = (d: number, mulai: number, lama = 0.7) =>
  interpolate(d, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: MENDARAT });

// 0 ke 1 dengan sedikit pantulan, untuk benda yang "muncul".
export const pantul = (d: number, mulai: number, lama = 0.55) =>
  interpolate(d, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: MEMANTUL });

// 0 ke 1 pelan di awal dan akhir, untuk benda yang berpindah.
export const pindah = (d: number, mulai: number, lama = 0.9) =>
  interpolate(d, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: HALUS });

// Gaya muncul sambil naik.
export const naik = (d: number, mulai: number, jarak = 36) => ({
  opacity: interpolate(d, [mulai, mulai + 0.5], [0, 1], JEPIT),
  translate: `0 ${(1 - masuk(d, mulai)) * jarak}px`,
});

// Gaya muncul sambil membesar.
export const tumbuh = (d: number, mulai: number) => ({
  opacity: interpolate(d, [mulai, mulai + 0.25], [0, 1], JEPIT),
  scale: String(0.6 + 0.4 * pantul(d, mulai)),
});

// Campuran dua angka.
export const antara = (t: number, dari: number, ke: number) => dari + (ke - dari) * t;

// Campuran dua warna hex enam digit.
export const warnaAntara = (t: number, dari: string, ke: string) => {
  const urai = (w: string) => [1, 3, 5].map((i) => parseInt(w.slice(i, i + 2), 16));
  const a = urai(dari);
  const b = urai(ke);
  return `rgb(${a.map((v, i) => Math.round(antara(t, v, b[i]))).join(",")})`;
};

// Teks yang terketik huruf demi huruf.
export const ketik = (teks: string, d: number, mulai: number, hurufPerDetik = 20) =>
  teks.slice(0, Math.max(0, Math.floor((d - mulai) * hurufPerDetik)));

export const selesaiKetik = (teks: string, mulai: number, hurufPerDetik = 20) => mulai + teks.length / hurufPerDetik;
