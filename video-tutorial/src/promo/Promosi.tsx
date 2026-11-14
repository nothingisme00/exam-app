import React from "react";
import { Audio } from "@remotion/media";
import { AbsoluteFill, Easing, interpolate, Sequence, staticFile, useCurrentFrame } from "remotion";
import { Ikon, type NamaIkon } from "../Ikon";
import { HURUF_SANS, JEPIT, WARNA } from "../tema";
import { ADEGAN, AWAL, type Adegan, BIRAMA, type Kartu, KETUK, NAMA_APLIKASI } from "./naskah";
import { Hp, LAPTOP, Laptop, lebarHp } from "./Perangkat";

// Video promosi untuk sekolah calon pelanggan. Aturan geraknya: tulisan hanya
// memudar dan bergeser sekali lalu diam di piksel bulat, tanpa pantulan,
// goyang, atau zoom. Lihat README bagian video promosi.

const MENDARAT = Easing.bezier(0.16, 1, 0.3, 1);
const SLATE = "#475569";

// 0 ke 1 mulai bingkai `mulai`, mendarat pelan tanpa melewati 1.
const masuk = (f: number, mulai: number, lama = 14) =>
  interpolate(f, [mulai, mulai + lama], [0, 1], { ...JEPIT, easing: MENDARAT });

// Muncul sambil bergeser. Posisinya dibulatkan dan berakhir tepat di 0.
const muncul = (f: number, mulai: number, x = 0, y = 32): React.CSSProperties => {
  const p = masuk(f, mulai);
  return {
    opacity: interpolate(f, [mulai, mulai + 8], [0, 1], JEPIT),
    translate: `${Math.round((1 - p) * x)}px ${Math.round((1 - p) * y)}px`,
  };
};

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

const LogoAplikasi: React.FC<{ ukuran: number; terbalik?: boolean }> = ({ ukuran, terbalik }) => (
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
    <Ikon nama="hadir" ukuran={ukuran * 0.58} warna={terbalik ? WARNA.merek700 : "#ffffff"} tebal={2} />
  </div>
);

// Pembuka: kalimat pembuka di birama pertama, nama aplikasi di birama kedua.
const Pembuka: React.FC = () => {
  const f = useCurrentFrame();
  const keluar = interpolate(f, [BIRAMA - 10, BIRAMA - 1], [1, 0], JEPIT);
  return (
    <AbsoluteFill style={{ alignItems: "center", justifyContent: "center", color: WARNA.tinta }}>
      <div style={{ position: "absolute", textAlign: "center", opacity: keluar }}>
        <div style={{ fontSize: 120, fontWeight: 700, letterSpacing: -3, lineHeight: 1.1, ...muncul(f, 6) }}>
          Ujian sekolah,
        </div>
        <div
          style={{ fontSize: 120, fontWeight: 700, letterSpacing: -3, lineHeight: 1.1, color: WARNA.merek700, ...muncul(f, 6 + KETUK * 2) }}
        >
          tanpa kertas.
        </div>
      </div>
      {f >= BIRAMA - 2 ? (
        <div style={{ position: "absolute", display: "flex", flexDirection: "column", alignItems: "center" }}>
          <div style={muncul(f, BIRAMA, 0, 40)}>
            <LogoAplikasi ukuran={150} />
          </div>
          <div style={{ fontSize: 110, fontWeight: 700, letterSpacing: -2.5, marginTop: 36, ...muncul(f, BIRAMA + 4) }}>
            {NAMA_APLIKASI}
          </div>
          <div style={{ fontSize: 38, color: SLATE, marginTop: 10, ...muncul(f, BIRAMA + KETUK) }}>
            Ujian berbasis HP untuk sekolah
          </div>
        </div>
      ) : null}
    </AbsoluteFill>
  );
};

const WARNA_KARTU = {
  biru: { latar: WARNA.merek50, ikon: WARNA.merek700 },
  hijau: { latar: "#ecfdf5", ikon: WARNA.hijau },
  merah: { latar: "#fef2f2", ikon: "#dc2626" },
};

const KartuFitur: React.FC<{ kartu: Kartu; f: number }> = ({ kartu, f }) => {
  const w = WARNA_KARTU[kartu.nada ?? "biru"];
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
        ...muncul(f, kartu.mulai * KETUK, -40, 0),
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
        <Ikon nama={kartu.ikon} ukuran={32} warna={w.ikon} tebal={2.1} />
      </div>
      <div style={{ fontSize: 30, fontWeight: 600 }}>{kartu.teks}</div>
    </div>
  );
};

const KIRI = 120;
const LEBAR_KIRI = 600;
const TENGAH_KANAN = 1290;

const PerangkatFitur: React.FC<{ adegan: Extract<Adegan, { jenis: "fitur" }>; f: number }> = ({ adegan, f }) => {
  const p = adegan.perangkat;
  const geser = (mulai: number) => {
    const t = masuk(f, mulai, 16);
    return { opacity: interpolate(f, [mulai, mulai + 8], [0, 1], JEPIT), translate: `${Math.round((1 - t) * 120)}px 0px` };
  };
  if (p.jenis === "laptop") {
    return (
      <Laptop
        layar={p.layar}
        alamat={p.alamat}
        f={f}
        style={{ left: 1920 - 80 - LAPTOP.lebar, top: Math.round((1080 - LAPTOP.tinggi - LAPTOP.kepala) / 2), ...geser(2) }}
      />
    );
  }
  if (p.jenis === "hp") {
    const tinggi = 820;
    return <Hp layar={p.layar} f={f} tinggi={tinggi} style={{ left: TENGAH_KANAN - lebarHp(tinggi) / 2, top: 1080 / 2 - tinggi / 2 - 14, ...geser(2) }} />;
  }
  const tinggi = 740;
  const lebar = lebarHp(tinggi);
  const jarak = 60;
  const atas = 1080 / 2 - tinggi / 2 - 14 + 24;
  // HP siswa mulai di tengah, lalu bergeser ke kiri saat HP pengawas masuk.
  const kedua = masuk(f, p.masukKedua * KETUK, 16);
  const kiriTengah = TENGAH_KANAN - lebar / 2;
  const kiriAkhir = TENGAH_KANAN - lebar - jarak / 2;
  const kiriX = Math.round(kiriTengah + (kiriAkhir - kiriTengah) * kedua);
  const kananX = TENGAH_KANAN + jarak / 2;
  const label = (teks: string, x: number, gaya: React.CSSProperties) => (
    <div style={{ position: "absolute", left: x, top: atas - 64, width: lebar, textAlign: "center", ...gaya }}>
      <Pil>{teks}</Pil>
    </div>
  );
  return (
    <>
      {label(p.label[0], kiriX, geser(2))}
      <Hp layar={p.kiri} f={f} tinggi={tinggi} style={{ left: kiriX, top: atas, ...geser(2) }} />
      {f >= p.masukKedua * KETUK ? (
        <>
          {label(p.label[1], kananX, geser(p.masukKedua * KETUK))}
          <Hp layar={p.kanan} f={f} tinggi={tinggi} style={{ left: kananX, top: atas, ...geser(p.masukKedua * KETUK) }} />
        </>
      ) : null}
    </>
  );
};

const Fitur: React.FC<{ adegan: Extract<Adegan, { jenis: "fitur" }> }> = ({ adegan }) => {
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
          scale: String(1 + 0.018 * denyut(f)),
          opacity: masuk(f, 0, 20),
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
          gap: 0,
        }}
      >
        <div style={muncul(f, 0, 0, 24)}>
          <Pil>{adegan.nomor}</Pil>
        </div>
        <div style={{ fontSize: 76, fontWeight: 700, letterSpacing: -1.5, lineHeight: 1.08, marginTop: 24, ...muncul(f, 3) }}>
          {adegan.judul}
        </div>
        <div style={{ fontSize: 32, lineHeight: 1.42, color: SLATE, marginTop: 24, ...muncul(f, 8) }}>{adegan.sub}</div>
        <div style={{ display: "flex", flexDirection: "column", gap: 14, marginTop: 40 }}>
          {adegan.kartu.map((k) => (
            <KartuFitur key={k.teks} kartu={k} f={f} />
          ))}
        </div>
      </div>
      <PerangkatFitur adegan={adegan} f={f} />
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
      <div style={{ marginTop: 230, fontSize: 84, fontWeight: 700, letterSpacing: -2, ...muncul(f, 0) }}>
        Satu aplikasi untuk semua
      </div>
      <div style={{ display: "flex", gap: 32, marginTop: 90 }}>
        {PERAN.map((p, i) => (
          <div
            key={p.nama}
            style={{
              width: 360,
              padding: "36px 30px",
              borderRadius: 24,
              border: "2px solid #e2e8f0",
              backgroundColor: "#ffffff",
              ...muncul(f, KETUK * (i + 1), 0, 48),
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
              <Ikon nama={p.ikon} ukuran={48} warna="#ffffff" tebal={2} />
            </div>
            <div style={{ fontSize: 44, fontWeight: 700, marginTop: 28 }}>{p.nama}</div>
            <div style={{ fontSize: 28, color: SLATE, marginTop: 8, lineHeight: 1.35 }}>{p.teks}</div>
          </div>
        ))}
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
        <div style={muncul(f, 4, 0, 40)}>
          <LogoAplikasi ukuran={140} terbalik />
        </div>
        <div style={{ fontSize: 120, fontWeight: 700, letterSpacing: -3, marginTop: 34, ...muncul(f, 8) }}>{NAMA_APLIKASI}</div>
        <div style={{ fontSize: 40, marginTop: 8, ...muncul(f, KETUK * 2) }}>
          <span style={{ opacity: 0.92 }}>Ujian yang ringan, aman, dan rapi untuk sekolah Anda.</span>
        </div>
        <div style={{ display: "flex", gap: 18, marginTop: 56 }}>
          {["Jalan di HP siswa", "Tahan jaringan putus", "Sampai rapor"].map((t, i) => (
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
      return <Fitur adegan={a} />;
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
