import React from "react";
import { AbsoluteFill, interpolate, useCurrentFrame } from "remotion";
import { Latar } from "./Bingkai";
import { Ikon } from "./Ikon";
import { useTema } from "./Tema";
import { FPS, JEPIT, MEMANTUL, MENDARAT } from "./tema";

const JEDA_BARIS = 1.0;
const LAMA_KARTU = 4.6;

// Ringkasan tampil satu baris per detik, lalu berganti kartu penutup.
const gantiPada = (jumlah: number) => 1.2 + jumlah * JEDA_BARIS + 2.2;
export const durasiPenutup = (jumlah: number) => gantiPada(jumlah) + LAMA_KARTU;

const naik = (d: number, mulai: number, jarak = 30) => ({
  opacity: interpolate(d, [mulai, mulai + 0.7], [0, 1], JEPIT),
  translate: `0 ${interpolate(d, [mulai, mulai + 0.8], [jarak, 0], { ...JEPIT, easing: MENDARAT })}px`,
});

// Centang yang tergambar garis demi garis.
const Centang: React.FC<{ d: number; mulai: number }> = ({ d, mulai }) => {
  const bulat = interpolate(d, [mulai, mulai + 0.5], [0, 1], { ...JEPIT, easing: MEMANTUL });
  const tema = useTema();
  return (
    <div
      style={{
        width: 68,
        height: 68,
        flexShrink: 0,
        borderRadius: "50%",
        backgroundColor: tema.keping,
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        scale: String(bulat),
      }}
    >
      <Ikon
        nama="centang"
        ukuran={38}
        warna={tema.diKeping}
        tebal={3}
        gores={interpolate(d, [mulai + 0.3, mulai + 0.8], [0, 1], { ...JEPIT, easing: MENDARAT })}
      />
    </div>
  );
};

// Penutup tiap video: ringkasan bercentang, lalu video berikutnya. Video
// terakhir ditutup ucapan, bukan video berikutnya.
export const Penutup: React.FC<{ ringkas: string[]; berikut?: { nomor: number; judul: string }; mulai?: number }> = ({
  ringkas,
  berikut,
  mulai = 0,
}) => {
  const frame = useCurrentFrame();
  const tema = useTema();
  const d = frame / FPS;
  const t = gantiPada(ringkas.length);
  const ganti = interpolate(d, [t, t + 0.8], [0, 1], { ...JEPIT, easing: MENDARAT });
  const pop = interpolate(d, [t + 0.2, t + 1.0], [0.6, 1], { ...JEPIT, easing: MEMANTUL });

  return (
    <Latar detikGlobal={(mulai + frame) / FPS}>
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          color: tema.teks,
          opacity: 1 - ganti,
          translate: `0 ${-30 * ganti}px`,
        }}
      >
        <div style={{ width: 1280 }}>
          <div style={{ ...naik(d, 0.3), fontSize: 72, fontWeight: 800, marginBottom: 48 }}>Ringkasnya</div>
          {ringkas.map((teks, i) => (
            <div key={teks} style={{ display: "flex", alignItems: "center", gap: 30, marginBottom: 28 }}>
              <Centang d={d} mulai={1.0 + i * JEDA_BARIS} />
              <div style={{ ...naik(d, 1.2 + i * JEDA_BARIS, 0), fontSize: 48, fontWeight: 600 }}>{teks}</div>
            </div>
          ))}
        </div>
      </AbsoluteFill>

      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          color: tema.teks,
          opacity: ganti,
          translate: `0 ${30 * (1 - ganti)}px`,
        }}
      >
        {berikut ? (
          <>
            <div style={{ fontSize: 40, fontWeight: 600, opacity: 0.85 }}>Video berikutnya</div>
            <div style={{ display: "flex", alignItems: "center", gap: 36, marginTop: 30 }}>
              <div
                style={{
                  width: 132,
                  height: 132,
                  borderRadius: "50%",
                  backgroundColor: tema.keping,
                  color: tema.diKeping,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  fontSize: 72,
                  fontWeight: 800,
                  scale: String(pop),
                  boxShadow: tema.bayangKeping("0 20px 50px rgba(8, 20, 50, 0.35)"),
                }}
              >
                {berikut.nomor}
              </div>
              <div style={{ fontSize: 88, fontWeight: 800 }}>{berikut.judul}</div>
            </div>
          </>
        ) : (
          <>
            <div
              style={{
                width: 132,
                height: 132,
                borderRadius: 30,
                backgroundColor: tema.redup(0.16),
                border: `2px solid ${tema.redup(0.35)}`,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                scale: String(pop),
              }}
            >
              <Ikon nama="centang" ukuran={70} tebal={2.4} warna={tema.keping} />
            </div>
            <div style={{ fontSize: 88, fontWeight: 800, marginTop: 40 }}>Selamat mencoba</div>
          </>
        )}
        <div style={{ fontSize: 38, fontWeight: 500, marginTop: 44, opacity: 0.88 }}>
          Kalau bingung, tanyakan ke operator sekolah.
        </div>
      </AbsoluteFill>
    </Latar>
  );
};
