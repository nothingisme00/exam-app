import path from "node:path";
import { fileURLToPath } from "node:url";


const BERKAS_EXCEL = path.join(path.dirname(fileURLToPath(import.meta.url)), "../tangkap/Soal_UAS_Matematika.xlsx");

// Bab Masuk sampai Kirim ke operator, layar laptop 1366x768.
export default async function (browser, { ALAMAT, masuk, pembantu, php }) {
  const konteks = await browser.newContext({ viewport: { width: 1366, height: 768 }, deviceScaleFactor: 2, locale: "id-ID" });
  const page = await konteks.newPage();
  const { foto, ukur, gulir, gulirKe, tunggu } = pembantu(page, "K");

  // Masuk
  await page.goto(ALAMAT + "/masuk");
  await ukur("masukUsername", page.getByLabel("Username"));
  await ukur("masukSandi", page.locator('input[type="password"]'));
  await ukur("masukTombol", page.getByRole("button", { name: "Masuk", exact: true }));
  await foto("01-masuk");
  await page.getByLabel("Username").fill("budi");
  await page.locator('input[type="password"]').fill("pantaibaru58");
  await foto("01-masuk-isi");
  await page.getByRole("button", { name: "Masuk", exact: true }).click();
  await page.waitForURL(/\/guru/);

  // Beranda
  await page.waitForLoadState("networkidle");
  await ukur("berandaKartu", page.locator("main li, main article").filter({ hasText: "menunggu koreksi" }));
  await ukur("berandaKalender", page.locator("aside, section").filter({ hasText: "November" }).last());
  await ukur("menuPaket", page.getByRole("link", { name: "Paket ujian" }));
  await ukur("menuHasil", page.getByRole("link", { name: "Hasil" }));
  await ukur("menuNilai", page.getByRole("link", { name: "Nilai" }));
  await foto("02-beranda");

  // Buat paket
  await page.getByRole("link", { name: "Paket ujian" }).click();
  await page.waitForLoadState("networkidle");
  await ukur("paketBaru", page.getByRole("link", { name: "Paket baru" }));
  await foto("03-paket");
  await page.getByRole("link", { name: "Paket baru" }).click();
  await page.waitForLoadState("networkidle");
  await ukur("baruJenjang", page.getByRole("button", { name: "Kelas XII" }));
  await foto("04-baru");
  await page.getByRole("button", { name: "Kelas XII" }).click();
  await ukur("baruMapel", page.getByLabel("Mata pelajaran"));
  await foto("04-baru-jenjang");
  await page.getByLabel("Mata pelajaran").selectOption({ label: "Matematika" });
  await ukur("baruKelas", page.locator("label").filter({ hasText: "XII DKV 1" }).locator(".."));
  await foto("04-baru-mapel");
  await gulir(400);
  await ukur("baruUas", page.getByRole("button", { name: "UAS", exact: true }));
  await ukur("baruKetentuan", page.locator("dl").first());
  await ukur("baruNama", page.getByLabel("Nama paket"));
  await ukur("baruSimpan", page.getByRole("button", { name: "Buat paket" }));
  await ukur("baruRingkas", page.getByText("22 siswa"));
  await foto("04-baru-bawah");
  await page.getByRole("button", { name: "Buat paket" }).click();
  await page.waitForURL(/\/guru\/paket\/\d+$/);
  await page.waitForLoadState("networkidle");
  // Tulis soal. Tunggu kabar hijau Paket dibuat hilang dulu.
  await page.getByText("Paket dibuat").waitFor({ state: "hidden", timeout: 10000 }).catch(() => {});
  const jenis = page.getByRole("group", { name: "Jenis soal" });
  const kotakSoal = page.locator("form textarea").first();
  const pilihan = (h) => page.getByLabel("Pilihan " + h, { exact: true });
  const simpan = page.getByRole("button", { name: "Soal selanjutnya" });
  const papanNomor = page.locator("div.kartu").filter({ has: page.getByRole("list", { name: "Nomor soal" }) }).first();
  await ukur("tulisJenis", jenis);
  await ukur("tulisPg", jenis.getByRole("button", { name: "Pilihan ganda" }));
  await ukur("tulisEsai", jenis.getByRole("button", { name: "Esai" }));
  await ukur("tulisRumus", page.getByRole("button", { name: "Rumus", exact: true }));
  await ukur("tulisSoal", kotakSoal);
  for (const [i, h] of ["A", "B", "C", "D", "E"].entries()) await ukur("pilihan" + i, pilihan(h));
  await ukur("radioB", page.getByLabel("Tandai B sebagai jawaban benar"));
  await ukur("barisB", pilihan("B").locator("xpath=ancestor::div[contains(@class,'flex')][1]"));
  await ukur("nomorSoal", papanNomor);
  await ukur("nomor1", papanNomor.getByRole("listitem").nth(0));
  await ukur("nomor2", papanNomor.getByRole("listitem").nth(1));
  await ukur("pratinjau", page.locator('section[aria-label="Pratinjau di HP siswa"]'));
  await ukur("bilahKaki", page.getByRole("button", { name: "Kirim" }).locator("xpath=ancestor::div[contains(@class,'sticky')][1]"));
  await foto("06-tulis-kosong");
  await kotakSoal.fill("Hasil dari 12 × 5 adalah ...");
  await gulir(0);
  await foto("06-tulis-soal");
  for (const [h, isi] of [["A", "50"], ["B", "60"], ["C", "70"], ["D", "17"]]) await pilihan(h).fill(isi);
  await gulir(0);
  await foto("06-tulis-pilihan");
  await page.getByLabel("Tandai B sebagai jawaban benar").check();
  await gulir(0);
  await foto("06-tulis-kunci");
  await gulirKe(simpan, 420);
  await ukur("simpanBawah", simpan);
  await foto("06-tulis-bawah");
  await simpan.click();
  await page.waitForLoadState("networkidle");
  await tunggu(800);
  await gulir(0);
  await foto("07-tersimpan");

  // Rumus, esai, dan ubah soal
  await page.getByText("Soal tersimpan").waitFor({ state: "hidden", timeout: 10000 }).catch(() => {});
  await page.getByRole("button", { name: "Rumus", exact: true }).click();
  await gulir(0);
  await ukur("papanRumus", page.getByRole("group", { name: "Simbol rumus" }));
  await ukur("tombolPangkat", page.getByRole("group", { name: "Simbol rumus" }).getByRole("button").first());
  await ukur("tutupRumus", page.getByRole("button", { name: "Tutup rumus" }));
  await foto("08-rumus");
  await page.getByRole("button", { name: "Tutup rumus" }).click();
  await jenis.getByRole("button", { name: "Esai" }).click();
  await gulir(0);
  await ukur("tulisSoalEsai", kotakSoal);
  await foto("08-esai-kosong");
  await kotakSoal.fill("Jelaskan langkah menghitung luas persegi panjang yang panjangnya 8 cm dan lebarnya 5 cm.");
  await gulir(0);
  await ukur("esaiSimpan", simpan);
  await foto("08-esai-isi");
  await simpan.click();
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await foto("08-esai-tersimpan");
  await page.getByText("Soal tersimpan").waitFor({ state: "hidden", timeout: 10000 }).catch(() => {});
  await papanNomor.getByRole("listitem").nth(0).click();
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await foto("09-ubah");
  const batal = page.getByRole("button", { name: "Batal", exact: true });
  await gulirKe(batal, 420);
  await ukur("ubahBatal", batal);
  await ukur("ubahSimpan", page.getByRole("button", { name: "Simpan perubahan" }));
  await foto("09-ubah-bawah");
  await batal.click();
  await tunggu(600);
  const daftar = page.locator("div.kartu, section").filter({ has: page.getByText(/^Daftar soal/) }).last();
  await gulirKe(daftar, 110);
  await ukur("daftarSoal", daftar);
  await foto("10-daftar");
  const alamatPaket = page.url();
  const idPaket = alamatPaket.match(/paket\/(\d+)/)[1];

  // Unggah Excel
  await gulir(0);
  await ukur("tombolUnggah", page.getByRole("link", { name: "Unggah Excel" }));
  await ukur("tombolBank", page.getByRole("link", { name: "Ambil dari bank" }));
  await page.getByRole("link", { name: "Unggah Excel" }).click();
  await page.waitForLoadState("networkidle");
  const ubin = page.locator("a.pilihan-tindakan");
  await ukur("unggahTemplate", ubin.first().locator(".."));
  await ukur("unggahPg", ubin.first());
  const kotakBerkas = page.locator("label").filter({ hasText: "Pilih berkas Excel" });
  await ukur("unggahKotak", kotakBerkas);
  await foto("20-unggah");
  await page.locator('input[type="file"]').setInputFiles(BERKAS_EXCEL);
  await tunggu(500);
  await ukur("unggahBerkas", page.getByText("Soal_UAS_Matematika.xlsx").locator("xpath=ancestor::li[1] | ancestor::div[1]").last());
  await ukur("unggahBaca", page.getByRole("button", { name: "Baca berkas" }));
  await foto("20-unggah-berkas");
  await page.getByRole("button", { name: "Baca berkas" }).click();
  await page.getByRole("button", { name: /^Simpan \d+ soal/ }).waitFor({ timeout: 60000 });
  await page.waitForLoadState("networkidle");
  await gulir(0);
  const soalImpor = page.locator("main li, main article").filter({ hasText: "Kunci" });
  await ukur("periksaSoal1", soalImpor.first());
  const simpanImpor = page.getByRole("button", { name: /^Simpan \d+ soal/ });
  await ukur("periksaSimpan", simpanImpor);
  await foto("21-periksa");
  const gambar = page.locator("main img").first();
  await gulirKe(gambar, 220);
  await ukur("periksaGambar", gambar);
  await foto("21-periksa-gambar");
  await simpanImpor.click();
  await page.waitForURL(new RegExp("paket/" + idPaket + "$"));
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await foto("22-unggah-tersimpan");

  // Ambil dari bank
  await page.getByText("tersimpan", { exact: false }).first().waitFor({ state: "hidden", timeout: 10000 }).catch(() => {});
  await page.getByRole("link", { name: "Ambil dari bank" }).click();
  await page.waitForLoadState("networkidle");
  const paketAsal = page.locator("details").first();
  await ukur("bankPaket", paketAsal.locator("summary"));
  await foto("23-bank");
  const baris = (n) => paketAsal.getByLabel("Pilih soal " + n, { exact: true }).locator("xpath=ancestor::li[1]");
  await ukur("bankDaftar", paketAsal.locator("ul, ol").first());
  await ukur("bankSoal2", baris(2).getByRole("button").first());
  await ukur("bankCentang1", paketAsal.getByLabel("Pilih soal 1", { exact: true }));
  await baris(2).getByRole("button").first().click();
  const kartu = page.locator("dialog[open]");
  await kartu.waitFor();
  await tunggu(700);
  await ukur("bankDetail", kartu.locator("> *").first());
  await ukur("bankKunci", kartu.getByText("Kunci", { exact: false }).first().locator("xpath=ancestor::li[1] | ancestor::div[1]").last());
  await ukur("bankTutup", kartu.getByRole("button", { name: "Tutup" }));
  await foto("23-bank-detail");
  await kartu.getByRole("button", { name: "Tutup" }).click();
  await tunggu(500);
  for (const n of [1, 2, 3, 4, 5]) await paketAsal.getByLabel("Pilih soal " + n, { exact: true }).check();
  await gulir(0);
  const ambil = page.getByRole("button", { name: /^Ambil \d+ soal/ });
  await ukur("bankAmbil", ambil);
  await ukur("bankBilah", page.getByText("soal dipilih").locator(".."));
  await foto("23-bank-pilih");
  await ambil.click();
  await page.waitForURL(new RegExp("paket/" + idPaket + "$"));
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await foto("24-bank-tersimpan");

  // Kirim ke operator: paket diisi sampai 20 soal dulu.
  php("video-tutorial/alat/isi-paket.php", idPaket);
  await page.reload();
  await page.waitForLoadState("networkidle");
  await gulir(0);
  const kirim = page.getByRole("button", { name: "Kirim", exact: true });
  await ukur("kirimTombol", kirim);
  await ukur("nomorSoal", papanNomor);
  await ukur("bilahBawah", page.getByText(/^Soal \(\d+\)/).locator(".."));
  await foto("11-penuh");
  await kirim.click();
  const tanya = page.locator("dialog[open]");
  await tanya.waitFor();
  await tunggu(600);
  await ukur("kirimKartu", tanya.locator("> *").first());
  await ukur("kirimYa", tanya.getByRole("button", { name: "Kirim", exact: true }));
  await foto("11-kirim-tanya");
  await tanya.getByRole("button", { name: "Kirim", exact: true }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(800);
  await gulir(0);
  await ukur("barisUas", page.locator("main li, main article, main a").filter({ hasText: "UAS - Matematika" }).first());
  await foto("11-terkirim");


  await konteks.close();
}
