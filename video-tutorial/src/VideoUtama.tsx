import React from "react";
import { Audio } from "@remotion/media";
import { linearTiming, TransitionSeries } from "@remotion/transitions";
import { fade } from "@remotion/transitions/fade";
import { interpolate, staticFile, useVideoConfig } from "remotion";
import { Adegan } from "./Adegan";
import { Alur, DURASI_ALUR } from "./Alur";
import { durasiExcel, Excel } from "./Excel";
import { DURASI_KARTU, KartuBab } from "./KartuBab";
import { VIDEO_UTAMA, VideoUtama as Isi } from "./naskah";
import { durasiPenutup, Penutup } from "./Sampul";
import { TemaPutih } from "./Tema";
import { FPS, JEPIT, SILANG } from "./tema";

const bingkai = (detik: number) => Math.round(detik * FPS);

// Lagu latarnya 345 detik. Video yang lebih panjang mengulangnya, dan
// volumenya turun sebentar di sambungan supaya ulangannya tidak terasa.
const LAMA_LAGU = 345 * FPS;

type Potongan = { nama: string; lama: number; isi: (mulai: number, total: number) => React.ReactNode };

function potongan(video: Isi): Potongan[] {
  const jumlah = video.bab.length;
  const daftar: Potongan[] = [
    {
      nama: "Pembuka",
      lama: bingkai(DURASI_ALUR),
      isi: () => <Alur nomor={1} jumlah={1} label={video.label} judul={video.judul} peta={video.peta} isi={video.alur} />,
    },
  ];
  video.bab.forEach((b, urut) => {
    if (jumlah > 1) {
      daftar.push({
        nama: `Bab ${urut + 1}`,
        lama: bingkai(DURASI_KARTU),
        isi: (mulai) => <KartuBab nomor={urut + 1} jumlah={jumlah} judul={b.judul} mulai={mulai} />,
      });
    }
    const bagian = b.bagian;
    daftar.push(
      bagian.jenis === "excel"
        ? {
            nama: b.judul,
            lama: bingkai(durasiExcel(bagian.lembar)),
            isi: (mulai, total) => <Excel nomor={urut + 1} mulai={mulai} total={total} lembar={bagian.lembar} />,
          }
        : {
            nama: b.judul,
            lama: bingkai(bagian.naskah.durasi),
            isi: (mulai, total) => <Adegan naskah={bagian.naskah} nomor={urut + 1} mulai={mulai} total={total} />,
          },
    );
  });
  daftar.push({
    nama: "Penutup",
    lama: bingkai(durasiPenutup(video.ringkas.length)),
    isi: (mulai) => <Penutup ringkas={video.ringkas} berikut={video.berikut} mulai={mulai} />,
  });
  return daftar;
}

const cari = (id: string) => VIDEO_UTAMA.find((v) => v.id === id) ?? VIDEO_UTAMA[0];

export const durasiUtama = (id: string) => {
  const daftar = potongan(cari(id));
  return daftar.reduce((jumlah, p) => jumlah + p.lama, 0) - (daftar.length - 1) * SILANG;
};

const Musik: React.FC = () => {
  const { durationInFrames } = useVideoConfig();
  return (
    <Audio
      src={staticFile("suara/musik.mp3")}
      loop
      volume={(f) => {
        const diLagu = f % LAMA_LAGU;
        const sambungan =
          f < LAMA_LAGU
            ? interpolate(diLagu, [LAMA_LAGU - 2 * FPS, LAMA_LAGU], [1, 0], JEPIT)
            : interpolate(diLagu, [0, 2 * FPS, LAMA_LAGU - 2 * FPS, LAMA_LAGU], [0, 1, 1, 0], JEPIT);
        const tepi = interpolate(f, [0, 2 * FPS, durationInFrames - 4 * FPS, durationInFrames], [0, 1, 1, 0], JEPIT);
        return 0.32 * tepi * sambungan;
      }}
    />
  );
};

// Satu video utama: pembuka, kartu bab dan adegannya, lalu penutup, semuanya
// berlatar putih dengan huruf Google Sans.
export const VideoUtama: React.FC<{ id: string }> = ({ id }) => {
  const daftar = potongan(cari(id));
  const total = durasiUtama(id);
  let mulai = 0;
  return (
    <TemaPutih>
      <TransitionSeries>
        {daftar.map((p, i) => {
          const awal = mulai;
          mulai += p.lama - SILANG;
          return (
            <React.Fragment key={i}>
              {i > 0 ? (
                <TransitionSeries.Transition presentation={fade()} timing={linearTiming({ durationInFrames: SILANG })} />
              ) : null}
              <TransitionSeries.Sequence name={p.nama} durationInFrames={p.lama}>
                {p.isi(awal, total)}
              </TransitionSeries.Sequence>
            </React.Fragment>
          );
        })}
      </TransitionSeries>
      <Musik />
    </TemaPutih>
  );
};
