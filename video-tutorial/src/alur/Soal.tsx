import React from "react";
import { interpolate } from "remotion";
import { Ikon, NamaIkon } from "../Ikon";
import { JEPIT, WARNA } from "../tema";
import { antara, ketik, masuk, naik, pantul, pindah, tumbuh } from "./gerak";
import { ABU, Batang, BAYANG, Centang, Kartu, Kursor, Label, Lencana, NADA, tekan, Tombol } from "./Ui";

type Adegan = React.FC<{ d: number }>;

// Tombol pilih satu, seperti jenjang dan jenis ujian di Paket baru.
const Pilih: React.FC<{ teks: string; nyala: number; lebar: number; skala?: string }> = ({
  teks,
  nyala,
  lebar,
  skala = "1",
}) => (
  <div
    style={{
      width: lebar,
      height: 74,
      borderRadius: 14,
      display: "flex",
      alignItems: "center",
      justifyContent: "center",
      fontSize: 30,
      fontWeight: 600,
      backgroundColor: nyala > 0.5 ? WARNA.merek700 : "#ffffff",
      border: `3px solid ${nyala > 0.5 ? WARNA.merek700 : ABU[300]}`,
      color: nyala > 0.5 ? "#ffffff" : ABU[700],
      scale: skala,
    }}
  >
    {teks}
  </div>
);

const KETENTUAN = [
  ["Target soal", "30"],
  ["Dikerjakan siswa", "25"],
  ["Pengacak", "5"],
  ["Durasi", "90 menit"],
];

// 1. Paket baru: jenjang, mapel, kelas, jenis ujian, lalu ketentuan operator.
export const PaketBaru: Adegan = ({ d }) => {
  const xii = d > 1.5 ? 1 : 0;
  const mapel = d > 2.9;
  const uas = d > 5.4 ? 1 : 0;
  return (
    <div style={{ position: "relative", width: 940, height: 800, ...naik(d, 0.2, 50) }}>
      <Kartu style={{ position: "absolute", inset: 0, padding: 0 }}>
        <div style={{ position: "absolute", left: 44, top: 34, fontSize: 40, fontWeight: 800 }}>Paket baru</div>

        <Label style={{ position: "absolute", left: 44, top: 112 }}>Jenjang</Label>
        <div style={{ position: "absolute", left: 44, top: 152, display: "flex", gap: 16 }}>
          <Pilih teks="Kelas X" nyala={0} lebar={200} />
          <Pilih teks="Kelas XI" nyala={0} lebar={200} />
          <Pilih teks="Kelas XII" nyala={xii} lebar={200} skala={tekan(d, 1.4)} />
        </div>

        <Label style={{ position: "absolute", left: 44, top: 254 }}>Mata pelajaran</Label>
        <div
          style={{
            position: "absolute",
            left: 44,
            top: 294,
            width: 852,
            height: 76,
            borderRadius: 12,
            border: `3px solid ${d > 2.7 && d < 3.4 ? WARNA.merek600 : ABU[300]}`,
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            padding: "0 24px",
            fontSize: 30,
            fontWeight: mapel ? 600 : 400,
            color: mapel ? ABU[900] : ABU[400],
          }}
        >
          {mapel ? <span style={naik(d, 2.9, 12)}>Matematika</span> : <span>Pilih mata pelajaran</span>}
          <svg width={28} height={28} viewBox="0 0 24 24" fill="none" stroke={ABU[500]} strokeWidth={2.4}>
            <path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" />
          </svg>
        </div>

        <Label style={{ position: "absolute", left: 44, top: 398 }}>Kelas</Label>
        <div style={{ position: "absolute", left: 44, top: 438, display: "flex", gap: 16 }}>
          {["XII DKV 1", "XII DKV 2", "XII TKJ 1"].map((kelas, i) => {
            const t = 3.5 + i * 0.25;
            return (
              <div
                key={kelas}
                style={{
                  width: 273,
                  height: 76,
                  borderRadius: 12,
                  border: `3px solid ${d > t ? WARNA.merek200 : ABU[200]}`,
                  backgroundColor: d > t ? WARNA.merek50 : "#ffffff",
                  display: "flex",
                  alignItems: "center",
                  gap: 16,
                  padding: "0 18px",
                  fontSize: 28,
                  fontWeight: 600,
                  opacity: interpolate(d, [1.6, 2.0], [0.35, 1], JEPIT),
                }}
              >
                <Centang nyala={masuk(d, t, 0.35)} ukuran={38} />
                {kelas}
              </div>
            );
          })}
        </div>

        <Label style={{ position: "absolute", left: 44, top: 542 }}>Jenis ujian</Label>
        <div style={{ position: "absolute", left: 44, top: 582, display: "flex", gap: 16 }}>
          <Pilih teks="Ulangan harian" nyala={0} lebar={290} />
          <Pilih teks="UTS" nyala={0} lebar={170} />
          <Pilih teks="UAS" nyala={uas} lebar={170} skala={tekan(d, 5.3)} />
        </div>

        <div style={{ position: "absolute", left: 44, top: 684, display: "flex", gap: 12 }}>
          {KETENTUAN.map(([label, nilai], i) => (
            <div
              key={label}
              style={{
                width: 204,
                height: 92,
                borderRadius: 12,
                backgroundColor: WARNA.merek50,
                border: `2px solid ${WARNA.merek200}`,
                padding: "12px 16px",
                ...tumbuh(d, 6.2 + i * 0.22),
              }}
            >
              <div style={{ fontSize: 20, fontWeight: 600, color: ABU[600], whiteSpace: "nowrap" }}>{label}</div>
              <div style={{ fontSize: 32, fontWeight: 800, color: WARNA.merek800 }}>{nilai}</div>
            </div>
          ))}
        </div>
      </Kartu>
      <Kursor
        d={d}
        hilang={6.2}
        jalur={[
          { t: 0.6, x: 700, y: 330 },
          { t: 1.4, x: 590, y: 196, klik: true },
          { t: 2.7, x: 470, y: 338, klik: true },
          { t: 5.3, x: 620, y: 626, klik: true },
        ]}
      />
    </div>
  );
};

const PILIHAN = ["54", "56", "58", "63", "64"];
const HURUF = ["A", "B", "C", "D", "E"];
const SOAL = "Hasil dari 7 × 8 adalah ...";
const MULAI_CEPAT = 8.4;
const JEDA_CEPAT = 0.115;

const Formulir: React.FC<{
  nomor: number;
  soal: string;
  tampil: (i: number) => React.CSSProperties;
  isi: boolean;
  kunci: number;
  d: number;
}> = ({ nomor, soal, tampil, isi, kunci, d }) => (
  <>
    <div style={{ position: "absolute", left: 36, top: 30, fontSize: 32, fontWeight: 800 }}>Soal nomor {nomor}</div>
    <div
      style={{
        position: "absolute",
        left: 36,
        top: 88,
        width: 588,
        height: 116,
        borderRadius: 12,
        border: `3px solid ${ABU[300]}`,
        padding: "18px 22px",
        fontSize: 30,
        color: soal ? ABU[900] : ABU[400],
      }}
    >
      {soal || "Tulis pertanyaan di sini"}
    </div>
    {HURUF.map((huruf, i) => {
      const benar = isi && i === 1 ? kunci : 0;
      return (
        <div
          key={huruf}
          style={{
            position: "absolute",
            left: 36,
            top: 228 + i * 88,
            width: 588,
            height: 74,
            borderRadius: 12,
            border: `3px solid ${benar > 0.5 ? WARNA.merek200 : ABU[200]}`,
            backgroundColor: benar > 0.5 ? WARNA.merek50 : "#ffffff",
            display: "flex",
            alignItems: "center",
            gap: 18,
            padding: "0 18px",
            fontSize: 30,
            ...tampil(i),
          }}
        >
          <Centang nyala={benar} ukuran={38} bulat />
          <span style={{ fontWeight: 700, color: ABU[500] }}>{huruf}</span>
          <span style={{ flex: 1, color: isi ? ABU[900] : ABU[400] }}>{isi ? PILIHAN[i] : "Pilihan " + huruf}</span>
          {benar > 0.5 ? <Lencana teks="Jawaban benar" nada="hijau" style={tumbuh(d, 5.15)} /> : null}
        </div>
      );
    })}
  </>
);

// 2. Tulis soal: ketik, pilih kunci, Soal selanjutnya, papan nomor terisi.
export const TulisSoal: Adegan = ({ d }) => {
  const ganti = pindah(d, 6.9, 0.45);
  const baru = masuk(d, 7.25, 0.5);
  const cepat = Math.max(0, Math.min(29, Math.floor((d - MULAI_CEPAT) / JEDA_CEPAT) + 1));
  const tersimpan = d < 6.9 ? 0 : d < MULAI_CEPAT ? 1 : 1 + cepat;
  return (
    <div style={{ position: "relative", width: 1020, height: 800 }}>
      <Kartu style={{ position: "absolute", left: 0, top: 0, width: 660, height: 800, padding: 0, ...naik(d, 0.2, 50) }}>
        <div style={{ position: "absolute", inset: 0, opacity: 1 - ganti, translate: `${-50 * ganti}px 0` }}>
          <Formulir
            nomor={1}
            soal={ketik(SOAL, d, 1.0, 20)}
            isi
            kunci={masuk(d, 5.05, 0.3)}
            d={d}
            tampil={(i) => naik(d, 2.7 + i * 0.22, 18)}
          />
        </div>
        <div style={{ position: "absolute", inset: 0, opacity: baru, translate: `${50 * (1 - baru)}px 0` }}>
          <Formulir nomor={Math.min(30, tersimpan + 1)} soal="" isi={false} kunci={0} d={d} tampil={() => ({})} />
        </div>
        <Tombol
          teks="Soal selanjutnya"
          nyala={d > 5.1 && d < 6.9 ? 1 : 0}
          skala={tekan(d, 6.6)}
          style={{ position: "absolute", right: 36, top: 692 }}
        />
      </Kartu>

      <Kartu style={{ position: "absolute", left: 690, top: 0, width: 330, height: 470, padding: 28, ...naik(d, 0.45, 50) }}>
        <div style={{ fontSize: 30, fontWeight: 800 }}>Nomor soal</div>
        <div style={{ fontSize: 26, fontWeight: 600, color: ABU[500], margin: "6px 0 20px" }}>
          {tersimpan} dari 30 soal
        </div>
        <div style={{ display: "grid", gridTemplateColumns: "repeat(5, 46px)", gap: 9 }}>
          {Array.from({ length: 30 }, (_, i) => {
            const hijau = i < tersimpan;
            const ditulis = i === tersimpan;
            const saat = i === 0 ? 6.9 : MULAI_CEPAT + (i - 1) * JEDA_CEPAT;
            return (
              <div
                key={i}
                style={{
                  width: 46,
                  height: 46,
                  borderRadius: 8,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  fontSize: 20,
                  fontWeight: 700,
                  backgroundColor: hijau ? NADA.hijau.pekat : ditulis ? WARNA.merek700 : "#ffffff",
                  border: `2px solid ${hijau ? NADA.hijau.pekat : ditulis ? WARNA.merek700 : ABU[300]}`,
                  color: hijau || ditulis ? "#ffffff" : ABU[500],
                  scale: String(1 + 0.25 * interpolate(d, [saat, saat + 0.12, saat + 0.4], [0, 1, 0], JEPIT)),
                }}
              >
                {i + 1}
              </div>
            );
          })}
        </div>
      </Kartu>

      <div style={{ position: "absolute", left: 690, top: 500, width: 330, color: "#ffffff", ...naik(d, 7.4, 20) }}>
        {[
          ["Tersimpan", NADA.hijau.pekat],
          ["Sedang ditulis", WARNA.merek600],
        ].map(([teks, warna]) => (
          <div key={teks} style={{ display: "flex", alignItems: "center", gap: 14, fontSize: 28, fontWeight: 600, marginBottom: 14 }}>
            <div style={{ width: 30, height: 30, borderRadius: 7, backgroundColor: warna, border: "2px solid #ffffff" }} />
            {teks}
          </div>
        ))}
      </div>

      <Kursor
        d={d}
        hilang={7.1}
        jalur={[
          { t: 0.7, x: 420, y: 420 },
          { t: 0.95, x: 300, y: 150, klik: true },
          { t: 5.0, x: 76, y: 355, klik: true },
          { t: 6.6, x: 480, y: 734, klik: true },
        ]}
      />
    </div>
  );
};

const CARA: { ikon: NamaIkon; judul: string; teks: string }[] = [
  { ikon: "pensil", judul: "Ketik langsung", teks: "Paling cepat untuk menulis satu per satu" },
  { ikon: "unggah", judul: "Unggah Excel", teks: "Untuk soal yang disiapkan di rumah" },
  { ikon: "arsip", judul: "Ambil dari bank", teks: "Soal Anda sendiri dari paket lama" },
];

// 3. Tiga jalan masuk soal, disorot bergantian.
export const TigaCara: Adegan = ({ d }) => (
  <div style={{ width: 900, display: "flex", flexDirection: "column", gap: 30 }}>
    {CARA.map((cara, i) => {
      const mulai = 2.5 + i * 1.9;
      const sorot = interpolate(d, [mulai, mulai + 0.4, mulai + 1.7, mulai + 2.1], [0, 1, 1, i === 2 ? 1 : 0], JEPIT);
      return (
        <div key={cara.judul} style={naik(d, 0.3 + i * 0.3, 50)}>
          <Kartu
            style={{
              display: "flex",
              alignItems: "center",
              gap: 32,
              padding: "38px 40px",
              borderColor: sorot > 0.5 ? WARNA.merek600 : ABU[200],
              scale: String(0.97 + 0.03 * sorot),
              opacity: d > 2.5 ? 0.72 + 0.28 * sorot : 1,
              boxShadow: BAYANG,
            }}
          >
            <div
              style={{
                width: 116,
                height: 116,
                flexShrink: 0,
                borderRadius: 22,
                backgroundColor: sorot > 0.5 ? WARNA.merek700 : WARNA.merek50,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
              }}
            >
              <Ikon
                nama={cara.ikon}
                ukuran={64}
                warna={sorot > 0.5 ? "#ffffff" : WARNA.merek700}
                tebal={2}
                gores={masuk(d, 0.6 + i * 0.3, 0.9)}
              />
            </div>
            <div>
              <div style={{ fontSize: 46, fontWeight: 800 }}>{cara.judul}</div>
              <div style={{ fontSize: 30, fontWeight: 500, color: ABU[600], marginTop: 8 }}>{cara.teks}</div>
            </div>
          </Kartu>
        </div>
      );
    })}
  </div>
);

const SIMPUL: { ikon: NamaIkon; judul: string; saat: number }[] = [
  { ikon: "pensil", judul: "Anda", saat: 0.6 },
  { ikon: "mata", judul: "Operator memeriksa", saat: 5.7 },
  { ikon: "gembok", judul: "Terkunci", saat: 7.7 },
];

// 4. Kirim: jumlah soal terpenuhi, tombol Kirim menyala, paket ke operator.
export const Kirim: Adegan = ({ d }) => {
  const isi = pindah(d, 0.8, 2.3);
  const jumlah = Math.round(antara(isi, 12, 30));
  const penuh = jumlah >= 30;
  const terkirim = d > 4.5;
  const terbang = pindah(d, 4.4, 1.3);
  return (
    <div style={{ position: "relative", width: 960, height: 800 }}>
      <Kartu style={{ position: "absolute", left: 0, top: 0, width: 960, height: 390, padding: 40, ...naik(d, 0.2, 50) }}>
        <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
          <div style={{ fontSize: 36, fontWeight: 800 }}>UAS - Matematika - Kelas XII</div>
          <Lencana teks={terkirim ? "Diajukan" : "Draf"} nada={terkirim ? "merek" : "abu"} />
        </div>
        <div style={{ display: "flex", alignItems: "baseline", gap: 14, marginTop: 30 }}>
          <span style={{ fontSize: 64, fontWeight: 800, color: penuh ? NADA.hijau.teks : ABU[900] }}>{jumlah}</span>
          <span style={{ fontSize: 32, fontWeight: 600, color: ABU[500] }}>dari 30 soal</span>
        </div>
        <Batang isi={jumlah / 30} warna={penuh ? NADA.hijau.pekat : WARNA.merek700} tinggi={18} style={{ marginTop: 14 }} />
        <div style={{ position: "absolute", right: 40, bottom: 34, display: "flex", alignItems: "center", gap: 22 }}>
          <span style={{ fontSize: 26, fontWeight: 600, color: ABU[500], opacity: penuh ? 0 : 1 }}>
            Kurang {30 - jumlah} soal
          </span>
        </div>
        <div style={{ position: "absolute", left: 40, bottom: 34 }}>
          <Tombol teks="Kirim" ikon="kirim" nyala={penuh && !terkirim ? 1 : 0} skala={tekan(d, 4.2)} />
        </div>
      </Kartu>

      <svg width={960} height={300} style={{ position: "absolute", left: 0, top: 470 }}>
        {[0, 1].map((i) => (
          <line
            key={i}
            x1={160 + i * 320 + 80}
            y1={75}
            x2={160 + i * 320 + 80 + 160 * masuk(d, i === 0 ? 4.5 : 6.4, 1.2)}
            y2={75}
            stroke="#ffffff"
            strokeWidth={8}
            strokeLinecap="round"
            strokeDasharray="2 20"
            opacity={0.85 * masuk(d, i === 0 ? 4.5 : 6.4, 0.2)}
          />
        ))}
      </svg>
      {SIMPUL.map((s, i) => {
        const nyala = pantul(d, s.saat);
        return (
          <div
            key={s.judul}
            style={{
              position: "absolute",
              left: i * 320,
              top: 470,
              width: 320,
              display: "flex",
              flexDirection: "column",
              alignItems: "center",
              color: "#ffffff",
              ...naik(d, 0.5 + i * 0.15, 30),
            }}
          >
            <div
              style={{
                width: 150,
                height: 150,
                borderRadius: "50%",
                backgroundColor: nyala > 0.3 ? "#ffffff" : "rgba(255,255,255,0.14)",
                border: "4px solid rgba(255,255,255,0.5)",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                scale: String(0.86 + 0.14 * nyala),
              }}
            >
              <Ikon nama={s.ikon} ukuran={72} warna={nyala > 0.3 ? WARNA.merek700 : "#ffffff"} tebal={2} />
            </div>
            <div style={{ fontSize: 32, fontWeight: 700, marginTop: 22, textAlign: "center", opacity: 0.6 + 0.4 * nyala }}>{s.judul}</div>
          </div>
        );
      })}
      <div
        style={{
          position: "absolute",
          left: 640,
          top: 720,
          width: 320,
          textAlign: "center",
          color: "#ffffff",
          fontSize: 26,
          fontWeight: 500,
          ...naik(d, 8.2, 14),
        }}
      >
        <span style={{ opacity: 0.85 }}>Disegel sampai ujian dimulai</span>
      </div>

      <div
        style={{
          position: "absolute",
          left: antara(terbang, 120, 420),
          top: 350 - Math.sin(terbang * Math.PI) * 70 + antara(terbang, 0, 150),
          opacity: interpolate(d, [4.4, 4.6, 5.5, 5.75], [0, 1, 1, 0], JEPIT),
          rotate: `${antara(terbang, -10, 35)}deg`,
        }}
      >
        <div
          style={{
            width: 84,
            height: 84,
            borderRadius: 20,
            backgroundColor: WARNA.merek600,
            border: "3px solid #ffffff",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
          }}
        >
          <Ikon nama="kirim" ukuran={48} tebal={2.2} />
        </div>
      </div>

      <Kursor
        d={d}
        hilang={4.6}
        jalur={[
          { t: 3.2, x: 520, y: 420 },
          { t: 4.2, x: 130, y: 322, klik: true },
        ]}
      />
    </div>
  );
};
