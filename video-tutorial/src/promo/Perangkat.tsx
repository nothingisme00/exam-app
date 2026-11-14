import React from "react";
import { Img, interpolate, staticFile } from "remotion";
import { JEPIT, WARNA } from "../tema";
import type { Layar } from "./naskah";
import { KETUK } from "./naskah";

// Perangkat di video promosi selalu diam sesudah masuk. Tidak ada zoom atau
// geser pelan di atas tangkapan, karena tulisan kecil di tangkapan tampak
// bergetar saat posisinya berubah sedikit demi sedikit tiap bingkai.

const BAYANG = "0 24px 64px rgba(15, 23, 42, 0.16), 0 0 0 2px #e2e8f0";

// Tangkapan yang bertumpuk. Yang berikutnya memudar masuk di atasnya.
const Tumpukan: React.FC<{ layar: Layar[]; f: number; lebar: number; tinggi: number }> = ({ layar, f, lebar, tinggi }) => (
  <div style={{ position: "relative", width: lebar, height: tinggi, overflow: "hidden", backgroundColor: "#ffffff" }}>
    {layar.map((l, i) => (
      <Img
        key={l.src}
        src={staticFile(`layar/${l.src}.png`)}
        style={{
          position: "absolute",
          left: 0,
          top: 0,
          width: lebar,
          height: tinggi,
          opacity: i === 0 ? 1 : interpolate(f, [l.mulai * KETUK, l.mulai * KETUK + 8], [0, 1], JEPIT),
        }}
      />
    ))}
  </div>
);

export const LAPTOP = { lebar: 1040, tinggi: 585, kepala: 40 };

export const Laptop: React.FC<{ layar: Layar[]; alamat: string; f: number; style?: React.CSSProperties }> = ({
  layar,
  alamat,
  f,
  style,
}) => (
  <div
    style={{
      position: "absolute",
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

const TEPI = 14;

export const Hp: React.FC<{ layar: Layar[]; f: number; tinggi: number; style?: React.CSSProperties }> = ({
  layar,
  f,
  tinggi,
  style,
}) => {
  const lebar = Math.round((tinggi * 360) / 740);
  return (
    <div
      style={{
        position: "absolute",
        width: lebar + TEPI * 2,
        height: tinggi + TEPI * 2,
        borderRadius: 48,
        backgroundColor: WARNA.tinta,
        padding: TEPI,
        boxShadow: BAYANG,
        ...style,
      }}
    >
      <div style={{ borderRadius: 34, overflow: "hidden" }}>
        <Tumpukan layar={layar} f={f} lebar={lebar} tinggi={tinggi} />
      </div>
    </div>
  );
};

export const lebarHp = (tinggi: number) => Math.round((tinggi * 360) / 740) + TEPI * 2;
