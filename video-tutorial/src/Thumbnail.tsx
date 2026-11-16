import React from "react";
import { AbsoluteFill, Img, staticFile } from "remotion";
import { Ikon } from "./Ikon";
import { HURUF_SANS, WARNA } from "./tema";

// Thumbnail YouTube 1280x720 untuk video GuruSoalLengkap. Sengaja tanpa logo
// apa pun: tangkapannya dipotong supaya kepala bilah samping (nama sekolah)
// tidak ikut, dan tidak ada ikon aplikasi.

const HIJAU_EXCEL = "#107c41";

// Potongan tangkapan dalam piksel CSS (layar 1366x768).
const Potongan: React.FC<{ src: string; x: number; y: number; w: number; h: number; skala: number; style?: React.CSSProperties }> = ({
  src,
  x,
  y,
  w,
  h,
  skala,
  style,
}) => (
  <div
    style={{
      position: "absolute",
      width: Math.round(w * skala),
      height: Math.round(h * skala),
      overflow: "hidden",
      borderRadius: 18,
      backgroundColor: "#ffffff",
      boxShadow: "0 30px 70px rgba(8, 20, 50, 0.45), 0 0 0 3px rgba(255,255,255,0.9)",
      ...style,
    }}
  >
    <Img
      src={staticFile(`layar/${src}.png`)}
      style={{ position: "absolute", left: Math.round(-x * skala), top: Math.round(-y * skala), width: Math.round(1366 * skala) }}
    />
  </div>
);

const Pil: React.FC<{ ikon: React.ComponentProps<typeof Ikon>["nama"]; teks: string; warna: string }> = ({ ikon, teks, warna }) => (
  <div
    style={{
      display: "flex",
      alignItems: "center",
      gap: 12,
      padding: "12px 22px 12px 14px",
      borderRadius: 999,
      backgroundColor: "#ffffff",
      color: WARNA.tinta,
      fontSize: 30,
      fontWeight: 700,
    }}
  >
    <div
      style={{
        width: 44,
        height: 44,
        borderRadius: "50%",
        backgroundColor: warna,
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
      }}
    >
      <Ikon nama={ikon} ukuran={26} warna="#ffffff" tebal={2.4} />
    </div>
    {teks}
  </div>
);

export const ThumbnailSoal: React.FC = () => (
  <AbsoluteFill style={{ fontFamily: HURUF_SANS, backgroundColor: WARNA.merek800, overflow: "hidden" }}>
    <AbsoluteFill
      style={{ backgroundImage: `linear-gradient(120deg, ${WARNA.merek900} 0%, ${WARNA.merek800} 45%, ${WARNA.merek700} 100%)` }}
    />
    <AbsoluteFill
      style={{
        backgroundImage:
          "radial-gradient(circle, transparent 13px, rgba(255,255,255,0.08) 14px, rgba(255,255,255,0.08) 16px, transparent 17px)",
        backgroundSize: "52px 52px",
      }}
    />

    {/* Kanan: layar periksa soal dari Excel di belakang, formulir tulis soal di depan. */}
    <Potongan src="L14-periksa" x={410} y={130} w={840} h={420} skala={0.66} style={{ left: 730, top: 70, rotate: "4deg" }} />
    <Potongan src="L06-kunci" x={276} y={92} w={700} h={540} skala={0.84} style={{ left: 640, top: 210, rotate: "-3deg" }} />
    <div
      style={{
        position: "absolute",
        left: 1040,
        top: 560,
        display: "flex",
        alignItems: "center",
        gap: 10,
        padding: "12px 22px",
        borderRadius: 16,
        backgroundColor: HIJAU_EXCEL,
        color: "#ffffff",
        fontSize: 30,
        fontWeight: 700,
        boxShadow: "0 16px 40px rgba(8, 20, 50, 0.45)",
        rotate: "-3deg",
      }}
    >
      <div
        style={{
          width: 36,
          height: 36,
          borderRadius: 7,
          backgroundColor: "#ffffff",
          color: HIJAU_EXCEL,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          fontSize: 24,
          fontWeight: 800,
        }}
      >
        X
      </div>
      .xlsx
    </div>

    {/* Kiri: judul. */}
    <div style={{ position: "absolute", left: 64, top: 64, width: 600, color: "#ffffff" }}>
      <div
        style={{
          display: "inline-block",
          padding: "8px 18px",
          borderRadius: 10,
          backgroundColor: "#fbbf24",
          color: WARNA.tinta,
          fontSize: 26,
          fontWeight: 700,
          letterSpacing: 0.5,
        }}
      >
        PANDUAN LENGKAP GURU
      </div>
      <div style={{ fontSize: 90, fontWeight: 700, lineHeight: 1.04, letterSpacing: -2, marginTop: 24 }}>
        Cara Membuat
        <br />
        Soal Ujian
      </div>
      <div style={{ fontSize: 32, fontWeight: 500, marginTop: 18, opacity: 0.92, lineHeight: 1.3, width: 540 }}>
        Dari akun sampai kirim ke operator
      </div>
      <div style={{ display: "flex", flexDirection: "column", gap: 14, marginTop: 34, alignItems: "flex-start" }}>
        <Pil ikon="pensil" teks="Tulis langsung di aplikasi" warna={WARNA.merek700} />
        <Pil ikon="unggah" teks="Unggah template Excel" warna={HIJAU_EXCEL} />
      </div>
    </div>
  </AbsoluteFill>
);
