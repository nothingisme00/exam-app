import React from "react";
import { Audio } from "@remotion/media";
import { AbsoluteFill, interpolate, staticFile, useCurrentFrame } from "remotion";
import { Latar } from "./Bingkai";
import { Ikon, NamaIkon } from "./Ikon";
import { useTema } from "./Tema";
import { FPS, JEPIT, MEMANTUL, MENDARAT, WARNA } from "./tema";

export const DURASI_ALUR = 8.4;

// Perjalanan satu ujian dari sisi guru. Tiap video menyalakan satu titiknya,
// supaya guru tahu video ini ada di bagian mana.
export const PETA: { ikon: NamaIkon; teks: string }[] = [
  { ikon: "pensil", teks: "Tulis soal" },
  { ikon: "kirim", teks: "Kirim" },
  { ikon: "ujian", teks: "Ujian" },
  { ikon: "rekap", teks: "Nilai" },
];

export type IsiAlur = { ikon: NamaIkon; teks: string };

const JARAK = 340;
const BULAT = 124;

const naik = (d: number, mulai: number, jarak = 30) => ({
  opacity: interpolate(d, [mulai, mulai + 0.6], [0, 1], JEPIT),
  translate: `0 ${interpolate(d, [mulai, mulai + 0.8], [jarak, 0], { ...JEPIT, easing: MENDARAT })}px`,
});

// Pembuka tiap video: judul, peta perjalanan, lalu tiga hal yang dibahas.
export const Alur: React.FC<{
  nomor: number;
  jumlah: number;
  judul: string;
  peta: number;
  isi: IsiAlur[];
  label?: string;
}> = ({
  nomor,
  jumlah,
  judul,
  peta,
  isi,
  label,
}) => {
  const tema = useTema();
  const d = useCurrentFrame() / FPS;
  const kata = judul.split(" ");
  const garis = interpolate(d, [1.5, 2.9], [0, 1], { ...JEPIT, easing: MENDARAT });
  const lebarPeta = JARAK * (PETA.length - 1);

  return (
    <Latar detikGlobal={d}>
      <Audio src={staticFile("suara/desir.wav")} volume={0.4} />
      <AbsoluteFill style={{ alignItems: "center", color: tema.teks }}>
        <div
          style={{
            ...naik(d, 0.2, 20),
            marginTop: 92,
            fontSize: 30,
            fontWeight: 600,
            padding: "10px 26px",
            borderRadius: 999,
            backgroundColor: tema.redup(0.14),
            border: `1.5px solid ${tema.redup(0.3)}`,
          }}
        >
          {label ?? `Panduan guru · Video ${nomor} dari ${jumlah}`}
        </div>

        <div style={{ display: "flex", gap: 26, marginTop: 30, fontSize: 104, fontWeight: 800 }}>
          {kata.map((k, i) => (
            <div key={i} style={naik(d, 0.5 + i * 0.14, 50)}>
              {k}
            </div>
          ))}
        </div>

        {/* Peta perjalanan */}
        <div style={{ position: "relative", width: lebarPeta + BULAT, height: 230, marginTop: 84 }}>
          <div
            style={{
              position: "absolute",
              left: BULAT / 2,
              top: BULAT / 2 - 3,
              width: lebarPeta,
              height: 6,
              borderRadius: 3,
              backgroundColor: tema.redup(0.2),
            }}
          />
          <div
            style={{
              position: "absolute",
              left: BULAT / 2,
              top: BULAT / 2 - 3,
              width: lebarPeta * garis * (peta / (PETA.length - 1)),
              height: 6,
              borderRadius: 3,
              backgroundColor: tema.keping,
            }}
          />
          {PETA.map((p, i) => {
            const kini = i === peta;
            const lewat = i < peta;
            const muncul = interpolate(d, [1.2 + i * 0.18, 1.8 + i * 0.18], [0, 1], { ...JEPIT, easing: MEMANTUL });
            const nyala = kini ? interpolate(d, [2.9, 3.5], [0, 1], { ...JEPIT, easing: MEMANTUL }) : 0;
            const denyut = kini ? (Math.sin((d - 3.5) * 2.4) + 1) / 2 : 0;
            return (
              <div key={p.teks} style={{ position: "absolute", left: i * JARAK, top: 0, width: BULAT, textAlign: "center" }}>
                <div
                  style={{
                    width: BULAT,
                    height: BULAT,
                    borderRadius: "50%",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    backgroundColor: kini && nyala > 0.3 ? tema.keping : lewat ? WARNA.merek600 : tema.mati,
                    border: `4px solid ${kini || lewat ? tema.keping : tema.redup(0.4)}`,
                    scale: String(muncul * (1 + 0.16 * nyala)),
                    boxShadow: kini ? `0 0 0 ${nyala * (12 + 10 * denyut)}px ${tema.redup(0.16)}` : undefined,
                  }}
                >
                  <Ikon
                    nama={p.ikon}
                    ukuran={58}
                    warna={kini && nyala > 0.3 ? tema.diKeping : lewat ? "#ffffff" : tema.ikonMati}
                    gores={interpolate(d, [1.5 + i * 0.18, 2.3 + i * 0.18], [0, 1], JEPIT)}
                  />
                </div>
                <div
                  style={{
                    marginTop: 26,
                    marginLeft: -60,
                    width: BULAT + 120,
                    fontSize: 32,
                    fontWeight: kini ? 800 : 500,
                    opacity: muncul * (kini ? 1 : 0.7),
                  }}
                >
                  {p.teks}
                </div>
              </div>
            );
          })}
        </div>

        {/* Isi video ini */}
        <div style={{ display: "flex", gap: 34, marginTop: 58 }}>
          {isi.map((satu, i) => {
            const mulai = 3.7 + i * 0.5;
            const masuk = interpolate(d, [mulai, mulai + 0.7], [0, 1], { ...JEPIT, easing: MEMANTUL });
            return (
              <div
                key={satu.teks}
                style={{
                  width: 500,
                  minHeight: 150,
                  padding: "26px 28px",
                  borderRadius: 26,
                  backgroundColor: "#ffffff",
                  color: WARNA.tinta,
                  display: "flex",
                  alignItems: "center",
                  gap: 24,
                  opacity: interpolate(d, [mulai, mulai + 0.3], [0, 1], JEPIT),
                  scale: String(0.8 + 0.2 * masuk),
                  translate: `0 ${(1 - masuk) * 40}px`,
                  boxShadow: tema.bayang("0 24px 60px rgba(8, 20, 50, 0.35)"),
                }}
              >
                <div
                  style={{
                    width: 92,
                    height: 92,
                    flexShrink: 0,
                    borderRadius: 22,
                    backgroundColor: WARNA.merek50,
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                  }}
                >
                  <Ikon
                    nama={satu.ikon}
                    ukuran={52}
                    warna={WARNA.merek700}
                    tebal={2}
                    gores={interpolate(d, [mulai + 0.3, mulai + 1.1], [0, 1], JEPIT)}
                  />
                </div>
                <div>
                  <div style={{ fontSize: 22, fontWeight: 700, color: WARNA.merek700, marginBottom: 4 }}>{i + 1}</div>
                  <div style={{ fontSize: 34, fontWeight: 700, lineHeight: 1.2 }}>{satu.teks}</div>
                </div>
              </div>
            );
          })}
        </div>
      </AbsoluteFill>
    </Latar>
  );
};
