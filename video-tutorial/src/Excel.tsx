import React from "react";
import { Img, interpolate, staticFile, useCurrentFrame } from "remotion";
import { BilahCaption, Latar } from "./Bingkai";
import { useTema } from "./Tema";
import { FPS, HURUF, JENDELA, JEPIT, MEMANTUL, MENDARAT, WARNA } from "./tema";

// Tiruan lembar template soal yang terisi sendiri baris demi baris. Excel
// tidak bisa ditangkap dari browser, dan gambar bergerak lebih mudah diikuti
// daripada tangkapan lembar yang sudah penuh. Bentuk lembarnya mengikuti
// App\Support\TemplateSoal: kolom NO, BAGIAN, ISI, satu soal satu blok baris.

export const DURASI_EXCEL = 27;

const HIJAU = "#107c41";
const BIRU_MUDA = "#dbeafe";
const GARIS = "#d4d9e1";
const TINGGI = 60;
const LEBAR = { nomor: 62, a: 110, b: 250 };

type Baris = { bagian: string; isi?: string; dari?: number; biru?: boolean; gambar?: boolean };

// `dari` adalah detik mulai diketik. Baris E sengaja kosong, supaya terlihat
// baris biru boleh dilewati.
const BLOK: Baris[] = [
  { bagian: "CERITA", biru: true },
  { bagian: "SOAL", isi: "Perhatikan gambar segitiga siku siku berikut. Luasnya adalah ...", dari: 5.4 },
  { bagian: "GAMBAR", biru: true, gambar: true },
  { bagian: "A", isi: "14 cm²", dari: 8.3 },
  { bagian: "B", isi: "24 cm²", dari: 9.1 },
  { bagian: "C", isi: "28 cm²", dari: 9.9, biru: true },
  { bagian: "D", isi: "48 cm²", dari: 10.7, biru: true },
  { bagian: "E", biru: true },
  { bagian: "KUNCI", isi: "B", dari: 13.4 },
];

const TEMPEL = 17.2; // detik gambar ditempel

const CAPTION = [
  { dari: 0.6, sampai: 5.0, teks: "Buka template di Excel. Nomor dan nama bagiannya sudah tertulis" },
  { dari: 5.0, sampai: 12.6, teks: "Ketik soalnya di kolom ISI, lalu pilihan jawabannya" },
  { dari: 12.6, sampai: 16.6, teks: "Di baris KUNCI, tulis huruf jawaban yang benar" },
  { dari: 16.6, sampai: 21.6, teks: "Punya gambar? Tempel langsung di baris GAMBAR" },
  { dari: 21.6, sampai: 26.2, teks: "Baris biru boleh dikosongkan. Simpan berkasnya, lalu unggah" },
];

const lamaKetik = (teks: string) => Math.min(2.4, Math.max(0.3, teks.length / 26));

export const Excel: React.FC<{ nomor?: number; mulai?: number; total?: number }> = ({ nomor = 4, mulai = 0, total = 1 }) => {
  const frame = useCurrentFrame();
  const tema = useTema();
  const d = frame / FPS;
  const masuk = interpolate(d, [0, 1.1], [0, 1], { ...JEPIT, easing: MENDARAT });
  const tinggiGambar = interpolate(d, [TEMPEL - 0.4, TEMPEL + 0.3], [TINGGI, 168], { ...JEPIT, easing: MENDARAT });
  const gambarMuncul = interpolate(d, [TEMPEL, TEMPEL + 0.6], [0, 1], { ...JEPIT, easing: MEMANTUL });
  const sorotKolom = interpolate(d, [1.6, 2.2, 4.2, 4.8], [0, 1, 1, 0], JEPIT);
  const sorotBiru = interpolate(d, [22.0, 22.6, 25.2, 25.8], [0, 1, 1, 0], JEPIT);
  const tuts = interpolate(d, [TEMPEL - 0.8, TEMPEL - 0.4, TEMPEL + 1.6, TEMPEL + 2.1], [0, 1, 1, 0], JEPIT);

  // Sel yang sedang dipilih: baris terakhir yang mulai diketik atau ditempeli.
  let aktif = 1;
  BLOK.forEach((b, i) => {
    if (b.dari !== undefined && d >= b.dari - 0.3) aktif = i;
  });
  if (d >= TEMPEL - 0.8 && d < 21.6) aktif = 2;
  if (d >= 21.6) aktif = 7;

  const sel = { borderRight: `1px solid ${GARIS}`, borderBottom: `1px solid ${GARIS}`, display: "flex", alignItems: "center" };

  return (
    <Latar detikGlobal={(mulai + frame) / FPS}>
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
          fontFamily: HURUF,
          color: WARNA.tinta,
          boxShadow: tema.bayang("0 30px 80px rgba(8, 20, 50, 0.45), 0 0 0 1px rgba(255,255,255,0.15)"),
          opacity: masuk,
          scale: String(0.95 + 0.05 * masuk),
          translate: `0 ${(1 - masuk) * 30}px`,
        }}
      >
        <div
          style={{
            height: JENDELA.kepala,
            backgroundColor: HIJAU,
            color: "#ffffff",
            display: "flex",
            alignItems: "center",
            padding: "0 18px",
            gap: 14,
            fontSize: 17,
            fontWeight: 600,
          }}
        >
          <div
            style={{
              width: 24,
              height: 24,
              borderRadius: 5,
              backgroundColor: "#ffffff",
              color: HIJAU,
              fontWeight: 800,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontSize: 16,
            }}
          >
            X
          </div>
          Template_Soal_Pilihan_Ganda.xlsx
        </div>

        {/* Huruf kolom */}
        <div style={{ display: "flex", height: 34, backgroundColor: "#eef1f5", fontSize: 16, color: "#64748b", fontWeight: 600 }}>
          <div style={{ ...sel, width: LEBAR.nomor }} />
          <div style={{ ...sel, width: LEBAR.a, justifyContent: "center" }}>A</div>
          <div style={{ ...sel, width: LEBAR.b, justifyContent: "center" }}>B</div>
          <div style={{ ...sel, flex: 1, justifyContent: "center" }}>C</div>
        </div>

        {/* Baris judul */}
        <div style={{ display: "flex", height: TINGGI, backgroundColor: "#e2e8f0", fontSize: 24, fontWeight: 800 }}>
          <div style={{ ...sel, width: LEBAR.nomor, justifyContent: "center", fontSize: 16, color: "#64748b", fontWeight: 600, backgroundColor: "#eef1f5" }}>7</div>
          <div style={{ ...sel, width: LEBAR.a, paddingLeft: 16 }}>NO</div>
          <div style={{ ...sel, width: LEBAR.b, paddingLeft: 16 }}>BAGIAN</div>
          <div style={{ ...sel, flex: 1, paddingLeft: 16 }}>ISI</div>
        </div>

        {[...BLOK, { bagian: "CERITA", biru: true } as Baris, { bagian: "SOAL" } as Baris].map((b, i) => {
          const tinggi = b.gambar && i === 2 ? tinggiGambar : TINGGI;
          const blokDua = i >= BLOK.length;
          const awalBlok = i === 0 || i === BLOK.length;
          const teks = b.isi ?? "";
          const huruf =
            b.dari === undefined ? 0 : Math.round(interpolate(d, [b.dari, b.dari + lamaKetik(teks)], [0, teks.length], JEPIT));
          const dipilih = !blokDua && i === aktif;
          return (
            <div
              key={i}
              style={{
                display: "flex",
                height: tinggi,
                fontSize: 24,
                borderTop: awalBlok ? `3px solid ${WARNA.tinta}` : undefined,
                boxSizing: "border-box",
              }}
            >
              <div style={{ ...sel, width: LEBAR.nomor, justifyContent: "center", fontSize: 16, color: "#64748b", fontWeight: 600, backgroundColor: "#eef1f5" }}>
                {17 + i}
              </div>
              <div style={{ ...sel, width: LEBAR.a, paddingLeft: 16, fontWeight: 800 }}>{awalBlok ? (blokDua ? 2 : 1) : ""}</div>
              <div
                style={{
                  ...sel,
                  width: LEBAR.b,
                  paddingLeft: 16,
                  fontWeight: b.bagian === "SOAL" ? 800 : 500,
                  backgroundColor: b.biru ? BIRU_MUDA : undefined,
                  boxShadow: b.biru && !blokDua ? `inset 0 0 0 ${4 * sorotBiru}px ${WARNA.merek600}` : undefined,
                }}
              >
                {b.bagian}
              </div>
              <div
                style={{
                  ...sel,
                  flex: 1,
                  paddingLeft: 16,
                  position: "relative",
                  boxShadow: dipilih ? `inset 0 0 0 3px ${HIJAU}` : undefined,
                }}
              >
                {teks.slice(0, huruf)}
                {dipilih && b.dari !== undefined && d < b.dari + lamaKetik(teks) + 0.5 && Math.floor(d * 2) % 2 === 0 ? (
                  <span style={{ display: "inline-block", width: 2, height: 30, marginLeft: 2, backgroundColor: WARNA.tinta }} />
                ) : null}
                {b.gambar && !blokDua && gambarMuncul > 0 ? (
                  <Img
                    src={staticFile("gambar/segitiga.png")}
                    style={{
                      position: "absolute",
                      left: 16,
                      top: 10,
                      height: 146,
                      borderRadius: 6,
                      border: `1px solid ${GARIS}`,
                      opacity: Math.min(1, gambarMuncul * 2),
                      scale: String(0.7 + 0.3 * gambarMuncul),
                      transformOrigin: "left top",
                    }}
                  />
                ) : null}
              </div>
            </div>
          );
        })}

        {/* Kolom NO dan BAGIAN sudah terisi dari templatenya */}
        <div
          style={{
            position: "absolute",
            left: LEBAR.nomor,
            top: JENDELA.kepala + 34,
            width: LEBAR.a + LEBAR.b,
            height: TINGGI * (BLOK.length + 1),
            boxSizing: "border-box",
            border: `4px solid ${WARNA.merek600}`,
            borderRadius: 8,
            boxShadow: "0 0 0 6px rgba(58, 116, 204, 0.18)",
            opacity: sorotKolom,
          }}
        />
      </div>

      {/* Tombol tempel */}
      <div
        style={{
          position: "absolute",
          right: 300,
          top: 250,
          display: "flex",
          alignItems: "center",
          gap: 14,
          opacity: tuts,
          scale: String(interpolate(d, [TEMPEL - 0.8, TEMPEL - 0.3], [0.7, 1], { ...JEPIT, easing: MEMANTUL })),
          fontFamily: HURUF,
          fontWeight: 700,
          color: WARNA.tinta,
        }}
      >
        {["Ctrl", "V"].map((t) => (
          <div
            key={t}
            style={{
              minWidth: 96,
              height: 96,
              padding: "0 22px",
              boxSizing: "border-box",
              borderRadius: 20,
              backgroundColor: "#ffffff",
              border: "3px solid #cbd5e1",
              boxShadow: "0 8px 0 #94a3b8, 0 16px 30px rgba(8,20,50,0.3)",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontSize: 40,
            }}
          >
            {t}
          </div>
        ))}
      </div>

      <BilahCaption nomor={nomor} judul="Isi template" caption={CAPTION} detik={d} kemajuan={Math.min(1, (mulai + frame) / total)} />
    </Latar>
  );
};
