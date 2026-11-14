// Membuat musik latar video promosi dari nol, tanpa sampel rekaman siapapun,
// jadi bebas hak cipta. Lebih ngebeat dari musik tutorial: 100 BPM, kick tiap
// ketukan, clap, hi-hat, bas, pad yang memompa mengikuti kick, dan lead pluck.
//
//   node alat/buat-musik-promo.mjs
//   ffmpeg -y -i public/suara/promo.wav -b:a 192k public/suara/promo.mp3
//
// 100 BPM dipilih supaya satu ketukan tepat 18 bingkai dan satu birama 72
// bingkai di 30 fps. Adegan video promosi berganti di batas birama
// (src/promo/naskah.ts), dan AWAL_ADEGAN di bawah wajib sama dengan naskahnya.
// Panjangnya 62 birama ditambah setengah birama ekor, tepat 150 detik.

import { mkdirSync, writeFileSync } from "node:fs";

const RATE = 44100;
const TEMPO = 100;
const KETUK = 60 / TEMPO;
const BIRAMA = KETUK * 4;
const JUMLAH_BIRAMA = 62;
const DURASI = JUMLAH_BIRAMA * BIRAMA + BIRAMA / 2; // setengah birama ekor
const KELUAR = "public/suara";

// Birama awal tiap adegan (mulai 0): pembuka, soal, bank, jaringan, curang,
// token, pantau, nilai, rapor, warna, peran, penutup.
const AWAL_ADEGAN = [0, 3, 10, 15, 22, 30, 35, 41, 48, 53, 56, 59];
// Pembuka tanpa drum, drum penuh sampai penutup.
const DRUM_MULAI = AWAL_ADEGAN[1];
const DRUM_SELESAI = AWAL_ADEGAN[AWAL_ADEGAN.length - 1];
// Birama "napas" tanpa kick, tepat sebelum adegan curang dan adegan nilai.
const NAPAS = [AWAL_ADEGAN[4] - 1, AWAL_ADEGAN[7] - 1];
// Bagian tengah (curang sampai pantau) memakai akor lain dan hi-hat rapat.
const TENGAH = [AWAL_ADEGAN[4], AWAL_ADEGAN[7]];

// Nomor not MIDI. Bagian A: Am, F, C, G. Bagian tengah: F, G, Am, C.
const A_MINOR = { dasar: 33, nada: [57, 60, 64, 67] };
const F_MAYOR = { dasar: 29, nada: [57, 60, 65, 69] };
const C_MAYOR = { dasar: 36, nada: [55, 60, 64, 67] };
const G_MAYOR = { dasar: 31, nada: [55, 59, 62, 67] };
const AKOR = [A_MINOR, F_MAYOR, C_MAYOR, G_MAYOR];
const AKOR_TENGAH = [F_MAYOR, G_MAYOR, A_MINOR, C_MAYOR];

// Lead seperdelapan per birama, indeks ke nada akor plus oktaf, null diam.
// Polanya berganti tiap 16 birama supaya 2,5 menit tidak terdengar datar.
const POLA_LEAD = [
  [
    [0, null, 2, 1, null, 3, 2, null],
    [3, null, 2, null, 1, 2, null, 0],
  ],
  [
    [2, null, null, 3, 2, null, 1, null],
    [0, null, 1, null, 2, null, 3, 2],
  ],
  [
    [3, 2, null, 1, null, 2, null, 0],
    [1, null, 2, 3, null, 2, 1, null],
  ],
  [
    [0, null, 2, null, 3, null, 2, 1],
    [3, null, null, 2, 1, null, 0, null],
  ],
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
    const tengah = b >= TENGAH[0] && b < TENGAH[1];
    const akor = (tengah ? AKOR_TENGAH : AKOR)[b % 4];
    const t0 = b * BIRAMA;
    const pakaiDrum = b >= DRUM_MULAI && b < DRUM_SELESAI;
    const napas = NAPAS.includes(b);

    // Pad selalu ada, birama terakhir dibiarkan berbunyi panjang.
    const lamaPad = b === JUMLAH_BIRAMA - 1 ? BIRAMA * 1.5 : BIRAMA + 0.3;
    akor.nada.forEach((m, i) => tambah(nada, t0, lamaPad, pakaiDrum ? 0.07 : 0.13, -0.6 + i * 0.4, pad(frekuensi(m), lamaPad)));

    if (pakaiDrum) {
      for (let k = 0; k < 4; k++) {
        const t = t0 + k * KETUK;
        if (!napas) {
          tambah(drum, t, 0.6, 0.8, 0, kick);
          ketukKick.push(t);
        }
        // Hi-hat di sela ketukan, sedikit lebih keras di ketukan sela.
        tambah(drum, t + KETUK / 2, 0.08, 0.16, 0.3, derauTinggi(0.03, 7000));
        if (tengah) {
          tambah(drum, t + KETUK / 4, 0.05, 0.06, -0.3, derauTinggi(0.018, 8000));
          tambah(drum, t + (KETUK * 3) / 4, 0.05, 0.05, -0.3, derauTinggi(0.018, 8000));
        }
        if ((k === 1 || k === 3) && !napas) tambah(drum, t, 0.3, 0.42, 0, clap());
        // Bas di sela ketukan, nada dasar akor.
        tambah(nada, t + KETUK / 2, KETUK / 2, 0.3, 0, bas(frekuensi(akor.dasar + 12)));
      }
      // Isian clap seperenambelas di ketukan terakhir sebelum bagian baru.
      if (AWAL_ADEGAN.includes(b + 1)) {
        for (let s = 0; s < 4; s++) {
          tambah(drum, t0 + 3 * KETUK + (s * KETUK) / 4, 0.12, 0.12 + s * 0.06, 0, clap());
        }
      }
    }

    // Lead pluck sejak drum masuk, lebih jarang di adegan pertama dan di
    // penutup.
    if (b >= DRUM_MULAI) {
      const pola = POLA_LEAD[Math.floor(b / 16) % POLA_LEAD.length][b % 2];
      const jarang = b < AWAL_ADEGAN[2] || b >= DRUM_SELESAI;
      pola.forEach((u, k) => {
        if (u === null || (jarang && k % 2 === 1)) return;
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

  // Riser sepanjang pembuka: derau yang makin terang dan makin keras.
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

  // Hantaman saat drum masuk, sesudah tiap birama napas, dan saat drum
  // berhenti.
  for (const t of [DRUM_MULAI, ...NAPAS.map((b) => b + 1), DRUM_SELESAI].map((b) => b * BIRAMA)) {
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
  pudar(hasil, 0.05, 1.6);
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
