import React from "react";
import { AbsoluteFill, interpolate, useCurrentFrame } from "remotion";
import { Latar } from "./Bingkai";
import { FPS, JEPIT, MEMANTUL, MENDARAT, WARNA } from "./tema";

export const DURASI_PEMBUKA = 6.5;
export const DURASI_PENUTUP = 13;

const naik = (d: number, mulai: number, jarak = 30) => ({
  opacity: interpolate(d, [mulai, mulai + 0.7], [0, 1], JEPIT),
  translate: `0 ${interpolate(d, [mulai, mulai + 0.8], [jarak, 0], { ...JEPIT, easing: MENDARAT })}px`,
});

// Ubin ikon rumah, sama dengan ubin di layar masuk aplikasi.
const Ubin: React.FC<{ skala: number }> = ({ skala }) => (
  <div
    style={{
      width: 132,
      height: 132,
      borderRadius: 30,
      backgroundColor: "rgba(255,255,255,0.16)",
      border: "2px solid rgba(255,255,255,0.35)",
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
      scale: String(skala),
    }}
  >
    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#ffffff" strokeWidth="1.8" strokeLinejoin="round">
      <path d="M3 10.5 12 3l9 7.5V21H3z" />
      <path d="M9.5 21v-6h5v6" />
    </svg>
  </div>
);

export const Pembuka: React.FC = () => {
  const frame = useCurrentFrame();
  const d = frame / FPS;
  const judul = ["Cara", "memakai", "Ujian", "Sekolah"];
  const pil = ["Tulis soal", "Kirim ke operator", "Koreksi esai", "Rekap nilai"];
  return (
    <Latar detikGlobal={d}>
      <AbsoluteFill style={{ justifyContent: "center", alignItems: "center", color: "#ffffff" }}>
        <Ubin skala={interpolate(d, [0.2, 1.0], [0, 1], { ...JEPIT, easing: MEMANTUL })} />
        <div style={{ ...naik(d, 0.9), fontSize: 36, fontWeight: 600, opacity: 0.85, marginTop: 40 }}>
          Panduan untuk guru
        </div>
        <div style={{ display: "flex", gap: 28, marginTop: 14, fontSize: 112, fontWeight: 800 }}>
          {judul.map((kata, i) => (
            <div key={kata} style={naik(d, 1.3 + i * 0.16, 50)}>
              {kata}
            </div>
          ))}
        </div>
        <div style={{ display: "flex", gap: 18, marginTop: 46 }}>
          {pil.map((teks, i) => (
            <div
              key={teks}
              style={{
                ...naik(d, 2.6 + i * 0.22, 20),
                fontSize: 30,
                fontWeight: 600,
                padding: "12px 26px",
                borderRadius: 999,
                backgroundColor: "rgba(255,255,255,0.14)",
                border: "1.5px solid rgba(255,255,255,0.3)",
              }}
            >
              {teks}
            </div>
          ))}
        </div>
      </AbsoluteFill>
    </Latar>
  );
};

const LANGKAH = [
  "Paket ujian, lalu Paket baru",
  "Tulis soal, tekan Soal selanjutnya",
  "Kalau sudah lengkap, tekan Kirim",
  "Sesudah ujian, Koreksi esai dan Rekap nilai",
];

// Centang yang tergambar garis demi garis.
const Centang: React.FC<{ d: number; mulai: number }> = ({ d, mulai }) => {
  const bulat = interpolate(d, [mulai, mulai + 0.5], [0, 1], { ...JEPIT, easing: MEMANTUL });
  const gores = interpolate(d, [mulai + 0.3, mulai + 0.8], [1, 0], { ...JEPIT, easing: MENDARAT });
  return (
    <div
      style={{
        width: 68,
        height: 68,
        flexShrink: 0,
        borderRadius: "50%",
        backgroundColor: "#ffffff",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        scale: String(bulat),
      }}
    >
      <svg width="36" height="36" viewBox="0 0 24 24">
        <path
          d="M5 12.5 10 17.5 19 7.5"
          fill="none"
          stroke={WARNA.merek700}
          strokeWidth="3"
          strokeLinecap="round"
          strokeLinejoin="round"
          pathLength={1}
          strokeDasharray={1}
          strokeDashoffset={gores}
        />
      </svg>
    </div>
  );
};

export const Penutup: React.FC<{ mulai?: number }> = ({ mulai = 0 }) => {
  const frame = useCurrentFrame();
  const d = frame / FPS;
  const ganti = interpolate(d, [7.4, 8.2], [0, 1], { ...JEPIT, easing: MENDARAT });
  return (
    <Latar detikGlobal={(mulai + frame) / FPS}>
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          color: "#ffffff",
          opacity: 1 - ganti,
          translate: `0 ${-30 * ganti}px`,
        }}
      >
        <div style={{ width: 1180 }}>
          <div style={{ ...naik(d, 0.3), fontSize: 72, fontWeight: 800, marginBottom: 48 }}>Ringkasnya</div>
          {LANGKAH.map((teks, i) => (
            <div key={teks} style={{ display: "flex", alignItems: "center", gap: 30, marginBottom: 28 }}>
              <Centang d={d} mulai={1.0 + i * 1.1} />
              <div style={{ ...naik(d, 1.2 + i * 1.1, 0), fontSize: 50, fontWeight: 600 }}>{teks}</div>
            </div>
          ))}
        </div>
      </AbsoluteFill>
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          color: "#ffffff",
          opacity: ganti,
          translate: `0 ${30 * (1 - ganti)}px`,
        }}
      >
        <Ubin skala={interpolate(d, [7.6, 8.4], [0.6, 1], { ...JEPIT, easing: MEMANTUL })} />
        <div style={{ fontSize: 88, fontWeight: 800, marginTop: 40 }}>Selamat mencoba</div>
        <div style={{ fontSize: 40, fontWeight: 500, marginTop: 18, opacity: 0.88 }}>
          Kalau bingung, tanyakan ke operator sekolah.
        </div>
      </AbsoluteFill>
    </Latar>
  );
};
