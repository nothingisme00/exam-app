import React from "react";
import { Audio } from "@remotion/media";
import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import { interpolate, staticFile, useVideoConfig } from "remotion";
import { Adegan } from "./Adegan";
import { Alur, DURASI_ALUR } from "./Alur";
import { DURASI_EXCEL, Excel } from "./Excel";
import { DURASI_KARTU, KartuBab } from "./KartuBab";
import { VIDEO, Video } from "./naskah";
import { durasiPenutup, Penutup } from "./Sampul";
import { FPS, SILANG } from "./tema";

const bingkai = (detik: number) => Math.round(detik * FPS);

type Potongan =
  | { jenis: "alur"; lama: number }
  | { jenis: "kartu"; lama: number; urut: number; judul: string }
  | { jenis: "adegan"; lama: number; urut: number }
  | { jenis: "excel"; lama: number }
  | { jenis: "penutup"; lama: number };

// Urutan potongan satu video beserta bingkai mulainya. Bingkai mulai dipakai
// motif latar yang menyambung dan garis kemajuan. Kartu bagian hanya untuk
// video yang seluruhnya adegan dan lebih dari satu.
export function susunVideo(video: Video) {
  const pakaiKartu = video.bagian.length > 1 && video.bagian.every((b) => b.jenis === "adegan");
  const potongan: Potongan[] = [{ jenis: "alur", lama: bingkai(DURASI_ALUR) }];

  video.bagian.forEach((b, urut) => {
    if (b.jenis === "excel") {
      potongan.push({ jenis: "excel", lama: bingkai(DURASI_EXCEL) });
      return;
    }
    if (pakaiKartu) potongan.push({ jenis: "kartu", lama: bingkai(DURASI_KARTU), urut, judul: b.naskah.judul });
    potongan.push({ jenis: "adegan", lama: bingkai(b.naskah.durasi), urut });
  });

  potongan.push({ jenis: "penutup", lama: bingkai(durasiPenutup(video.ringkas.length)) });

  const bermula = potongan.map((p, i, semua) => ({
    ...p,
    mulai: semua.slice(0, i).reduce((jumlah, s) => jumlah + s.lama, 0) - i * SILANG,
  }));
  const akhir = bermula[bermula.length - 1];

  return { potongan: bermula, total: akhir.mulai + akhir.lama };
}

export const Musik: React.FC = () => {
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

export const VideoTopik: React.FC<{ nomor: number }> = ({ nomor }) => {
  const video = VIDEO[nomor - 1];
  const berikut = VIDEO[nomor];
  const { potongan, total } = susunVideo(video);
  const jumlahAdegan = video.bagian.length;

  return (
    <>
      <TransitionSeries>
        {potongan.map((p, i) => {
          const bagian = "urut" in p ? video.bagian[p.urut] : null;
          return (
            <React.Fragment key={i}>
              {i > 0 ? (
                <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: SILANG })} />
              ) : null}
              <TransitionSeries.Sequence name={p.jenis} durationInFrames={p.lama}>
                {p.jenis === "alur" ? (
                  <Alur nomor={video.nomor} jumlah={VIDEO.length} judul={video.judul} peta={video.peta} isi={video.alur} />
                ) : null}
                {p.jenis === "kartu" ? (
                  <KartuBab nomor={p.urut + 1} jumlah={jumlahAdegan} judul={p.judul} mulai={p.mulai} />
                ) : null}
                {p.jenis === "adegan" && bagian?.jenis === "adegan" ? (
                  <Adegan naskah={bagian.naskah} nomor={video.nomor} mulai={p.mulai} total={total} />
                ) : null}
                {p.jenis === "excel" ? <Excel nomor={video.nomor} mulai={p.mulai} total={total} /> : null}
                {p.jenis === "penutup" ? (
                  <Penutup
                    ringkas={video.ringkas}
                    berikut={berikut ? { nomor: berikut.nomor, judul: berikut.judul } : undefined}
                    mulai={p.mulai}
                  />
                ) : null}
              </TransitionSeries.Sequence>
            </React.Fragment>
          );
        })}
      </TransitionSeries>
      <Musik />
    </>
  );
};
