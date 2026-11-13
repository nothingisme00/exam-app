import React from "react";
import { Audio } from "@remotion/media";
import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import { AbsoluteFill, interpolate, staticFile, useCurrentFrame } from "remotion";
import { Latar } from "../Bingkai";
import { Ikon } from "../Ikon";
import { durasiPenutup, Penutup } from "../Sampul";
import { FPS, JEPIT, SILANG, WARNA } from "../tema";
import { Musik } from "../VideoTopik";
import { masuk, naik, pantul } from "./gerak";
import { BAGIAN, IdAdegan, JUDUL_VIDEO, LAMA_PEMBUKA, LAMA_PETA } from "./naskah";
import { BukuNilai, Koreksi, Rapor, Rekap } from "./Nilai";
import { Panggung } from "./Panggung";
import { Kirim, PaketBaru, TigaCara, TulisSoal } from "./Soal";
import { DaftarHadir, KeluarHalaman, MenuAwas, PapanPantau, Token, TutupSesi } from "./Ujian";

const GAMBAR: Record<IdAdegan, React.FC<{ d: number }>> = {
  paketBaru: PaketBaru,
  tulisSoal: TulisSoal,
  tigaCara: TigaCara,
  kirim: Kirim,
  menuAwas: MenuAwas,
  daftarHadir: DaftarHadir,
  token: Token,
  papanPantau: PapanPantau,
  keluarHalaman: KeluarHalaman,
  tutupSesi: TutupSesi,
  koreksi: Koreksi,
  rekap: Rekap,
  bukuNilai: BukuNilai,
  rapor: Rapor,
};

const bingkai = (detik: number) => Math.round(detik * FPS);

// Satu adegan: kerangka Panggung dengan gambar bergeraknya.
export const AdeganAlur: React.FC<{ bagian: number; urut: number; mulai?: number }> = ({ bagian, urut, mulai = 0 }) => {
  const d = useCurrentFrame() / FPS;
  const Gambar = GAMBAR[BAGIAN[bagian].adegan[urut].id];
  return (
    <Panggung bagian={BAGIAN[bagian]} urut={urut} mulai={mulai}>
      <Gambar d={d} />
    </Panggung>
  );
};

const JARAK = 470;
const BULAT = 190;

// Peta tiga bagian. `aktif` -1 berarti pembuka video: ketiganya menyala
// bergantian di bawah judul. Selain itu satu titik menyala sebagai pembuka
// bagiannya.
export const Peta: React.FC<{ aktif: number; mulai?: number }> = ({ aktif, mulai = 0 }) => {
  const frame = useCurrentFrame();
  const d = frame / FPS;
  const pembuka = aktif < 0;
  const awal = pembuka ? 1.6 : 0.5;
  const garis = pembuka
    ? masuk(d, awal + 0.4, 2.0)
    : (Math.max(0, aktif - 1) + (aktif > 0 ? masuk(d, 0.9, 1.0) : 0)) / (BAGIAN.length - 1);

  return (
    <Latar detikGlobal={(mulai + frame) / FPS}>
      <Audio src={staticFile("suara/desir.wav")} volume={0.4} />
      <AbsoluteFill style={{ alignItems: "center", color: "#ffffff" }}>
        <div style={{ marginTop: pembuka ? 150 : 170, textAlign: "center" }}>
          {pembuka ? (
            <>
              <div style={{ fontSize: 34, fontWeight: 600, ...naik(d, 0.2, 20) }}>
                <span style={{ opacity: 0.8 }}>Panduan singkat</span>
              </div>
              <div style={{ fontSize: 124, fontWeight: 800, letterSpacing: -3, lineHeight: 1.1, ...naik(d, 0.4, 50) }}>
                {JUDUL_VIDEO}
              </div>
            </>
          ) : (
            <>
              <div style={{ fontSize: 36, fontWeight: 600, ...naik(d, 0.2, 20) }}>
                <span style={{ opacity: 0.8 }}>
                  Bagian {aktif + 1} dari {BAGIAN.length}
                </span>
              </div>
              <div style={{ fontSize: 132, fontWeight: 800, letterSpacing: -3, lineHeight: 1.1, ...naik(d, 0.4, 50) }}>
                {BAGIAN[aktif].nama}
              </div>
            </>
          )}
        </div>

        <div style={{ position: "absolute", top: 520, left: (1920 - JARAK * 2) / 2, width: JARAK * 2 }}>
          <div
            style={{
              position: "absolute",
              left: 0,
              top: BULAT / 2 - 5,
              width: JARAK * 2,
              height: 10,
              borderRadius: 10,
              backgroundColor: "rgba(255,255,255,0.22)",
              opacity: masuk(d, awal),
            }}
          />
          <div
            style={{
              position: "absolute",
              left: 0,
              top: BULAT / 2 - 5,
              width: JARAK * 2 * garis,
              height: 10,
              borderRadius: 10,
              backgroundColor: "#ffffff",
            }}
          />
          {BAGIAN.map((b, i) => {
            const saat = pembuka ? awal + 0.4 + i * 0.9 : i === aktif ? 1.5 : 0.5 + i * 0.12;
            const nyala = pembuka || i <= aktif ? pantul(d, saat) : 0;
            const utama = pembuka || i === aktif;
            return (
              <div
                key={b.nama}
                style={{
                  position: "absolute",
                  left: i * JARAK - 210,
                  top: 0,
                  width: 420,
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  ...naik(d, awal + i * 0.12, 30),
                }}
              >
                <div
                  style={{
                    width: BULAT,
                    height: BULAT,
                    borderRadius: "50%",
                    backgroundColor: nyala > 0.3 ? "#ffffff" : WARNA.merek800,
                    border: "5px solid rgba(255,255,255,0.55)",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    scale: String(0.84 + (utama ? 0.16 : 0.02) * nyala),
                    boxShadow: nyala > 0.3 && utama ? "0 24px 60px rgba(8,20,50,0.4)" : "none",
                  }}
                >
                  {!pembuka && i < aktif ? (
                    <Ikon nama="centang" ukuran={84} warna={WARNA.merek700} tebal={2.6} />
                  ) : (
                    <Ikon nama={b.ikon} ukuran={88} warna={nyala > 0.3 ? WARNA.merek700 : "#ffffff"} tebal={1.9} />
                  )}
                </div>
                <div style={{ fontSize: 48, fontWeight: 800, marginTop: 26, opacity: utama ? 1 : 0.7 }}>
                  {i + 1}. {b.nama}
                </div>
                <div
                  style={{
                    fontSize: 30,
                    fontWeight: 500,
                    marginTop: 8,
                    opacity: utama ? interpolate(d, [saat + 0.2, saat + 0.7], [0, 0.92], JEPIT) : 0,
                  }}
                >
                  {b.sekilas}
                </div>
              </div>
            );
          })}
        </div>
      </AbsoluteFill>
    </Latar>
  );
};

type Potongan = { nama: string; lama: number; isi: (mulai: number) => React.ReactNode };

const potonganBagian = (ke: number): Potongan[] => [
  { nama: `Peta ${BAGIAN[ke].nama}`, lama: bingkai(LAMA_PETA), isi: (mulai) => <Peta aktif={ke} mulai={mulai} /> },
  ...BAGIAN[ke].adegan.map((a, urut) => ({
    nama: a.judul,
    lama: bingkai(a.lama),
    isi: (mulai: number) => <AdeganAlur bagian={ke} urut={urut} mulai={mulai} />,
  })),
];

const penutup = (ringkas: string[], berikut?: { nomor: number; judul: string }): Potongan => ({
  nama: "Penutup",
  lama: bingkai(durasiPenutup(ringkas.length)),
  isi: (mulai) => <Penutup ringkas={ringkas} berikut={berikut} mulai={mulai} />,
});

// `bagian` 0 sampai 2 untuk video satu bagian, -1 untuk video gabungan.
const susun = (bagian: number): Potongan[] => {
  if (bagian >= 0) {
    const berikut = BAGIAN[bagian + 1];
    return [
      ...potonganBagian(bagian),
      penutup(BAGIAN[bagian].ringkas, berikut ? { nomor: berikut.nomor, judul: berikut.nama } : undefined),
    ];
  }
  return [
    { nama: "Pembuka", lama: bingkai(LAMA_PEMBUKA), isi: (mulai) => <Peta aktif={-1} mulai={mulai} /> },
    ...BAGIAN.flatMap((_, ke) => potonganBagian(ke)),
    penutup(BAGIAN.map((b) => `${b.nama}: ${b.sekilas.toLowerCase()}`)),
  ];
};

export const durasiAlur = (bagian: number) => {
  const potongan = susun(bagian);
  return potongan.reduce((jumlah, p) => jumlah + p.lama, 0) - (potongan.length - 1) * SILANG;
};

export const AlurGuru: React.FC<{ bagian: number }> = ({ bagian }) => {
  let mulai = 0;
  return (
    <>
      <TransitionSeries>
        {susun(bagian).map((p, i) => {
          const awal = mulai;
          mulai += p.lama - SILANG;
          return (
            <React.Fragment key={i}>
              {i > 0 ? (
                <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: SILANG })} />
              ) : null}
              <TransitionSeries.Sequence name={p.nama} durationInFrames={p.lama}>
                {p.isi(awal)}
              </TransitionSeries.Sequence>
            </React.Fragment>
          );
        })}
      </TransitionSeries>
      <Musik />
    </>
  );
};
