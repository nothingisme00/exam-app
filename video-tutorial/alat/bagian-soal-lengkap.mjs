// Video tutorial pembuatan soal (GuruSoalLengkap), layar laptop 1366x768.
// Satu cerita yang runtut di atas data kosong (alat/ulang.sh kosong):
// operator dan akun guru, lalu guru membuat paket, menulis soal dari
// aplikasi, mengunggah template Excel, sampai mengirim ke operator. Nama
// tangkapan berawalan L supaya tidak tertukar dengan video ringkas.
import path from "node:path";
import { fileURLToPath } from "node:url";

const TANGKAP = path.join(path.dirname(fileURLToPath(import.meta.url)), "../tangkap");
const berkas = (nama) => path.join(TANGKAP, nama);

export default async function (browser, { ALAMAT, masuk, pembantu, php }) {
  const konteks = await browser.newContext({ viewport: { width: 1366, height: 768 }, deviceScaleFactor: 2, locale: "id-ID" });
  const page = await konteks.newPage();
  const { foto, ukur, gulir, gulirKe, tunggu } = pembantu(page, "K");
  const sembunyikanKabar = async (teks) => page.getByText(teks).first().waitFor({ state: "hidden", timeout: 10000 }).catch(() => {});

  // Operator: lembar akun guru dan kata sandi baru.
  await masuk(page, "operator", "rahasia123");
  await page.goto(ALAMAT + "/operator/staf/akun-guru");
  await page.waitForLoadState("networkidle");
  await ukur("lAkunBudi", page.locator("tr").filter({ hasText: "Budi Santoso" }));
  await ukur("lAkunTabel", page.locator("table").first());
  await foto("La1-lembar-akun");
  const idBudi = php("video-tutorial/alat/soal-lengkap.php", "budi").toString().trim();
  await page.goto(ALAMAT + "/operator/staf/" + idBudi);
  await page.waitForLoadState("networkidle");
  const sandiBaru = page.getByRole("button", { name: "Buat kata sandi baru" });
  await ukur("lSandiBaru", sandiBaru);
  await foto("La2-rinci-guru");
  await sandiBaru.click();
  await page.locator("dialog[open]").getByRole("button", { name: "Buat kata sandi" }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(800);
  const kartuSandi = page.locator("dialog[open]");
  await ukur("lKartuSandi", kartuSandi.locator("> *").first());
  await foto("La2-sandi-baru");
  php("video-tutorial/alat/soal-lengkap.php", "sandi-budi");
  await page.goto(ALAMAT + "/masuk");
  await konteks.clearCookies();

  // Guru: Akun saya.
  await masuk(page, "budi", "pantaibaru58");
  await page.goto(ALAMAT + "/guru/akun");
  await page.waitForLoadState("networkidle");
  await ukur("lAkunData", page.locator("dl").first());
  await ukur("lAkunSekarang", page.getByLabel("Kata sandi sekarang"));
  await ukur("lAkunBaru", page.getByLabel("Kata sandi baru"));
  await ukur("lAkunSimpan", page.locator("form").getByRole("button").last());
  await ukur("lMenuAkun", page.getByRole("link", { name: "Akun saya" }));
  await foto("La4-akun");
  await page.getByLabel("Kata sandi sekarang").fill("pantaibaru58");
  await page.getByLabel("Kata sandi baru").fill("mejabiru2026");
  await foto("La4-akun-isi");

  // Paket baru, sama dengan bagian soal (tangkapan 04-* dipakai ulang).
  await page.goto(ALAMAT + "/guru/paket/baru");
  await page.waitForLoadState("networkidle");
  await page.getByRole("button", { name: "Kelas XII" }).click();
  await page.getByLabel("Mata pelajaran").selectOption({ label: "Matematika" });
  await page.getByRole("button", { name: "Buat paket" }).click();
  await page.waitForURL(/\/guru\/paket\/\d+$/);
  await page.waitForLoadState("networkidle");
  const idPaket = page.url().match(/paket\/(\d+)/)[1];
  await sembunyikanKabar("Paket dibuat");

  const jenis = page.getByRole("group", { name: "Jenis soal" });
  const kotakSoal = page.locator("form textarea").first();
  const pilihan = (h) => page.getByLabel("Pilihan " + h, { exact: true });
  const kunci = (h) => page.getByLabel("Tandai " + h + " sebagai jawaban benar");
  const simpan = page.getByRole("button", { name: "Soal selanjutnya" });
  const papanNomor = page.locator("div.kartu").filter({ has: page.getByRole("list", { name: "Nomor soal" }) }).first();
  const simpanSoal = async () => {
    await simpan.click();
    await page.waitForLoadState("networkidle");
    await tunggu(700);
    await gulir(0);
  };

  // Mengenal halaman paket.
  await gulir(0);
  await ukur("lFormulir", page.locator("form").first());
  await ukur("lKanan", page.locator('section[aria-label="Pratinjau di HP siswa"]').locator(".."));
  await ukur("lNomor", papanNomor);
  await ukur("lPratinjau", page.locator('section[aria-label="Pratinjau di HP siswa"]'));
  await ukur("lJenis", jenis);
  await ukur("lBilah", page.getByRole("button", { name: "Kirim", exact: true }).locator("xpath=ancestor::div[contains(@class,'sticky')][1]"));
  await ukur("lAlasan", page.getByText("Belum ada soal", { exact: true }));
  await ukur("lTombolUnggah", page.getByRole("link", { name: "Unggah Excel" }));
  await ukur("lTombolBank", page.getByRole("link", { name: "Ambil dari bank" }));
  await foto("L06-kosong");

  // Soal 1: pilihan ganda.
  await ukur("lSoal", kotakSoal);
  for (const [i, h] of ["A", "B", "C", "D", "E"].entries()) await ukur("lPilihan" + i, pilihan(h));
  await ukur("lKunciB", kunci("B"));
  await kotakSoal.fill("Hasil dari 12 × 5 adalah ...");
  await gulir(0);
  await foto("L06-soal");
  for (const [h, isi] of [["A", "50"], ["B", "60"], ["C", "70"], ["D", "65"], ["E", "56"]]) await pilihan(h).fill(isi);
  await gulir(0);
  await foto("L06-pilihan");
  await kunci("B").check();
  await gulir(0);
  await ukur("lPratinjauIsi", page.locator('section[aria-label="Pratinjau di HP siswa"]'));
  await foto("L06-kunci");
  await gulirKe(simpan, 420);
  await ukur("lSimpan", simpan);
  await foto("L06-bawah");
  await simpanSoal();
  await ukur("lNomor1", papanNomor.getByRole("listitem").nth(0));
  await foto("L07-tersimpan");
  await sembunyikanKabar("Soal tersimpan");

  // Soal 2: pilihan ganda dengan gambar.
  await kotakSoal.fill("Perhatikan gambar segitiga siku-siku berikut. Luasnya adalah ...");
  const tambahGambar = page.locator("label").filter({ hasText: "Tambah gambar" });
  await gulirKe(tambahGambar, 380);
  await ukur("lTambahGambar", tambahGambar);
  await foto("L08-gambar-tombol");
  await tambahGambar.locator('input[type="file"]').setInputFiles(berkas("segitiga.png"));
  await page.getByText("Menyiapkan gambar").waitFor({ state: "hidden", timeout: 10000 }).catch(() => {});
  await tunggu(800);
  await ukur("lGambarSoal", page.locator("form img").first());
  await ukur("lPratinjauGambar", page.locator('section[aria-label="Pratinjau di HP siswa"] img').first());
  await foto("L08-gambar");
  for (const [h, isi] of [["A", "14 cm²"], ["B", "24 cm²"], ["C", "28 cm²"], ["D", "48 cm²"]]) await pilihan(h).fill(isi);
  await pilihan("E").fill("");
  await kunci("B").check();
  await simpanSoal();
  await sembunyikanKabar("Soal tersimpan");

  // Soal 3: rumus lewat papan Rumus.
  await page.getByRole("button", { name: "Rumus", exact: true }).click();
  await gulir(0);
  const papanRumus = page.getByRole("group", { name: "Simbol rumus" });
  await ukur("lRumus", page.getByRole("button", { name: "Tutup rumus" }));
  await ukur("lPapanRumus", papanRumus);
  await ukur("lPangkat", papanRumus.getByRole("button").first());
  await foto("L09-rumus");
  await kotakSoal.click();
  await page.keyboard.type("Nilai dari 2");
  await papanRumus.getByRole("button").first().click();
  await page.keyboard.type("3");
  await papanRumus.getByRole("button").first().click();
  await page.keyboard.type(" + 1 adalah ...");
  await gulir(0);
  await foto("L09-rumus-isi");
  for (const [h, isi] of [["A", "7"], ["B", "8"], ["C", "9"], ["D", "10"]]) await pilihan(h).fill(isi);
  await kunci("C").check();
  await page.getByRole("button", { name: "Tutup rumus" }).click();
  await simpanSoal();
  await sembunyikanKabar("Soal tersimpan");

  // Soal 4: pilihan ganda kompleks.
  await jenis.getByRole("button", { name: "PG kompleks" }).click();
  await gulir(0);
  await ukur("lPgk", jenis.getByRole("button", { name: "PG kompleks" }));
  await foto("L10-pgk");
  await kotakSoal.fill("Manakah yang merupakan bilangan genap?");
  for (const [h, isi] of [["A", "4"], ["B", "7"], ["C", "10"], ["D", "13"], ["E", "16"]]) await pilihan(h).fill(isi);
  for (const h of ["A", "C", "E"]) await kunci(h).check();
  await gulirKe(kotakSoal, 140);
  await ukur("lKunciPgk", gabungan(await kunciKotak(page, ["A", "E"])));
  await foto("L10-pgk-kunci");
  await gulir(0);
  await foto("L10-pgk-atas");
  await simpanSoal();
  await sembunyikanKabar("Soal tersimpan");

  // Soal 5: esai.
  await jenis.getByRole("button", { name: "Esai" }).click();
  await gulir(0);
  await ukur("lEsai", jenis.getByRole("button", { name: "Esai" }));
  await kotakSoal.fill("Jelaskan langkah menghitung luas persegi panjang yang panjangnya 8 cm dan lebarnya 5 cm.");
  await gulir(0);
  await foto("L10-esai");
  await simpanSoal();
  await ukur("lNomor5", papanNomor.getByRole("listitem").nth(4));
  await foto("L10-esai-tersimpan");
  await sembunyikanKabar("Soal tersimpan");

  // Mengubah soal 2.
  await ukur("lNomor2", papanNomor.getByRole("listitem").nth(1));
  await papanNomor.getByRole("listitem").nth(1).click();
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await ukur("lLabelUbah", page.getByText(/^Ubah soal nomor/).first());
  await foto("L11-ubah");
  const batal = page.getByRole("button", { name: "Batal", exact: true });
  await gulirKe(batal, 420);
  await ukur("lBatal", batal);
  await ukur("lSimpanUbah", page.getByRole("button", { name: "Simpan perubahan" }));
  await foto("L11-ubah-bawah");
  await batal.click();
  await tunggu(600);
  const daftar = page.locator("div.kartu, section").filter({ has: page.getByText(/^Daftar soal/) }).last();
  await gulirKe(daftar, 110);
  await ukur("lDaftar", daftar);
  await ukur("lDaftar2", daftar.locator("li").nth(1));
  await foto("L11-daftar");

  // Unggah Excel: tiga berkas sekaligus.
  await gulir(0);
  await page.getByRole("link", { name: "Unggah Excel" }).click();
  await page.waitForLoadState("networkidle");
  const ubin = page.locator("a.pilihan-tindakan");
  await ukur("lTemplate", ubin.first().locator(".."));
  await ukur("lTemplatePg", ubin.nth(0));
  await ukur("lTemplatePgk", ubin.nth(1));
  await ukur("lTemplateEsai", ubin.nth(2));
  const kotakBerkas = page.locator("label").filter({ hasText: "Pilih berkas Excel" });
  await ukur("lKotakBerkas", kotakBerkas);
  await foto("L12-unggah");
  const masukan = page.locator('input[type="file"]');
  await masukan.setInputFiles([berkas("Soal_UAS_Matematika.xlsx"), berkas("Soal_UAS_PG_Kompleks.xlsx"), berkas("Soal_UAS_Esai.xlsx")]);
  await tunggu(600);
  const baca = page.getByRole("button", { name: "Baca berkas" });
  await ukur("lDaftarBerkas", page.getByText("Soal_UAS_Esai.xlsx").locator("xpath=ancestor::ul[1]"));
  await ukur("lBaca", baca);
  await foto("L14-tiga-berkas");
  await baca.click();
  const simpanImpor = page.getByRole("button", { name: /^Simpan \d+ soal/ });
  await simpanImpor.waitFor({ timeout: 60000 });
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await ukur("lTerbaca", page.getByText("Semua soal terbaca."));
  await ukur("lSoalImpor1", page.locator("main li[id^='soal-']").first());
  await ukur("lSimpanImpor", simpanImpor);
  await foto("L14-periksa");
  const judulPgk = page.locator("h2").filter({ hasText: "PG kompleks" }).first();
  await gulirKe(judulPgk, 120);
  await ukur("lJudulPgk", judulPgk);
  await ukur("lSoalPgk", page.locator("main li[id^='soal-']").filter({ hasText: "bilangan prima" }));
  await foto("L14-periksa-pgk");
  await simpanImpor.click();
  await page.waitForURL(new RegExp("paket/" + idPaket + "$"));
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await ukur("lNomorSetelahImpor", papanNomor);
  await foto("L14-tersimpan");
  await sembunyikanKabar("soal sudah masuk paket");

  // Unggah berkas yang salah, lalu perbaiki di layar periksa. Dimuat ulang
  // penuh, supaya tiga berkas tadi tidak ikut tersimpan di isian unggah.
  await page.goto(ALAMAT + "/guru/paket/" + idPaket + "/unggah");
  await page.waitForLoadState("networkidle");
  await page.locator('input[type="file"]').setInputFiles(berkas("Soal_Ulangan_Perlu_Diperbaiki.xlsx"));
  await tunggu(400);
  await page.getByRole("button", { name: "Baca berkas" }).click();
  await simpanImpor.waitFor({ timeout: 60000 });
  await page.waitForLoadState("networkidle");
  await gulir(0);
  const kotakSalah = page.locator("main div.border-amber-200").first();
  await ukur("lKotakSalah", kotakSalah);
  // Soal yang bermasalah langsung terbuka untuk diperbaiki.
  const soalSalah = page.locator("main li[id^='soal-']").nth(1);
  await ukur("lSimpanImpor", simpanImpor);
  await ukur("lSoalSalah", soalSalah);
  await foto("L14-salah");
  await gulirKe(soalSalah, 150);
  const kunciB = soalSalah.locator("label").filter({ hasText: /^\s*B\s*$/ });
  await ukur("lSoalSalah", soalSalah);
  await ukur("lKunciImporB", kunciB);
  await ukur("lPilihanImporE", soalSalah.getByLabel("Pilihan E"));
  await ukur("lPesanSalah", soalSalah.locator("li.text-red-700").first());
  await ukur("lBuang", soalSalah.getByRole("button", { name: "Buang" }));
  await foto("L14-perbaiki");
  await kunciB.click();
  await soalSalah.getByRole("button", { name: "Selesai" }).click();
  await tunggu(400);
  await gulir(0);
  await foto("L14-diperbaiki");
  await simpanImpor.click();
  await page.waitForURL(new RegExp("paket/" + idPaket + "$"));
  await page.waitForLoadState("networkidle");
  await sembunyikanKabar("soal sudah masuk paket");

  // Kirim: belum bisa sebelum target terpenuhi, lalu lengkap dan dikirim.
  await gulir(0);
  const kirim = page.getByRole("button", { name: "Kirim", exact: true });
  await ukur("lKirim", kirim);
  await ukur("lAlasanKirim", page.getByText(/^Baru \d+ dari \d+ soal$/));
  await ukur("lNomorBelum", papanNomor);
  await foto("L16-belum");
  php("video-tutorial/alat/isi-paket.php", idPaket);
  await page.reload();
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await ukur("lKirim", kirim);
  await ukur("lNomorPenuh", papanNomor);
  await foto("L16-penuh");
  await kirim.click();
  const tanya = page.locator("dialog[open]");
  await tanya.waitFor();
  await tunggu(600);
  await ukur("lKirimKartu", tanya.locator("> *").first());
  await ukur("lKirimYa", tanya.getByRole("button", { name: "Kirim", exact: true }));
  await foto("L16-kirim-tanya");
  await tanya.getByRole("button", { name: "Kirim", exact: true }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(800);
  await gulir(0);
  await ukur("lBarisUas", page.locator("main li, main article, main a").filter({ hasText: "UAS - Matematika" }).first());
  await foto("L16-terkirim");

  // Dikembalikan operator dengan catatan.
  php("video-tutorial/alat/soal-lengkap.php", "kembalikan", idPaket);
  await page.goto(ALAMAT + "/guru/paket/" + idPaket);
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await ukur("lCatatan", page.locator("div").filter({ hasText: "Soal nomor 3 kuncinya kurang tepat" }).last());
  await foto("L16-dikembalikan");

  await konteks.close();
}

// Kotak tombol kunci beberapa huruf, untuk sorotan yang meliputi semuanya.
async function kunciKotak(page, huruf) {
  const kotak = [];
  for (const h of huruf) kotak.push(await page.getByLabel("Pilihan " + h, { exact: true }).locator("xpath=ancestor::div[contains(@class,'flex')][1]").boundingBox());
  return kotak;
}

function gabungan(daftar) {
  const x = Math.min(...daftar.map((k) => k.x));
  const y = Math.min(...daftar.map((k) => k.y));
  return {
    first: () => ({
      boundingBox: async () => ({
        x,
        y,
        width: Math.max(...daftar.map((k) => k.x + k.width)) - x,
        height: Math.max(...daftar.map((k) => k.y + k.height)) - y,
      }),
    }),
  };
}
