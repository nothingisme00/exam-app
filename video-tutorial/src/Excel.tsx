import React from "react";
import { Img, interpolate, staticFile, useCurrentFrame } from "remotion";
import { BilahCaption, Latar } from "./Bingkai";
import { useTema } from "./Tema";
import { FPS, HURUF, JENDELA, JEPIT, MEMANTUL, MENDARAT, WARNA } from "./tema";

// Tiruan lembar template soal yang terisi sendiri baris demi baris. Excel
// tidak bisa ditangkap dari browser, dan gambar bergerak lebih mudah diikuti
// daripada tangkapan lembar yang sudah penuh. Bentuk lembarnya mengikuti
// App\Support\TemplateSoal: kolom NO, BAGIAN, ISI, satu soal satu blok baris.

export type JenisLembar = "pg" | "pgLengkap" | "pgk" | "esai" | "cerita";

// `blok` nomor soal di kolom NO. `dari` detik mulai diketik.
type Baris = { blok: number; bagian: string; isi?: string; dari?: number; biru?: boolean; gambar?: boolean };
type Caption = { dari: number; sampai: number; teks: string };

type Lembar = {
  berkas: string;
  judul: string;
  durasi: number;
  baris: Baris[];
  caption: Caption[];
  // Detik gambar ditempel di baris GAMBAR blok pertama, kalau ada.
  tempel?: number;
  // Sorotan kolom NO dan BAGIAN, baris biru, dan satu sel ISI, [dari, sampai].
  sorotKolom?: [number, number];
  sorotBiru?: [number, number];
  sorotSel?: { baris: number; waktu: [number, number] };
};

const HIJAU = "#107c41";
const BIRU_MUDA = "#dbeafe";
const GARIS = "#d4d9e1";
const TINGGI = 60;
const LEBAR = { nomor: 62, a: 110, b: 250 };
const BIRU = ["CERITA", "GAMBAR", "C", "D", "E"];
const BAGIAN_PG = ["CERITA", "SOAL", "GAMBAR", "A", "B", "C", "D", "E", "KUNCI"];

// Satu blok soal. `isi` berisi bagian => [teks, detik mulai diketik].
const blok = (nomor: number, bagian: string[], isi: Record<string, [string, number]> = {}): Baris[] =>
  bagian.map((nama) => ({
    blok: nomor,
    bagian: nama,
    isi: isi[nama]?.[0],
    dari: isi[nama]?.[1],
    biru: BIRU.includes(nama),
    gambar: nama === "GAMBAR",
  }));

export const LEMBAR: Record<JenisLembar, Lembar> = {
  // Versi ringkas untuk Guru1Soal. Baris E sengaja kosong, supaya terlihat
  // baris biru boleh dilewati.
  pg: {
    berkas: "Template_Soal_Pilihan_Ganda.xlsx",
    judul: "Isi template",
    durasi: 27,
    baris: [
      ...blok(1, BAGIAN_PG, {
        SOAL: ["Perhatikan gambar segitiga siku siku berikut. Luasnya adalah ...", 5.4],
        A: ["14 cm²", 8.3],
        B: ["24 cm²", 9.1],
        C: ["28 cm²", 9.9],
        D: ["48 cm²", 10.7],
        KUNCI: ["B", 13.4],
      }),
      ...blok(2, ["CERITA", "SOAL"]),
    ],
    caption: [
      { dari: 0.6, sampai: 5.0, teks: "Buka template di Excel. Nomor dan nama bagiannya sudah tertulis" },
      { dari: 5.0, sampai: 12.6, teks: "Ketik soalnya di kolom ISI, lalu pilihan jawabannya" },
      { dari: 12.6, sampai: 16.6, teks: "Di baris KUNCI, tulis huruf jawaban yang benar" },
      { dari: 16.6, sampai: 21.6, teks: "Punya gambar? Tempel langsung di baris GAMBAR" },
      { dari: 21.6, sampai: 26.2, teks: "Baris biru boleh dikosongkan. Simpan berkasnya, lalu unggah" },
    ],
    tempel: 17.2,
    sorotKolom: [1.6, 4.8],
    sorotBiru: [22.0, 25.8],
  },
  // Versi lengkap untuk GuruSoalLengkap, tiap kalimat diberi waktu lebih.
  pgLengkap: {
    berkas: "Template_Soal_Pilihan_Ganda.xlsx",
    judul: "Template pilihan ganda",
    durasi: 44,
    baris: [
      ...blok(1, BAGIAN_PG, {
        SOAL: ["Perhatikan gambar segitiga siku siku berikut. Luasnya adalah ...", 9.4],
        A: ["14 cm²", 16.2],
        B: ["24 cm²", 17.2],
        C: ["28 cm²", 18.2],
        D: ["48 cm²", 19.2],
        KUNCI: ["B", 24.6],
      }),
      ...blok(2, ["CERITA", "SOAL"]),
    ],
    caption: [
      { dari: 0.8, sampai: 8.0, teks: "Buka template di Excel. Satu soal mengisi satu blok baris, bernomor 1, 2, 3" },
      { dari: 8.0, sampai: 15.0, teks: "Ketik pertanyaannya di kolom ISI, pada baris SOAL" },
      { dari: 15.0, sampai: 22.6, teks: "Lalu pilihan jawabannya di baris A sampai E" },
      { dari: 22.6, sampai: 29.0, teks: "Di baris KUNCI, tulis huruf jawaban yang benar" },
      { dari: 29.0, sampai: 36.0, teks: "Punya gambar? Salin gambarnya, klik sel GAMBAR, lalu tempel" },
      { dari: 36.0, sampai: 43.2, teks: "Baris biru boleh dikosongkan, misalnya pilihan E" },
    ],
    tempel: 31.6,
    sorotKolom: [2.0, 7.4],
    sorotBiru: [36.6, 42.6],
  },
  pgk: {
    berkas: "Template_Soal_Pilihan_Ganda_Kompleks.xlsx",
    judul: "Template PG kompleks",
    durasi: 30,
    baris: [
      ...blok(1, BAGIAN_PG, {
        SOAL: ["Manakah yang merupakan bilangan prima?", 6.4],
        A: ["2", 10.6],
        B: ["9", 11.4],
        C: ["11", 12.2],
        D: ["15", 13.0],
        E: ["21", 13.8],
        KUNCI: ["A,C", 19.0],
      }),
      ...blok(2, ["CERITA", "SOAL"]),
    ],
    caption: [
      { dari: 0.8, sampai: 6.0, teks: "Template PG kompleks bentuknya sama dengan pilihan ganda" },
      { dari: 6.0, sampai: 17.0, teks: "Isi pertanyaan dan pilihannya seperti biasa" },
      { dari: 17.0, sampai: 29.2, teks: "Kuncinya boleh lebih dari satu. Pisahkan dengan koma, misalnya A,C" },
    ],
    sorotSel: { baris: 8, waktu: [20.4, 28.6] },
  },
  esai: {
    berkas: "Template_Soal_Esai.xlsx",
    judul: "Template esai",
    durasi: 28,
    baris: [
      ...blok(1, ["CERITA", "SOAL", "GAMBAR"], { SOAL: ["Jelaskan langkah menyelesaikan persamaan 2x + 6 = 14.", 7.0] }),
      ...blok(2, ["CERITA", "SOAL", "GAMBAR"], {
        SOAL: ["Sebutkan dua contoh penggunaan perbandingan dalam kehidupan sehari-hari.", 13.0],
      }),
      ...blok(3, ["CERITA", "SOAL", "GAMBAR"]),
    ],
    caption: [
      { dari: 0.8, sampai: 6.6, teks: "Template esai hanya punya baris CERITA, SOAL, dan GAMBAR" },
      { dari: 6.6, sampai: 19.0, teks: "Tulis pertanyaannya saja. Esai tidak punya kunci jawaban" },
      { dari: 19.0, sampai: 27.2, teks: "Jawaban esai diberi skor 0 sampai 10 oleh guru sesudah ujian" },
    ],
    sorotKolom: [1.4, 6.0],
  },
  cerita: {
    berkas: "Template_Soal_Pilihan_Ganda.xlsx",
    judul: "Soal dengan cerita",
    durasi: 36,
    baris: [
      ...blok(1, BAGIAN_PG, {
        CERITA: ["Sebuah toko menjual pensil Rp2.000 per batang dan buku Rp5.000 per buah.", 7.0],
        SOAL: ["Harga 3 pensil adalah ...", 14.0],
        A: ["Rp5.000", 16.2],
        B: ["Rp6.000", 16.9],
        C: ["Rp7.000", 17.6],
        KUNCI: ["B", 18.6],
      }),
      ...blok(2, ["CERITA", "SOAL"], { CERITA: ["SAMA", 23.6], SOAL: ["Harga 2 buku adalah ...", 26.0] }),
    ],
    caption: [
      { dari: 0.8, sampai: 6.4, teks: "Beberapa soal bisa memakai satu cerita atau bacaan yang sama" },
      { dari: 6.4, sampai: 13.4, teks: "Tulis ceritanya di baris CERITA soal pertama" },
      { dari: 13.4, sampai: 21.6, teks: "Isi soal, pilihan, dan kuncinya seperti biasa" },
      { dari: 21.6, sampai: 29.6, teks: "Soal berikutnya cukup menulis SAMA di baris CERITA" },
      { dari: 29.6, sampai: 35.2, teks: "Di ujian, soal-soal itu tampil berurutan bersama ceritanya" },
    ],
    sorotSel: { baris: 9, waktu: [24.4, 29.4] },
  },
};

export const durasiExcel = (lembar: JenisLembar = "pg") => LEMBAR[lembar].durasi;
export const DURASI_EXCEL = durasiExcel("pg");

const lamaKetik = (teks: string) => Math.min(2.4, Math.max(0.3, teks.length / 26));

export const Excel: React.FC<{ nomor?: number; mulai?: number; total?: number; lembar?: JenisLembar }> = ({
  nomor = 4,
  mulai = 0,
  total = 1,
  lembar = "pg",
}) => {
  const frame = useCurrentFrame();
  const tema = useTema();
  const d = frame / FPS;
  const L = LEMBAR[lembar];
  // Lembar tanpa gambar: waktunya ditaruh jauh sesudah video selesai, supaya
  // interpolate tetap menerima angka biasa.
  const TEMPEL = L.tempel ?? 9999;
  const jendela = (w?: [number, number]) => (w ? interpolate(d, [w[0], w[0] + 0.6, w[1] - 0.6, w[1]], [0, 1, 1, 0], JEPIT) : 0);
  const masuk = interpolate(d, [0, 1.1], [0, 1], { ...JEPIT, easing: MENDARAT });
  const tinggiGambar = interpolate(d, [TEMPEL - 0.4, TEMPEL + 0.3], [TINGGI, 168], { ...JEPIT, easing: MENDARAT });
  const gambarMuncul = interpolate(d, [TEMPEL, TEMPEL + 0.6], [0, 1], { ...JEPIT, easing: MEMANTUL });
  const sorotKolom = jendela(L.sorotKolom);
  const sorotBiru = jendela(L.sorotBiru);
  const sorotSel = jendela(L.sorotSel?.waktu);
  const tuts = interpolate(d, [TEMPEL - 0.8, TEMPEL - 0.4, TEMPEL + 1.6, TEMPEL + 2.1], [0, 1, 1, 0], JEPIT);
  const barisGambar = L.baris.findIndex((b) => b.gambar);
  const lamaBlokPertama = L.baris.filter((b) => b.blok === L.baris[0].blok).length;

  // Sel yang sedang dipilih: baris terakhir yang mulai diketik atau ditempeli.
  let aktif = 1;
  L.baris.forEach((b, i) => {
    if (b.dari !== undefined && d >= b.dari - 0.3) aktif = i;
  });
  if (d >= TEMPEL - 0.8 && d < TEMPEL + 4.4) aktif = barisGambar;
  if (L.sorotBiru && d >= L.sorotBiru[0]) aktif = L.baris.findIndex((b) => b.bagian === "E");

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
          {L.berkas}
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

        {L.baris.map((b, i) => {
          const tinggi = b.gambar && i === barisGambar ? tinggiGambar : TINGGI;
          const awalBlok = i === 0 || L.baris[i - 1].blok !== b.blok;
          const teks = b.isi ?? "";
          const huruf =
            b.dari === undefined ? 0 : Math.round(interpolate(d, [b.dari, b.dari + lamaKetik(teks)], [0, teks.length], JEPIT));
          const dipilih = i === aktif;
          const disorot = L.sorotSel?.baris === i;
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
              <div style={{ ...sel, width: LEBAR.a, paddingLeft: 16, fontWeight: 800 }}>{awalBlok ? b.blok : ""}</div>
              <div
                style={{
                  ...sel,
                  width: LEBAR.b,
                  paddingLeft: 16,
                  fontWeight: b.bagian === "SOAL" ? 800 : 500,
                  backgroundColor: b.biru ? BIRU_MUDA : undefined,
                  boxShadow: b.biru && i < lamaBlokPertama ? `inset 0 0 0 ${4 * sorotBiru}px ${WARNA.merek600}` : undefined,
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
                  boxShadow: disorot && sorotSel > 0
                    ? `inset 0 0 0 ${4 * sorotSel}px ${WARNA.merek600}`
                    : dipilih
                      ? `inset 0 0 0 3px ${HIJAU}`
                      : undefined,
                  fontWeight: disorot && sorotSel > 0.5 ? 700 : undefined,
                }}
              >
                {teks.slice(0, huruf)}
                {dipilih && b.dari !== undefined && d < b.dari + lamaKetik(teks) + 0.5 && Math.floor(d * 2) % 2 === 0 ? (
                  <span style={{ display: "inline-block", width: 2, height: 30, marginLeft: 2, backgroundColor: WARNA.tinta }} />
                ) : null}
                {b.gambar && i === barisGambar && gambarMuncul > 0 ? (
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
            height: TINGGI * (lamaBlokPertama + 1),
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

      <BilahCaption nomor={nomor} judul={L.judul} caption={L.caption} detik={d} kemajuan={Math.min(1, (mulai + frame) / total)} />
    </Latar>
  );
};
