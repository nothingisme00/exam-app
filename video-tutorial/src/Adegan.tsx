import React from "react";
import { Audio } from "@remotion/media";
import { Img, interpolate, Sequence, staticFile, useCurrentFrame } from "remotion";
import { BilahCaption, Jendela, Latar } from "./Bingkai";
import { BingkaiHp, Corong, Lensa, Tahapan } from "./Hp";
import { Kotak } from "./kotak";
import { Naskah } from "./langkah";
import { FPS, HALUS, HP, HURUF, JENDELA, JEPIT, LAYAR, LENSA, MEMANTUL, MENDARAT, SKALA_HP, WARNA } from "./tema";

type Gerak = { t: number; lama: number; x: number; y: number };
type Klik = { x: number; y: number; t: number };

// Nilai sekarang dari deretan gerak. Tiap gerak berangkat dari posisi akhir
// gerak sebelumnya. lengkung > 0 membuat lintasannya sedikit melengkung,
// seperti tangan yang menggeser tetikus.
function posisi(gerak: Gerak[], detik: number, lengkung = 0) {
  let x = gerak[0].x;
  let y = gerak[0].y;
  for (let i = 1; i < gerak.length; i++) {
    const g = gerak[i];
    if (detik < g.t) break;
    const p = HALUS(Math.min(1, (detik - g.t) / Math.max(g.lama, 0.01)));
    const dx = g.x - x;
    const dy = g.y - y;
    const jarak = Math.hypot(dx, dy);
    const tekuk = jarak > 0 ? Math.sin(Math.PI * p) * Math.min(40, jarak * 0.12) * lengkung : 0;
    const nx = jarak > 0 ? -dy / jarak : 0;
    const ny = jarak > 0 ? dx / jarak : 0;
    x = x + dx * p + nx * tekuk;
    y = y + dy * p + ny * tekuk;
  }
  return { x, y };
}

function posisiNilai<T extends { t: number; lama: number }>(gerak: T[], detik: number, ambil: (g: T) => number) {
  let nilai = ambil(gerak[0]);
  for (let i = 1; i < gerak.length; i++) {
    const g = gerak[i];
    if (detik < g.t) break;
    nilai = interpolate(detik, [g.t, g.t + Math.max(g.lama, 0.01)], [nilai, ambil(g)], { ...JEPIT, easing: HALUS });
  }
  return nilai;
}

// Geseran supaya titik fokus kamera jatuh di tengah jendela tanpa
// memperlihatkan tepi luar tangkapan. Tangkapan yang lebih kecil dari
// jendelanya ditaruh di tengah.
function geser(jendela: number, isi: number, fokus: number) {
  if (isi <= jendela) return (jendela - isi) / 2;
  return Math.min(0, Math.max(jendela - isi, jendela / 2 - fokus));
}

export const Adegan: React.FC<{ naskah: Naskah; mulai?: number; total?: number; nomor?: number }> = ({
  naskah,
  mulai = 0,
  total = 1,
  nomor,
}) => {
  const frame = useCurrentFrame();
  const detik = frame / FPS;
  const hp = naskah.perangkat === "hp";
  const layar = LAYAR[naskah.perangkat];
  const jendela = hp ? LENSA : JENDELA;

  const z = posisiNilai(naskah.kamera, detik, (k) => k.z);
  const { x: fx, y: fy } = posisi(naskah.kamera, detik);
  const s = (jendela.lebar / layar.lebar) * z;
  const tx = geser(jendela.lebar, layar.lebar * s, fx * s);
  const ty = geser(jendela.tinggi, layar.tinggi * s, fy * s);

  const klik = naskah.kursor.filter((k) => k.klik).map((k) => ({ x: k.x, y: k.y, t: k.t + k.lama }));
  const isi = <Lapisan naskah={naskah} detik={detik} klik={klik} />;
  const diperbesar = (
    <div
      style={{
        position: "absolute",
        width: layar.lebar,
        height: layar.tinggi,
        transformOrigin: "0 0",
        transform: `translate(${tx}px, ${ty}px) scale(${s})`,
      }}
    >
      {isi}
    </div>
  );

  // Bagian layar HP yang sedang tampil di lensa, dalam piksel layar HP.
  const atas = Math.max(0, -ty / s);
  const bawah = Math.min(layar.tinggi, (jendela.tinggi - ty) / s);

  let kini = naskah.layar[0];
  for (const l of naskah.layar) if (detik >= l.t) kini = l;

  return (
    <Latar detikGlobal={(mulai + frame) / FPS}>
      {hp ? (
        <>
          <Corong
            atas={HP.y + atas * SKALA_HP}
            bawah={HP.y + bawah * SKALA_HP}
            tampak={interpolate(detik, [0.8, 1.6], [0, 1], JEPIT)}
          />
          <BingkaiHp detik={detik}>
            <div
              style={{
                position: "absolute",
                width: layar.lebar,
                height: layar.tinggi,
                transformOrigin: "0 0",
                transform: `scale(${SKALA_HP})`,
              }}
            >
              {isi}
              <div
                style={{
                  position: "absolute",
                  left: 0,
                  top: atas,
                  width: layar.lebar,
                  height: bawah - atas,
                  boxSizing: "border-box",
                  border: `3px solid ${WARNA.merek600}`,
                  boxShadow: "0 0 0 2000px rgba(15, 23, 42, 0.28)",
                }}
              />
            </div>
          </BingkaiHp>
          <Tahapan daftar={naskah.daftarTahap} riwayat={naskah.tahap} detik={detik} />
          <Lensa detik={detik}>{diperbesar}</Lensa>
        </>
      ) : (
        <Jendela detik={detik} layar={kini.src}>
          {diperbesar}
        </Jendela>
      )}

      {naskah.tuts.map((t, i) => (
        <Tuts key={i} teks={t.teks} umur={detik - t.t} />
      ))}

      <BilahCaption
        nomor={nomor ?? naskah.nomor}
        judul={naskah.judul}
        caption={naskah.caption}
        detik={detik}
        kemajuan={Math.min(1, (mulai + frame) / total)}
      />

      {klik.map((k, i) => (
        <Sequence key={i} from={Math.round(k.t * FPS)} durationInFrames={8} layout="none">
          <Audio src={staticFile("suara/klik.wav")} volume={0.45} />
        </Sequence>
      ))}
    </Latar>
  );
};

// Tangkapan layar beserta semua yang digambar di atasnya, dalam piksel layar
// aslinya. Di layar HP lapisan ini digambar dua kali: utuh di gambar HP dan
// diperbesar di lensa.
const Lapisan: React.FC<{ naskah: Naskah; detik: number; klik: Klik[] }> = ({ naskah, detik, klik }) => {
  const hp = naskah.perangkat === "hp";
  const layar = LAYAR[naskah.perangkat];
  const kursor = posisi(naskah.kursor, detik, 1);
  const sejakKlik = Math.min(...klik.map((k) => (detik >= k.t ? detik - k.t : 99)), 99);
  const tekan = sejakKlik < 0.35 ? Math.sin((Math.PI * sejakKlik) / 0.35) : 0;

  let indeks = 0;
  naskah.layar.forEach((l, i) => {
    if (detik >= l.t) indeks = i;
  });
  const kini = naskah.layar[indeks];
  const lalu = indeks > 0 ? naskah.layar[indeks - 1] : null;
  const muncul = indeks === 0 ? 1 : interpolate(detik, [kini.t, kini.t + 0.5], [0, 1], JEPIT);
  const ukuran = { position: "absolute" as const, left: 0, top: 0, width: layar.lebar, height: layar.tinggi };

  return (
    <>
      {lalu && muncul < 1 ? <Img src={staticFile(`layar/${lalu.src}.png`)} style={ukuran} /> : null}
      <Img src={staticFile(`layar/${kini.src}.png`)} style={{ ...ukuran, opacity: muncul }} />

      {naskah.ketik.map((k, i) =>
        detik >= k.dari - 0.05 && detik < k.tahan ? <Ketikan key={i} {...k} detik={detik} /> : null,
      )}

      {naskah.sorot.map((so, i) => (
        <Sorotan key={i} {...so} detik={detik} lebarLayar={layar.lebar} />
      ))}

      {klik.map((k, i) => (
        <Riak key={i} x={k.x} y={k.y} umur={detik - k.t} />
      ))}

      {hp ? <Jari x={kursor.x} y={kursor.y} tekan={tekan} /> : <Kursor x={kursor.x} y={kursor.y} tekan={tekan} />}
    </>
  );
};

// Di layar HP yang menunjuk adalah jari, bukan panah tetikus.
const Jari: React.FC<{ x: number; y: number; tekan: number }> = ({ x, y, tekan }) => (
  <div
    style={{
      position: "absolute",
      left: x - 17,
      top: y - 17,
      width: 34,
      height: 34,
      borderRadius: "50%",
      backgroundColor: `rgba(15, 23, 42, ${0.28 + 0.2 * tekan})`,
      border: "2.5px solid rgba(255, 255, 255, 0.95)",
      boxShadow: "0 4px 10px rgba(15, 23, 42, 0.35)",
      scale: String(1 - 0.2 * tekan),
    }}
  />
);

const Kursor: React.FC<{ x: number; y: number; tekan: number }> = ({ x, y, tekan }) => (
  <div style={{ position: "absolute", left: x, top: y, width: 0, height: 0, scale: String(1 - 0.14 * tekan) }}>
    <div
      style={{
        position: "absolute",
        left: -19,
        top: -19,
        width: 38,
        height: 38,
        borderRadius: "50%",
        backgroundColor: `rgba(58, 116, 204, ${0.18 + 0.2 * tekan})`,
        border: "2px solid rgba(58, 116, 204, 0.5)",
      }}
    />
    <svg width="22" height="30" viewBox="0 0 22 30" style={{ position: "absolute", left: -2, top: -2 }}>
      <path
        d="M2 2 L2 24 L8 18.5 L12 28 L16 26.3 L12 17 L20 17 Z"
        fill="#ffffff"
        stroke={WARNA.tinta}
        strokeWidth="1.8"
        strokeLinejoin="round"
      />
    </svg>
  </div>
);

const Riak: React.FC<{ x: number; y: number; umur: number }> = ({ x, y, umur }) => {
  if (umur < 0 || umur > 0.8) return null;
  const r = interpolate(umur, [0, 0.8], [8, 44], { ...JEPIT, easing: MENDARAT });
  return (
    <div
      style={{
        position: "absolute",
        left: x - r,
        top: y - r,
        width: r * 2,
        height: r * 2,
        borderRadius: "50%",
        border: `2.5px solid ${WARNA.merek600}`,
        backgroundColor: "rgba(58, 116, 204, 0.14)",
        opacity: interpolate(umur, [0, 0.8], [0.85, 0], JEPIT),
      }}
    />
  );
};

const Sorotan: React.FC<{
  dari: number;
  sampai: number;
  kotak: Kotak;
  label?: string;
  redup: boolean;
  detik: number;
  lebarLayar: number;
}> = ({ dari, sampai, kotak, label, redup, detik, lebarLayar }) => {
  if (detik < dari || detik > sampai) return null;
  const tampak = interpolate(detik, [dari, dari + 0.5, sampai - 0.5, sampai], [0, 1, 1, 0], JEPIT);
  const jarak = 6;
  const kanan = kotak.x + kotak.w + 200 < lebarLayar;
  const pop = interpolate(detik, [dari + 0.3, dari + 0.9], [0, 1], { ...JEPIT, easing: MEMANTUL });
  return (
    <>
      <div
        style={{
          position: "absolute",
          left: kotak.x - jarak,
          top: kotak.y - jarak,
          width: kotak.w + jarak * 2,
          height: kotak.h + jarak * 2,
          borderRadius: 12,
          border: `3px solid ${WARNA.merek600}`,
          boxShadow: redup ? "0 0 0 4000px rgba(15, 23, 42, 0.22)" : "0 0 0 6px rgba(58, 116, 204, 0.18)",
          opacity: tampak,
        }}
      />
      {label ? (
        <div
          style={{
            position: "absolute",
            top: kotak.y + kotak.h / 2,
            [kanan ? "left" : "right"]: kanan ? kotak.x + kotak.w + 18 : lebarLayar - kotak.x + 18,
            translate: `0 -50%`,
            display: "flex",
            flexDirection: kanan ? "row" : "row-reverse",
            alignItems: "center",
            opacity: tampak,
            scale: String(0.6 + 0.4 * pop),
            transformOrigin: kanan ? "left center" : "right center",
          }}
        >
          <div
            style={{
              width: 0,
              height: 0,
              borderTop: "8px solid transparent",
              borderBottom: "8px solid transparent",
              [kanan ? "borderRight" : "borderLeft"]: `10px solid ${WARNA.merek700}`,
            }}
          />
          <div
            style={{
              backgroundColor: WARNA.merek700,
              color: "#ffffff",
              fontFamily: HURUF,
              fontSize: 15,
              fontWeight: 700,
              padding: "7px 14px",
              borderRadius: 999,
              whiteSpace: "nowrap",
              boxShadow: "0 6px 16px rgba(15, 23, 42, 0.25)",
            }}
          >
            {label}
          </div>
        </div>
      ) : null}
    </>
  );
};

const Ketikan: React.FC<{
  dari: number;
  sampai: number;
  kotak: Kotak;
  teks: string;
  sandi?: boolean;
  banyakBaris?: boolean;
  detik: number;
}> = ({ dari, sampai, kotak, teks, sandi, banyakBaris, detik }) => {
  const huruf = Math.round(interpolate(detik, [dari, sampai], [0, teks.length], JEPIT));
  const tampil = sandi ? "•".repeat(huruf) : teks.slice(0, huruf);
  const kedip = detik > sampai || Math.floor(detik * 2) % 2 === 0;
  return (
    <div
      style={{
        position: "absolute",
        left: kotak.x + 2,
        top: kotak.y + 2,
        width: kotak.w - 4,
        height: kotak.h - 4,
        backgroundColor: "#ffffff",
        borderRadius: 5,
        padding: banyakBaris ? "10px 14px" : "0 14px",
        display: "flex",
        alignItems: banyakBaris ? "flex-start" : "center",
        fontFamily: HURUF,
        fontSize: 16,
        lineHeight: "24px",
        color: WARNA.tinta,
        whiteSpace: banyakBaris ? "pre-wrap" : "pre",
        overflow: "hidden",
      }}
    >
      <span style={{ letterSpacing: sandi ? 2 : 0 }}>
        {tampil}
        <span
          style={{
            display: "inline-block",
            width: 2,
            height: 20,
            marginLeft: 1,
            verticalAlign: "-4px",
            backgroundColor: kedip ? WARNA.tinta : "transparent",
          }}
        />
      </span>
    </div>
  );
};

const Tuts: React.FC<{ teks: string; umur: number }> = ({ teks, umur }) => {
  if (umur < 0 || umur > 2.6) return null;
  const tampak = interpolate(umur, [0, 0.4, 2.1, 2.6], [0, 1, 1, 0], JEPIT);
  const tekan = umur > 0.9 && umur < 1.2;
  return (
    <div
      style={{
        position: "absolute",
        right: 250,
        top: 560,
        display: "flex",
        flexDirection: "column",
        alignItems: "center",
        gap: 12,
        opacity: tampak,
        scale: String(interpolate(umur, [0, 0.5], [0.7, 1], { ...JEPIT, easing: MEMANTUL })),
      }}
    >
      <div
        style={{
          width: 116,
          height: 116,
          borderRadius: 22,
          backgroundColor: "#ffffff",
          border: "3px solid #cbd5e1",
          boxShadow: tekan ? "0 2px 0 #94a3b8, 0 16px 30px rgba(8,20,50,0.3)" : "0 9px 0 #94a3b8, 0 16px 30px rgba(8,20,50,0.3)",
          translate: tekan ? "0 7px" : "0 0",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          fontFamily: HURUF,
          fontSize: 62,
          fontWeight: 700,
          color: WARNA.tinta,
        }}
      >
        {teks}
      </div>
      <div
        style={{
          fontFamily: HURUF,
          fontSize: 24,
          fontWeight: 700,
          color: "#ffffff",
          backgroundColor: WARNA.merek700,
          padding: "6px 16px",
          borderRadius: 999,
        }}
      >
        Papan ketik
      </div>
    </div>
  );
};
