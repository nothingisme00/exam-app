// Menyusun src/kotak.ts dari alat/kotak.json hasil tangkap.mjs.
//   node video-tutorial/alat/tulis-kotak.mjs
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const DIR = path.dirname(fileURLToPath(import.meta.url));
const ukuran = JSON.parse(fs.readFileSync(path.join(DIR, "kotak.json"), "utf8"));

// Kotak yang tidak bisa diukur dari satu elemen, ditimpa dari tangkapan.
const TIMPA = {
  P: { pitaKeluar: { x: 16, y: 117, w: 328, h: 118 } },
};

// Kotak yang lebih tinggi dari layar dipotong ke tinggi layar.
const TINGGI = { K: 768, P: 740 };

const baris = (kelompok) => {
  const isi = { ...ukuran[kelompok], ...(TIMPA[kelompok] ?? {}) };
  return Object.entries(isi)
    .filter(([nama]) => !/^pilihan\d$/.test(nama))
    .map(([nama, k]) => {
      const h = Math.min(k.h, TINGGI[kelompok] - k.y - 4);
      return `  ${nama}: { x: ${k.x}, y: ${k.y}, w: ${k.w}, h: ${h} },`;
    })
    .join("\n");
};

const p0 = ukuran.K.pilihan0;
const jarak = ukuran.K.pilihan1.y - p0.y;

fs.writeFileSync(
  path.join(DIR, "../src/kotak.ts"),
  `// Letak tombol dan isian di tangkapan layar, dalam piksel CSS.
// Layar laptop 1366x768, layar HP pengawas 360x740. Berkas ini disusun
// alat/tulis-kotak.mjs dari ukuran getBoundingClientRect yang dicatat
// alat/tangkap.mjs, jadi jangan diubah tangan. Ambil ulang tangkapannya.
export type Kotak = { x: number; y: number; w: number; h: number };

export const K = {
${baris("K")}
  pilihan: (urut: number) => ({ x: ${p0.x}, y: ${p0.y} + urut * ${jarak}, w: ${p0.w}, h: ${p0.h} }),
} as const;

// Layar HP pengawas.
export const P = {
${baris("P")}
} as const;

export const tengah = (k: Kotak) => ({ x: k.x + k.w / 2, y: k.y + k.h / 2 });
`,
);
console.log("src/kotak.ts ditulis");
