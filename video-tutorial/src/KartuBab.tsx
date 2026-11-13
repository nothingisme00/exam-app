import React from "react";
import { Audio } from "@remotion/media";
import { AbsoluteFill, interpolate, staticFile, useCurrentFrame } from "remotion";
import { Latar } from "./Bingkai";
import { useTema } from "./Tema";
import { FPS, JEPIT, MEMANTUL, MENDARAT } from "./tema";

export const DURASI_KARTU = 3.4;

// Kartu pembuka tiap bagian di video yang berisi lebih dari satu bagian:
// angka, judul, dan deretan titik kemajuan.
export const KartuBab: React.FC<{ nomor: number; jumlah: number; judul: string; mulai?: number }> = ({
  nomor,
  jumlah: JUMLAH_BAB,
  judul,
  mulai = 0,
}) => {
  const frame = useCurrentFrame();
  const tema = useTema();
  // Video dengan banyak bab butuh deret titik yang lebih lebar.
  const LEBAR_TITIK = Math.max(240, (JUMLAH_BAB - 1) * 48);
  const d = frame / FPS;
  const keluar = interpolate(d, [DURASI_KARTU - 0.6, DURASI_KARTU], [0, 1], JEPIT);
  const angka = interpolate(d, [0.1, 0.8], [0, 1], { ...JEPIT, easing: MEMANTUL });
  const judulMasuk = interpolate(d, [0.4, 1.2], [0, 1], { ...JEPIT, easing: MENDARAT });
  const garis = interpolate(d, [0.6, 1.6], [nomor - 2, nomor - 1], { ...JEPIT, easing: MENDARAT });

  return (
    <Latar detikGlobal={(mulai + frame) / FPS}>
      <Audio src={staticFile("suara/desir.wav")} volume={0.4} />
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          color: tema.teks,
          opacity: 1 - keluar,
          translate: `0 ${-24 * keluar}px`,
        }}
      >
        <div
          style={{
            fontSize: 30,
            fontWeight: 600,
            letterSpacing: 1,
            opacity: interpolate(d, [0.2, 0.7], [0, 0.8], JEPIT),
            marginBottom: 34,
          }}
        >
          Bagian {nomor} dari {JUMLAH_BAB}
        </div>
        <div style={{ display: "flex", alignItems: "center", gap: 40 }}>
          <div
            style={{
              width: 150,
              height: 150,
              borderRadius: "50%",
              backgroundColor: tema.keping,
              color: tema.diKeping,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontSize: 80,
              fontWeight: 800,
              scale: String(angka),
              boxShadow: tema.bayangKeping("0 20px 50px rgba(8, 20, 50, 0.35)"),
            }}
          >
            {nomor}
          </div>
          <div style={{ overflow: "hidden", paddingBottom: 8 }}>
            <div
              style={{
                fontSize: 96,
                fontWeight: 800,
                translate: `0 ${(1 - judulMasuk) * 110}px`,
                opacity: judulMasuk,
              }}
            >
              {judul}
            </div>
          </div>
        </div>

        <div style={{ position: "relative", marginTop: 70, width: LEBAR_TITIK + 24, height: 24 }}>
          <div style={{ position: "absolute", left: 12, right: 12, top: 10, height: 4, backgroundColor: tema.redup(0.25), borderRadius: 2 }} />
          <div
            style={{
              position: "absolute",
              left: 12,
              top: 10,
              height: 4,
              width: `${(Math.max(0, garis) / Math.max(1, JUMLAH_BAB - 1)) * LEBAR_TITIK}px`,
              backgroundColor: tema.keping,
              borderRadius: 2,
            }}
          />
          {Array.from({ length: JUMLAH_BAB }, (_, i) => {
            const selesai = i < nomor - 1;
            const kini = i === nomor - 1;
            const nyala = kini ? interpolate(d, [1.2, 1.6], [0, 1], { ...JEPIT, easing: MEMANTUL }) : 0;
            return (
              <div
                key={i}
                style={{
                  position: "absolute",
                  left: (i / Math.max(1, JUMLAH_BAB - 1)) * LEBAR_TITIK,
                  top: 0,
                  width: 24,
                  height: 24,
                  borderRadius: "50%",
                  backgroundColor: selesai || nyala > 0.5 ? tema.keping : tema.mati,
                  border: `3px solid ${tema.keping}`,
                  opacity: selesai || kini ? 1 : 0.45,
                  scale: kini ? String(1 + 0.35 * nyala) : "1",
                  boxShadow: kini ? `0 0 0 ${10 * nyala}px ${tema.redup(0.18)}` : undefined,
                }}
              />
            );
          })}
        </div>
      </AbsoluteFill>
    </Latar>
  );
};
