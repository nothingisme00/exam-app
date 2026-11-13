import React from "react";
import { interpolate } from "remotion";
import { Ikon } from "../Ikon";
import { JEPIT, WARNA } from "../tema";
import { antara, masuk, naik, pantul, pindah, tumbuh } from "./gerak";
import { ABU, Batang, BAYANG, Kartu, Kursor, Lencana, NADA, NamaNada, tekan, Tombol } from "./Ui";

type Adegan = React.FC<{ d: number }>;

const JAWABAN = [
  "Karena daun mengandung klorofil yang memantulkan cahaya hijau dan menyerap warna lain.",
  "Daun berwarna hijau karena ada zat hijau daun.",
  "Klorofil menyerap cahaya merah dan biru untuk fotosintesis, sisanya dipantulkan.",
];
const GANTI = [0.6, 4.7, 8.3];
const KLIK_SKOR = [
  { t: 4.1, skor: 8 },
  { t: 7.7, skor: 6 },
];

// 1. Koreksi esai: tanpa nama, tekan angka, pindah sendiri.
export const Koreksi: Adegan = ({ d }) => {
  const ke = d < GANTI[1] ? 0 : d < GANTI[2] ? 1 : 2;
  const terpilih = KLIK_SKOR[ke] && d > KLIK_SKOR[ke].t + 0.1 ? KLIK_SKOR[ke].skor : -1;
  const tiba = masuk(d, GANTI[ke], 0.5);
  return (
    <div style={{ position: "relative", width: 960, height: 790 }}>
      <div style={{ position: "absolute", left: 0, top: 0, display: "flex", gap: 14, ...naik(d, 0.2, 30) }}>
        {["Esai 1", "Esai 2"].map((teks, i) => (
          <div
            key={teks}
            style={{
              height: 72,
              padding: "0 22px",
              borderRadius: 14,
              backgroundColor: i === 0 ? "#ffffff" : "rgba(255,255,255,0.16)",
              color: i === 0 ? WARNA.merek800 : "#ffffff",
              display: "flex",
              alignItems: "center",
              gap: 14,
              fontSize: 30,
              fontWeight: 700,
            }}
          >
            {teks}
            <div
              style={{
                minWidth: 46,
                height: 40,
                padding: "0 10px",
                borderRadius: 9,
                backgroundColor: NADA.kuning.garis,
                color: NADA.kuning.teks,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                fontSize: 24,
              }}
            >
              {i === 0 ? 28 - ke : 30}
            </div>
          </div>
        ))}
      </div>

      <div
        style={{
          position: "absolute",
          left: 0,
          top: 100,
          width: 960,
          borderRadius: 18,
          backgroundColor: WARNA.merek50,
          border: `3px solid ${WARNA.merek200}`,
          padding: "22px 32px",
          color: ABU[900],
          boxShadow: BAYANG,
          ...naik(d, 0.35, 40),
        }}
      >
        <div style={{ fontSize: 24, fontWeight: 700, color: WARNA.merek800 }}>Soal</div>
        <div style={{ fontSize: 30, fontWeight: 600, marginTop: 4 }}>Jelaskan mengapa daun tampak berwarna hijau.</div>
      </div>

      <Kartu style={{ position: "absolute", left: 0, top: 250, width: 960, height: 540, padding: 0, ...naik(d, 0.5, 40) }}>
        <div style={{ position: "absolute", left: 40, right: 40, top: 32, opacity: tiba, translate: `${(1 - tiba) * 70}px 0` }}>
          <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
            <div style={{ fontSize: 26, fontWeight: 700, color: ABU[500] }}>Jawaban {ke + 3} dari 30 · tanpa nama</div>
            {terpilih >= 0 ? <Lencana teks={`Skor ${terpilih}`} nada="merek" style={tumbuh(d, KLIK_SKOR[ke].t + 0.1)} /> : null}
          </div>
          <div style={{ fontSize: 38, fontWeight: 500, lineHeight: 1.38, marginTop: 20 }}>{JAWABAN[ke]}</div>
        </div>
        <div style={{ position: "absolute", left: 40, top: 356, fontSize: 26, fontWeight: 700, color: ABU[500] }}>Skor</div>
        <div style={{ position: "absolute", left: 40, top: 404, display: "flex", gap: 10 }}>
          {Array.from({ length: 11 }, (_, n) => {
            const klik = KLIK_SKOR.find((k) => k.skor === n);
            return (
              <div
                key={n}
                style={{
                  width: 70,
                  height: 82,
                  borderRadius: 12,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  fontSize: 34,
                  fontWeight: 700,
                  backgroundColor: terpilih === n ? WARNA.merek700 : "#ffffff",
                  border: `3px solid ${terpilih === n ? WARNA.merek700 : ABU[300]}`,
                  color: terpilih === n ? "#ffffff" : ABU[700],
                  scale: klik ? tekan(d, klik.t) : "1",
                }}
              >
                {n}
              </div>
            );
          })}
        </div>
      </Kartu>

      <Kursor
        d={d}
        jalur={[
          { t: 2.8, x: 520, y: 560 },
          { t: 4.1, x: 715, y: 700, klik: true },
          { t: 7.7, x: 555, y: 700, klik: true },
          { t: 9.4, x: 640, y: 600 },
        ]}
      />
    </div>
  );
};

const REKAP: [string, number][] = [
  ["Ahmad Fauzi", 88],
  ["Citra Lestari", 76],
  ["Dimas Pratama", 92],
  ["Siti Rahma", 64],
  ["Yoga Saputra", 80],
];

const BUTIR: { soal: string; benar: number; label: string; nada: NamaNada }[] = [
  { soal: "Soal 7", benar: 18, label: "Terlalu sulit", nada: "merah" },
  { soal: "Soal 12", benar: 97, label: "Terlalu mudah", nada: "kuning" },
  { soal: "Soal 3", benar: 62, label: "Baik", nada: "hijau" },
];

// 2. Rekap nilai, lalu tab Analisis soal, lalu Cetak daftar nilai.
export const Rekap: Adegan = ({ d }) => {
  const analisis = d > 5.5;
  return (
    <div style={{ position: "relative", width: 960, height: 790 }}>
      <div
        style={{
          position: "absolute",
          left: 0,
          top: 0,
          width: 960,
          height: 84,
          borderRadius: 16,
          backgroundColor: "rgba(255,255,255,0.16)",
          padding: 8,
          display: "flex",
          ...naik(d, 0.2, 30),
        }}
      >
        {["Rekap nilai", "Analisis soal"].map((teks, i) => {
          const aktif = analisis ? i === 1 : i === 0;
          return (
            <div
              key={teks}
              style={{
                flex: 1,
                borderRadius: 10,
                backgroundColor: aktif ? "#ffffff" : "transparent",
                color: aktif ? WARNA.merek800 : "#ffffff",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                fontSize: 30,
                fontWeight: 700,
              }}
            >
              {teks}
            </div>
          );
        })}
      </div>

      <Kartu style={{ position: "absolute", left: 0, top: 110, width: 960, height: 550, padding: "20px 40px", ...naik(d, 0.35, 40) }}>
        {analisis ? (
          <div style={naik(d, 5.5, 24)}>
            {BUTIR.map((b, i) => (
              <div
                key={b.soal}
                style={{
                  padding: "26px 0",
                  borderBottom: i < 2 ? `2px solid ${ABU[200]}` : "none",
                  ...naik(d, 5.7 + i * 0.3, 20),
                }}
              >
                <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
                  <div style={{ fontSize: 34, fontWeight: 800 }}>{b.soal}</div>
                  <Lencana teks={b.label} nada={b.nada} />
                </div>
                <div style={{ display: "flex", alignItems: "center", gap: 20, marginTop: 16 }}>
                  <Batang
                    isi={(b.benar / 100) * masuk(d, 5.9 + i * 0.3, 0.9)}
                    warna={NADA[b.nada].pekat}
                    tinggi={18}
                    style={{ flex: 1 }}
                  />
                  <div style={{ fontSize: 28, fontWeight: 600, color: ABU[600], width: 190, textAlign: "right" }}>
                    {Math.round(b.benar * masuk(d, 5.9 + i * 0.3, 0.9))}% benar
                  </div>
                </div>
              </div>
            ))}
          </div>
        ) : (
          REKAP.map(([nama, nilai], i) => {
            const isi = masuk(d, 0.9 + i * 0.18, 1.0);
            return (
              <div
                key={nama}
                style={{
                  height: 100,
                  display: "flex",
                  alignItems: "center",
                  gap: 26,
                  borderBottom: i < 4 ? `2px solid ${ABU[200]}` : "none",
                  ...naik(d, 0.6 + i * 0.12, 20),
                }}
              >
                <div style={{ width: 330, fontSize: 32, fontWeight: 700 }}>{nama}</div>
                <Batang isi={(nilai / 100) * isi} tinggi={16} style={{ flex: 1 }} />
                <div style={{ width: 80, textAlign: "right", fontSize: 40, fontWeight: 800, fontVariantNumeric: "tabular-nums" }}>
                  {Math.round(nilai * isi)}
                </div>
              </div>
            );
          })
        )}
      </Kartu>

      <div style={{ position: "absolute", left: 0, top: 694, display: "flex", alignItems: "center", gap: 24, ...naik(d, 7.6, 24) }}>
        <Tombol teks="Cetak daftar nilai" jenis="sekunder" ikon="cetak" skala={tekan(d, 9.2)} style={{ height: 84, fontSize: 32 }} />
        <div style={{ fontSize: 30, fontWeight: 600, color: "#ffffff", ...naik(d, 9.5, 14) }}>
          <span style={{ opacity: 0.9 }}>Satu kelas satu lembar</span>
        </div>
      </div>

      <Kursor
        d={d}
        hilang={9.8}
        jalur={[
          { t: 4.2, x: 520, y: 420 },
          { t: 5.3, x: 720, y: 44, klik: true },
          { t: 9.2, x: 190, y: 740, klik: true },
        ]}
      />
    </div>
  );
};

const AKHIR = (harian: number) => 0.4 * harian + 0.3 * 75 + 0.3 * 85;

// 3. Buku nilai: UTS dan UAS masuk sendiri, harian diketik, akhir terhitung.
export const BukuNilai: Adegan = ({ d }) => {
  const harian = d < 3.4 ? "" : d < 3.6 ? "8" : d < 6.6 ? "80" : d < 6.9 ? "" : d < 7.1 ? "9" : "90";
  const akhir = d < 6.9 ? AKHIR(80) * masuk(d, 3.9, 0.9) : antara(pindah(d, 7.2, 0.7), AKHIR(80), AKHIR(90));
  const kolom = [
    { nama: "Harian", bobot: "40%", nilai: harian, saat: 0.6, sendiri: false },
    { nama: "UTS", bobot: "30%", nilai: "75", saat: 1.3, sendiri: true },
    { nama: "UAS", bobot: "30%", nilai: "85", saat: 1.7, sendiri: true },
  ];
  const fokus = (d > 3.0 && d < 4.2) || (d > 6.4 && d < 7.6);
  return (
    <div style={{ position: "relative", width: 980, height: 790 }}>
      <Kartu style={{ position: "absolute", left: 0, top: 0, width: 980, height: 420, padding: 36, ...naik(d, 0.2, 50) }}>
        <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
          <div>
            <div style={{ fontSize: 24, fontWeight: 600, color: ABU[500] }}>Matematika · XII DKV 1</div>
            <div style={{ fontSize: 36, fontWeight: 800 }}>Siti Rahma</div>
          </div>
          <Lencana teks="Tersimpan sendiri" nada="hijau" style={tumbuh(d, 4.4)} />
        </div>
        <div style={{ display: "flex", gap: 20, marginTop: 28 }}>
          {kolom.map((k, i) => (
            <div
              key={k.nama}
              style={{
                flex: 1,
                height: 220,
                borderRadius: 14,
                border: `3px solid ${i === 0 && fokus ? WARNA.merek600 : ABU[200]}`,
                backgroundColor: k.sendiri ? ABU[50] : "#ffffff",
                padding: "18px 22px",
                ...naik(d, 0.5 + i * 0.12, 20),
              }}
            >
              <div style={{ display: "flex", justifyContent: "space-between", fontSize: 26, fontWeight: 700 }}>
                <span>{k.nama}</span>
                <span style={{ color: ABU[500] }}>{k.bobot}</span>
              </div>
              <div
                style={{
                  fontSize: 84,
                  fontWeight: 800,
                  lineHeight: 1.15,
                  marginTop: 6,
                  fontVariantNumeric: "tabular-nums",
                  color: k.nilai ? ABU[900] : ABU[300],
                  ...(k.sendiri ? tumbuh(d, k.saat) : {}),
                }}
              >
                {k.nilai || "0"}
              </div>
              <div style={{ fontSize: 22, fontWeight: 600, color: k.sendiri ? WARNA.merek700 : ABU[500], ...naik(d, k.saat + 0.3, 8) }}>
                {k.sendiri ? "Dari ujian" : "Anda ketik"}
              </div>
            </div>
          ))}
        </div>
      </Kartu>

      <svg width={980} height={150} style={{ position: "absolute", left: 0, top: 420 }}>
        {[180, 490, 800].map((x, i) => (
          <path
            key={x}
            d={`M${x} 6 C ${x} 80, 490 60, 490 140`}
            fill="none"
            stroke="#ffffff"
            strokeWidth={6}
            strokeLinecap="round"
            pathLength={1}
            strokeDasharray={1}
            strokeDashoffset={1 - masuk(d, 3.5 + i * 0.12, 0.8)}
            opacity={0.8}
          />
        ))}
      </svg>

      <div
        style={{
          position: "absolute",
          left: 250,
          top: 566,
          width: 480,
          height: 210,
          borderRadius: 24,
          backgroundColor: "#ffffff",
          boxShadow: BAYANG,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          gap: 30,
          color: ABU[900],
          ...tumbuh(d, 3.8),
          scale: String(
            (0.6 + 0.4 * pantul(d, 3.8)) * (1 + 0.06 * interpolate(d, [7.2, 7.5, 8.0], [0, 1, 0], JEPIT)),
          ),
        }}
      >
        <div style={{ fontSize: 120, fontWeight: 800, color: WARNA.merek700, fontVariantNumeric: "tabular-nums", lineHeight: 1 }}>
          {Math.round(akhir)}
        </div>
        <div>
          <div style={{ fontSize: 34, fontWeight: 800 }}>Nilai akhir</div>
          <div style={{ fontSize: 24, fontWeight: 600, color: ABU[500] }}>Terhitung sendiri</div>
        </div>
      </div>

      <Kursor
        d={d}
        hilang={7.6}
        jalur={[
          { t: 2.2, x: 560, y: 520 },
          { t: 3.1, x: 190, y: 260, klik: true },
          { t: 6.4, x: 190, y: 260, klik: true },
        ]}
      />
    </div>
  );
};

const MAPEL_LAIN = ["B. Indonesia", "IPA", "Sejarah"];

// 4. Kirim buku ke wali kelas, rapor tercetak.
export const Rapor: Adegan = ({ d }) => {
  const terkirim = d > 2.0;
  const terbang = pindah(d, 2.0, 1.0);
  return (
    <div style={{ position: "relative", width: 1020, height: 760 }}>
      <Kartu style={{ position: "absolute", left: 0, top: 220, width: 320, height: 330, padding: 30, ...naik(d, 0.2, 50) }}>
        <div
          style={{
            width: 76,
            height: 76,
            borderRadius: 16,
            backgroundColor: WARNA.merek50,
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
          }}
        >
          <Ikon nama="buku" ukuran={44} warna={WARNA.merek700} tebal={2} />
        </div>
        <div style={{ fontSize: 32, fontWeight: 800, marginTop: 16 }}>Matematika</div>
        <div style={{ fontSize: 24, color: ABU[600], fontWeight: 600 }}>XII DKV 1</div>
        <div style={{ position: "absolute", left: 30, bottom: 28 }}>
          {terkirim ? (
            <Lencana teks="Terkirim" nada="hijau" style={{ height: 56, fontSize: 26, ...tumbuh(d, 2.0) }} />
          ) : (
            <Tombol teks="Kirim" ikon="kirim" skala={tekan(d, 1.8)} style={{ height: 68 }} />
          )}
        </div>
      </Kartu>

      <div
        style={{
          position: "absolute",
          left: antara(terbang, 250, 440),
          top: 340 - Math.sin(terbang * Math.PI) * 60,
          opacity: interpolate(d, [2.0, 2.15, 2.8, 3.0], [0, 1, 1, 0], JEPIT),
        }}
      >
        <div
          style={{
            width: 72,
            height: 72,
            borderRadius: 18,
            backgroundColor: WARNA.merek600,
            border: "3px solid #ffffff",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
          }}
        >
          <Ikon nama="buku" ukuran={40} tebal={2.2} />
        </div>
      </div>

      {MAPEL_LAIN.map((mapel, i) => {
        const p = pindah(d, 3.2 + i * 0.45, 0.9);
        const asalX = [330, 520, 380][i];
        const asalY = [40, 0, 640][i];
        return (
          <div
            key={mapel}
            style={{
              position: "absolute",
              left: antara(p, asalX, 430),
              top: antara(p, asalY, 330),
              opacity: interpolate(p, [0, 0.15, 0.85, 1], [0, 1, 1, 0]),
              scale: String(1 - 0.3 * p),
            }}
          >
            <Lencana teks={mapel} nada="merek" style={{ height: 56, fontSize: 26, backgroundColor: "#ffffff" }} />
          </div>
        );
      })}

      <div
        style={{
          position: "absolute",
          left: 380,
          top: 270,
          width: 240,
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          color: "#ffffff",
          ...naik(d, 0.5, 40),
        }}
      >
        <div
          style={{
            width: 170,
            height: 170,
            borderRadius: "50%",
            backgroundColor: d > 2.9 ? "#ffffff" : "rgba(255,255,255,0.14)",
            border: "4px solid rgba(255,255,255,0.5)",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            scale: String(
              1 + 0.08 * [2.9, 4.0, 4.45, 4.9].reduce((n, t) => n + interpolate(d, [t, t + 0.12, t + 0.4], [0, 1, 0], JEPIT), 0),
            ),
          }}
        >
          <Ikon nama="kelas" ukuran={84} warna={d > 2.9 ? WARNA.merek700 : "#ffffff"} tebal={1.9} />
        </div>
        <div style={{ fontSize: 34, fontWeight: 700, marginTop: 20 }}>Wali kelas</div>
      </div>

      <svg width={140} height={20} style={{ position: "absolute", left: 590, top: 345 }}>
        <line
          x1={10}
          y1={10}
          x2={10 + 110 * masuk(d, 5.2, 0.8)}
          y2={10}
          stroke="#ffffff"
          strokeWidth={8}
          strokeLinecap="round"
          strokeDasharray="2 20"
          opacity={0.85 * masuk(d, 5.2, 0.2)}
        />
      </svg>

      <div
        style={{
          position: "absolute",
          left: 720,
          top: 110,
          width: 300,
          height: 420,
          borderRadius: 10,
          backgroundColor: "#ffffff",
          boxShadow: BAYANG,
          padding: 26,
          opacity: masuk(d, 5.6, 0.4),
          translate: `0 ${(1 - masuk(d, 5.6, 0.8)) * 60}px`,
          rotate: `${antara(masuk(d, 5.6, 0.9), 6, 0)}deg`,
        }}
      >
        <div style={{ fontSize: 24, fontWeight: 800, color: ABU[900], textAlign: "center" }}>RAPOR</div>
        <div style={{ height: 3, backgroundColor: ABU[900], margin: "10px 0 16px" }} />
        {[0, 1, 2, 3, 4].map((i) => {
          const tampil = masuk(d, 6.1 + i * 0.22, 0.4);
          return (
            <div key={i} style={{ display: "flex", alignItems: "center", gap: 10, height: 38, opacity: tampil }}>
              <div style={{ height: 12, borderRadius: 6, backgroundColor: ABU[300], width: (90 + ((i * 41) % 60)) * tampil }} />
              <div style={{ flex: 1 }} />
              <div
                style={{
                  width: 48,
                  height: 26,
                  borderRadius: 6,
                  backgroundColor: i === 0 ? WARNA.merek700 : WARNA.merek100,
                  color: "#ffffff",
                  fontSize: 18,
                  fontWeight: 800,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                }}
              >
                {i === 0 ? "84" : ""}
              </div>
            </div>
          );
        })}
        <svg width={120} height={50} style={{ position: "absolute", right: 24, bottom: 26 }}>
          <path
            d="M6 34c14-28 22-28 26-6s12 18 20-4 18-16 22 4 16 6 38-10"
            fill="none"
            stroke={WARNA.merek800}
            strokeWidth={3.5}
            strokeLinecap="round"
            pathLength={1}
            strokeDasharray={1}
            strokeDashoffset={1 - masuk(d, 7.3, 0.8)}
          />
        </svg>
      </div>

      <div style={{ position: "absolute", left: 720, top: 570, width: 300, display: "flex", justifyContent: "center", ...tumbuh(d, 8.0) }}>
        <Tombol teks="Cetak rapor" ikon="cetak" jenis="sekunder" />
      </div>

      <Kursor
        d={d}
        hilang={2.3}
        jalur={[
          { t: 0.9, x: 420, y: 560 },
          { t: 1.8, x: 110, y: 492, klik: true },
        ]}
      />
    </div>
  );
};
