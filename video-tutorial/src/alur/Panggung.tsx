import React from "react";
import { AbsoluteFill, interpolate, useCurrentFrame } from "remotion";
import { Latar } from "../Bingkai";
import { Ikon } from "../Ikon";
import { FPS, JEPIT, WARNA } from "../tema";
import { naik, pantul } from "./gerak";
import type { NaskahBagian } from "./naskah";

// Kerangka satu adegan: nama bagian dan langkah di kiri, gambar bergerak di
// kanan, titik kemajuan di bawah. `children` menerima kotak 1040x830.
export const Panggung: React.FC<{
  bagian: NaskahBagian;
  urut: number;
  mulai?: number;
  children: React.ReactNode;
}> = ({ bagian, urut, mulai = 0, children }) => {
  const frame = useCurrentFrame();
  const d = frame / FPS;
  const adegan = bagian.adegan[urut];

  return (
    <Latar detikGlobal={(mulai + frame) / FPS}>
      <AbsoluteFill style={{ color: "#ffffff" }}>
        <div style={{ position: "absolute", left: 96, top: 92, display: "flex", alignItems: "center", gap: 20 }}>
          <div
            style={{
              width: 68,
              height: 68,
              borderRadius: "50%",
              backgroundColor: "#ffffff",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              scale: String(0.5 + 0.5 * pantul(d, 0.05)),
            }}
          >
            <Ikon nama={bagian.ikon} ukuran={38} warna={WARNA.merek700} tebal={2.2} />
          </div>
          <div style={{ fontSize: 32, fontWeight: 700, ...naik(d, 0.1, 0) }}>
            Bagian {bagian.nomor} · {bagian.nama}
          </div>
        </div>

        <div style={{ position: "absolute", left: 96, top: 250, width: 650 }}>
          <div style={{ fontSize: 30, fontWeight: 600, ...naik(d, 0.2, 20), marginBottom: 20 }}>
            <span style={{ opacity: 0.8 }}>
              Langkah {urut + 1} dari {bagian.adegan.length}
            </span>
          </div>
          <div style={{ fontSize: 80, fontWeight: 800, lineHeight: 1.08, letterSpacing: -1.5, ...naik(d, 0.3) }}>
            {adegan.judul}
          </div>
          <div
            style={{
              width: interpolate(d, [0.7, 1.4], [0, 120], JEPIT),
              height: 8,
              borderRadius: 8,
              backgroundColor: "#ffffff",
              margin: "36px 0",
              opacity: 0.9,
            }}
          />
          <div style={{ fontSize: 42, fontWeight: 500, lineHeight: 1.36, ...naik(d, 0.8, 24) }}>
            <span style={{ opacity: 0.94 }}>{adegan.teks}</span>
          </div>
        </div>

        <div style={{ position: "absolute", left: 96, bottom: 84, display: "flex", gap: 12 }}>
          {bagian.adegan.map((a, i) => (
            <div
              key={a.id}
              style={{
                width: i === urut ? 120 : 28,
                height: 12,
                borderRadius: 12,
                backgroundColor: i < urut ? "#ffffff" : "rgba(255,255,255,0.28)",
                overflow: "hidden",
              }}
            >
              {i === urut ? (
                <div
                  style={{
                    width: `${interpolate(d, [0, adegan.lama], [0, 100], JEPIT)}%`,
                    height: "100%",
                    backgroundColor: "#ffffff",
                  }}
                />
              ) : null}
            </div>
          ))}
        </div>

        <div
          style={{
            position: "absolute",
            left: 800,
            top: 125,
            width: 1040,
            height: 830,
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
          }}
        >
          {children}
        </div>
      </AbsoluteFill>
    </Latar>
  );
};
