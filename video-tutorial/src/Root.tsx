import { Composition, Folder } from "remotion";
import { Adegan } from "./Adegan";
import { DURASI_KARTU, KartuBab } from "./KartuBab";
import { ADEGAN } from "./naskah";
import { DURASI_PEMBUKA, DURASI_PENUTUP, Pembuka, Penutup } from "./Sampul";
import { TOTAL_BINGKAI, TutorialGuru } from "./TutorialGuru";
import { FPS } from "./tema";

const ukuran = { width: 1920, height: 1080, fps: FPS };
const bingkai = (detik: number) => Math.round(detik * FPS);

export const RemotionRoot: React.FC = () => (
  <>
    <Composition id="TutorialGuru" component={TutorialGuru} durationInFrames={TOTAL_BINGKAI} {...ukuran} />
    <Folder name="Bagian">
      <Composition id="Pembuka" component={Pembuka} durationInFrames={bingkai(DURASI_PEMBUKA)} {...ukuran} />
      <Composition
        id="KartuBab"
        component={KartuBab}
        defaultProps={{ nomor: 4, judul: "Tulis soal" }}
        durationInFrames={bingkai(DURASI_KARTU)}
        {...ukuran}
      />
      {ADEGAN.map((naskah) => (
        <Composition
          key={naskah.nomor}
          id={`Adegan${naskah.nomor}`}
          component={Adegan}
          defaultProps={{ naskah }}
          durationInFrames={bingkai(naskah.durasi)}
          {...ukuran}
        />
      ))}
      <Composition id="Penutup" component={Penutup} durationInFrames={bingkai(DURASI_PENUTUP)} {...ukuran} />
    </Folder>
  </>
);
