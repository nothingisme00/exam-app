// Membuat musik latar video promosi dari nol, tanpa sampel rekaman siapapun,
// jadi bebas hak cipta. Lebih ngebeat dari musik tutorial: 120 BPM, kick tiap
// ketukan, clap, hi-hat, bas, pad yang memompa mengikuti kick, dan lead pluck.
//
//   node alat/buat-musik-promo.mjs
//   ffmpeg -y -i public/suara/promo.wav -b:a 192k public/suara/promo.mp3
//
// 120 BPM dipilih supaya satu birama tepat 2 detik, 60 bingkai di 30 fps.
// Adegan video promosi berganti di batas birama (src/promo/naskah.ts).

import { mkdirSync, writeFileSync } from "node:fs";

const RATE = 44100;
const TEMPO = 120;
const KETUK = 60 / TEMPO;
const BIRAMA = KETUK * 4;
const JUMLAH_BIRAMA = 32;
const DURASI = JUMLAH_BIRAMA * BIRAMA + 3; // ekor gema sesudah birama terakhir
const KELUAR = "public/suara";

// Birama 1-2 pembuka tanpa drum, 3-30 penuh, 31-32 penutup tanpa drum.
const DRUM_MULAI = 2;
const DRUM_SELESAI = 30;

// Am, F, C, G. Nomor not MIDI.
const AKOR = [
  { dasar: 33, nada: [57, 60, 64, 67] },
  { dasar: 29, nada: [57, 60, 65, 69] },
  { dasar: 36, nada: [55, 60, 64, 67] },
  { dasar: 31, nada: [55, 59, 62, 67] },
];

// Lead seperdelapan per birama, indeks ke nada akor plus oktaf, null diam.
const POLA_LEAD = [
  [0, null, 2, 1, null, 3, 2, null],
  [3, null, 2, null, 1, 2, null, 0],
];

const frekuensi = (midi) => 440 * 2 ** ((midi - 69) / 12);
const buatBuffer = (detik) => {
  const n = Math.ceil(detik * RATE);
  return [new Float32Array(n), new Float32Array(n)];
};

let benih = 20261114;
const derau = () => {
  benih = (benih * 1664525 + 1013904223) >>> 0;
  return benih / 2 ** 31 - 1;
};

// Satu suara ditambahkan ke buffer. suara(t) mengembalikan sampel sudah
// berselubung.
function tambah(buf, mulai, lama, amp, pan, suara) {
  const awal = Math.floor(mulai * RATE);
  const akhir = Math.min(buf[0].length, Math.floor((mulai + lama) * RATE));
  const kiri = amp * Math.cos(((pan + 1) * Math.PI) / 4);
  const kanan = amp * Math.sin(((pan + 1) * Math.PI) / 4);
  for (let i = awal; i < akhir; i++) {
    const s = suara((i - awal) / RATE);
    buf[0][i] += s * kiri;
    buf[1][i] += s * kanan;
  }
}

// Kick: sinus yang nadanya jatuh cepat dari 150 ke 48 Hz.
function kick(t) {
  const f = 48 + 102 * Math.exp(-t / 0.035);
  const fase = 2 * Math.PI * (48 * t + (102 * 0.035) * (1 - Math.exp(-t / 0.035)));
  return Math.sin(fase) * Math.exp(-t / 0.28) * (f > 0 ? 1 : 0);
}

// Derau tersaring lolos atas sederhana, untuk clap dan hi-hat.
function derauTinggi(luruh, batas) {
  const a = 1 - Math.exp((-2 * Math.PI * batas) / RATE);
  let rendah = 0;
  return (t) => {
    const x = derau();
    rendah += a * (x - rendah);
    return (x - rendah) * Math.exp(-t / luruh);
  };
}

// Clap: tiga semburan derau berdekatan lalu ekor pendek.
function clap() {
  const isi = derauTinggi(0.11, 900);
  return (t) => {
    const semburan = t < 0.03 ? 0.6 + 0.4 * Math.cos((t / 0.01) * 2 * Math.PI) : 1;
    return isi(t) * semburan;
  };
}

// Bas: gergaji lembut dari empat harmonik, petik pendek.
const bas = (f) => (t) => {
  let s = 0;
  for (let h = 1; h <= 4; h++) s += Math.sin(2 * Math.PI * f * h * t) / h;
  return (s / 1.6) * Math.min(1, t / 0.005) * Math.exp(-t / 0.16);
};

// Pad: tiga sinus sedikit sumbang ditambah harmonik kedua.
const pad = (f, lama) => (t) => {
  const s =
    (Math.sin(2 * Math.PI * f * t) +
      Math.sin(2 * Math.PI * f * 1.004 * t + 1) +
      Math.sin(2 * Math.PI * f * 0.996 * t + 2) +
      0.3 * Math.sin(2 * Math.PI * f * 2 * t)) /
    3.3;
  const naik = Math.min(1, t / 0.3);
  const turun = Math.min(1, Math.max(0, (lama - t) / 0.4));
  return s * naik * turun;
};

// Pluck: modulasi frekuensi kecil yang cepat luruh, terdengar seperti synth petik.
const pluck = (f) => (t) =>
  Math.sin(2 * Math.PI * f * t + 1.4 * Math.exp(-t * 18) * Math.sin(2 * Math.PI * f * 3 * t)) *
  Math.min(1, t / 0.003) *
  Math.exp(-t / 0.22);

function buatMusik() {
  const drum = buatBuffer(DURASI);
  const nada = buatBuffer(DURASI);
  const ketukKick = [];

  for (let b = 0; b < JUMLAH_BIRAMA; b++) {
    const akor = AKOR[b % 4];
    const t0 = b * BIRAMA;
    const pakaiDrum = b >= DRUM_MULAI && b < DRUM_SELESAI;

    // Pad selalu ada, birama terakhir dibiarkan berbunyi panjang.
    const lamaPad = b === JUMLAH_BIRAMA - 1 ? BIRAMA + 3 : BIRAMA + 0.3;
    akor.nada.forEach((m, i) => tambah(nada, t0, lamaPad, pakaiDrum ? 0.07 : 0.13, -0.6 + i * 0.4, pad(frekuensi(m), lamaPad)));

    if (pakaiDrum) {
      for (let k = 0; k < 4; k++) {
        const t = t0 + k * KETUK;
        tambah(drum, t, 0.6, 0.8, 0, kick);
        ketukKick.push(t);
        // Hi-hat di sela ketukan, sedikit lebih keras di ketukan sela.
        tambah(drum, t + KETUK / 2, 0.08, 0.16, 0.3, derauTinggi(0.03, 7000));
        if (b >= 10) tambah(drum, t + KETUK / 4, 0.05, 0.06, -0.3, derauTinggi(0.018, 8000));
        if (k === 1 || k === 3) tambah(drum, t, 0.3, 0.42, 0, clap());
        // Bas di sela ketukan, nada dasar akor.
        tambah(nada, t + KETUK / 2, KETUK / 2, 0.3, 0, bas(frekuensi(akor.dasar + 12)));
      }
      // Isian clap seperenambelas di ketukan terakhir sebelum bagian baru.
      if (b % 8 === 1 || b === DRUM_SELESAI - 1) {
        for (let s = 0; s < 4; s++) {
          tambah(drum, t0 + 3 * KETUK + (s * KETUK) / 4, 0.12, 0.12 + s * 0.06, 0, clap());
        }
      }
    }

    // Lead pluck mulai birama 3, lebih ramai mulai birama 11.
    if (b >= DRUM_MULAI) {
      const pola = POLA_LEAD[b % 2];
      pola.forEach((u, k) => {
        if (u === null || (b < 10 && k % 2 === 1)) return;
        const midi = akor.nada[u] + 12;
        tambah(nada, t0 + (k * KETUK) / 2, 0.9, 0.11, k % 2 ? 0.35 : -0.35, pluck(frekuensi(midi)));
      });
    }

    // Pembuka: arpeggio petik pelan supaya tidak kosong sebelum drum masuk.
    if (b < DRUM_MULAI) {
      [0, 1, 2, 3, 2, 1, 2, 3].forEach((u, k) => {
        tambah(nada, t0 + (k * KETUK) / 2, 0.9, 0.14, k % 2 ? 0.4 : -0.4, pluck(frekuensi(akor.nada[u] + 12)));
      });
    }
  }

  // Riser di dua birama pembuka: derau yang makin terang dan makin keras.
  const lamaRiser = DRUM_MULAI * BIRAMA;
  {
    let rendah = 0;
    tambah(drum, 0, lamaRiser, 0.35, 0, (t) => {
      const p = t / lamaRiser;
      const a = 1 - Math.exp((-2 * Math.PI * (400 + 7000 * p * p)) / RATE);
      const x = derau();
      rendah += a * (x - rendah);
      return rendah * p * p;
    });
  }

  // Hantaman saat drum masuk dan saat drum berhenti.
  for (const t of [DRUM_MULAI * BIRAMA, DRUM_SELESAI * BIRAMA]) {
    tambah(drum, t, 2.2, 0.28, 0, derauTinggi(0.7, 3000));
    tambah(drum, t, 0.8, 1, 0, kick);
  }

  // Pad, bas, dan lead "memompa": ditekan sebentar tiap kick.
  const tekan = new Float32Array(nada[0].length).fill(1);
  for (const t of ketukKick) {
    const awal = Math.floor(t * RATE);
    for (let i = 0; i < KETUK * RATE && awal + i < tekan.length; i++) {
      const s = i / RATE;
      tekan[awal + i] = Math.min(tekan[awal + i], 1 - 0.65 * Math.exp(-s / 0.09));
    }
  }
  for (const kanal of nada) for (let i = 0; i < kanal.length; i++) kanal[i] *= tekan[i];

  gema(nada, KETUK * 0.75, 0.3, 0.22);
  const hasil = buatBuffer(DURASI);
  for (let c = 0; c < 2; c++) for (let i = 0; i < hasil[c].length; i++) hasil[c][i] = drum[c][i] + nada[c][i];
  saring(hasil, 12000);
  pudar(hasil, 0.05, 2.5);
  lunak(hasil);
  normalkan(hasil, 0.89);
  return hasil;
}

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
      kanal[i] *= Math.min(1, i / RATE / masuk, (n - i) / RATE / keluar);
    }
  }
}

// Pembatas lunak, supaya kick dan clap yang bertumpuk tidak pecah.
function lunak(buf) {
  let maks = 0;
  for (const kanal of buf) for (const s of kanal) maks = Math.max(maks, Math.abs(s));
  for (const kanal of buf) for (let i = 0; i < kanal.length; i++) kanal[i] = Math.tanh((1.4 * kanal[i]) / maks);
}

function normalkan(buf, puncak) {
  let maks = 0;
  for (const kanal of buf) for (const s of kanal) maks = Math.max(maks, Math.abs(s));
  for (const kanal of buf) for (let i = 0; i < kanal.length; i++) kanal[i] *= puncak / maks;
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
tulisWav("promo.wav", buatMusik());
