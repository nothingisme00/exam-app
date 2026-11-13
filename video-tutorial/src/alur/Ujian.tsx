import React from "react";
import { interpolate } from "remotion";
import { Ikon, NamaIkon } from "../Ikon";
import { JEPIT, WARNA } from "../tema";
import { masuk, naik, pantul, pindah, tumbuh } from "./gerak";
import { ABU, Batang, BingkaiHp, Centang, Kartu, Kursor, Lencana, NADA, NamaNada, tekan, Tombol } from "./Ui";

type Adegan = React.FC<{ d: number }>;

const NAV: { ikon: NamaIkon; teks: string }[] = [
  { ikon: "beranda", teks: "Beranda" },
  { ikon: "paket", teks: "Paket ujian" },
  { ikon: "rekap", teks: "Hasil" },
  { ikon: "buku", teks: "Nilai" },
  { ikon: "ujian", teks: "Pengawasan" },
];

// 1. Nav bawah guru mendapat butir Pengawasan di hari mengawas.
export const MenuAwas: Adegan = ({ d }) => {
  const pindahLayar = d > 3.5;
  const muncul = pantul(d, 1.4);
  return (
    <div style={{ position: "relative", width: 900, height: 820 }}>
      <BingkaiHp lebar={460} tinggi={820} style={{ position: "absolute", left: 60, top: 0, ...naik(d, 0.2, 60) }}>
        <div style={{ height: 8, backgroundColor: WARNA.merek700 }} />
        <div
          style={{
            height: 96,
            backgroundColor: "#ffffff",
            borderBottom: `2px solid ${ABU[200]}`,
            display: "flex",
            alignItems: "center",
            gap: 16,
            padding: "0 22px",
          }}
        >
          <div
            style={{
              width: 52,
              height: 52,
              borderRadius: "50%",
              backgroundColor: WARNA.merek700,
              color: "#ffffff",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontSize: 26,
              fontWeight: 700,
            }}
          >
            B
          </div>
          <div>
            <div style={{ fontSize: 17, color: ABU[500], fontWeight: 600 }}>SMK Nusantara</div>
            <div style={{ fontSize: 28, fontWeight: 800 }}>{pindahLayar ? "Pengawasan" : "Beranda"}</div>
          </div>
        </div>

        {pindahLayar ? (
          <div style={{ padding: 22, ...naik(d, 3.5, 24) }}>
            <div
              style={{
                backgroundColor: "#ffffff",
                border: `3px solid ${ABU[200]}`,
                borderRadius: 14,
                padding: 24,
              }}
            >
              <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                <div style={{ fontSize: 27, fontWeight: 800, whiteSpace: "nowrap" }}>Ruang 3 · 07:30</div>
                <Lencana teks="Terjadwal" nada="abu" style={{ height: 36, fontSize: 19 }} />
              </div>
              <div style={{ fontSize: 24, color: ABU[600], marginTop: 8 }}>UAS · Matematika</div>
              <div style={{ fontSize: 24, color: ABU[600], marginTop: 2 }}>30 siswa</div>
              <Tombol
                teks="Buka sesi"
                skala={tekan(d, 5.6)}
                style={{ width: "100%", height: 66, fontSize: 26, marginTop: 20 }}
              />
            </div>
          </div>
        ) : (
          <div style={{ padding: 22 }}>
            {[0, 1, 2].map((i) => (
              <div
                key={i}
                style={{
                  backgroundColor: "#ffffff",
                  border: `3px solid ${ABU[200]}`,
                  borderRadius: 14,
                  padding: 22,
                  marginBottom: 16,
                  ...naik(d, 0.5 + i * 0.15, 20),
                }}
              >
                <div style={{ width: 200 - i * 30, height: 18, borderRadius: 9, backgroundColor: ABU[300] }} />
                <div style={{ width: 300, height: 14, borderRadius: 7, backgroundColor: ABU[200], marginTop: 16 }} />
                <div style={{ width: 240, height: 14, borderRadius: 7, backgroundColor: ABU[200], marginTop: 10 }} />
              </div>
            ))}
          </div>
        )}

        <div
          style={{
            position: "absolute",
            left: 0,
            right: 0,
            bottom: 0,
            height: 104,
            backgroundColor: "#ffffff",
            borderTop: `2px solid ${ABU[200]}`,
            display: "flex",
            alignItems: "center",
            padding: "0 4px",
          }}
        >
          {NAV.map((butir, i) => {
            const aktif = pindahLayar ? i === 4 : i === 0;
            const baru = i === 4;
            return (
              <div
                key={butir.teks}
                style={{
                  width: baru ? 98 * masuk(d, 1.3, 0.5) : undefined,
                  flex: baru ? "none" : 1,
                  overflow: "hidden",
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  gap: 6,
                  opacity: baru ? muncul : 1,
                }}
              >
                <div
                  style={{
                    width: 62,
                    height: 40,
                    borderRadius: 12,
                    backgroundColor: aktif ? WARNA.merek100 : "transparent",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    scale: baru ? String(0.6 + 0.4 * muncul) : "1",
                  }}
                >
                  <Ikon nama={butir.ikon} ukuran={28} warna={aktif ? WARNA.merek800 : ABU[600]} tebal={2} />
                </div>
                <div
                  style={{
                    fontSize: 13,
                    fontWeight: aktif ? 700 : 500,
                    color: aktif ? WARNA.merek800 : ABU[600],
                    whiteSpace: "nowrap",
                  }}
                >
                  {butir.teks}
                </div>
              </div>
            );
          })}
        </div>
      </BingkaiHp>

      <div
        style={{
          position: "absolute",
          left: 440,
          top: 742,
          width: 100,
          height: 100,
          marginLeft: -50,
          marginTop: -50,
          borderRadius: "50%",
          border: "5px solid #ffffff",
          opacity: interpolate(d, [1.5, 1.7, 2.6], [0, 0.9, 0], JEPIT),
          scale: String(interpolate(d, [1.5, 2.6], [0.4, 1.5], JEPIT)),
        }}
      />
      <div style={{ position: "absolute", left: 560, top: 690, ...tumbuh(d, 1.8) }}>
        <div
          style={{
            backgroundColor: "#ffffff",
            color: WARNA.merek800,
            borderRadius: 16,
            padding: "22px 28px",
            fontSize: 30,
            fontWeight: 700,
            lineHeight: 1.25,
            width: 320,
          }}
        >
          Muncul di hari Anda mengawas
        </div>
      </div>

      <Kursor
        d={d}
        hilang={6.0}
        jalur={[
          { t: 2.4, x: 600, y: 520 },
          { t: 3.3, x: 462, y: 760, klik: true },
          { t: 5.6, x: 290, y: 380, klik: true },
        ]}
      />
    </div>
  );
};

const SISWA = ["Ahmad Fauzi", "Citra Lestari", "Dimas Pratama", "Siti Rahma", "Yoga Saputra"];

// 2. Daftar hadir: hapus centang yang tidak ada, lalu Buka sesi.
export const DaftarHadir: Adegan = ({ d }) => {
  const dibuka = d > 6.9;
  return (
    <div style={{ position: "relative", width: 900, height: 800 }}>
      <Kartu style={{ position: "absolute", inset: 0, padding: 0, ...naik(d, 0.2, 50) }}>
        <div style={{ position: "absolute", left: 40, top: 32, fontSize: 38, fontWeight: 800 }}>Daftar hadir</div>
        <div style={{ position: "absolute", right: 40, top: 34 }}>
          <Lencana teks={d > 4.1 ? "Hadir 4 dari 5" : "Hadir 5 dari 5"} nada="merek" />
        </div>
        {SISWA.map((nama, i) => {
          const absen = i === 2 ? masuk(d, 4.05, 0.3) : 0;
          return (
            <div
              key={nama}
              style={{
                position: "absolute",
                left: 40,
                top: 112 + i * 106,
                width: 820,
                height: 92,
                borderRadius: 14,
                border: `3px solid ${absen > 0.5 ? ABU[200] : WARNA.merek200}`,
                backgroundColor: absen > 0.5 ? ABU[100] : WARNA.merek50,
                display: "flex",
                alignItems: "center",
                gap: 22,
                padding: "0 24px",
                ...naik(d, 0.5 + i * 0.14, 24),
              }}
            >
              <Centang nyala={1 - absen} ukuran={46} />
              <div style={{ flex: 1, fontSize: 32, fontWeight: 700, color: absen > 0.5 ? ABU[500] : ABU[900] }}>{nama}</div>
              {absen > 0.5 ? (
                <Lencana teks="Tidak hadir" nada="abu" style={tumbuh(d, 4.2)} />
              ) : (
                <div style={{ fontSize: 26, color: ABU[500], fontWeight: 600 }}>XII DKV 1</div>
              )}
            </div>
          );
        })}
        <div style={{ position: "absolute", right: 40, top: 672 }}>
          <Tombol teks="Buka sesi" skala={tekan(d, 6.7)} nyala={dibuka ? 0 : 1} style={{ width: 300, height: 84, fontSize: 32 }} />
        </div>
        <div
          style={{
            position: "absolute",
            left: 40,
            top: 684,
            display: "flex",
            alignItems: "center",
            gap: 16,
            fontSize: 32,
            fontWeight: 700,
            color: NADA.hijau.teks,
            ...tumbuh(d, 7.1),
          }}
        >
          <div
            style={{
              width: 56,
              height: 56,
              borderRadius: "50%",
              backgroundColor: NADA.hijau.pekat,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
            }}
          >
            <Ikon nama="centang" ukuran={34} tebal={3.2} gores={masuk(d, 7.2, 0.4)} />
          </div>
          Sesi dibuka
        </div>
      </Kartu>
      <Kursor
        d={d}
        hilang={7.2}
        jalur={[
          { t: 2.6, x: 640, y: 560 },
          { t: 4.0, x: 88, y: 370, klik: true },
          { t: 6.7, x: 720, y: 716, klik: true },
        ]}
      />
    </div>
  );
};

const TOKEN = "482915";

const LayarSoal: React.FC<{ jawab?: number }> = ({ jawab = 1 }) => (
  <div style={{ position: "absolute", inset: 0, backgroundColor: "#f3f5f9" }}>
    <div
      style={{
        height: 76,
        backgroundColor: "#ffffff",
        borderBottom: `2px solid ${ABU[200]}`,
        display: "flex",
        alignItems: "center",
        justifyContent: "space-between",
        padding: "0 20px",
        fontSize: 22,
        fontWeight: 700,
      }}
    >
      <span>Soal 12 dari 25</span>
      <span
        style={{
          backgroundColor: WARNA.merek50,
          color: WARNA.merek800,
          borderRadius: 10,
          padding: "6px 14px",
          fontVariantNumeric: "tabular-nums",
        }}
      >
        48:20
      </span>
    </div>
    <div style={{ padding: 20 }}>
      <div style={{ backgroundColor: "#ffffff", border: `2px solid ${ABU[200]}`, borderRadius: 12, padding: 18 }}>
        <div style={{ height: 14, borderRadius: 7, backgroundColor: ABU[300], width: "92%" }} />
        <div style={{ height: 14, borderRadius: 7, backgroundColor: ABU[300], width: "70%", marginTop: 12 }} />
      </div>
      {["A", "B", "C", "D", "E"].map((huruf, i) => (
        <div
          key={huruf}
          style={{
            marginTop: 12,
            height: 60,
            borderRadius: 10,
            backgroundColor: i === jawab ? WARNA.merek50 : "#ffffff",
            border: `2px solid ${i === jawab ? WARNA.merek600 : ABU[200]}`,
            display: "flex",
            alignItems: "center",
            gap: 14,
            padding: "0 14px",
          }}
        >
          <div
            style={{
              width: 34,
              height: 34,
              borderRadius: "50%",
              backgroundColor: i === jawab ? WARNA.merek700 : "#ffffff",
              border: `2px solid ${i === jawab ? WARNA.merek700 : ABU[300]}`,
              color: i === jawab ? "#ffffff" : ABU[600],
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontSize: 17,
              fontWeight: 700,
            }}
          >
            {huruf}
          </div>
          <div style={{ height: 12, borderRadius: 6, backgroundColor: ABU[300], width: 120 + ((i * 37) % 90) }} />
        </div>
      ))}
    </div>
  </div>
);

// 3. Token terbit, siswa mengetiknya di HP.
export const Token: Adegan = ({ d }) => {
  const mulai = d > 6.9;
  return (
    <div style={{ position: "relative", width: 1020, height: 780 }}>
      <Kartu style={{ position: "absolute", left: 0, top: 150, width: 560, height: 440, padding: 40, ...naik(d, 0.2, 50) }}>
        <div style={{ fontSize: 30, fontWeight: 700, color: ABU[500] }}>Token</div>
        <div style={{ display: "flex", gap: 6, marginTop: 20, fontVariantNumeric: "tabular-nums" }}>
          {TOKEN.split("").map((angka, i) => (
            <div
              key={i}
              style={{
                width: 72,
                marginRight: i === 2 ? 26 : 0,
                fontSize: 124,
                fontWeight: 800,
                lineHeight: 1,
                textAlign: "center",
                color: WARNA.merek800,
                ...naik(d, 0.8 + i * 0.16, 60),
              }}
            >
              {angka}
            </div>
          ))}
        </div>
        <div style={{ height: 3, backgroundColor: ABU[200], margin: "34px 0 24px" }} />
        <div style={{ fontSize: 34, fontWeight: 800 }}>Ruang 3</div>
        <div style={{ fontSize: 28, color: ABU[600], marginTop: 6 }}>07:30 sampai 09:00</div>
      </Kartu>

      <svg width={120} height={60} style={{ position: "absolute", left: 545, top: 340, opacity: masuk(d, 2.6) }}>
        {[0, 1, 2].map((i) => (
          <path
            key={i}
            d={`M${20 + i * 30} 12l18 18-18 18`}
            fill="none"
            stroke="#ffffff"
            strokeWidth={7}
            strokeLinecap="round"
            strokeLinejoin="round"
            opacity={0.35 + 0.65 * Math.max(0, Math.sin((d - 2.6) * 4 - i * 0.9))}
          />
        ))}
      </svg>

      <BingkaiHp lebar={380} tinggi={760} style={{ position: "absolute", left: 640, top: 10, ...naik(d, 2.2, 60) }}>
        {mulai ? (
          <div style={{ position: "absolute", inset: 0, ...naik(d, 6.9, 30) }}>
            <LayarSoal jawab={-1} />
          </div>
        ) : (
          <div style={{ padding: 22 }}>
            <div style={{ fontSize: 26, fontWeight: 800, marginTop: 30 }}>Halo, Siti Rahma</div>
            <div style={{ fontSize: 18, color: ABU[600], marginTop: 4 }}>XII DKV 1</div>
            <div
              style={{
                marginTop: 24,
                backgroundColor: "#ffffff",
                border: `3px solid ${ABU[200]}`,
                borderRadius: 14,
                padding: 20,
              }}
            >
              <div style={{ fontSize: 24, fontWeight: 800 }}>UAS Matematika</div>
              <div style={{ fontSize: 18, color: ABU[600], marginTop: 4 }}>07:30 · 90 menit</div>
              <div style={{ borderTop: `2px dashed ${ABU[300]}`, margin: "18px 0" }} />
              <div style={{ fontSize: 18, fontWeight: 600, color: ABU[600], marginBottom: 10 }}>Token dari pengawas</div>
              <div style={{ display: "flex", gap: 7 }}>
                {TOKEN.split("").map((angka, i) => {
                  const isi = d > 3.7 + i * 0.32;
                  return (
                    <div
                      key={i}
                      style={{
                        flex: 1,
                        height: 58,
                        borderRadius: 8,
                        border: `3px solid ${isi ? WARNA.merek600 : ABU[300]}`,
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "center",
                        fontSize: 30,
                        fontWeight: 800,
                        color: WARNA.merek800,
                      }}
                    >
                      {isi ? angka : ""}
                    </div>
                  );
                })}
              </div>
              <Tombol
                teks="Mulai ujian"
                nyala={d > 5.7 ? 1 : 0}
                skala={tekan(d, 6.6)}
                style={{ width: "100%", height: 62, fontSize: 24, marginTop: 18 }}
              />
            </div>
          </div>
        )}
      </BingkaiHp>

      <Kursor
        d={d}
        hilang={7.0}
        jalur={[
          { t: 5.6, x: 900, y: 600 },
          { t: 6.6, x: 830, y: 410, klik: true },
        ]}
      />
    </div>
  );
};

type Keadaan = { teks: string; nada: NamaNada };
const KEADAAN = {
  belum: { teks: "Belum masuk", nada: "kuning" },
  kerja: { teks: "Mengerjakan", nada: "hijau" },
  selesai: { teks: "Selesai", nada: "biru" },
  putus: { teks: "Terputus", nada: "merah" },
} satisfies Record<string, Keadaan>;

const KartuSiswa: React.FC<{
  nama: string;
  keadaan: Keadaan;
  terjawab: number;
  cincin?: number;
  style?: React.CSSProperties;
  children?: React.ReactNode;
}> = ({ nama, keadaan, terjawab, cincin = 0, style, children }) => (
  <div
    style={{
      borderRadius: 14,
      border: `3px solid ${NADA[keadaan.nada].garis}`,
      backgroundColor: NADA[keadaan.nada].latar,
      boxShadow: cincin > 0 ? `0 0 0 ${7 * cincin}px ${NADA.merah.pekat}` : undefined,
      padding: "18px 22px",
      color: ABU[900],
      ...style,
    }}
  >
    <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: 12 }}>
      <div style={{ fontSize: 28, fontWeight: 700, whiteSpace: "nowrap" }}>{nama}</div>
      <Lencana teks={keadaan.teks} nada={keadaan.nada} style={{ height: 38, fontSize: 21, backgroundColor: "#ffffff" }} />
    </div>
    <div style={{ display: "flex", alignItems: "center", gap: 14, marginTop: 14 }}>
      <Batang isi={terjawab / 25} warna={NADA[keadaan.nada].pekat} tinggi={12} style={{ flex: 1, backgroundColor: "#ffffff" }} />
      <div style={{ fontSize: 22, fontWeight: 600, color: ABU[600], width: 76, textAlign: "right" }}>{terjawab}/25</div>
    </div>
    {children}
  </div>
);

const RUANG = ["Ahmad Fauzi", "Bayu Nugraha", "Citra Lestari", "Dewi Anggraini", "Eko Prasetyo", "Fitri Handayani", "Siti Rahma", "Yoga Saputra"];

const keadaanPada = (i: number, d: number) => {
  const masukPada = 1.3 + ((i * 5) % 8) * 0.32;
  const laju = 3.2 + ((i * 3) % 5) * 0.55;
  const terjawab = Math.max(0, Math.min(25, Math.floor((d - masukPada) * laju)));
  if (d < masukPada) return { keadaan: KEADAAN.belum, terjawab: 0, ganti: masukPada };
  if (i === 5 && d > 5.6) return { keadaan: KEADAAN.putus, terjawab: Math.min(terjawab, 13), ganti: 5.6 };
  if (terjawab >= 25) return { keadaan: KEADAAN.selesai, terjawab, ganti: masukPada + 25 / laju };
  return { keadaan: KEADAAN.kerja, terjawab, ganti: masukPada };
};

// 4. Papan pantau: angka per keadaan dan kartu siswa yang berganti warna.
export const PapanPantau: Adegan = ({ d }) => {
  const semua = RUANG.map((_, i) => keadaanPada(i, d));
  return (
    <div style={{ width: 1020, ...naik(d, 0.2, 50) }}>
      <div style={{ display: "grid", gridTemplateColumns: "repeat(4, 1fr)", gap: 14 }}>
        {Object.values(KEADAAN).map((k, i) => (
          <div
            key={k.teks}
            style={{
              backgroundColor: "#ffffff",
              borderRadius: 14,
              border: `3px solid ${ABU[200]}`,
              padding: "14px 20px",
              color: ABU[900],
              ...naik(d, 0.3 + i * 0.1, 24),
            }}
          >
            <div style={{ fontSize: 50, fontWeight: 800, lineHeight: 1.1, color: NADA[k.nada].teks }}>
              {semua.filter((s) => s.keadaan === k).length}
            </div>
            <div style={{ fontSize: 23, fontWeight: 600, color: ABU[600] }}>{k.teks}</div>
          </div>
        ))}
      </div>
      <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 14, marginTop: 20 }}>
        {RUANG.map((nama, i) => (
          <KartuSiswa
            key={nama}
            nama={nama}
            keadaan={semua[i].keadaan}
            terjawab={semua[i].terjawab}
            style={{
              ...naik(d, 0.6 + i * 0.07, 30),
              scale: String(1 + 0.04 * interpolate(d, [semua[i].ganti, semua[i].ganti + 0.15, semua[i].ganti + 0.5], [0, 1, 0], JEPIT)),
            }}
          />
        ))}
      </div>
    </div>
  );
};

// 5. Siswa keluar halaman: soal terkunci, alarm, lalu Izinkan lanjut.
export const KeluarHalaman: Adegan = ({ d }) => {
  const keluar = pindah(d, 1.9, 0.6);
  const terkunci = d > 3.3 && d < 8.3;
  const kembali = masuk(d, 8.3, 0.6);
  const cincin = interpolate(d, [3.4, 3.7, 7.7, 8.0], [0, 1, 1, 0], JEPIT);
  const alarm = interpolate(d, [3.5, 3.8, 7.6, 7.9], [0, 1, 1, 0], JEPIT);
  const kunci = masuk(d, 3.3, 0.6);
  return (
    <div style={{ position: "relative", width: 1020, height: 780 }}>
      <BingkaiHp lebar={380} tinggi={760} style={{ position: "absolute", left: 0, top: 10, ...naik(d, 0.2, 60) }}>
        <div style={{ position: "absolute", inset: 0, backgroundColor: ABU[700], padding: 30 }}>
          <div style={{ display: "grid", gridTemplateColumns: "repeat(3, 1fr)", gap: 26, marginTop: 60 }}>
            {["#34d399", "#60a5fa", "#fbbf24", "#f472b6", "#a78bfa", "#f87171"].map((w) => (
              <div key={w} style={{ aspectRatio: "1", borderRadius: 22, backgroundColor: w, opacity: 0.9 }} />
            ))}
          </div>
          <div style={{ color: "#ffffff", fontSize: 22, fontWeight: 600, textAlign: "center", marginTop: 40, opacity: 0.85 }}>
            Aplikasi lain
          </div>
        </div>
        <div
          style={{
            position: "absolute",
            inset: 0,
            translate: `0 ${(keluar - kembali) * 105}%`,
            scale: String(1 - 0.1 * (keluar - kembali)),
            display: d > 8.3 || d < 3.3 ? "block" : "none",
          }}
        >
          <LayarSoal />
        </div>
        {terkunci ? (
          <div
            style={{
              position: "absolute",
              inset: 0,
              backgroundColor: "#ffffff",
              display: "flex",
              flexDirection: "column",
              alignItems: "center",
              padding: "110px 26px 0",
              opacity: kunci,
              translate: `0 ${(1 - kunci) * 40}px`,
            }}
          >
            <div
              style={{
                width: 130,
                height: 130,
                borderRadius: "50%",
                backgroundColor: WARNA.merek50,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                scale: String(0.6 + 0.4 * pantul(d, 3.5)),
              }}
            >
              <Ikon nama="gembok" ukuran={68} warna={WARNA.merek700} tebal={2} />
            </div>
            <div style={{ fontSize: 22, fontWeight: 600, color: ABU[500], marginTop: 28 }}>Soal dikunci</div>
            <div style={{ fontSize: 31, fontWeight: 800, marginTop: 6, whiteSpace: "nowrap" }}>Panggil pengawas</div>
            <div
              style={{
                marginTop: 28,
                width: "100%",
                backgroundColor: WARNA.merek700,
                color: "#ffffff",
                borderRadius: 14,
                padding: "18px 20px",
                textAlign: "center",
              }}
            >
              <div style={{ fontSize: 26, fontWeight: 800 }}>Siti Rahma</div>
              <div style={{ fontSize: 20, fontWeight: 500 }}>XII DKV 1</div>
            </div>
          </div>
        ) : null}
      </BingkaiHp>

      <div style={{ position: "absolute", left: 450, top: 40, width: 570 }}>
        <div style={{ fontSize: 28, fontWeight: 700, color: "#ffffff", marginBottom: 16, ...naik(d, 0.5, 20) }}>
          <span style={{ opacity: 0.85 }}>HP pengawas</span>
        </div>
        <div style={naik(d, 0.6, 40)}>
          <KartuSiswa
            nama="Siti Rahma"
            keadaan={d > 3.4 && d < 7.8 ? { teks: "Terkunci", nada: "merah" } : KEADAAN.kerja}
            terjawab={12}
            cincin={cincin}
            style={{ padding: "26px 28px", boxShadow: cincin > 0 ? `0 0 0 ${7 * cincin}px ${NADA.merah.pekat}` : undefined }}
          >
            <div style={{ height: 96, marginTop: 20, display: "flex", alignItems: "center", justifyContent: "space-between" }}>
              {d > 3.4 && d < 7.8 ? (
                <>
                  <div style={{ fontSize: 24, fontWeight: 600, color: NADA.merah.teks, ...naik(d, 3.6, 10) }}>
                    Keluar halaman
                  </div>
                  <Tombol teks="Izinkan lanjut" skala={tekan(d, 7.4)} style={tumbuh(d, 3.8)} />
                </>
              ) : (
                <div style={{ fontSize: 24, fontWeight: 600, color: ABU[600] }}>Sisa 48 menit</div>
              )}
            </div>
          </KartuSiswa>
        </div>

        <div
          style={{
            marginTop: 44,
            display: "flex",
            alignItems: "center",
            gap: 24,
            backgroundColor: NADA.merah.pekat,
            color: "#ffffff",
            borderRadius: 18,
            padding: "24px 30px",
            opacity: alarm,
            translate: `0 ${(1 - alarm) * 30}px`,
          }}
        >
          <div style={{ rotate: `${Math.sin(d * 22) * 9 * alarm}deg` }}>
            <Ikon nama="rilis" ukuran={70} tebal={2.2} />
          </div>
          <div>
            <div style={{ fontSize: 36, fontWeight: 800 }}>Alarm berbunyi</div>
            <div style={{ fontSize: 26, fontWeight: 500 }}>Siti Rahma keluar halaman</div>
          </div>
        </div>

        <div
          style={{
            marginTop: 44,
            display: "flex",
            alignItems: "center",
            gap: 18,
            color: "#ffffff",
            fontSize: 32,
            fontWeight: 700,
            position: "absolute",
            top: 340,
            ...tumbuh(d, 8.5),
          }}
        >
          <div
            style={{
              width: 60,
              height: 60,
              borderRadius: "50%",
              backgroundColor: "#ffffff",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
            }}
          >
            <Ikon nama="centang" ukuran={36} warna={NADA.hijau.pekat} tebal={3.2} gores={masuk(d, 8.6, 0.4)} />
          </div>
          Soal terbuka lagi di HP siswa
        </div>
      </div>

      <Kursor
        d={d}
        hilang={7.9}
        jalur={[
          { t: 6.2, x: 760, y: 620 },
          { t: 7.4, x: 880, y: 262, klik: true },
        ]}
      />
    </div>
  );
};

// 6. Tutup sesi lewat kartu konfirmasi.
export const TutupSesi: Adegan = ({ d }) => {
  const tanya = interpolate(d, [3.9, 4.3, 5.6, 5.9], [0, 1, 1, 0], JEPIT);
  const ditutup = d > 5.8;
  return (
    <div style={{ position: "relative", width: 940, height: 700 }}>
      <Kartu style={{ position: "absolute", left: 0, top: 60, width: 940, height: 520, padding: 44, ...naik(d, 0.2, 50) }}>
        <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
          <div style={{ fontSize: 38, fontWeight: 800 }}>Ruang 3 · 07:30</div>
          <Lencana teks={ditutup ? "Ditutup" : "Sedang berjalan"} nada={ditutup ? "abu" : "hijau"} />
        </div>
        <div style={{ display: "flex", gap: 12, marginTop: 36, flexWrap: "wrap" }}>
          {Array.from({ length: 30 }, (_, i) => {
            const selesai = i === 17 ? 0 : masuk(d, 0.7 + i * 0.07, 0.3);
            return (
              <div
                key={i}
                style={{
                  width: 45,
                  height: 45,
                  borderRadius: 10,
                  backgroundColor: i === 17 ? ABU[200] : selesai > 0.5 ? NADA.biru.pekat : NADA.hijau.pekat,
                  scale: String(0.9 + 0.1 * selesai),
                }}
              />
            );
          })}
        </div>
        <div style={{ fontSize: 30, fontWeight: 600, color: ABU[600], marginTop: 28 }}>
          <span style={{ color: NADA.biru.teks, fontWeight: 800 }}>29 selesai</span> · 1 tidak hadir
        </div>
        <div style={{ position: "absolute", left: 44, right: 44, bottom: 40, display: "flex", justifyContent: "space-between" }}>
          <Tombol teks="Cetak daftar hadir" jenis="sekunder" ikon="cetak" />
          <Tombol teks="Tutup sesi" jenis="bahaya" skala={tekan(d, 3.6)} nyala={ditutup ? 0 : 1} />
        </div>
      </Kartu>

      <div
        style={{
          position: "absolute",
          left: 0,
          top: 60,
          width: 940,
          height: 520,
          borderRadius: 18,
          backgroundColor: `rgba(8,20,50,${0.55 * tanya})`,
        }}
      />
      <Kartu
        style={{
          position: "absolute",
          left: 170,
          top: 190,
          width: 600,
          padding: 40,
          opacity: tanya,
          scale: String(0.9 + 0.1 * tanya),
        }}
      >
        <div style={{ fontSize: 36, fontWeight: 800 }}>Tutup sesi Ruang 3?</div>
        <div style={{ fontSize: 26, color: ABU[600], marginTop: 10 }}>Siswa tidak bisa masuk lagi.</div>
        <div style={{ display: "flex", justifyContent: "flex-end", gap: 16, marginTop: 34 }}>
          <Tombol teks="Batal" jenis="sekunder" />
          <Tombol teks="Tutup sesi" skala={tekan(d, 5.3)} />
        </div>
      </Kartu>

      <div
        style={{
          position: "absolute",
          left: 0,
          right: 0,
          top: 610,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          gap: 20,
          color: "#ffffff",
          fontSize: 34,
          fontWeight: 700,
          ...tumbuh(d, 6.1),
        }}
      >
        <div
          style={{
            width: 64,
            height: 64,
            borderRadius: "50%",
            backgroundColor: "#ffffff",
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
          }}
        >
          <Ikon nama="centang" ukuran={38} warna={NADA.hijau.pekat} tebal={3.2} gores={masuk(d, 6.2, 0.4)} />
        </div>
        Pilihan ganda langsung dinilai
      </div>

      <Kursor
        d={d}
        hilang={5.7}
        jalur={[
          { t: 2.7, x: 500, y: 380 },
          { t: 3.6, x: 790, y: 500, klik: true },
          { t: 5.3, x: 650, y: 400, klik: true },
        ]}
      />
    </div>
  );
};
