// Bab Ambil dari bank, laptop 1366x768. Dipakai data penuh dari
// alat/data-video.php: Budi sudah punya paket UTS yang sudah diujikan, jadi
// soalnya ada di bank. Paket UAS baru dibuat di sini lalu diisi 7 soal.
export default async function (browser, { ALAMAT, masuk, pembantu, php }) {
  const konteks = await browser.newContext({ viewport: { width: 1366, height: 768 }, deviceScaleFactor: 2, locale: "id-ID" });
  const page = await konteks.newPage();
  const { foto, ukur, gulir, tunggu } = pembantu(page, "K");
  await masuk(page, "budi", "pantaibaru58");

  await page.goto(ALAMAT + "/guru/paket/baru");
  await page.waitForLoadState("networkidle");
  await page.getByRole("button", { name: "Kelas XII" }).click();
  await page.getByLabel("Mata pelajaran").selectOption({ label: "Matematika" });
  await page.getByRole("button", { name: "UAS", exact: true }).click();
  await page.getByRole("button", { name: "Buat paket" }).click();
  await page.waitForURL(/\/guru\/paket\/\d+$/);
  const idPaket = page.url().match(/paket\/(\d+)/)[1];
  php("video-tutorial/alat/isi-paket.php", idPaket, "7");
  await page.reload();
  await page.waitForLoadState("networkidle");
  await gulir(0);
  await ukur("tombolBank", page.getByRole("link", { name: "Ambil dari bank" }));
  await foto("23-awal");
  await page.getByRole("link", { name: "Ambil dari bank" }).click();
  await page.waitForLoadState("networkidle");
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


  await konteks.close();
}
