// Bab Koreksi esai, Rekap dan rilis nilai, dan Buku nilai. Laptop 1366x768.
import path from "node:path";


export default async function (browser, { ALAMAT, masuk, pembantu, php, LAYAR }) {
  const konteks = await browser.newContext({ viewport: { width: 1366, height: 768 }, deviceScaleFactor: 2, locale: "id-ID" });
  const page = await konteks.newPage();
  const { foto, ukur, gulir, gulirKe, tunggu } = pembantu(page, "K");
  await masuk(page, "budi", "pantaibaru58");

  // Koreksi esai
  await page.getByRole("link", { name: "Hasil" }).first().click();
  await page.waitForLoadState("networkidle");
  const koreksi = page.getByRole("link", { name: "Koreksi esai" });
  await ukur("hasilKoreksi", koreksi);
  await foto("12-hasil");
  const idPaket = (await koreksi.getAttribute("href")).match(/hasil\/(\d+)/)[1];
  await koreksi.click();
  await page.waitForLoadState("networkidle");
  await ukur("koreksiSoal", page.locator('section[aria-label="Soal"]'));
  await ukur("koreksiJawaban", page.locator('section[aria-label="Jawaban"]'));
  const skor = page.getByRole("group", { name: "Pilih skor" });
  await ukur("koreksiSkor", skor);
  await ukur("skor8", skor.getByRole("button", { name: "8", exact: true }));
  await ukur("koreksiKemajuan", page.getByRole("button", { name: "Sebelumnya" }).locator("xpath=ancestor::div[contains(@class,'sticky')][1]"));
  await foto("13-koreksi");
  await skor.getByRole("button", { name: "8", exact: true }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(700);
  await foto("13-koreksi-2");
  await page.keyboard.press("6");
  await page.waitForLoadState("networkidle");
  await tunggu(700);
  await foto("13-koreksi-3");

  // Sisanya dinilai lewat PHP, lalu Rekap.
  php("video-tutorial/alat/nilai-esai.php", idPaket);
  await page.goto(ALAMAT + "/guru/hasil");
  await page.waitForLoadState("networkidle");
  await ukur("hasilRekap", page.getByRole("link", { name: "Rekap nilai" }));
  await ukur("hasilRilis", page.getByRole("button", { name: "Rilis nilai" }));
  await foto("12-hasil-selesai");
  await page.getByRole("link", { name: "Rekap nilai" }).click();
  await page.waitForLoadState("networkidle");
  const cetak = page.getByRole("link", { name: "Cetak daftar nilai" });
  await ukur("rekapRingkas", cetak.locator("xpath=ancestor::div[contains(@class,'kartu')][1]"));
  await ukur("rekapCetak", cetak);
  await ukur("rekapAnalisis", page.getByRole("button", { name: "Analisis soal" }).or(page.getByRole("tab", { name: "Analisis soal" })));
  const lihatEka = page.locator("tr, li").filter({ hasText: "Eka Saputra" }).getByRole("link", { name: "Lihat jawaban" });
  await ukur("rekapLihatEka", lihatEka);
  await ukur("rekapTabel", page.locator("table").first());
  await foto("14-rekap");
  await page.getByRole("button", { name: "Analisis soal" }).or(page.getByRole("tab", { name: "Analisis soal" })).click();
  await tunggu(700);
  const butirPg = page.locator("main li, main article").filter({ hasText: "Hasil dari" }).first();
  await gulirKe(butirPg, 100);
  await ukur("analisisKartu", butirPg);
  await foto("15-analisis-pg");
  await page.getByRole("button", { name: "Rekap nilai" }).or(page.getByRole("tab", { name: "Rekap nilai" })).click();
  await tunggu(500);
  await lihatEka.click();
  await page.waitForLoadState("networkidle");
  await ukur("lembarSoal", page.locator("main ul > li.kartu").first());
  await foto("16-lembar");
  await page.goBack();
  await page.waitForLoadState("networkidle");
  const [tab] = await Promise.all([konteks.waitForEvent("page"), cetak.click()]);
  await tab.waitForLoadState("networkidle");
  await tab.setViewportSize({ width: 1366, height: 768 });
  await tab.waitForTimeout(500);
  await tab.screenshot({ path: path.join(LAYAR, "17-cetak.png") });
  console.log("foto 17-cetak");
  await tab.close();

  // Rilis nilai
  await page.goto(ALAMAT + "/guru/hasil");
  await page.waitForLoadState("networkidle");
  await page.getByRole("button", { name: "Rilis nilai" }).click();
  const tanya = page.locator("dialog[open]");
  await tanya.waitFor();
  await tunggu(600);
  await ukur("rilisKartu", tanya.locator("> *").first());
  await ukur("rilisYa", tanya.getByRole("button", { name: "Rilis", exact: true }));
  await foto("12-rilis-tanya");
  await tanya.getByRole("button", { name: "Batal" }).click();

  // Buku nilai
  await page.getByRole("link", { name: "Nilai", exact: true }).first().click();
  await page.waitForLoadState("networkidle");
  await ukur("menuNilai", page.getByRole("link", { name: "Nilai", exact: true }).first());
  const ambilBuku = page.getByRole("button", { name: "Ambil buku nilai" }).last();
  await ukur("nilaiAmbil", ambilBuku);
  await foto("b1-nilai");
  await ambilBuku.click();
  const kartu = page.locator("dialog[open]");
  await kartu.waitFor();
  await kartu.getByLabel("Mata pelajaran").selectOption({ label: "Matematika" });
  await kartu.getByLabel("Kelas").selectOption({ label: "XII DKV 1" });
  await tunggu(500);
  await ukur("nilaiKartu", kartu.locator("> *").first());
  await ukur("nilaiAmbilYa", kartu.getByRole("button", { name: "Ambil", exact: true }));
  await foto("b1-ambil");
  await kartu.getByRole("button", { name: "Ambil", exact: true }).click();
  await page.waitForURL(/\/guru\/nilai\/\d+/);
  await page.waitForLoadState("networkidle");
  await tunggu(800);
  await gulir(0);
  await ukur("nilaiTab", page.getByRole("group", { name: "Tampilan" }));
  await ukur("nilaiKolom", page.locator("#pilih-kolom"));
  await ukur("nilaiDaftar", page.locator("ol.daftar"));
  await ukur("nilaiKotak1", page.locator("ol.daftar input").first());
  await foto("b1-isi");
  const angka = ["85", "78", "90", "82", "88", "75", "80", "84", "92", "76", "81", "86"];
  for (const [i, isi] of angka.entries()) await page.locator("ol.daftar input").nth(i).fill(isi);
  await page.locator("ol.daftar input").nth(5).focus();
  await tunggu(2000);
  await gulir(0);
  await foto("b1-isi-terisi");
  await page.locator("#pilih-kolom").selectOption({ label: "UTS" });
  await tunggu(600);
  await gulir(0);
  await ukur("nilaiDariUjian", page.getByText("Terisi dari ujian"));
  await foto("b1-uts");
  await page.getByRole("button", { name: "Aturan" }).click();
  await tunggu(600);
  const capaian = page.locator("fieldset").filter({ hasText: "Kalimat capaian" });
  const kalimat = [
    "Sangat baik dalam menyelesaikan persamaan dan peluang.",
    "Baik dalam menyelesaikan persamaan, perlu latihan soal peluang.",
    "Perlu bimbingan dalam menyelesaikan persamaan dan peluang.",
  ];
  for (const [i, isi] of kalimat.entries()) await capaian.locator("textarea").nth(i).fill(isi);
  await gulirKe(page.locator("fieldset").first(), 110);
  await ukur("nilaiBobot", page.locator("fieldset").first());
  await ukur("nilaiCapaian", capaian);
  await ukur("nilaiSimpanAturan", page.getByRole("button", { name: "Simpan aturan" }));
  await foto("b1-aturan");
  await page.getByRole("button", { name: "Simpan aturan" }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(800);
  await gulir(0);
  await page.getByRole("button", { name: "Ringkasan" }).click();
  await tunggu(600);
  await ukur("nilaiRingkasan", page.locator("table").first());
  await foto("b1-ringkasan");
  const kirimTengah = page.getByRole("button", { name: /Kirim tengah/ });
  await ukur("nilaiKirim", kirimTengah);
  await ukur("nilaiKirimAkhir", page.getByRole("button", { name: /Kirim akhir/ }));
  await kirimTengah.click();
  const tanyaKirim = page.locator("dialog[open]");
  await tanyaKirim.waitFor();
  await tunggu(600);
  await ukur("nilaiKirimKartu", tanyaKirim.locator("> *").first());
  await ukur("nilaiKirimYa", tanyaKirim.getByRole("button", { name: "Kirim", exact: true }));
  await foto("b1-kirim-tanya");
  await tanyaKirim.getByRole("button", { name: "Kirim", exact: true }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(900);
  await ukur("nilaiTerkirim", page.getByText("Tengah semester terkirim"));
  await foto("b1-terkirim");

  await konteks.close();
}
