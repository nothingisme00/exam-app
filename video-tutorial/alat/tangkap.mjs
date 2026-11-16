// Mengambil ulang semua tangkapan layar video tutorial dari aplikasi yang
// sedang jalan, sekaligus mengukur letak tombol yang dipakai naskah.
//
//   node video-tutorial/alat/tangkap.mjs [bagian ...]
//
// Bagian: soal, bank, nilai, pengawas, siswa, soal-lengkap. Tanpa argumen semuanya. Aplikasi harus
// jalan di ALAMAT dengan data dari alat/data-video.php: bagian soal memakai
// data kosong (data-video.php kosong), bagian lain data penuh. Letak tombol ditulis
// ke alat/kotak.json, lalu alat/tulis-kotak.mjs menyusun src/kotak.ts.
import { createRequire } from "node:module";
import fs from "node:fs";
import { execFileSync } from "node:child_process";
import path from "node:path";
import { fileURLToPath } from "node:url";

const { chromium } = createRequire(import.meta.url)("playwright");
const DIR = path.dirname(fileURLToPath(import.meta.url));
const LAYAR = path.join(DIR, "../public/layar");
const BERKAS_KOTAK = path.join(DIR, "kotak.json");
const ALAMAT = process.env.ALAMAT ?? "http://127.0.0.1:8000";
const LAPORAN = process.env.LAPORAN; // folder salinan kecil untuk diperiksa

const kotak = fs.existsSync(BERKAS_KOTAK) ? JSON.parse(fs.readFileSync(BERKAS_KOTAK, "utf8")) : { K: {}, P: {} };

function pembantu(page, kelompok) {
  const tunggu = (ms = 450) => page.waitForTimeout(ms);
  return {
    page,
    tunggu,
    async foto(nama) {
      await tunggu();
      await page.screenshot({ path: path.join(LAYAR, nama + ".png") });
      if (LAPORAN) await page.screenshot({ path: path.join(LAPORAN, nama + ".png"), scale: "css" });
      console.log("foto", nama);
    },
    async ukur(nama, loc, tambah = 0) {
      const b = await loc.first().boundingBox();
      if (!b) throw new Error("tidak terlihat: " + nama);
      kotak[kelompok][nama] = {
        x: Math.round(b.x - tambah),
        y: Math.round(b.y - tambah),
        w: Math.round(b.width + 2 * tambah),
        h: Math.round(b.height + 2 * tambah),
      };
    },
    async gulir(y) {
      await page.evaluate((y) => window.scrollTo({ top: y, behavior: "instant" }), y);
      await tunggu(250);
    },
    async gulirKe(loc, atas = 100) {
      await loc.first().evaluate((el, atas) => {
        const r = el.getBoundingClientRect();
        window.scrollBy({ top: r.top - atas, behavior: "instant" });
      }, atas);
      await tunggu(250);
    },
  };
}

async function masuk(page, username, sandi) {
  await page.goto(ALAMAT + "/masuk");
  await page.getByLabel("Username").fill(username);
  await page.locator('input[type="password"]').fill(sandi);
  await page.getByRole("button", { name: "Masuk", exact: true }).click();
  await page.waitForLoadState("networkidle");
}

// Menjalankan skrip PHP aplikasi. PHP berisi perintah php (di laptop Windows
// C:\php84\php.exe). PHP_DOCKER berisi nama image kalau PHP dijalankan lewat
// Docker, seperti di sesi cloud yang hanya punya PHP 8.3.
const AKAR = path.join(DIR, "../..");
function php(...arg) {
  const image = process.env.PHP_DOCKER;
  return image
    ? execFileSync("docker", ["run", "--rm", "--network", "host", "-v", AKAR + ":/app", "-w", "/app", image, "php", ...arg])
    : execFileSync(process.env.PHP ?? "php", arg, { cwd: AKAR });
}

const alat = { ALAMAT, masuk, pembantu, LAYAR, php };
const BAGIAN = {
  soal: (await import("./bagian-soal.mjs")).default,
  bank: (await import("./bagian-bank.mjs")).default,
  nilai: (await import("./bagian-nilai.mjs")).default,
  pengawas: (await import("./bagian-pengawas.mjs")).default,
  siswa: (await import("./bagian-siswa.mjs")).default,
  "soal-lengkap": (await import("./bagian-soal-lengkap.mjs")).default,
};

const pilih = process.argv.slice(2);
const browser = await chromium.launch();
try {
  for (const [nama, jalan] of Object.entries(BAGIAN)) {
    if (pilih.length && !pilih.includes(nama)) continue;
    console.log("== " + nama);
    await jalan(browser, alat);
    fs.writeFileSync(BERKAS_KOTAK, JSON.stringify(kotak, null, 2) + "\n");
  }
} finally {
  await browser.close();
}
