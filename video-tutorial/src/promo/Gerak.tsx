import React from "react";
import { Easing, Img, interpolate, staticFile } from "remotion";
import { Ikon, type NamaIkon } from "../Ikon";
import type { Kotak } from "../kotak";
import { JEPIT, WARNA } from "../tema";
import type { Letak } from "./Perangkat";
import { KETUK, type Nada, PALET, PALET_LEBAR, kotakPalet, type Titik } from "./naskah";

// Gerak video promosi. Aturannya: yang bergerak terus hanya bentuk tanpa
// tulisan (kursor, riak, titik sinyal). Benda bertulisan, seperti kartu lensa
// dan kata judul, bergerak sekali dengan cepat lalu diam di piksel bulat.

export const MENDARAT = Easing.bezier(0.16, 1, 0.3, 1);
const HALUS = Easing.bezier(0.65, 0, 0.35, 1);

export const masuk = (f: number, mulai: number, lama = 14) =>
  interpolate(f, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: MENDARAT });

// Muncul sambil bergeser. Posisinya dibulatkan dan berakhir tepat di 0.
export const muncul = (f: number, mulai: number, x = 0, y = 32): React.CSSProperties => {
  const p = masuk(f, mulai);
  return {
    opacity: interpolate(f, [mulai, mulai + 8], [0, 1], JEPIT),
    translate: `${Math.round((1 - p) * x)}px ${Math.round((1 - p) * y)}px`,
  };
};

// Hilang pelan di ketukan `sampai`, kalau ada.
const pudarKeluar = (f: number, sampai?: number) =>
  sampai === undefined ? 1 : interpolate(f, [sampai * KETUK, sampai * KETUK + 8], [1, 0], JEPIT);

export const WARNA_NADA: Record<Nada, { latar: string; isi: string }> = {
  biru: { latar: WARNA.merek50, isi: WARNA.merek700 },
  hijau: { latar: "#ecfdf5", isi: WARNA.hijau },
  merah: { latar: "#fef2f2", isi: "#dc2626" },
};

// Kotak di tangkapan ke koordinat video.
export const keVideo = (l: Letak, k: Kotak): Kotak => ({
  x: Math.round(l.x + k.x * l.skala),
  y: Math.round(l.y + k.y * l.skala),
  w: Math.round(k.w * l.skala),
  h: Math.round(k.h * l.skala),
});

// Judul yang terungkap per kata dari balik topeng.
export const Ungkap: React.FC<{ teks: string; f: number; mulai: number; ukuran: number; jeda?: number; style?: React.CSSProperties }> = ({
  teks,
  f,
  mulai,
  ukuran,
  jeda = 3,
  style,
}) => (
  <span style={style}>
    {teks.split(" ").map((kata, i) => {
      const p = masuk(f, mulai + i * jeda, 12);
      return (
        <React.Fragment key={i}>
          {i > 0 ? " " : null}
          <span
            style={{
              display: "inline-block",
              overflow: "hidden",
              verticalAlign: "top",
              paddingBottom: "0.14em",
              marginBottom: "-0.14em",
            }}
          >
            <span style={{ display: "inline-block", translate: `0px ${Math.round((1 - p) * ukuran * 1.15)}px` }}>{kata}</span>
          </span>
        </React.Fragment>
      );
    })}
  </span>
);

// Lingkaran yang melebar dari titik ketukan.
const Riak: React.FC<{ x: number; y: number; umur: number; warna?: string; besar?: number }> = ({
  x,
  y,
  umur,
  warna = WARNA.merek700,
  besar = 46,
}) => {
  if (umur < 0 || umur > 16) return null;
  const r = interpolate(umur, [0, 16], [10, besar], { ...JEPIT, easing: MENDARAT });
  return (
    <div
      style={{
        position: "absolute",
        left: x - r,
        top: y - r,
        width: r * 2,
        height: r * 2,
        borderRadius: "50%",
        border: `4px solid ${warna}`,
        opacity: interpolate(umur, [0, 16], [0.8, 0], JEPIT),
      }}
    />
  );
};

export type Ketukan = { bingkai: number; x: number; y: number };

// Kursor tetikus (laptop) atau titik sentuh (HP) yang berpindah dari satu
// ketukan ke ketukan berikutnya, menekan tepat di ketukannya.
export const Penunjuk: React.FC<{ f: number; ketukan: Ketukan[]; jari: boolean }> = ({ f, ketukan, jari }) => {
  if (!ketukan.length) return null;
  const MELUNCUR = 12;
  const pertama = ketukan[0];
  const terakhir = ketukan[ketukan.length - 1];
  const awal = { x: pertama.x + (jari ? 90 : 160), y: pertama.y + (jari ? 140 : 120) };
  let x = awal.x;
  let y = awal.y;
  let dari = awal;
  for (const k of ketukan) {
    const t = interpolate(f, [k.bingkai - MELUNCUR - 2, k.bingkai - 2], [0, 1], { ...JEPIT, easing: HALUS });
    x = dari.x + (k.x - dari.x) * t;
    y = dari.y + (k.y - dari.y) * t;
    if (f < k.bingkai - 2) break;
    dari = k;
  }
  const tampak = Math.min(
    interpolate(f, [pertama.bingkai - MELUNCUR - 14, pertama.bingkai - MELUNCUR - 4], [0, 1], JEPIT),
    interpolate(f, [terakhir.bingkai + 18, terakhir.bingkai + 28], [1, 0], JEPIT),
  );
  if (tampak <= 0) return null;
  const tekan = ketukan.some((k) => f >= k.bingkai && f < k.bingkai + 5);
  return (
    <>
      {ketukan.map((k) => (
        <Riak key={k.bingkai} x={k.x} y={k.y} umur={f - k.bingkai} />
      ))}
      {jari ? (
        <div
          style={{
            position: "absolute",
            left: Math.round(x) - 26,
            top: Math.round(y) - 26,
            width: 52,
            height: 52,
            borderRadius: "50%",
            backgroundColor: "rgba(15, 23, 42, 0.28)",
            border: "4px solid #ffffff",
            boxShadow: "0 6px 18px rgba(15, 23, 42, 0.3)",
            opacity: tampak,
            scale: tekan ? "0.82" : "1",
          }}
        />
      ) : (
        <svg
          width={44}
          height={44}
          viewBox="0 0 24 24"
          style={{
            position: "absolute",
            left: Math.round(x) - 6,
            top: Math.round(y) - 4,
            opacity: tampak,
            scale: tekan ? "0.85" : "1",
            filter: "drop-shadow(0 4px 8px rgba(15,23,42,0.35))",
          }}
        >
          <path d="M5 3l14 8-6.2 1.6L10 19z" fill="#ffffff" stroke={WARNA.tinta} strokeWidth={1.6} strokeLinejoin="round" />
        </svg>
      )}
    </>
  );
};

// Jari yang mengusap ke atas, seperti keluar dari aplikasi.
export const Usap: React.FC<{ f: number; mulai: number; dari: Titik; ke: Titik }> = ({ f, mulai, dari, ke }) => {
  const lama = 14;
  if (f < mulai - 8 || f > mulai + lama + 12) return null;
  const t = interpolate(f, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: HALUS });
  const x = dari[0] + (ke[0] - dari[0]) * t;
  const y = dari[1] + (ke[1] - dari[1]) * t;
  const tampak = Math.min(interpolate(f, [mulai - 8, mulai], [0, 1], JEPIT), interpolate(f, [mulai + lama, mulai + lama + 10], [1, 0], JEPIT));
  return (
    <>
      <div
        style={{
          position: "absolute",
          left: Math.round(x) - 12,
          top: Math.round(y),
          width: 24,
          height: Math.round(Math.abs(y - dari[1])),
          borderRadius: 12,
          background: "linear-gradient(to bottom, rgba(42,98,184,0.45), rgba(42,98,184,0))",
          opacity: tampak,
        }}
      />
      <div
        style={{
          position: "absolute",
          left: Math.round(x) - 26,
          top: Math.round(y) - 26,
          width: 52,
          height: 52,
          borderRadius: "50%",
          backgroundColor: "rgba(15, 23, 42, 0.28)",
          border: "4px solid #ffffff",
          opacity: tampak,
        }}
      />
    </>
  );
};

// Bingkai sorotan di sekeliling bagian layar.
export const Sorot: React.FC<{ f: number; mulai: number; sampai?: number; k: Kotak }> = ({ f, mulai, sampai, k }) => {
  const a = mulai * KETUK;
  if (f < a) return null;
  const tepi = 8;
  const riak = interpolate(f - a, [0, 18], [0, 22], { ...JEPIT, easing: MENDARAT });
  return (
    <div style={{ opacity: pudarKeluar(f, sampai) }}>
      <div
        style={{
          position: "absolute",
          left: k.x - tepi - riak,
          top: k.y - tepi - riak,
          width: k.w + (tepi + riak) * 2,
          height: k.h + (tepi + riak) * 2,
          borderRadius: 14 + riak,
          border: `3px solid ${WARNA.merek700}`,
          opacity: interpolate(f - a, [0, 18], [0.6, 0], JEPIT),
        }}
      />
      <div
        style={{
          position: "absolute",
          left: k.x - tepi,
          top: k.y - tepi,
          width: k.w + tepi * 2,
          height: k.h + tepi * 2,
          borderRadius: 14,
          border: `4px solid ${WARNA.merek700}`,
          boxShadow: "0 0 0 6px rgba(42, 98, 184, 0.18)",
          opacity: interpolate(f - a, [0, 6], [0, 1], JEPIT),
        }}
      />
    </div>
  );
};

// Kaca pembesar: kartu berisi potongan tangkapan dengan skala tetap, garis
// penghubung ke bagian aslinya, dan sorotan di bagian aslinya.
export const Lensa: React.FC<{
  f: number;
  mulai: number;
  sampai?: number;
  src: string;
  potong: Kotak;
  skala: number;
  lebarLayar: number;
  asal: Kotak;
  letak: Titik;
  tegas?: boolean;
}> = ({ f, mulai, sampai, src, potong, skala, lebarLayar, asal, letak, tegas }) => {
  const a = mulai * KETUK;
  if (f < a) return null;
  const w = Math.round(potong.w * skala);
  const h = Math.round(potong.h * skala);
  const tengahAsal: Titik = [asal.x + asal.w / 2, asal.y + asal.h / 2];
  const tengahKartu: Titik = [letak[0] + w / 2, letak[1] + h / 2];
  const garis = interpolate(f - a, [0, 10], [0, 1], { ...JEPIT, easing: MENDARAT });
  const kartu = masuk(f, a + 4, 14);
  const arahX = Math.sign(tengahAsal[0] - tengahKartu[0]) * 40;
  const arahY = Math.sign(tengahAsal[1] - tengahKartu[1]) * 40;
  return (
    <div style={{ opacity: pudarKeluar(f, sampai) }}>
      <svg width={1920} height={1080} style={{ position: "absolute", left: 0, top: 0 }}>
        <line
          x1={tengahAsal[0]}
          y1={tengahAsal[1]}
          x2={tengahKartu[0]}
          y2={tengahKartu[1]}
          stroke={WARNA.merek700}
          strokeWidth={3}
          strokeLinecap="round"
          pathLength={1}
          style={{ strokeDasharray: `${garis} 1` }}
        />
      </svg>
      <div
        style={{
          position: "absolute",
          left: asal.x - 6,
          top: asal.y - 6,
          width: asal.w + 12,
          height: asal.h + 12,
          borderRadius: 12,
          border: `4px solid ${WARNA.merek700}`,
          opacity: interpolate(f - a, [0, 6], [0, 1], JEPIT),
        }}
      />
      <div
        style={{
          position: "absolute",
          left: letak[0],
          top: letak[1],
          width: w,
          height: h,
          borderRadius: 18,
          overflow: "hidden",
          backgroundColor: "#ffffff",
          border: `4px solid ${WARNA.merek700}`,
          boxShadow: "0 24px 60px rgba(15, 23, 42, 0.22)",
          boxSizing: "content-box",
          opacity: interpolate(f, [a + 4, a + 10], [0, 1], JEPIT),
          translate: `${Math.round((1 - kartu) * arahX)}px ${Math.round((1 - kartu) * arahY)}px`,
        }}
      >
        <Img
          src={staticFile(`layar/${src}.png`)}
          style={{
            position: "absolute",
            left: Math.round(-potong.x * skala),
            top: Math.round(-potong.y * skala),
            width: Math.round(lebarLayar * skala),
            filter: tegas ? "url(#lensa-tegas)" : undefined,
          }}
        />
      </div>
      {/* Tanda air hanya 7 persen hitam. Abu yang sangat muda digelapkan
          supaya terbaca di lensa, putih tetap putih. */}
      {tegas ? (
        <svg width={0} height={0} style={{ position: "absolute" }}>
          <filter id="lensa-tegas">
            <feComponentTransfer>
              <feFuncR type="linear" slope={8} intercept={-7} />
              <feFuncG type="linear" slope={8} intercept={-7} />
              <feFuncB type="linear" slope={8} intercept={-7} />
            </feComponentTransfer>
          </filter>
        </svg>
      ) : null}
    </div>
  );
};

// Ikon besar dalam bulatan, garisnya tergambar satu per satu.
export const IkonBesar: React.FC<{ f: number; ikon: NamaIkon; letak: Titik; mulai: number; sampai?: number; nada?: Nada }> = ({
  f,
  ikon,
  letak,
  mulai,
  sampai,
  nada = "biru",
}) => {
  const a = mulai * KETUK;
  if (f < a) return null;
  const w = WARNA_NADA[nada];
  const UKURAN = 120;
  return (
    <div
      style={{
        position: "absolute",
        left: letak[0] - UKURAN / 2,
        top: letak[1] - UKURAN / 2,
        width: UKURAN,
        height: UKURAN,
        borderRadius: "50%",
        backgroundColor: "#ffffff",
        border: `4px solid ${w.latar}`,
        boxShadow: "0 16px 40px rgba(15, 23, 42, 0.16)",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        opacity: Math.min(interpolate(f, [a, a + 6], [0, 1], JEPIT), pudarKeluar(f, sampai)),
      }}
    >
      <Ikon nama={ikon} ukuran={64} warna={w.isi} tebal={2.2} gores={interpolate(f, [a + 2, a + 20], [0, 1], JEPIT)} />
    </div>
  );
};

// Titik-titik yang meluncur dari satu tempat ke tempat lain melengkung ke atas.
export const Sinyal: React.FC<{ f: number; dari: Titik; ke: Titik; mulai: number; lama: number }> = ({ f, dari, ke, mulai, lama }) => {
  const a = mulai * KETUK;
  const panjang = lama * KETUK;
  const titik = [0, 1, 2, 3, 4];
  return (
    <>
      {titik.map((i) => {
        const t = (f - a - i * 4) / (panjang - 16);
        if (t < 0 || t > 1) return null;
        const e = HALUS(t);
        const x = dari[0] + (ke[0] - dari[0]) * e;
        const y = dari[1] + (ke[1] - dari[1]) * e - Math.sin(Math.PI * e) * 90;
        const r = 9 - i;
        return (
          <div
            key={i}
            style={{
              position: "absolute",
              left: Math.round(x - r),
              top: Math.round(y - r),
              width: r * 2,
              height: r * 2,
              borderRadius: "50%",
              backgroundColor: WARNA.merek700,
              opacity: interpolate(t, [0, 0.1, 0.85, 1], [0, 1, 1, 0]) * (1 - i * 0.15),
            }}
          />
        );
      })}
    </>
  );
};

// Riak alarm: lingkaran merah yang melebar di tiap ketukan, tanpa goyang.
export const RiakAlarm: React.FC<{ f: number; letak: Titik; mulai: number; sampai: number }> = ({ f, letak, mulai, sampai }) => {
  const a = mulai * KETUK;
  const b = sampai * KETUK;
  if (f < a || f > b + KETUK) return null;
  const daftar: React.ReactNode[] = [];
  for (let t = a; t <= Math.min(f, b); t += KETUK) {
    const umur = f - t;
    if (umur > 24) continue;
    const r = interpolate(umur, [0, 24], [62, 150], { ...JEPIT, easing: MENDARAT });
    daftar.push(
      <div
        key={t}
        style={{
          position: "absolute",
          left: letak[0] - r,
          top: letak[1] - r,
          width: r * 2,
          height: r * 2,
          borderRadius: "50%",
          border: "4px solid #dc2626",
          opacity: interpolate(umur, [0, 24], [0.55, 0], JEPIT),
        }}
      />,
    );
  }
  return <>{daftar}</>;
};

// Deretan lima bulatan warna sekolah. Yang terpilih bercincin.
export const Palet: React.FC<{ f: number; letak: Titik; mulai: number; pilih: [number, number][] }> = ({ f, letak, mulai, pilih }) => {
  const terpilih = [...pilih].reverse().find(([k]) => f >= k * KETUK)?.[1] ?? 0;
  return (
    <>
      {PALET.map((warna, i) => {
        const k = kotakPalet(letak, i);
        return (
          <div
            key={warna}
            style={{
              position: "absolute",
              left: k.x,
              top: k.y,
              width: PALET_LEBAR,
              height: PALET_LEBAR,
              borderRadius: "50%",
              backgroundColor: warna,
              boxShadow: i === terpilih ? `0 0 0 5px #ffffff, 0 0 0 9px ${warna}` : "0 6px 16px rgba(15,23,42,0.18)",
              ...muncul(f, mulai * KETUK + i * 2, 0, 24),
            }}
          />
        );
      })}
    </>
  );
};
