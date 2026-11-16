import { Kotak, tengah } from "./kotak";
import { Perangkat } from "./tema";

// Naskah ditulis sebagai langkah berurutan. Detik tiap kejadian dihitung di
// sini, jadi memperlambat video cukup mengubah angka di bagian atas berkas ini,
// atau memberi `lambat` ke `susun` untuk satu video saja.

const KAMERA_DASAR = 1.8;
const KURSOR_DASAR = 1.3;
const LANGKAH_DASAR = 3.8;
const HURUF_DASAR = 9;
const JEDA_DASAR = 1.2;

type Titik = { x: number; y: number };
type Fokus = Titik & { z: number };

export type Langkah = {
  caption?: string;
  lama?: number;
  layar?: string;
  layarSetelah?: number; // detik sejak langkah mulai, untuk layar yang berganti tanpa klik
  kamera?: Fokus;
  kursor?: Titik | Kotak;
  klik?: boolean;
  ketik?: { kotak: Kotak; teks: string; sandi?: boolean; banyakBaris?: boolean };
  sorot?: Kotak;
  label?: string;
  redup?: boolean;
  tuts?: string;
  tahap?: number; // layar HP: tahap yang menyala di deret tahap, berlaku sampai diganti
};

export type Rancangan = {
  nomor: number;
  judul: string;
  kursorAwal: Titik;
  langkah: Langkah[];
  perangkat?: Perangkat;
  tahap?: string[];
};

export type Naskah = {
  nomor: number;
  judul: string;
  perangkat: Perangkat;
  durasi: number;
  layar: { t: number; src: string }[];
  kamera: { t: number; lama: number; x: number; y: number; z: number }[];
  kursor: { t: number; lama: number; x: number; y: number; klik?: boolean }[];
  sorot: { dari: number; sampai: number; kotak: Kotak; label?: string; redup: boolean }[];
  // tahan: ketikan tetap tampil sampai layar berganti ke tangkapan yang sudah terisi.
  ketik: { dari: number; sampai: number; tahan: number; kotak: Kotak; teks: string; sandi?: boolean; banyakBaris?: boolean }[];
  tuts: { t: number; teks: string }[];
  caption: { dari: number; sampai: number; teks: string }[];
  daftarTahap: string[];
  tahap: { t: number; indeks: number }[];
};

export const PENUH: Fokus = { x: 683, y: 384, z: 1 };
const PENUH_HP: Fokus = { x: 180, y: 126, z: 1 };

const titik = (k: Titik | Kotak): Titik => ("w" in k ? tengah(k) : k);

// Di layar HP lensa mengikuti bagian yang disorot, jadi naskahnya tidak perlu
// menulis kamera di tiap langkah. Lensa selebar layar HP di z 1.
const fokusHp = (k: Kotak): Fokus => ({
  ...tengah(k),
  z: Math.min(1.3, Math.max(0.8, Math.min(330 / k.w, 226 / k.h))),
});

// `lambat` di atas 1 memperpanjang semua jeda dan memperlambat ketikan, untuk
// video yang memang tidak boleh terburu-buru. `lama` yang ditulis naskah juga
// ikut diperpanjang.
export function susun(r: Rancangan, lambat = 1): Naskah {
  const hp = r.perangkat === "hp";
  const KAMERA_LAMA = KAMERA_DASAR * lambat;
  const KURSOR_LAMA = KURSOR_DASAR * lambat;
  const LANGKAH_MIN = LANGKAH_DASAR * lambat;
  const HURUF_PER_DETIK = HURUF_DASAR / lambat;
  const JEDA_AKHIR = JEDA_DASAR * lambat;
  const n: Naskah = {
    nomor: r.nomor,
    judul: r.judul,
    perangkat: r.perangkat ?? "laptop",
    durasi: 0,
    layar: [],
    kamera: [{ t: 0, lama: 0, ...(hp ? PENUH_HP : PENUH) }],
    kursor: [{ t: 0, lama: 0, ...r.kursorAwal }],
    sorot: [],
    ketik: [],
    tuts: [],
    caption: [],
    daftarTahap: r.tahap ?? [],
    tahap: [],
  };

  let T = 0.6; // jendela masuk dulu sebelum langkah pertama
  for (const l of r.langkah) {
    const lamaTulis = l.lama === undefined ? undefined : l.lama * lambat;
    const tiba = l.kursor ? T + Math.min(KURSOR_LAMA, (lamaTulis ?? LANGKAH_MIN) * 0.45) : T;
    if (l.kursor) n.kursor.push({ t: T, lama: tiba - T, ...titik(l.kursor), klik: l.klik });

    const kamera = l.kamera ?? (hp && l.sorot ? fokusHp(l.sorot) : undefined);
    if (kamera) n.kamera.push({ t: T, lama: KAMERA_LAMA, ...kamera });
    if (l.tahap !== undefined) n.tahap.push({ t: T, indeks: l.tahap });

    let akhirKetik = tiba;
    if (l.ketik) {
      const dari = tiba + 0.4;
      akhirKetik = dari + Math.min(5.5 * lambat, Math.max(0.6, l.ketik.teks.length / HURUF_PER_DETIK));
      n.ketik.push({ dari, sampai: akhirKetik, tahan: Infinity, ...l.ketik });
    }

    let ganti = -1;
    if (l.layar) {
      ganti = n.layar.length === 0 ? 0 : l.ketik ? akhirKetik + 0.1 : l.klik ? tiba + 0.15 : T + (l.layarSetelah ?? 0);
      n.layar.push({ t: ganti, src: l.layar });
      for (const k of n.ketik) if (k.tahan === Infinity && k.dari < ganti) k.tahan = ganti + 0.5;
    }

    const kata = l.caption ? l.caption.split(" ").length : 0;
    const lama = Math.max(lamaTulis ?? LANGKAH_MIN, akhirKetik - T + 1.2 * lambat, (1.4 + kata * 0.3) * lambat);

    // Sorotan pada tombol yang membuka halaman lain berhenti begitu halamannya berganti.
    if (l.sorot) {
      const sampai = l.klik && l.layar ? ganti + 0.3 : T + lama - 0.1;
      n.sorot.push({ dari: T + 0.3, sampai, kotak: l.sorot, label: l.label, redup: l.redup ?? true });
    }
    if (l.tuts) n.tuts.push({ t: T + 0.6, teks: l.tuts });

    // Caption yang sama di langkah berurutan jadi satu, supaya tidak berkedip.
    const lalu = n.caption[n.caption.length - 1];
    if (l.caption && lalu && lalu.teks === l.caption && Math.abs(lalu.sampai - T) < 0.01) {
      lalu.sampai = T + lama;
    } else if (l.caption) {
      n.caption.push({ dari: T, sampai: T + lama, teks: l.caption });
    }

    T += lama;
  }

  n.durasi = Math.ceil((T + JEDA_AKHIR) * 10) / 10;
  for (const k of n.ketik) if (k.tahan === Infinity) k.tahan = n.durasi;
  return n;
}
