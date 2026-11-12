import React from "react";
import { Audio } from "@remotion/media";
import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import { interpolate, staticFile, useVideoConfig } from "remotion";
import { Adegan } from "./Adegan";
import { DURASI_KARTU, KartuBab } from "./KartuBab";
import { ADEGAN } from "./naskah";
import { DURASI_PEMBUKA, DURASI_PENUTUP, Pembuka, Penutup } from "./Sampul";
import { FPS } from "./tema";

export const SILANG = 20; // bingkai saling pudar antar bagian

const bingkai = (detik: number) => Math.round(detik * FPS);

// Urutan bagian beserta bingkai mulainya di video utuh. Bingkai mulai dipakai
// motif latar yang menyambung dan garis kemajuan.
const BAGIAN = [
  { jenis: "pembuka" as const, lama: bingkai(DURASI_PEMBUKA) },
  ...ADEGAN.flatMap((naskah) => [
    { jenis: "kartu" as const, lama: bingkai(DURASI_KARTU), naskah },
    { jenis: "adegan" as const, lama: bingkai(naskah.durasi), naskah },
  ]),
  { jenis: "penutup" as const, lama: bingkai(DURASI_PENUTUP) },
].map((b, i, semua) => ({
  ...b,
  mulai: semua.slice(0, i).reduce((jumlah, s) => jumlah + s.lama, 0) - i * SILANG,
}));

export const TOTAL_BINGKAI = BAGIAN[BAGIAN.length - 1].mulai + BAGIAN[BAGIAN.length - 1].lama;

const Musik: React.FC = () => {
  const { durationInFrames } = useVideoConfig();
  return (
    <Audio
      src={staticFile("suara/musik.mp3")}
      volume={(f) =>
        interpolate(f, [0, 2 * FPS, durationInFrames - 4 * FPS, durationInFrames], [0, 0.32, 0.32, 0], {
          extrapolateLeft: "clamp",
          extrapolateRight: "clamp",
        })
      }
    />
  );
};

export const TutorialGuru: React.FC = () => (
  <>
    <TransitionSeries>
      {BAGIAN.map((b, i) => (
        <React.Fragment key={i}>
          {i > 0 ? (
            <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: SILANG })} />
          ) : null}
          <TransitionSeries.Sequence
            name={b.jenis === "pembuka" || b.jenis === "penutup" ? b.jenis : `${b.naskah.nomor} ${b.jenis}`}
            durationInFrames={b.lama}
          >
            {b.jenis === "pembuka" ? <Pembuka /> : null}
            {b.jenis === "kartu" ? <KartuBab nomor={b.naskah.nomor} judul={b.naskah.judul} mulai={b.mulai} /> : null}
            {b.jenis === "adegan" ? <Adegan naskah={b.naskah} mulai={b.mulai} total={TOTAL_BINGKAI} /> : null}
            {b.jenis === "penutup" ? <Penutup mulai={b.mulai} /> : null}
          </TransitionSeries.Sequence>
        </React.Fragment>
      ))}
    </TransitionSeries>
    <Musik />
  </>
);
