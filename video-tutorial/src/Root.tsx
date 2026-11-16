import { Composition, Folder, Still } from "remotion";
import { Adegan } from "./Adegan";
import { Alur, DURASI_ALUR } from "./Alur";
import { AdeganAlur, AlurGuru, durasiAlur, Peta } from "./alur/AlurGuru";
import { BAGIAN, LAMA_PETA } from "./alur/naskah";
import { DURASI_EXCEL, Excel } from "./Excel";
import { DURASI_PROMOSI } from "./promo/naskah";
import { Promosi } from "./promo/Promosi";
import { ThumbnailSoal } from "./Thumbnail";
import { DURASI_KARTU, KartuBab } from "./KartuBab";
import { VIDEO, VIDEO_UTAMA } from "./naskah";
import { durasiPenutup, Penutup } from "./Sampul";
import { FPS } from "./tema";
import { susunVideo, VideoTopik } from "./VideoTopik";
import { durasiUtama, VideoUtama } from "./VideoUtama";

const ukuran = { width: 1920, height: 1080, fps: FPS };
const bingkai = (detik: number) => Math.round(detik * FPS);

// Satu komposisi per video, Video1 sampai Video9. Folder Bagian berisi
// potongannya satu per satu, untuk pratinjau di Remotion Studio.
export const RemotionRoot: React.FC = () => (
  <>
    {VIDEO.map((video) => (
      <Composition
        key={video.nomor}
        id={`Video${video.nomor}`}
        component={VideoTopik}
        defaultProps={{ nomor: video.nomor }}
        durationInFrames={susunVideo(video).total}
        {...ukuran}
      />
    ))}
    {/* Video promosi untuk sekolah calon pelanggan. Isi kontak lewat prop. */}
    <Composition id="Promosi" component={Promosi} defaultProps={{ kontak: "" }} durationInFrames={DURASI_PROMOSI} {...ukuran} />
    {/* Tiga video utama dari tangkapan layar, berlatar putih: dua guru, satu pengawas. */}
    <Folder name="Video-utama">
      {VIDEO_UTAMA.map((video) => (
        <Composition
          key={video.id}
          id={video.id}
          component={VideoUtama}
          defaultProps={{ id: video.id }}
          durationInFrames={durasiUtama(video.id)}
          {...ukuran}
        />
      ))}
    </Folder>
    {/* Video alur guru bergaya motion graphic: tiga bagian dan gabungannya. */}
    <Folder name="Alur-guru">
      <Composition id="AlurGuru" component={AlurGuru} defaultProps={{ bagian: -1 }} durationInFrames={durasiAlur(-1)} {...ukuran} />
      {BAGIAN.map((b, ke) => (
        <Composition
          key={b.nama}
          id={`Alur${b.nomor}${b.nama}`}
          component={AlurGuru}
          defaultProps={{ bagian: ke }}
          durationInFrames={durasiAlur(ke)}
          {...ukuran}
        />
      ))}
      <Folder name="Adegan-alur">
        <Composition id="AlurPeta" component={Peta} defaultProps={{ aktif: 1 }} durationInFrames={bingkai(LAMA_PETA)} {...ukuran} />
        {BAGIAN.flatMap((b, ke) =>
          b.adegan.map((a, urut) => (
            <Composition
              key={a.id}
              id={`Alur-${a.id}`}
              component={AdeganAlur}
              defaultProps={{ bagian: ke, urut }}
              durationInFrames={bingkai(a.lama)}
              {...ukuran}
            />
          )),
        )}
      </Folder>
    </Folder>
    {/* Thumbnail YouTube untuk GuruSoalLengkap. */}
    <Still id="ThumbnailSoal" component={ThumbnailSoal} width={1280} height={720} />
    <Folder name="Bagian">
      <Composition
        id="Alur"
        component={Alur}
        defaultProps={{ nomor: 3, jumlah: VIDEO.length, judul: VIDEO[2].judul, peta: VIDEO[2].peta, isi: VIDEO[2].alur }}
        durationInFrames={bingkai(DURASI_ALUR)}
        {...ukuran}
      />
      <Composition
        id="KartuBab"
        component={KartuBab}
        defaultProps={{ nomor: 2, jumlah: 2, judul: "Rumus, esai, dan ubah soal" }}
        durationInFrames={bingkai(DURASI_KARTU)}
        {...ukuran}
      />
      <Composition id="Excel" component={Excel} durationInFrames={bingkai(DURASI_EXCEL)} {...ukuran} />
      {VIDEO.flatMap((video) =>
        video.bagian.map((bagian, urut) =>
          bagian.jenis === "adegan" ? (
            <Composition
              key={`${video.nomor}-${urut}`}
              id={`Adegan${video.nomor}-${urut + 1}`}
              component={Adegan}
              defaultProps={{ naskah: bagian.naskah, nomor: video.nomor }}
              durationInFrames={bingkai(bagian.naskah.durasi)}
              {...ukuran}
            />
          ) : null,
        ),
      )}
      <Composition
        id="Penutup"
        component={Penutup}
        defaultProps={{ ringkas: VIDEO[2].ringkas, berikut: { nomor: 4, judul: VIDEO[3].judul } }}
        durationInFrames={bingkai(durasiPenutup(VIDEO[2].ringkas.length))}
        {...ukuran}
      />
    </Folder>
  </>
);
