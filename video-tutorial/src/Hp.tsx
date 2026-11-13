import React from "react";
import { interpolate } from "remotion";
import { useTema } from "./Tema";
import { HP, JEPIT, LAYAR, LENSA, MEMANTUL, MENDARAT, SKALA_HP, WARNA } from "./tema";

const TEPI = 16;
export const LEBAR_HP = LAYAR.hp.lebar * SKALA_HP;

// Gambar HP di kiri. Layar aplikasinya tampil utuh di dalamnya.
export const BingkaiHp: React.FC<{ detik: number; children: React.ReactNode }> = ({ detik, children }) => {
  const masuk = interpolate(detik, [0, 1.1], [0, 1], { ...JEPIT, easing: MENDARAT });
  const tema = useTema();
  return (
    <div
      style={{
        position: "absolute",
        left: HP.x - TEPI,
        top: HP.y - TEPI,
        width: LEBAR_HP + TEPI * 2,
        height: HP.tinggi + TEPI * 2,
        borderRadius: 52,
        backgroundColor: WARNA.tinta,
        boxShadow: tema.bayang("0 30px 80px rgba(8, 20, 50, 0.5), 0 0 0 2px rgba(255,255,255,0.18)"),
        opacity: masuk,
        translate: `0 ${(1 - masuk) * 40}px`,
      }}
    >
      <div
        style={{
          position: "absolute",
          left: TEPI,
          top: TEPI,
          width: LEBAR_HP,
          height: HP.tinggi,
          borderRadius: 36,
          overflow: "hidden",
          backgroundColor: "#ffffff",
        }}
      >
        {children}
      </div>
    </div>
  );
};

// Corong tipis dari bagian layar HP yang sedang dibahas ke lensa, supaya
// terlihat lensa itu memperbesar bagian yang mana.
export const Corong: React.FC<{ atas: number; bawah: number; tampak: number }> = ({ atas, bawah, tampak }) => {
  const kiri = HP.x + LEBAR_HP + TEPI;
  const tema = useTema();
  return (
    <svg width={1920} height={1080} style={{ position: "absolute", left: 0, top: 0, opacity: tampak }}>
      <polygon
        points={`${kiri},${atas} ${LENSA.x},${LENSA.y} ${LENSA.x},${LENSA.y + LENSA.tinggi} ${kiri},${bawah}`}
        fill={tema.putih ? "rgba(42,98,184,0.1)" : "rgba(255,255,255,0.1)"}
      />
    </svg>
  );
};

// Jendela lensa di kanan: bagian layar HP yang sedang dibahas, diperbesar.
export const Lensa: React.FC<{ detik: number; children: React.ReactNode }> = ({ detik, children }) => {
  const masuk = interpolate(detik, [0.3, 1.3], [0, 1], { ...JEPIT, easing: MENDARAT });
  const tema = useTema();
  return (
    <div
      style={{
        position: "absolute",
        left: LENSA.x,
        top: LENSA.y,
        width: LENSA.lebar,
        height: LENSA.tinggi,
        borderRadius: 26,
        overflow: "hidden",
        backgroundColor: "#f2f4f8",
        boxShadow: tema.bayang("0 30px 80px rgba(8, 20, 50, 0.45), 0 0 0 3px rgba(255,255,255,0.9)"),
        opacity: masuk,
        scale: String(0.96 + 0.04 * masuk),
      }}
    >
      {children}
    </div>
  );
};

// Deret tahap di atas lensa. Tahap yang sedang dibahas menyala, dan namanya
// ditulis besar di bawah deretnya.
export const Tahapan: React.FC<{ daftar: string[]; riwayat: { t: number; indeks: number }[]; detik: number }> = ({
  daftar,
  riwayat,
  detik,
}) => {
  const tema = useTema();
  if (daftar.length === 0) return null;
  let kini = riwayat[0] ?? { t: 0, indeks: 0 };
  for (const r of riwayat) if (detik >= r.t) kini = r;
  const masuk = interpolate(detik, [0.4, 1.2], [0, 1], { ...JEPIT, easing: MENDARAT });
  const ganti = interpolate(detik, [kini.t, kini.t + 0.6], [0, 1], { ...JEPIT, easing: MENDARAT });
  const pop = interpolate(detik, [kini.t, kini.t + 0.6], [0, 1], { ...JEPIT, easing: MEMANTUL });
  const jarak = (LENSA.lebar - 56) / (daftar.length - 1);

  return (
    <div style={{ position: "absolute", left: LENSA.x, top: 46, width: LENSA.lebar, height: 200, opacity: masuk, color: tema.teks }}>
      <div style={{ position: "absolute", left: 28, top: 25, width: LENSA.lebar - 56, height: 6, borderRadius: 3, backgroundColor: tema.redup(0.22) }} />
      <div
        style={{
          position: "absolute",
          left: 28,
          top: 25,
          width: jarak * Math.max(0, kini.indeks - 1 + ganti),
          height: 6,
          borderRadius: 3,
          backgroundColor: tema.keping,
        }}
      />
      {daftar.map((_, i) => {
        const aktif = i === kini.indeks;
        const lewat = i < kini.indeks;
        return (
          <div
            key={i}
            style={{
              position: "absolute",
              left: i * jarak,
              top: 0,
              width: 56,
              height: 56,
              borderRadius: "50%",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontSize: 26,
              fontWeight: 800,
              backgroundColor: aktif || lewat ? tema.keping : tema.mati,
              color: aktif || lewat ? tema.diKeping : tema.redup(0.7),
              border: `3px solid ${aktif || lewat ? tema.keping : tema.redup(0.45)}`,
              scale: aktif ? String(1 + 0.2 * pop) : "1",
              boxShadow: aktif ? `0 0 0 ${9 * pop}px ${tema.redup(0.18)}` : undefined,
            }}
          >
            {i + 1}
          </div>
        );
      })}
      <div style={{ position: "absolute", left: 0, top: 92, fontSize: 26, fontWeight: 600, opacity: 0.8 }}>
        Tahap {kini.indeks + 1} dari {daftar.length}
      </div>
      <div style={{ position: "absolute", left: 0, top: 124, height: 76, overflow: "hidden" }}>
        <div style={{ fontSize: 60, fontWeight: 800, lineHeight: "76px", translate: `0 ${(1 - ganti) * 70}px`, opacity: ganti }}>
          {daftar[kini.indeks]}
        </div>
      </div>
    </div>
  );
};
