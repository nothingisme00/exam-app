import React from "react";
import { AbsoluteFill, interpolate } from "remotion";
import { useTema } from "./Tema";
import { JENDELA, JEPIT, MENDARAT, WARNA } from "./tema";

// Latar biru sekolah dengan motif bulatan lembar jawaban, seperti pita layar
// masuk aplikasi. `detikGlobal` dipakai supaya motifnya bergeser menyambung
// antar adegan, bukan melompat tiap pindah bagian.
export const Latar: React.FC<{ detikGlobal: number; children?: React.ReactNode }> = ({ detikGlobal, children }) => {
  const tema = useTema();
  if (tema.putih) {
    return <AbsoluteFill style={{ fontFamily: tema.huruf, backgroundColor: "#ffffff" }}>{children}</AbsoluteFill>;
  }
  return (
  <AbsoluteFill style={{ fontFamily: tema.huruf, backgroundColor: WARNA.merek800 }}>
    <AbsoluteFill
      style={{
        backgroundImage: `linear-gradient(135deg, ${WARNA.merek900} 0%, ${WARNA.merek800} 45%, ${WARNA.merek700} 100%)`,
      }}
    />
    <AbsoluteFill
      style={{
        backgroundImage:
          "radial-gradient(circle, transparent 13px, rgba(255,255,255,0.08) 14px, rgba(255,255,255,0.08) 16px, transparent 17px)",
        backgroundSize: "52px 52px",
        backgroundPosition: `${detikGlobal * 6}px ${detikGlobal * 3}px`,
      }}
    />
    {children}
  </AbsoluteFill>
  );
};

// Alamat yang tertulis di jendela browser, dicocokkan lewat awal nama tangkapan.
const ALAMAT: [string, string][] = [
  ["La1-", "/operator/staf/akun-guru"],
  ["La2-", "/operator/staf/2"],
  ["La4-", "/guru/akun"],
  ["L12-", "/guru/paket/21/unggah"],
  ["L14-tiga", "/guru/paket/21/unggah"],
  ["L14-tersimpan", "/guru/paket/21"],
  ["L14-", "/guru/paket/21/impor"],
  ["L16-terkirim", "/guru/paket"],
  ["01-", "/masuk"],
  ["02-", "/guru"],
  ["03-", "/guru/paket"],
  ["04-", "/guru/paket/baru"],
  ["11-terkirim", "/guru/paket"],
  ["12-", "/guru/hasil"],
  ["13-", "/guru/hasil/19/koreksi"],
  ["14-", "/guru/hasil/19/rekap"],
  ["15-", "/guru/hasil/19/rekap"],
  ["16-", "/guru/hasil/19/peserta/71"],
  ["17-", "/guru/hasil/19/cetak"],
  ["20-", "/guru/paket/21/unggah"],
  ["21-", "/guru/paket/21/unggah"],
  ["23-", "/guru/paket/21/bank"],
  ["b1-nilai", "/guru/nilai"],
  ["b1-ambil", "/guru/nilai"],
  ["b1-", "/guru/nilai/1"],
];

const alamatDari = (src: string) =>
  ALAMAT.find(([awal]) => src.startsWith(awal))?.[1] ?? "/guru/paket/21";

// Jendela browser tempat layar aplikasi tampil. Masuk pelan dengan sedikit
// membesar di detik pertama adegan.
export const Jendela: React.FC<{ detik: number; layar: string; children: React.ReactNode }> = ({
  detik,
  layar,
  children,
}) => {
  const masuk = interpolate(detik, [0, 1.1], [0, 1], { ...JEPIT, easing: MENDARAT });
  const tema = useTema();
  return (
    <div
      style={{
        position: "absolute",
        left: JENDELA.x,
        top: JENDELA.y,
        width: JENDELA.lebar,
        height: JENDELA.tinggi + JENDELA.kepala,
        borderRadius: 16,
        overflow: "hidden",
        backgroundColor: "#ffffff",
        boxShadow: tema.bayang("0 30px 80px rgba(8, 20, 50, 0.45), 0 0 0 1px rgba(255,255,255,0.15)"),
        opacity: masuk,
        scale: String(0.95 + 0.05 * masuk),
        translate: `0 ${(1 - masuk) * 30}px`,
      }}
    >
      <div
        style={{
          height: JENDELA.kepala,
          backgroundColor: "#e8edf4",
          borderBottom: "1px solid #d5dce6",
          display: "flex",
          alignItems: "center",
          padding: "0 16px",
          gap: 8,
        }}
      >
        {["#f87171", "#fbbf24", "#34d399"].map((w) => (
          <div key={w} style={{ width: 13, height: 13, borderRadius: "50%", backgroundColor: w }} />
        ))}
        <div
          style={{
            marginLeft: 18,
            flex: 1,
            maxWidth: 620,
            height: 26,
            borderRadius: 8,
            backgroundColor: "#ffffff",
            display: "flex",
            alignItems: "center",
            gap: 8,
            padding: "0 12px",
            fontSize: 15,
            color: "#475569",
          }}
        >
          <svg width="12" height="14" viewBox="0 0 12 14">
            <rect x="1" y="6" width="10" height="7" rx="1.5" fill="#94a3b8" />
            <path d="M3.5 6V4.2a2.5 2.5 0 0 1 5 0V6" stroke="#94a3b8" strokeWidth="1.6" fill="none" />
          </svg>
          {alamatDari(layar)}
        </div>
      </div>
      <div style={{ position: "relative", width: JENDELA.lebar, height: JENDELA.tinggi, overflow: "hidden" }}>
        {children}
      </div>
    </div>
  );
};

// Bilah di bawah jendela: lencana bab, caption, dan garis kemajuan seluruh video.
export const BilahCaption: React.FC<{
  nomor: number;
  judul: string;
  caption: { dari: number; sampai: number; teks: string }[];
  detik: number;
  kemajuan: number;
}> = ({ nomor, judul, caption, detik, kemajuan }) => {
  const atas = JENDELA.y + JENDELA.kepala + JENDELA.tinggi + 18;
  const masuk = interpolate(detik, [0.2, 1.0], [0, 1], { ...JEPIT, easing: MENDARAT });
  const tema = useTema();
  return (
    <>
      <div
        style={{
          position: "absolute",
          left: JENDELA.x,
          width: JENDELA.lebar,
          top: atas,
          height: 112,
          display: "flex",
          alignItems: "center",
          gap: 28,
          opacity: masuk,
        }}
      >
        <div
          style={{
            flexShrink: 0,
            display: "flex",
            alignItems: "center",
            gap: 12,
            backgroundColor: tema.redup(0.14),
            border: `1.5px solid ${tema.redup(0.3)}`,
            borderRadius: 999,
            padding: "8px 20px 8px 8px",
            color: tema.teks,
            fontSize: 24,
            fontWeight: 600,
          }}
        >
          <div
            style={{
              width: 38,
              height: 38,
              borderRadius: "50%",
              backgroundColor: tema.keping,
              color: tema.diKeping,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontWeight: 800,
            }}
          >
            {nomor}
          </div>
          {judul}
        </div>
        <div style={{ position: "relative", flex: 1, height: 112 }}>
          {caption.map((c) => (
            <Caption key={c.dari} {...c} detik={detik} />
          ))}
        </div>
      </div>
      <div
        style={{
          position: "absolute",
          left: JENDELA.x,
          width: JENDELA.lebar,
          top: 1068,
          height: 4,
          borderRadius: 2,
          backgroundColor: tema.redup(0.18),
          overflow: "hidden",
        }}
      >
        <div style={{ width: `${kemajuan * 100}%`, height: "100%", backgroundColor: tema.putih ? tema.keping : "rgba(255,255,255,0.85)" }} />
      </div>
    </>
  );
};

const Caption: React.FC<{ dari: number; sampai: number; teks: string; detik: number }> = ({
  dari,
  sampai,
  teks,
  detik,
}) => {
  const tema = useTema();
  if (detik < dari || detik > sampai) return null;
  const tampak = interpolate(detik, [dari, dari + 0.45, sampai - 0.35, sampai], [0, 1, 1, 0], JEPIT);
  const geser = interpolate(detik, [dari, dari + 0.6], [18, 0], { ...JEPIT, easing: MENDARAT });
  return (
    <div
      style={{
        position: "absolute",
        inset: 0,
        display: "flex",
        alignItems: "center",
        color: tema.teks,
        fontSize: 36,
        fontWeight: 600,
        lineHeight: 1.25,
        opacity: tampak,
        translate: `0 ${geser}px`,
        textShadow: tema.putih ? undefined : "0 2px 12px rgba(8, 20, 50, 0.35)",
      }}
    >
      {teks}
    </div>
  );
};
