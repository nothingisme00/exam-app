import React from "react";
import { Easing, Img, interpolate, staticFile } from "remotion";
import { JEPIT, WARNA } from "../tema";
import type { Di, Layar, Perangkat } from "./naskah";
import { KETUK } from "./naskah";

// Perangkat di video promosi selalu diam sesudah masuk. Tidak ada zoom atau
// geser pelan di atas tangkapan, karena tulisan kecil di tangkapan tampak
// bergetar saat posisinya berubah sedikit demi sedikit tiap bingkai.
// Pergantian layar didorong (16 bingkai) lalu diam di piksel bulat.

const BAYANG = "0 24px 64px rgba(15, 23, 42, 0.16), 0 0 0 2px #e2e8f0";
const LAMA_DORONG = 16;
const MENDARAT = Easing.bezier(0.16, 1, 0.3, 1);

const majuLayar = (f: number, l: Layar) =>
  interpolate(f, [l.mulai * KETUK, l.mulai * KETUK + (l.masuk === "pudar" ? 8 : LAMA_DORONG)], [0, 1], {
    ...JEPIT,
    easing: MENDARAT,
  });

// Tangkapan yang bertumpuk. Yang berikutnya didorong masuk dari kanan, atau
// memudar di atasnya kalau halamannya sama.
const Tumpukan: React.FC<{ layar: Layar[]; f: number; lebar: number; tinggi: number }> = ({ layar, f, lebar, tinggi }) => (
  <div style={{ position: "relative", width: lebar, height: tinggi, overflow: "hidden", backgroundColor: "#ffffff" }}>
    {layar.map((l, i) => {
      const p = i === 0 ? 1 : majuLayar(f, l);
      const berikut = layar[i + 1];
      const didorong = berikut && berikut.masuk !== "pudar" ? majuLayar(f, berikut) : 0;
      const geser = l.masuk === "pudar" || i === 0 ? 0 : (1 - p) * lebar;
      return (
        <Img
          key={l.src}
          src={staticFile(`layar/${l.src}.png`)}
          style={{
            position: "absolute",
            left: 0,
            top: 0,
            width: lebar,
            height: tinggi,
            opacity: l.masuk === "pudar" && i > 0 ? p : f >= l.mulai * KETUK || i === 0 ? 1 : 0,
            translate: `${Math.round(geser - didorong * lebar * 0.3)}px 0px`,
          }}
        />
      );
    })}
  </div>
);

export const LAPTOP = { lebar: 1040, tinggi: 585, kepala: 40, kiri: 800, atas: 228 };
const TEPI = 14;
export const HP_TUNGGAL = 820;
export const HP_GANDA = 740;
const TENGAH_KANAN = 1290;
const JARAK_HP = 60;
const SUDUT_HP = "34px";

export const lebarHp = (tinggi: number) => Math.round((tinggi * 360) / 740);

// Letak layar (bukan bingkai) tiap perangkat di video, dan skala dari piksel
// CSS tangkapan ke piksel video. Kursor, lensa, dan sorotan memakai ini.
// `sudut` lengkung sudut layarnya, untuk peredup yang menutup layar itu.
export type Letak = { x: number; y: number; skala: number; lebar: number; tinggi: number; sudut: string };

export const masukPerangkat = (f: number, mulai: number) =>
  interpolate(f, [mulai, mulai + 20], [0, 1], { ...JEPIT, easing: MENDARAT });

export function letak(p: Perangkat, di: Di, f: number): Letak {
  if (p.jenis === "laptop") {
    return { x: LAPTOP.kiri, y: LAPTOP.atas + LAPTOP.kepala, skala: LAPTOP.lebar / 1366, lebar: LAPTOP.lebar, tinggi: LAPTOP.tinggi, sudut: "0 0 14px 14px" };
  }
  if (p.jenis === "hp") {
    const lebar = lebarHp(HP_TUNGGAL);
    const bingkaiKiri = Math.round(TENGAH_KANAN - (lebar + TEPI * 2) / 2);
    return { x: bingkaiKiri + TEPI, y: 540 - HP_TUNGGAL / 2, skala: HP_TUNGGAL / 740, lebar, tinggi: HP_TUNGGAL, sudut: SUDUT_HP };
  }
  const lebar = lebarHp(HP_GANDA);
  const bingkai = lebar + TEPI * 2;
  const y = 540 - HP_GANDA / 2 + 24;
  if (di === "kanan") {
    return { x: TENGAH_KANAN + JARAK_HP / 2 + TEPI, y, skala: HP_GANDA / 740, lebar, tinggi: HP_GANDA, sudut: SUDUT_HP };
  }
  // HP kiri mulai di tengah, lalu bergeser ke kiri saat HP kanan masuk.
  const kedua = masukPerangkat(f, p.masukKedua * KETUK);
  const tengah = TENGAH_KANAN - bingkai / 2;
  const akhir = TENGAH_KANAN - bingkai - JARAK_HP / 2;
  return { x: Math.round(tengah + (akhir - tengah) * kedua) + TEPI, y, skala: HP_GANDA / 740, lebar, tinggi: HP_GANDA, sudut: SUDUT_HP };
}

export const Laptop: React.FC<{ layar: Layar[]; alamat: string; f: number; style?: React.CSSProperties }> = ({
  layar,
  alamat,
  f,
  style,
}) => (
  <div
    style={{
      position: "absolute",
      left: LAPTOP.kiri,
      top: LAPTOP.atas,
      width: LAPTOP.lebar,
      borderRadius: 14,
      overflow: "hidden",
      backgroundColor: "#ffffff",
      boxShadow: BAYANG,
      ...style,
    }}
  >
    <div
      style={{
        height: LAPTOP.kepala,
        backgroundColor: "#eef2f7",
        display: "flex",
        alignItems: "center",
        gap: 8,
        padding: "0 16px",
      }}
    >
      {["#f87171", "#fbbf24", "#34d399"].map((w) => (
        <div key={w} style={{ width: 12, height: 12, borderRadius: "50%", backgroundColor: w }} />
      ))}
      <div
        style={{
          marginLeft: 16,
          width: 420,
          height: 24,
          borderRadius: 8,
          backgroundColor: "#ffffff",
          display: "flex",
          alignItems: "center",
          padding: "0 12px",
          fontSize: 14,
          color: "#64748b",
        }}
      >
        {alamat}
      </div>
    </div>
    <Tumpukan layar={layar} f={f} lebar={LAPTOP.lebar} tinggi={LAPTOP.tinggi} />
  </div>
);

// `l` letak layarnya dari `letak`, bingkai HP digambar di sekelilingnya.
export const Hp: React.FC<{ layar: Layar[]; f: number; l: Letak; style?: React.CSSProperties }> = ({ layar, f, l, style }) => (
  <div
    style={{
      position: "absolute",
      left: l.x - TEPI,
      top: l.y - TEPI,
      width: l.lebar + TEPI * 2,
      height: l.tinggi + TEPI * 2,
      borderRadius: 48,
      backgroundColor: WARNA.tinta,
      padding: TEPI,
      boxShadow: BAYANG,
      ...style,
    }}
  >
    <div style={{ borderRadius: 34, overflow: "hidden" }}>
      <Tumpukan layar={layar} f={f} lebar={l.lebar} tinggi={l.tinggi} />
    </div>
  </div>
);
