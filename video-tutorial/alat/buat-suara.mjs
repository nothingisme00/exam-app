// Membuat musik latar dan efek suara video tutorial dari nol, tanpa sampel
// rekaman siapapun, jadi bebas hak cipta.
//
//   node alat/buat-suara.mjs
//
// Hasilnya public/suara/musik.wav, klik.wav, dan desir.wav. musik.wav lalu
// dikompres ke mp3 (lihat README). Tempo, akor, dan volume diatur di bawah.

import { mkdirSync, writeFileSync } from "node:fs";

const RATE = 44100;
const TEMPO = 72;
const KETUK = 60 / TEMPO;
const BIRAMA = KETUK * 4;
const DURASI_MUSIK = 345; // detik, sedikit lebih panjang dari video
const KELUAR = "public/suara";

// Nomor not MIDI. C mayor: C, G, Am, F.
const AKOR = [
  { dasar: 36, nada: [60, 64, 67, 71] }, // Cmaj7
  { dasar: 43, nada: [59, 62, 67, 69] }, // G add9
  { dasar: 45, nada: [60, 64, 69, 71] }, // Am9
  { dasar: 41, nada: [60, 65, 69, 72] }, // Fmaj7
];

const frekuensi = (midi) => 440 * 2 ** ((midi - 69) / 12);

function buatBuffer(detik) {
  const n = Math.ceil(detik * RATE);
  return [new Float32Array(n), new Float32Array(n)];
}

// Satu nada ditambahkan ke buffer. bentuk(t, f) mengembalikan sampel tanpa
// selubung, selubung(t) mengembalikan 0..1.
function tambahNada(buf, mulai, lama, f, amp, pan, bentuk, selubung) {
  const awal = Math.floor(mulai * RATE);
  const akhir = Math.min(buf[0].length, Math.floor((mulai + lama) * RATE));
  const kiri = amp * Math.cos((pan + 1) * Math.PI / 4);
  const kanan = amp * Math.sin((pan + 1) * Math.PI / 4);
  for (let i = awal; i < akhir; i++) {
    const t = (i - awal) / RATE;
    const s = bentuk(t, f) * selubung(t);
    buf[0][i] += s * kiri;
    buf[1][i] += s * kanan;
  }
}

const sinus = (t, f) => Math.sin(2 * Math.PI * f * t);

// Pad: tiga gelombang sinus yang sedikit sumbang ditambah harmonik kedua tipis.
const pad = (t, f) =>
  (Math.sin(2 * Math.PI * f * t) +
    Math.sin(2 * Math.PI * f * 1.003 * t + 1) +
    Math.sin(2 * Math.PI * f * 0.997 * t + 2) +
    0.25 * Math.sin(2 * Math.PI * f * 2 * t)) / 3.25;

// Piano elektrik sederhana: nada dasar dengan sedikit modulasi frekuensi.
const piano = (t, f) => Math.sin(2 * Math.PI * f * t + 0.6 * Math.exp(-t * 3) * Math.sin(2 * Math.PI * f * 2 * t));

const naikTurun = (lama, naik, turun) => (t) =>
  t < naik ? t / naik : t > lama - turun ? Math.max(0, (lama - t) / turun) : 1;
const pukul = (serang, luruh) => (t) => (t < serang ? t / serang : Math.exp(-(t - serang) / luruh));

function buatMusik() {
  const buf = buatBuffer(DURASI_MUSIK);
  const jumlahBirama = Math.floor(DURASI_MUSIK / BIRAMA);

  for (let b = 0; b < jumlahBirama; b++) {
    const akor = AKOR[b % 4];
    const t0 = b * BIRAMA;
    const bagian = Math.floor(b / 16); // tiap 16 birama sekitar 53 detik
    const pakaiArpeggio = b >= 8 && b % 16 < 12;
    const pakaiPiano = b >= 4;

    // Pad selalu ada, menyambung ke birama berikutnya supaya tidak putus.
    akor.nada.forEach((m, i) => {
      tambahNada(buf, t0, BIRAMA + 1.2, frekuensi(m - 12), 0.035, -0.5 + i / 3, pad, naikTurun(BIRAMA + 1.2, 1.2, 1.4));
    });

    // Bas lembut di ketukan pertama.
    if (b >= 4) {
      tambahNada(buf, t0, BIRAMA, frekuensi(akor.dasar), 0.11, 0, sinus, pukul(0.04, 1.6));
    }

    // Piano di ketukan 1 dan 3, sedikit diacak supaya terdengar dimainkan orang.
    if (pakaiPiano) {
      for (const ketuk of [0, 2]) {
        akor.nada.forEach((m, i) => {
          const geser = i * 0.012 + (bagian % 2) * 0.004;
          tambahNada(buf, t0 + ketuk * KETUK + geser, 2.6, frekuensi(m), 0.032, -0.3 + i * 0.2, piano, pukul(0.008, 0.9));
        });
      }
    }

    // Arpeggio seperdelapan di oktaf atas.
    if (pakaiArpeggio) {
      const urut = [0, 1, 2, 3, 2, 1, 2, 3];
      urut.forEach((u, k) => {
        tambahNada(buf, t0 + k * KETUK / 2, 0.9, frekuensi(akor.nada[u] + 12), 0.018, k % 2 ? 0.45 : -0.45, sinus, pukul(0.005, 0.28));
      });
    }
  }

  gema(buf, KETUK * 0.75, 0.32, 0.28);
  saring(buf, 4500);
  pudar(buf, 3, 4);
  normalkan(buf, 0.8);
  return buf;
}

// Gema bolak balik kiri kanan.
function gema(buf, jeda, umpan, campur) {
  const d = Math.floor(jeda * RATE);
  const [l, r] = buf;
  const tl = new Float32Array(l.length);
  const tr = new Float32Array(r.length);
  for (let i = d; i < l.length; i++) {
    tl[i] = r[i - d] + tr[i - d] * umpan;
    tr[i] = l[i - d] + tl[i - d] * umpan;
  }
  for (let i = 0; i < l.length; i++) {
    l[i] += tl[i] * campur;
    r[i] += tr[i] * campur;
  }
}

// Penyaring lolos bawah satu kutub, supaya tidak ada yang menusuk telinga.
function saring(buf, batas) {
  const a = 1 - Math.exp((-2 * Math.PI * batas) / RATE);
  for (const kanal of buf) {
    let y = 0;
    for (let i = 0; i < kanal.length; i++) {
      y += a * (kanal[i] - y);
      kanal[i] = y;
    }
  }
}

function pudar(buf, masuk, keluar) {
  const n = buf[0].length;
  for (const kanal of buf) {
    for (let i = 0; i < n; i++) {
      const t = i / RATE;
      const sisa = (n - i) / RATE;
      kanal[i] *= Math.min(1, t / masuk, sisa / keluar);
    }
  }
}

function normalkan(buf, puncak) {
  let maks = 0;
  for (const kanal of buf) for (const s of kanal) maks = Math.max(maks, Math.abs(s));
  const k = puncak / maks;
  for (const kanal of buf) for (let i = 0; i < kanal.length; i++) kanal[i] *= k;
}

// Derau tetap sama tiap kali skrip dijalankan.
let benih = 12345;
const derau = () => {
  benih = (benih * 1103515245 + 12345) & 0x7fffffff;
  return benih / 0x3fffffff - 1;
};

function buatKlik() {
  const buf = buatBuffer(0.12);
  let y = 0;
  for (let i = 0; i < buf[0].length; i++) {
    const t = i / RATE;
    y += 0.35 * (derau() - y);
    const s = (y * Math.exp(-t / 0.006) + 0.6 * Math.sin(2 * Math.PI * 1800 * t) * Math.exp(-t / 0.018));
    buf[0][i] = s;
    buf[1][i] = s;
  }
  normalkan(buf, 0.6);
  return buf;
}

// Desir: derau lewat penyaring lolos pita yang frekuensinya naik lalu turun.
function buatDesir() {
  const lama = 1.1;
  const buf = buatBuffer(lama);
  let low = 0, band = 0;
  for (let i = 0; i < buf[0].length; i++) {
    const t = i / RATE;
    const p = t / lama;
    const f = 300 + 2600 * Math.sin(Math.PI * Math.min(1, p * 1.15));
    const fk = 2 * Math.sin((Math.PI * f) / RATE);
    const q = 0.35;
    const masuk = derau();
    low += fk * band;
    const high = masuk - low - q * band;
    band += fk * high;
    const sel = Math.sin(Math.PI * p) ** 1.6;
    const pan = -0.8 + 1.6 * p;
    buf[0][i] = band * sel * Math.cos((pan + 1) * Math.PI / 4);
    buf[1][i] = band * sel * Math.sin((pan + 1) * Math.PI / 4);
  }
  normalkan(buf, 0.5);
  return buf;
}

function tulisWav(nama, [l, r]) {
  const n = l.length;
  const data = Buffer.alloc(44 + n * 4);
  data.write("RIFF", 0);
  data.writeUInt32LE(36 + n * 4, 4);
  data.write("WAVE", 8);
  data.write("fmt ", 12);
  data.writeUInt32LE(16, 16);
  data.writeUInt16LE(1, 20);
  data.writeUInt16LE(2, 22);
  data.writeUInt32LE(RATE, 24);
  data.writeUInt32LE(RATE * 4, 28);
  data.writeUInt16LE(4, 32);
  data.writeUInt16LE(16, 34);
  data.write("data", 36);
  data.writeUInt32LE(n * 4, 40);
  for (let i = 0; i < n; i++) {
    data.writeInt16LE(Math.round(Math.max(-1, Math.min(1, l[i])) * 32767), 44 + i * 4);
    data.writeInt16LE(Math.round(Math.max(-1, Math.min(1, r[i])) * 32767), 46 + i * 4);
  }
  writeFileSync(`${KELUAR}/${nama}`, data);
  console.log(`${KELUAR}/${nama}  ${(n / RATE).toFixed(1)} detik`);
}

mkdirSync(KELUAR, { recursive: true });
tulisWav("klik.wav", buatKlik());
tulisWav("desir.wav", buatDesir());
tulisWav("musik.wav", buatMusik());
