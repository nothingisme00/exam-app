import { loadFont } from "@remotion/fonts";
import { Easing, staticFile } from "remotion";

// Huruf dan warna sama dengan aplikasi: Inter dan biru merek-700.
loadFont({ family: "Inter", url: staticFile("huruf/inter.woff2"), weight: "100 900" });
loadFont({ family: "Inter", url: staticFile("huruf/inter-ext.woff2"), weight: "100 900" });

export const HURUF = "Inter, sans-serif";

// Google Sans untuk tiga video utama berlatar putih. Tebalnya 400 sampai 700,
// jadi judul yang meminta 800 tampil 700.
loadFont({ family: "Google Sans", url: staticFile("huruf/google-sans-latin.woff2"), weight: "400 700" });
loadFont({ family: "Google Sans", url: staticFile("huruf/google-sans-latin-ext.woff2"), weight: "400 700" });
export const HURUF_SANS = '"Google Sans", sans-serif';
export const FPS = 30;
export const SILANG = 20; // bingkai saling pudar antar bagian

export const WARNA = {
  merek50: "#eef4fc",
  merek100: "#d9e6f8",
  merek200: "#b3cdf0",
  merek600: "#3a74cc",
  merek700: "#2a62b8",
  merek800: "#1f4f99",
  merek900: "#183f7a",
  tinta: "#0f172a",
  hijau: "#059669",
};

// Ukuran tangkapan layar dalam piksel CSS.
export const LAYAR = {
  laptop: { lebar: 1366, tinggi: 768 },
  hp: { lebar: 360, tinggi: 740 },
} as const;
export type Perangkat = keyof typeof LAYAR;

// Layar laptop tampil di jendela 1536x864.
export const LEBAR_LAYAR = LAYAR.laptop.lebar;
export const TINGGI_LAYAR = LAYAR.laptop.tinggi;
export const JENDELA = { x: 192, y: 26, lebar: 1536, tinggi: 864, kepala: 40 };
export const SKALA = JENDELA.lebar / LEBAR_LAYAR;

// Layar HP tampil utuh di gambar HP sebelah kiri, dan bagian yang sedang
// dibahas diperbesar di lensa sebelah kanan.
export const HP = { x: 268, y: 44, tinggi: 864 };
export const SKALA_HP = HP.tinggi / LAYAR.hp.tinggi;
export const LENSA = { x: 800, y: 262, lebar: 928, tinggi: 650 };

// Pelan di awal dan di akhir, dipakai semua gerak kamera dan kursor.
export const HALUS = Easing.bezier(0.65, 0, 0.35, 1);
export const MENDARAT = Easing.bezier(0.16, 1, 0.3, 1);
export const MEMANTUL = Easing.bezier(0.34, 1.45, 0.64, 1);
export const JEPIT = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
