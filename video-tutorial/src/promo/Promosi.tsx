import React from "react";
import { Audio } from "@remotion/media";
import { AbsoluteFill, Easing, interpolate, Sequence, staticFile, useCurrentFrame } from "remotion";
import { Ikon, type NamaIkon } from "../Ikon";
import { HURUF_SANS, JEPIT, WARNA } from "../tema";
import {
  IkonBesar,
  keVideo,
  Lensa,
  masuk,
  muncul,
  Palet,
  Penunjuk,
  RiakAlarm,
  Sinyal,
  Sorot,
  Ungkap,
  Usap,
  WARNA_NADA,
  type Ketukan,
} from "./Gerak";
import { ADEGAN, AWAL, type Adegan, BIRAMA, type Di, type Kartu, KETUK, NAMA_APLIKASI, SLOGAN } from "./naskah";
import { Hp, Laptop, letak, masukPerangkat } from "./Perangkat";

// Video promosi untuk sekolah calon pelanggan. Aturan geraknya: tulisan hanya
// bergeser sekali lalu diam di piksel bulat, tanpa pantulan, goyang, atau
// zoom. Yang bergerak terus hanya bentuk tanpa tulisan. Lihat README bagian
// video promosi.

const SLATE = "#475569";

// Denyut ketukan untuk bentuk tanpa tulisan: 1 tepat di ketukan, lalu turun.
const denyut = (f: number) => Math.exp(-(f % KETUK) / 4);

const Pil: React.FC<{ children: React.ReactNode; style?: React.CSSProperties }> = ({ children, style }) => (
  <div
    style={{
      display: "inline-block",
      padding: "8px 20px",
      borderRadius: 999,
      backgroundColor: WARNA.merek50,
      color: WARNA.merek700,
      fontSize: 26,
      fontWeight: 700,
      ...style,
    }}
  >
    {children}
  </div>
);

// Logo: ubin berisi ikon daftar hadir yang garisnya tergambar.
const LogoAplikasi: React.FC<{ ukuran: number; gores: number; terbalik?: boolean }> = ({ ukuran, gores, terbalik }) => (
  <div
    style={{
      width: ukuran,
      height: ukuran,
      borderRadius: ukuran * 0.28,
      backgroundColor: terbalik ? "#ffffff" : WARNA.merek700,
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
    }}
  >
    <Ikon nama="hadir" ukuran={ukuran * 0.58} warna={terbalik ? WARNA.merek700 : "#ffffff"} tebal={2} gores={gores} />
  </div>
);

const goresLogo = (f: number, mulai: number) => interpolate(f, [mulai, mulai + 24], [0, 1], { ...JEPIT, easing: Easing.inOut(Easing.cubic) });

// Pembuka: kalimat pembuka terungkap per kata, lalu nama dan slogan.
const Pembuka: React.FC = () => {
  const f = useCurrentFrame();
  const keluar = interpolate(f, [BIRAMA - 10, BIRAMA - 1], [1, 0], JEPIT);
  const judul: React.CSSProperties = { fontSize: 124, fontWeight: 700, letterSpacing: -3, lineHeight: 1.12 };
  return (
    <AbsoluteFill style={{ alignItems: "center", justifyContent: "center", color: WARNA.tinta }}>
      {/* Dua garis aksen yang memanjang di ketukan, bentuk tanpa tulisan. */}
      <div
        style={{
          position: "absolute",
          left: 0,
          top: 200,
          height: 14,
          width: Math.round(interpolate(f, [0, BIRAMA * 2], [0, 760], { ...JEPIT, easing: Easing.out(Easing.cubic) })),
          borderRadius: "0 14px 14px 0",
          backgroundColor: WARNA.merek700,
        }}
      />
      <div
        style={{
          position: "absolute",
          right: 0,
          bottom: 200,
          height: 14,
          width: Math.round(interpolate(f, [KETUK, BIRAMA * 2], [0, 560], { ...JEPIT, easing: Easing.out(Easing.cubic) })),
          borderRadius: "14px 0 0 14px",
          backgroundColor: WARNA.merek200,
        }}
      />
      <div style={{ position: "absolute", textAlign: "center", opacity: keluar }}>
        <div style={judul}>
          <Ungkap teks="Ujian sekolah," f={f} mulai={4} ukuran={124} jeda={KETUK / 2} />
        </div>
        <div style={{ ...judul, color: WARNA.merek700 }}>
          <Ungkap teks="tanpa kertas." f={f} mulai={4 + KETUK * 2} ukuran={124} jeda={KETUK / 2} />
        </div>
      </div>
      {f >= BIRAMA - 2 ? (
        <div style={{ position: "absolute", display: "flex", flexDirection: "column", alignItems: "center" }}>
          <div style={{ opacity: interpolate(f, [BIRAMA, BIRAMA + 6], [0, 1], JEPIT) }}>
            <LogoAplikasi ukuran={140} gores={goresLogo(f, BIRAMA + 2)} />
          </div>
          <div style={{ fontSize: 96, fontWeight: 700, letterSpacing: -2, marginTop: 34, lineHeight: 1.12 }}>
            <Ungkap teks={NAMA_APLIKASI} f={f} mulai={BIRAMA + 4} ukuran={96} jeda={4} />
          </div>
          <div style={{ fontSize: 40, color: SLATE, marginTop: 14, ...muncul(f, BIRAMA + KETUK * 2) }}>{SLOGAN}</div>
        </div>
      ) : null}
    </AbsoluteFill>
  );
};

const KartuFitur: React.FC<{ kartu: Kartu; f: number }> = ({ kartu, f }) => {
  const w = WARNA_NADA[kartu.nada ?? "biru"];
  const a = kartu.mulai * KETUK;
  return (
    <div
      style={{
        display: "flex",
        alignItems: "center",
        gap: 18,
        padding: "12px 24px 12px 12px",
        borderRadius: 18,
        backgroundColor: "#ffffff",
        border: "2px solid #e2e8f0",
        alignSelf: "flex-start",
        ...muncul(f, a, -40, 0),
      }}
    >
      <div
        style={{
          width: 56,
          height: 56,
          borderRadius: 14,
          backgroundColor: w.latar,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
        }}
      >
        <Ikon nama={kartu.ikon} ukuran={32} warna={w.isi} tebal={2.1} gores={interpolate(f, [a + 2, a + 16], [0, 1], JEPIT)} />
      </div>
      <div style={{ fontSize: 30, fontWeight: 600 }}>{kartu.teks}</div>
    </div>
  );
};

const KIRI = 120;
const LEBAR_KIRI = 600;
const TENGAH_KANAN = 1290;
type Fitur = Extract<Adegan, { jenis: "fitur" }>;

// Perangkat masuk dengan satu geser cepat dari kanan, lalu diam.
const geserMasuk = (f: number, mulai: number): React.CSSProperties => ({
  opacity: interpolate(f, [mulai, mulai + 8], [0, 1], JEPIT),
  translate: `${Math.round((1 - masukPerangkat(f, mulai)) * 120)}px 0px`,
});

const PerangkatFitur: React.FC<{ adegan: Fitur; f: number }> = ({ adegan, f }) => {
  const p = adegan.perangkat;
  if (p.jenis === "laptop") {
    return <Laptop layar={p.layar} alamat={p.alamat} f={f} style={geserMasuk(f, 2)} />;
  }
  if (p.jenis === "hp") {
    return <Hp layar={p.layar} f={f} l={letak(p, "utama", f)} style={geserMasuk(f, 2)} />;
  }
  const kiri = letak(p, "kiri", f);
  const kanan = letak(p, "kanan", f);
  const masukKanan = p.masukKedua * KETUK;
  const label = (teks: string, x: number, gaya: React.CSSProperties) => (
    <div style={{ position: "absolute", left: x - 14, top: kiri.y - 78, width: kiri.lebar + 28, textAlign: "center", ...gaya }}>
      <Pil>{teks}</Pil>
    </div>
  );
  return (
    <>
      {label(p.label[0], kiri.x, geserMasuk(f, 2))}
      <Hp layar={p.kiri} f={f} l={kiri} style={geserMasuk(f, 2)} />
      {f >= masukKanan ? (
        <>
          {label(p.label[1], kanan.x, geserMasuk(f, masukKanan))}
          <Hp layar={p.kanan} f={f} l={kanan} style={geserMasuk(f, masukKanan)} />
        </>
      ) : null}
    </>
  );
};

// Lapisan aksi di atas perangkat: kursor, lensa, sorotan, ikon, dan sinyal.
const AksiFitur: React.FC<{ adegan: Fitur; f: number }> = ({ adegan, f }) => {
  const p = adegan.perangkat;
  const l = (di: Di = "utama") => letak(p, di, f);
  const jari = p.jenis !== "laptop";
  const ketukan: Ketukan[] = [];
  for (const a of adegan.aksi) {
    if (a.jenis !== "ketuk") continue;
    const k = a.video ? a.kotak : keVideo(l(a.di), a.kotak);
    ketukan.push({ bingkai: Math.round(a.ketuk * KETUK), x: k.x + k.w / 2, y: k.y + k.h / 2 });
  }
  return (
    <>
      {adegan.aksi.map((a, i) => {
        switch (a.jenis) {
          case "sorot":
            return <Sorot key={i} f={f} mulai={a.mulai} sampai={a.sampai} k={keVideo(l(a.di), a.kotak)} />;
          case "lensa":
            return (
              <Lensa
                key={i}
                f={f}
                mulai={a.mulai}
                sampai={a.sampai}
                src={a.src}
                potong={a.kotak}
                skala={a.skala}
                lebarLayar={p.jenis === "laptop" ? 1366 : 360}
                asal={keVideo(l(a.di), a.kotak)}
                letak={a.letak}
                tegas={a.tegas}
              />
            );
          case "ikon":
            return <IkonBesar key={i} f={f} ikon={a.ikon} letak={a.letak} mulai={a.mulai} sampai={a.sampai} nada={a.nada} />;
          case "sinyal":
            return <Sinyal key={i} f={f} dari={a.dari} ke={a.ke} mulai={a.mulai} lama={a.lama} />;
          case "riak":
            return <RiakAlarm key={i} f={f} letak={a.letak} mulai={a.mulai} sampai={a.sampai} />;
          case "palet":
            return <Palet key={i} f={f} letak={a.letak} mulai={a.mulai} pilih={a.pilih} />;
          case "usap": {
            const ll = l(a.di);
            return (
              <Usap
                key={i}
                f={f}
                mulai={a.mulai * KETUK}
                dari={[ll.x + a.dari[0] * ll.skala, ll.y + a.dari[1] * ll.skala]}
                ke={[ll.x + a.ke[0] * ll.skala, ll.y + a.ke[1] * ll.skala]}
              />
            );
          }
          default:
            return null;
        }
      })}
      <Penunjuk f={f} ketukan={ketukan} jari={jari} />
    </>
  );
};

const FiturAdegan: React.FC<{ adegan: Fitur }> = ({ adegan }) => {
  const f = useCurrentFrame();
  const ketukKe = Math.floor(f / KETUK) % 4;
  return (
    <AbsoluteFill style={{ color: WARNA.tinta }}>
      {/* Bentuk latar di belakang perangkat, berdenyut kecil di tiap ketukan. */}
      <div
        style={{
          position: "absolute",
          left: TENGAH_KANAN - 470,
          top: 540 - 470,
          width: 940,
          height: 940,
          borderRadius: "50%",
          backgroundColor: WARNA.merek50,
          scale: String(0.6 + 0.4 * masuk(f, 0, 18) + 0.018 * denyut(f)),
        }}
      />
      <div
        style={{
          position: "absolute",
          left: KIRI,
          top: 0,
          width: LEBAR_KIRI,
          height: 1080,
          display: "flex",
          flexDirection: "column",
          justifyContent: "center",
        }}
      >
        <div style={muncul(f, 0, 0, 24)}>
          <Pil>{adegan.nomor}</Pil>
        </div>
        <div style={{ fontSize: 76, fontWeight: 700, letterSpacing: -1.5, lineHeight: 1.1, marginTop: 24 }}>
          <Ungkap teks={adegan.judul} f={f} mulai={3} ukuran={76} />
        </div>
        <div style={{ fontSize: 32, lineHeight: 1.42, color: SLATE, marginTop: 24, ...muncul(f, 12) }}>{adegan.sub}</div>
        <div style={{ display: "flex", flexDirection: "column", gap: 14, marginTop: 40 }}>
          {adegan.kartu.map((k) => (
            <KartuFitur key={k.teks} kartu={k} f={f} />
          ))}
        </div>
      </div>
      <PerangkatFitur adegan={adegan} f={f} />
      <AksiFitur adegan={adegan} f={f} />
      {/* Empat titik ketukan di bawah kiri. Bentuk saja, tanpa tulisan. */}
      <div style={{ position: "absolute", left: KIRI, bottom: 72, display: "flex", gap: 10, opacity: masuk(f, 4) }}>
        {[0, 1, 2, 3].map((i) => (
          <div
            key={i}
            style={{
              width: i === ketukKe ? 40 : 12,
              height: 12,
              borderRadius: 12,
              backgroundColor: i === ketukKe ? WARNA.merek700 : "#cbd5e1",
            }}
          />
        ))}
      </div>
    </AbsoluteFill>
  );
};

const PERAN: { ikon: NamaIkon; nama: string; teks: string }[] = [
  { ikon: "pensil", nama: "Guru", teks: "Menulis soal dan menilai" },
  { ikon: "hadir", nama: "Pengawas", teks: "Memantau ruang dari HP" },
  { ikon: "kelas", nama: "Operator", teks: "Mengatur data dan jadwal" },
  { ikon: "hp", nama: "Siswa", teks: "Mengerjakan dari HP" },
];

const Peran: React.FC = () => {
  const f = useCurrentFrame();
  return (
    <AbsoluteFill style={{ alignItems: "center", color: WARNA.tinta }}>
      <div style={{ marginTop: 230, fontSize: 84, fontWeight: 700, letterSpacing: -2, lineHeight: 1.12 }}>
        <Ungkap teks="Satu aplikasi untuk semua" f={f} mulai={0} ukuran={84} />
      </div>
      <div style={{ display: "flex", gap: 32, marginTop: 90 }}>
        {PERAN.map((p, i) => {
          const a = KETUK * (i + 1);
          return (
            <div
              key={p.nama}
              style={{
                width: 360,
                padding: "36px 30px",
                borderRadius: 24,
                border: "2px solid #e2e8f0",
                backgroundColor: "#ffffff",
                ...muncul(f, a, 0, 48),
              }}
            >
              <div
                style={{
                  width: 84,
                  height: 84,
                  borderRadius: 22,
                  backgroundColor: WARNA.merek700,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                }}
              >
                <Ikon nama={p.ikon} ukuran={48} warna="#ffffff" tebal={2} gores={interpolate(f, [a + 4, a + 20], [0, 1], JEPIT)} />
              </div>
              <div style={{ fontSize: 44, fontWeight: 700, marginTop: 28 }}>{p.nama}</div>
              <div style={{ fontSize: 28, color: SLATE, marginTop: 8, lineHeight: 1.35 }}>{p.teks}</div>
            </div>
          );
        })}
      </div>
    </AbsoluteFill>
  );
};

const Penutup: React.FC<{ kontak: string }> = ({ kontak }) => {
  const f = useCurrentFrame();
  return (
    <AbsoluteFill style={{ backgroundColor: WARNA.merek700, alignItems: "center", justifyContent: "center", color: "#ffffff" }}>
      <AbsoluteFill
        style={{
          backgroundImage:
            "radial-gradient(circle, transparent 13px, rgba(255,255,255,0.09) 14px, rgba(255,255,255,0.09) 16px, transparent 17px)",
          backgroundSize: "52px 52px",
          opacity: masuk(f, 0, 30),
        }}
      />
      <div style={{ display: "flex", flexDirection: "column", alignItems: "center" }}>
        <div style={{ opacity: interpolate(f, [2, 8], [0, 1], JEPIT) }}>
          <LogoAplikasi ukuran={132} gores={goresLogo(f, 4)} terbalik />
        </div>
        <div style={{ fontSize: 104, fontWeight: 700, letterSpacing: -2.5, marginTop: 34, lineHeight: 1.12 }}>
          <Ungkap teks={NAMA_APLIKASI} f={f} mulai={8} ukuran={104} jeda={4} />
        </div>
        <div style={{ fontSize: 42, fontWeight: 500, marginTop: 10, ...muncul(f, KETUK * 2) }}>{SLOGAN}</div>
        <div style={{ display: "flex", gap: 18, marginTop: 56 }}>
          {["Jalan di HP siswa", "Tahan jaringan putus", "Aman dari kecurangan"].map((t, i) => (
            <div
              key={t}
              style={{
                padding: "14px 28px",
                borderRadius: 999,
                backgroundColor: "#ffffff",
                color: WARNA.merek800,
                fontSize: 30,
                fontWeight: 700,
                ...muncul(f, KETUK * (4 + i), 0, 30),
              }}
            >
              {t}
            </div>
          ))}
        </div>
        {kontak ? <div style={{ fontSize: 36, fontWeight: 600, marginTop: 56, ...muncul(f, KETUK * 8) }}>{kontak}</div> : null}
      </div>
    </AbsoluteFill>
  );
};

// Sapuan biru di batas adegan: masuk dari kanan menutup layar tepat di
// ketukan pertama birama, lalu keluar ke kiri membuka adegan berikutnya.
const LAMA_SAPU = 9;
const Sapuan: React.FC = () => {
  const f = useCurrentFrame();
  const tutup = interpolate(f, [0, LAMA_SAPU], [1920, 0], { ...JEPIT, easing: Easing.in(Easing.cubic) });
  const buka = interpolate(f, [LAMA_SAPU, LAMA_SAPU * 2], [0, -1920], { ...JEPIT, easing: Easing.out(Easing.cubic) });
  const x = Math.round(f < LAMA_SAPU ? tutup : buka);
  return (
    <AbsoluteFill style={{ translate: `${x}px 0px` }}>
      <AbsoluteFill style={{ backgroundColor: WARNA.merek700 }} />
      <div style={{ position: "absolute", left: -120, top: 0, width: 120, height: 1080, backgroundColor: WARNA.merek200 }} />
    </AbsoluteFill>
  );
};

const isiAdegan = (a: Adegan, kontak: string) => {
  switch (a.jenis) {
    case "pembuka":
      return <Pembuka />;
    case "fitur":
      return <FiturAdegan adegan={a} />;
    case "peran":
      return <Peran />;
    case "penutup":
      return <Penutup kontak={kontak} />;
  }
};

export const Promosi: React.FC<{ kontak: string }> = ({ kontak }) => (
  <AbsoluteFill style={{ backgroundColor: "#ffffff", fontFamily: HURUF_SANS }}>
    {ADEGAN.map((a, i) => (
      <Sequence key={i} from={AWAL[i]} durationInFrames={a.birama * BIRAMA} name={a.jenis === "fitur" ? a.judul : a.jenis}>
        {isiAdegan(a, kontak)}
      </Sequence>
    ))}
    {AWAL.slice(1).map((awal, i) => (
      <Sequence key={`sapu${i}`} from={awal - LAMA_SAPU} durationInFrames={LAMA_SAPU * 2} name="Sapuan">
        <Sapuan />
      </Sequence>
    ))}
    <Audio src={staticFile("suara/promo.mp3")} />
  </AbsoluteFill>
);
