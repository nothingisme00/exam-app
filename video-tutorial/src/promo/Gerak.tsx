import React from "react";
import { Easing, Img, interpolate, staticFile } from "remotion";
import { Ikon, type NamaIkon } from "../Ikon";
import type { Kotak } from "../kotak";
import { JEPIT, WARNA } from "../tema";
import type { Letak } from "./Perangkat";
import { KETUK, type Nada, PALET, PALET_LEBAR, kotakPalet, type Titik } from "./naskah";

// Gerak video promosi. Aturannya: yang bergerak terus hanya bentuk tanpa
// tulisan (kursor, riak, titik sinyal). Benda bertulisan bergerak sekali lalu
// diam di piksel bulat, dan kartu pembesar tidak bergerak sama sekali: yang
// bergerak hanya tepi potongannya.

export const MENDARAT = Easing.bezier(0.16, 1, 0.3, 1);
const HALUS = Easing.bezier(0.65, 0, 0.35, 1);

export const masuk = (f: number, mulai: number, lama = 18) =>
  interpolate(f, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: MENDARAT });

// Muncul sambil bergeser. Posisinya dibulatkan dan berakhir tepat di 0.
export const muncul = (f: number, mulai: number, x = 0, y = 32): React.CSSProperties => {
  const p = masuk(f, mulai);
  return {
    opacity: interpolate(f, [mulai, mulai + 10], [0, 1], JEPIT),
    translate: `${Math.round((1 - p) * x)}px ${Math.round((1 - p) * y)}px`,
  };
};

// Tampak dari ketukan `mulai` sampai `sampai`, memudar 8 bingkai di ujungnya.
const tampak = (f: number, mulai: number, sampai?: number) =>
  Math.min(
    interpolate(f, [mulai * KETUK, mulai * KETUK + 8], [0, 1], JEPIT),
    sampai === undefined ? 1 : interpolate(f, [sampai * KETUK, sampai * KETUK + 8], [1, 0], JEPIT),
  );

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
export const Ungkap: React.FC<{ teks: string; f: number; mulai: number; ukuran: number; jeda?: number }> = ({
  teks,
  f,
  mulai,
  ukuran,
  jeda = 4,
}) => (
  <span>
    {teks.split(" ").map((kata, i) => {
      const p = masuk(f, mulai + i * jeda, 16);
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
const Riak: React.FC<{ x: number; y: number; umur: number }> = ({ x, y, umur }) => {
  if (umur < 0 || umur > 20) return null;
  const r = interpolate(umur, [0, 20], [10, 48], { ...JEPIT, easing: MENDARAT });
  return (
    <div
      style={{
        position: "absolute",
        left: x - r,
        top: y - r,
        width: r * 2,
        height: r * 2,
        borderRadius: "50%",
        border: `4px solid ${WARNA.merek700}`,
        opacity: interpolate(umur, [0, 20], [0.8, 0], JEPIT),
      }}
    />
  );
};

export type Ketukan = { bingkai: number; x: number; y: number };

// Kursor tetikus (laptop) atau titik sentuh (HP). Muncul menjelang tiap
// ketukan, meluncur satu ketukan penuh, menekan tepat di ketukannya, lalu
// hilang supaya tidak parkir di atas kartu pembesar.
const MELUNCUR = 18;
export const Penunjuk: React.FC<{ f: number; ketukan: Ketukan[]; jari: boolean }> = ({ f, ketukan, jari }) => {
  if (!ketukan.length) return null;
  const pertama = ketukan[0];
  let dari = { x: pertama.x + (jari ? 70 : 150), y: pertama.y + (jari ? 120 : 110) };
  let x = dari.x;
  let y = dari.y;
  let terlihat = 0;
  for (const k of ketukan) {
    const t = interpolate(f, [k.bingkai - MELUNCUR - 2, k.bingkai - 2], [0, 1], { ...JEPIT, easing: HALUS });
    if (f >= k.bingkai - MELUNCUR - 12) {
      x = dari.x + (k.x - dari.x) * t;
      y = dari.y + (k.y - dari.y) * t;
    }
    terlihat = Math.max(
      terlihat,
      Math.min(
        interpolate(f, [k.bingkai - MELUNCUR - 12, k.bingkai - MELUNCUR - 2], [0, 1], JEPIT),
        interpolate(f, [k.bingkai + 14, k.bingkai + 24], [1, 0], JEPIT),
      ),
    );
    dari = k;
  }
  const tekan = ketukan.some((k) => f >= k.bingkai && f < k.bingkai + 6);
  return (
    <>
      {ketukan.map((k) => (
        <Riak key={k.bingkai} x={k.x} y={k.y} umur={f - k.bingkai} />
      ))}
      {terlihat <= 0 ? null : jari ? (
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
            opacity: terlihat,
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
            opacity: terlihat,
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
  const lama = 16;
  if (f < mulai - 10 || f > mulai + lama + 12) return null;
  const t = interpolate(f, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: HALUS });
  const x = dari[0] + (ke[0] - dari[0]) * t;
  const y = dari[1] + (ke[1] - dari[1]) * t;
  const op = Math.min(interpolate(f, [mulai - 10, mulai], [0, 1], JEPIT), interpolate(f, [mulai + lama, mulai + lama + 10], [1, 0], JEPIT));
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
          opacity: op,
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
          opacity: op,
        }}
      />
    </>
  );
};

// Satu gaya untuk semua kotak penanda: sudut 12, garis 3, jarak 6.
const REDUP = "rgba(15, 23, 42, 0.34)";
const JARAK_SOROT = 6;
const GARIS = 3;

// Layar perangkat diredupkan seluruhnya, atau kecuali satu lubang.
const Peredup: React.FC<{ layar: Letak; lubang?: Kotak; opacity: number }> = ({ layar, lubang, opacity }) => (
  <div
    style={{
      position: "absolute",
      left: layar.x,
      top: layar.y,
      width: layar.lebar,
      height: layar.tinggi,
      borderRadius: layar.sudut,
      overflow: "hidden",
      opacity,
      backgroundColor: lubang ? undefined : REDUP,
    }}
  >
    {lubang ? (
      <div
        style={{
          position: "absolute",
          left: lubang.x - layar.x - JARAK_SOROT,
          top: lubang.y - layar.y - JARAK_SOROT,
          width: lubang.w + JARAK_SOROT * 2,
          height: lubang.h + JARAK_SOROT * 2,
          borderRadius: 12,
          boxShadow: `0 0 0 4000px ${REDUP}`,
        }}
      />
    ) : null}
  </div>
);

// Sorotan: layar meredup kecuali bagian yang dimaksud, yang diberi bingkai.
export const Sorot: React.FC<{ f: number; mulai: number; sampai: number; k: Kotak; layar: Letak }> = ({ f, mulai, sampai, k, layar }) => {
  const op = tampak(f, mulai, sampai);
  if (op <= 0) return null;
  return (
    <>
      <Peredup layar={layar} lubang={k} opacity={op} />
      <div
        style={{
          position: "absolute",
          left: k.x - JARAK_SOROT,
          top: k.y - JARAK_SOROT,
          width: k.w + JARAK_SOROT * 2,
          height: k.h + JARAK_SOROT * 2,
          borderRadius: 12,
          border: `${GARIS}px solid ${WARNA.merek700}`,
          boxShadow: "0 0 0 5px rgba(255, 255, 255, 0.85)",
          opacity: op,
        }}
      />
    </>
  );
};

const RUANG_POTONG = 10; // piksel CSS di sekeliling potongan
const BANTALAN = 14; // putih di antara potongan dan bingkai kartu
const TEPI_VIDEO = 24;

// Kaca pembesar: layar meredup, lalu kartu berisi potongan tangkapan dengan
// skala tetap terbuka tepat di atas bagian aslinya. Kartunya diam sejak awal,
// yang melebar hanya potongannya (clip-path) dari seukuran bagian asli.
export const Lensa: React.FC<{
  f: number;
  mulai: number;
  sampai: number;
  src: string;
  potong: Kotak;
  skala: number;
  label: string;
  layar: Letak;
  tegas?: boolean;
}> = ({ f, mulai, sampai, src, potong, skala, label, layar, tegas }) => {
  const op = tampak(f, mulai, sampai);
  if (op <= 0) return null;
  const a = mulai * KETUK;
  const lebarLayar = layar.lebar / layar.skala;
  const tinggiLayar = layar.tinggi / layar.skala;
  // Potongan diberi ruang, tetapi tidak keluar dari tangkapannya.
  const px = Math.max(0, potong.x - RUANG_POTONG);
  const py = Math.max(0, potong.y - RUANG_POTONG);
  const pw = Math.min(lebarLayar, potong.x + potong.w + RUANG_POTONG) - px;
  const ph = Math.min(tinggiLayar, potong.y + potong.h + RUANG_POTONG) - py;
  const isiW = Math.round(pw * skala);
  const isiH = Math.round(ph * skala);
  const w = isiW + (BANTALAN + GARIS) * 2;
  const h = isiH + (BANTALAN + GARIS) * 2;
  const asal = keVideo(layar, potong);
  const jepit = (v: number, bawah: number, atas: number) => Math.round(Math.min(Math.max(v, bawah), atas));
  const x = jepit(asal.x + asal.w / 2 - w / 2, TEPI_VIDEO, 1920 - TEPI_VIDEO - w);
  const y = jepit(asal.y + asal.h / 2 - h / 2, TEPI_VIDEO + 40, 1080 - TEPI_VIDEO - h);
  // Tepi potongan mulai seukuran bagian asli, lalu melebar ke seluruh kartu.
  const t = 1 - interpolate(f, [a + 4, a + 18], [0, 1], { ...JEPIT, easing: MENDARAT });
  const sisi = (v: number) => Math.round(Math.max(0, v) * t);
  const potongan = `inset(${sisi(asal.y - y)}px ${sisi(x + w - asal.x - asal.w)}px ${sisi(y + h - asal.y - asal.h)}px ${sisi(asal.x - x)}px round 20px)`;
  return (
    <div style={{ opacity: op }}>
      <Peredup layar={layar} opacity={1} />
      <div style={{ position: "absolute", left: x, top: y, filter: "drop-shadow(0 22px 40px rgba(15, 23, 42, 0.28))" }}>
        <div
          style={{
            width: w,
            height: h,
            boxSizing: "border-box",
            borderRadius: 20,
            border: `${GARIS}px solid ${WARNA.merek700}`,
            backgroundColor: "#ffffff",
            padding: BANTALAN,
            clipPath: potongan,
          }}
        >
          <div style={{ position: "relative", width: isiW, height: isiH, overflow: "hidden", borderRadius: 8 }}>
            <Img
              src={staticFile(`layar/${src}.png`)}
              style={{
                position: "absolute",
                left: Math.round(-px * skala),
                top: Math.round(-py * skala),
                width: Math.round(lebarLayar * skala),
                filter: tegas ? "url(#lensa-tegas)" : undefined,
              }}
            />
          </div>
        </div>
      </div>
      <div
        style={{
          position: "absolute",
          left: x + 18,
          top: y - 20,
          height: 40,
          padding: "0 18px",
          borderRadius: 20,
          backgroundColor: WARNA.merek700,
          color: "#ffffff",
          fontSize: 22,
          fontWeight: 700,
          lineHeight: "40px",
          whiteSpace: "nowrap",
          opacity: interpolate(f, [a + 14, a + 22], [0, 1], JEPIT),
        }}
      >
        {label}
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
  const op = tampak(f, mulai, sampai);
  if (op <= 0) return null;
  const a = mulai * KETUK;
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
        opacity: op,
      }}
    >
      <Ikon nama={ikon} ukuran={64} warna={w.isi} tebal={2.2} gores={interpolate(f, [a + 2, a + 24], [0, 1], JEPIT)} />
    </div>
  );
};

// Titik-titik yang meluncur dari satu tempat ke tempat lain melengkung ke atas.
export const Sinyal: React.FC<{ f: number; dari: Titik; ke: Titik; mulai: number; lama: number }> = ({ f, dari, ke, mulai, lama }) => {
  const a = mulai * KETUK;
  const panjang = lama * KETUK;
  const lengkung = Math.min(90, Math.abs(ke[0] - dari[0]) * 0.25);
  return (
    <>
      {[0, 1, 2, 3, 4].map((i) => {
        const t = (f - a - i * 5) / (panjang - 20);
        if (t < 0 || t > 1) return null;
        const e = HALUS(t);
        const x = dari[0] + (ke[0] - dari[0]) * e;
        const y = dari[1] + (ke[1] - dari[1]) * e - Math.sin(Math.PI * e) * lengkung;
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
  if (f < a || f > b + KETUK * 2) return null;
  const daftar: React.ReactNode[] = [];
  for (let t = a; t <= Math.min(f, b); t += KETUK) {
    const umur = f - t;
    if (umur > 28) continue;
    const r = interpolate(umur, [0, 28], [62, 150], { ...JEPIT, easing: MENDARAT });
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
          opacity: interpolate(umur, [0, 28], [0.55, 0], JEPIT),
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
              ...muncul(f, mulai * KETUK + i * 3, 0, 24),
            }}
          />
        );
      })}
    </>
  );
};
