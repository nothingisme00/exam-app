import { loadFont } from "@remotion/fonts";
import { Easing, staticFile } from "remotion";

// Huruf dan warna sama dengan aplikasi: Inter dan biru merek-700.
loadFont({ family: "Inter", url: staticFile("huruf/inter.woff2"), weight: "100 900" });
loadFont({ family: "Inter", url: staticFile("huruf/inter-ext.woff2"), weight: "100 900" });

export const HURUF = "Inter, sans-serif";
export const FPS = 30;

export const WARNA = {
  merek50: "#eef4fc",
  merek100: "#d9e6f8",
  merek200: "#b3cdf0",
  merek600: "#3a74cc",
  merek700: "#2a62b8",
  merek800: "#1f4f99",
  merek900: "#183f7a",
  tinta: "#0f172a",
};

// Tangkapan layar 1366x768 piksel CSS, tampil di jendela 1536x864.
export const LEBAR_LAYAR = 1366;
export const TINGGI_LAYAR = 768;

export const JENDELA = { x: 192, y: 26, lebar: 1536, tinggi: 864, kepala: 40 };
export const SKALA = JENDELA.lebar / LEBAR_LAYAR;

// Pelan di awal dan di akhir, dipakai semua gerak kamera dan kursor.
export const HALUS = Easing.bezier(0.65, 0, 0.35, 1);
export const MENDARAT = Easing.bezier(0.16, 1, 0.3, 1);
export const MEMANTUL = Easing.bezier(0.34, 1.45, 0.64, 1);
export const JEPIT = { extrapolateLeft: "clamp", extrapolateRight: "clamp" } as const;
