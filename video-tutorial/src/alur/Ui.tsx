import React from "react";
import { Audio } from "@remotion/media";
import { interpolate, Sequence, staticFile } from "remotion";
import { Ikon, NamaIkon } from "../Ikon";
import { FPS, HALUS, JEPIT, WARNA } from "../tema";

// Tiruan komponen aplikasi untuk video: bentuk dan warnanya sama dengan
// resources/css/app.css, ukurannya diperbesar supaya terbaca dari jauh.

export const ABU = {
  50: "#f8fafc",
  100: "#f1f5f9",
  200: "#e2e8f0",
  300: "#cbd5e1",
  400: "#94a3b8",
  500: "#64748b",
  600: "#475569",
  700: "#334155",
  900: "#0f172a",
};

// Warna keadaan, sama dengan lencana dan kartu siswa di papan pantau.
export const NADA = {
  hijau: { latar: "#ecfdf5", garis: "#a7f3d0", teks: "#047857", pekat: "#059669" },
  kuning: { latar: "#fffbeb", garis: "#fde68a", teks: "#b45309", pekat: "#d97706" },
  merah: { latar: "#fff1f2", garis: "#fecdd3", teks: "#be123c", pekat: "#e11d48" },
  biru: { latar: "#eff6ff", garis: "#bfdbfe", teks: "#1d4ed8", pekat: "#2563eb" },
  abu: { latar: ABU[100], garis: ABU[200], teks: ABU[600], pekat: ABU[500] },
  merek: { latar: WARNA.merek50, garis: WARNA.merek200, teks: WARNA.merek800, pekat: WARNA.merek700 },
};
export type NamaNada = keyof typeof NADA;

export const BAYANG = "0 34px 80px rgba(8, 20, 50, 0.42)";

export const Kartu: React.FC<{ style?: React.CSSProperties; children?: React.ReactNode }> = ({ style, children }) => (
  <div
    style={{
      backgroundColor: "#ffffff",
      border: `3px solid ${ABU[200]}`,
      borderRadius: 18,
      boxShadow: BAYANG,
      color: ABU[900],
      padding: 36,
      ...style,
    }}
  >
    {children}
  </div>
);

export const Label: React.FC<{ children: React.ReactNode; style?: React.CSSProperties }> = ({ children, style }) => (
  <div style={{ fontSize: 26, fontWeight: 600, color: ABU[500], marginBottom: 12, ...style }}>{children}</div>
);

// Sedikit mengecil saat diklik pada detik `t`.
export const tekan = (d: number, t: number) =>
  String(1 - 0.07 * interpolate(d, [t, t + 0.1, t + 0.32], [0, 1, 0], JEPIT));

export const Tombol: React.FC<{
  teks: string;
  jenis?: "utama" | "sekunder" | "bahaya";
  nyala?: number;
  ikon?: NamaIkon;
  skala?: string;
  style?: React.CSSProperties;
}> = ({ teks, jenis = "utama", nyala = 1, ikon, skala = "1", style }) => {
  const utama = jenis === "utama";
  const warna = utama ? "#ffffff" : jenis === "bahaya" ? "#b91c1c" : ABU[700];
  return (
    <div
      style={{
        display: "inline-flex",
        alignItems: "center",
        justifyContent: "center",
        gap: 14,
        height: 76,
        padding: "0 34px",
        borderRadius: 14,
        fontSize: 30,
        fontWeight: 600,
        whiteSpace: "nowrap",
        backgroundColor: utama ? WARNA.merek700 : "#ffffff",
        border: utama ? "none" : `3px solid ${jenis === "bahaya" ? "#fecaca" : ABU[300]}`,
        color: warna,
        opacity: 0.4 + 0.6 * nyala,
        scale: skala,
        ...style,
      }}
    >
      {ikon ? <Ikon nama={ikon} ukuran={32} warna={warna} tebal={2.2} /> : null}
      {teks}
    </div>
  );
};

export const Lencana: React.FC<{ teks: string; nada?: NamaNada; style?: React.CSSProperties }> = ({
  teks,
  nada = "abu",
  style,
}) => (
  <div
    style={{
      display: "inline-flex",
      alignItems: "center",
      height: 44,
      padding: "0 16px",
      borderRadius: 10,
      fontSize: 24,
      fontWeight: 600,
      whiteSpace: "nowrap",
      backgroundColor: NADA[nada].latar,
      border: `2px solid ${NADA[nada].garis}`,
      color: NADA[nada].teks,
      ...style,
    }}
  >
    {teks}
  </div>
);

// Kotak centang. `nyala` 0 sampai 1.
export const Centang: React.FC<{ nyala: number; ukuran?: number; bulat?: boolean }> = ({
  nyala,
  ukuran = 44,
  bulat = false,
}) => (
  <div
    style={{
      width: ukuran,
      height: ukuran,
      flexShrink: 0,
      borderRadius: bulat ? "50%" : 10,
      border: `3px solid ${nyala > 0.5 ? WARNA.merek700 : ABU[300]}`,
      backgroundColor: nyala > 0.5 ? WARNA.merek700 : "#ffffff",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
    }}
  >
    <Ikon nama="centang" ukuran={ukuran * 0.62} tebal={3.4} gores={nyala} />
  </div>
);

// Batang kemajuan.
export const Batang: React.FC<{ isi: number; warna?: string; tinggi?: number; style?: React.CSSProperties }> = ({
  isi,
  warna = WARNA.merek700,
  tinggi = 16,
  style,
}) => (
  <div style={{ height: tinggi, borderRadius: tinggi, backgroundColor: ABU[200], overflow: "hidden", ...style }}>
    <div style={{ width: `${Math.max(0, Math.min(1, isi)) * 100}%`, height: "100%", borderRadius: tinggi, backgroundColor: warna }} />
  </div>
);

// Gambar HP. Isinya digambar di layar putih di dalamnya.
export const BingkaiHp: React.FC<{
  lebar?: number;
  tinggi?: number;
  style?: React.CSSProperties;
  children?: React.ReactNode;
}> = ({ lebar = 380, tinggi = 720, style, children }) => (
  <div
    style={{
      width: lebar,
      height: tinggi,
      flexShrink: 0,
      padding: 14,
      borderRadius: 54,
      backgroundColor: ABU[900],
      boxShadow: `${BAYANG}, 0 0 0 2px rgba(255,255,255,0.18)`,
      ...style,
    }}
  >
    <div
      style={{
        position: "relative",
        width: "100%",
        height: "100%",
        borderRadius: 40,
        overflow: "hidden",
        backgroundColor: "#f3f5f9",
        color: ABU[900],
      }}
    >
      {children}
    </div>
  </div>
);

export type TitikKursor = { t: number; x: number; y: number; klik?: boolean };

const LAMA_GERAK = 0.75;

// Kursor yang tiba di tiap titik tepat pada detik `t`, lalu mengeklik kalau
// diminta. Letaknya dalam piksel kotak adegan.
export const Kursor: React.FC<{ d: number; jalur: TitikKursor[]; hilang?: number }> = ({ d, jalur, hilang }) => {
  let x = jalur[0].x;
  let y = jalur[0].y;
  for (let i = 1; i < jalur.length; i++) {
    const p = interpolate(d, [jalur[i].t - LAMA_GERAK, jalur[i].t], [0, 1], { ...JEPIT, easing: HALUS });
    x += (jalur[i].x - jalur[i - 1].x) * p;
    y += (jalur[i].y - jalur[i - 1].y) * p;
  }
  const klik = jalur.filter((p) => p.klik);
  const tekanan = klik.reduce((n, p) => n + interpolate(d, [p.t, p.t + 0.1, p.t + 0.3], [0, 1, 0], JEPIT), 0);
  const tampak =
    interpolate(d, [jalur[0].t, jalur[0].t + 0.4], [0, 1], JEPIT) *
    (hilang === undefined ? 1 : interpolate(d, [hilang, hilang + 0.4], [1, 0], JEPIT));

  return (
    <>
      {klik.map((p) => (
        <React.Fragment key={p.t}>
          <div
            style={{
              position: "absolute",
              left: p.x - 60,
              top: p.y - 60,
              width: 120,
              height: 120,
              borderRadius: "50%",
              border: `5px solid ${WARNA.merek600}`,
              opacity: interpolate(d, [p.t + 0.05, p.t + 0.15, p.t + 0.7], [0, 0.9, 0], JEPIT),
              scale: String(interpolate(d, [p.t + 0.05, p.t + 0.7], [0.2, 1], JEPIT)),
              pointerEvents: "none",
            }}
          />
          <Sequence from={Math.round((p.t + 0.05) * FPS)} durationInFrames={20} layout="none">
            <Audio src={staticFile("suara/klik.wav")} volume={0.5} />
          </Sequence>
        </React.Fragment>
      ))}
      <svg
        width={54}
        height={54}
        viewBox="0 0 24 24"
        style={{
          position: "absolute",
          left: x - 8,
          top: y - 4,
          opacity: tampak,
          scale: String(1 - 0.16 * tekanan),
          filter: "drop-shadow(0 6px 10px rgba(8,20,50,0.4))",
        }}
      >
        <path d="M5 3l14 8-6 1.6L10.4 19z" fill="#ffffff" stroke={ABU[900]} strokeWidth={1.6} strokeLinejoin="round" />
      </svg>
    </>
  );
};
