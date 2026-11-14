import React from "react";
import { AbsoluteFill, Easing, interpolate } from "remotion";
import { JEPIT, WARNA } from "../tema";
import type { JenisTransisi } from "./naskah";

// Transisi antar adegan video promosi. Semuanya bentuk tanpa tulisan. Layar
// tertutup penuh tepat di bingkai TUTUP, yang dipasang di ketukan pertama
// birama, lalu terbuka ke adegan berikutnya.
export const TUTUP = 16;
export const LAMA_TRANSISI = TUTUP * 2 + 2;

const MASUK = Easing.in(Easing.cubic);
const KELUAR = Easing.out(Easing.cubic);
const HALUS = Easing.inOut(Easing.cubic);
const LEBAR = 1920;
const TINGGI = 1080;

// Tiga pita miring menyapu dari kanan ke kiri: muda, sedang, lalu biru penuh.
const Diagonal: React.FC<{ f: number }> = ({ f }) => {
  const PITA = 200;
  const BLOK = 2400;
  const total = PITA * 4 + BLOK;
  const kiri =
    f <= TUTUP
      ? interpolate(f, [0, TUTUP], [2120, -640], { ...JEPIT, easing: MASUK })
      : interpolate(f, [TUTUP, TUTUP * 2], [-640, -total - 200], { ...JEPIT, easing: KELUAR });
  const bagian: [number, string][] = [
    [PITA, WARNA.merek200],
    [PITA, WARNA.merek600],
    [BLOK, WARNA.merek700],
    [PITA, WARNA.merek600],
    [PITA, WARNA.merek200],
  ];
  return (
    <div
      style={{
        position: "absolute",
        left: 0,
        top: -40,
        width: total,
        height: TINGGI + 80,
        display: "flex",
        translate: `${Math.round(kiri)}px 0px`,
        transform: "skewX(-16deg)",
      }}
    >
      {bagian.map(([w, warna], i) => (
        <div key={i} style={{ width: w + 1, marginRight: -1, height: "100%", backgroundColor: warna }} />
      ))}
    </div>
  );
};

// Lingkaran biru membesar dari letak perangkat, lalu lubang membesar dari
// titik yang sama membuka adegan baru. `buka` false: tetap biru (ke penutup).
const Iris: React.FC<{ f: number; buka: boolean }> = ({ f, buka }) => {
  const cx = 1290;
  const cy = 540;
  const R = 1480;
  const lingkar = (r: number, warna: string) => (
    <div
      style={{
        position: "absolute",
        left: cx - r,
        top: cy - r,
        width: r * 2,
        height: r * 2,
        borderRadius: "50%",
        backgroundColor: warna,
      }}
    />
  );
  // Cincin muda setebal CINCIN mendahului biru saat menutup, dan mengikuti
  // tepi lubang saat membuka.
  const CINCIN = 90;
  if (f <= TUTUP || !buka) {
    const depan = Math.round(interpolate(f, [0, TUTUP], [0, R + CINCIN], { ...JEPIT, easing: HALUS }));
    return (
      <>
        {lingkar(depan, WARNA.merek200)}
        {lingkar(Math.max(0, depan - CINCIN), WARNA.merek700)}
      </>
    );
  }
  const lubang = (r: number) => `radial-gradient(circle at ${cx}px ${cy}px, transparent ${r}px, #000 ${r + 1.5}px)`;
  const dalam = Math.round(interpolate(f, [TUTUP, TUTUP * 2], [0, R + CINCIN], { ...JEPIT, easing: HALUS }));
  const luar = Math.max(0, dalam - CINCIN);
  return (
    <>
      <AbsoluteFill style={{ backgroundColor: WARNA.merek200, maskImage: lubang(luar), WebkitMaskImage: lubang(luar) }} />
      <AbsoluteFill style={{ backgroundColor: WARNA.merek700, maskImage: lubang(dalam), WebkitMaskImage: lubang(dalam) }} />
    </>
  );
};

// Enam bilah tegak naik berurutan dari kiri ke kanan, lalu lepas ke atas.
const Tirai: React.FC<{ f: number }> = ({ f }) => {
  const JUMLAH = 6;
  const lebar = LEBAR / JUMLAH;
  const LAMA = 10;
  const SELANG = (TUTUP - LAMA) / (JUMLAH - 1);
  return (
    <>
      {Array.from({ length: JUMLAH }, (_, i) => {
        const y =
          f <= TUTUP
            ? interpolate(f, [i * SELANG, i * SELANG + LAMA], [TINGGI + 60, 0], { ...JEPIT, easing: HALUS })
            : interpolate(f, [TUTUP + i * SELANG, TUTUP + i * SELANG + LAMA], [0, -TINGGI - 60], { ...JEPIT, easing: HALUS });
        return (
          <div key={i} style={{ position: "absolute", left: i * lebar, top: 0, width: lebar + 1, height: TINGGI, translate: `0px ${Math.round(y)}px` }}>
            <div style={{ position: "absolute", left: 0, top: -60, width: "100%", height: 60, backgroundColor: WARNA.merek200 }} />
            <div style={{ position: "absolute", left: 0, top: TINGGI, width: "100%", height: 60, backgroundColor: WARNA.merek200 }} />
            <div style={{ width: "100%", height: "100%", backgroundColor: WARNA.merek700 }} />
          </div>
        );
      })}
    </>
  );
};

// Kisi kotak membulat yang membesar berurutan secara diagonal, lalu mengecil.
const Kisi: React.FC<{ f: number }> = ({ f }) => {
  const KOLOM = 8;
  const BARIS = 5;
  const w = LEBAR / KOLOM;
  const h = TINGGI / BARIS;
  const LAMA = 7;
  const SELANG = (TUTUP - LAMA) / (KOLOM + BARIS - 2);
  const sel: React.ReactNode[] = [];
  for (let b = 0; b < BARIS; b++) {
    for (let k = 0; k < KOLOM; k++) {
      const tunda = (k + b) * SELANG;
      const p =
        f <= TUTUP
          ? interpolate(f, [tunda, tunda + LAMA], [0, 1], { ...JEPIT, easing: KELUAR })
          : interpolate(f, [TUTUP + tunda, TUTUP + tunda + LAMA], [1, 0], { ...JEPIT, easing: MASUK });
      if (p <= 0) continue;
      sel.push(
        <div
          key={`${b}-${k}`}
          style={{
            position: "absolute",
            left: k * w - 1,
            top: b * h - 1,
            width: w + 2,
            height: h + 2,
            backgroundColor: WARNA.merek700,
            borderRadius: Math.round((1 - p) * 110),
            scale: String(p),
          }}
        />,
      );
    }
  }
  return <>{sel}</>;
};

// Dua panel dari kiri dan kanan bertemu di tengah, lalu membuka ke atas dan
// bawah.
const Pintu: React.FC<{ f: number }> = ({ f }) => {
  const TEPI = 40;
  if (f <= TUTUP) {
    const x = Math.round(interpolate(f, [0, TUTUP], [LEBAR / 2 + TEPI, 0], { ...JEPIT, easing: HALUS }));
    return (
      <>
        <div style={{ position: "absolute", left: 0, top: 0, width: LEBAR / 2 + 1, height: TINGGI, backgroundColor: WARNA.merek700, translate: `${-x}px 0px` }}>
          <div style={{ position: "absolute", right: -TEPI, top: 0, width: TEPI, height: TINGGI, backgroundColor: WARNA.merek200 }} />
        </div>
        <div style={{ position: "absolute", left: LEBAR / 2, top: 0, width: LEBAR / 2, height: TINGGI, backgroundColor: WARNA.merek700, translate: `${x}px 0px` }}>
          <div style={{ position: "absolute", left: -TEPI, top: 0, width: TEPI, height: TINGGI, backgroundColor: WARNA.merek200 }} />
        </div>
      </>
    );
  }
  const y = Math.round(interpolate(f, [TUTUP, TUTUP * 2], [0, TINGGI / 2 + TEPI], { ...JEPIT, easing: HALUS }));
  return (
    <>
      <div style={{ position: "absolute", left: 0, top: 0, width: LEBAR, height: TINGGI / 2 + 1, backgroundColor: WARNA.merek700, translate: `0px ${-y}px` }}>
        <div style={{ position: "absolute", left: 0, bottom: -TEPI, width: LEBAR, height: TEPI, backgroundColor: WARNA.merek200 }} />
      </div>
      <div style={{ position: "absolute", left: 0, top: TINGGI / 2, width: LEBAR, height: TINGGI / 2, backgroundColor: WARNA.merek700, translate: `0px ${y}px` }}>
        <div style={{ position: "absolute", left: 0, top: -TEPI, width: LEBAR, height: TEPI, backgroundColor: WARNA.merek200 }} />
      </div>
    </>
  );
};

// `f` bingkai sejak transisi mulai. `buka` false membiarkan layar tetap biru.
export const Transisi: React.FC<{ jenis: JenisTransisi; f: number; buka?: boolean }> = ({ jenis, f, buka = true }) => {
  switch (jenis) {
    case "diagonal":
      return <Diagonal f={f} />;
    case "iris":
      return <Iris f={f} buka={buka} />;
    case "tirai":
      return <Tirai f={f} />;
    case "kisi":
      return <Kisi f={f} />;
    case "pintu":
      return <Pintu f={f} />;
  }
};
