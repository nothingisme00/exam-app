// Layar siswa untuk video promosi: HP 360x740 siswa Adi Nugroho di Ruang 2,
// ditambah layar masuk laptop dalam tiga warna sekolah. Memakai data penuh.

const SESI = process.env.SESI ?? "2";

export default async function (browser, { ALAMAT, masuk, pembantu, php }) {
  // Layar masuk dalam tiga palet. data-warna diganti di browser saja.
  const laptop = await browser.newContext({ viewport: { width: 1366, height: 768 }, deviceScaleFactor: 2, locale: "id-ID" });
  const lp = await laptop.newPage();
  const fl = pembantu(lp, "K");
  await lp.goto(ALAMAT + "/masuk");
  await lp.waitForLoadState("networkidle");
  for (const warna of ["biru", "ungu", "plum"]) {
    await lp.evaluate((w) => document.documentElement.setAttribute("data-warna", w), warna);
    await fl.foto("s0-masuk-" + warna);
  }
  await laptop.close();

  const { token, username } = JSON.parse(php("video-tutorial/alat/buka-ruang.php", SESI, "Adi Nugroho").toString());

  const konteks = await browser.newContext({
    viewport: { width: 360, height: 740 },
    deviceScaleFactor: 3,
    isMobile: true,
    hasTouch: true,
    locale: "id-ID",
  });
  const page = await konteks.newPage();
  const { foto, tunggu } = pembantu(page, "P");

  await masuk(page, username, "k7m2pq9x");
  await page.getByRole("button", { name: "Mulai ujian" }).click();
  await page.locator('input[inputmode="numeric"]').fill(token);
  await foto("s1-token");
  await page.getByRole("button", { name: "Masuk dan mulai mengerjakan" }).click();
  await page.waitForURL(/siswa\/ujian/);
  await page.waitForLoadState("networkidle");
  await tunggu(1200);
  const kartu = page.getByRole("button", { name: "Mulai mengerjakan" });
  if (await kartu.count()) {
    await kartu.click();
    await tunggu(800);
  }

  // Soal dengan tanda air. Pilihan B dipilih lalu tersimpan.
  const pilihan = page.locator("main button, main label").filter({ hasText: /^\s*B/ }).first();
  await pilihan.click();
  await tunggu(26000);
  await foto("s2-soal");

  // Jaringan mati: jawaban tetap disimpan di HP.
  await konteks.setOffline(true);
  await page.locator("main button, main label").filter({ hasText: /^\s*C/ }).first().click();
  await tunggu(800);
  await foto("s3-terputus");
  await konteks.setOffline(false);
  await tunggu(26000);
  await foto("s3-tersimpan");

  // Keluar halaman: layar soal langsung dikunci.
  await page.evaluate(() => {
    Object.defineProperty(document, "visibilityState", { value: "hidden", configurable: true });
    Object.defineProperty(document, "hidden", { value: true, configurable: true });
    document.dispatchEvent(new Event("visibilitychange"));
    Object.defineProperty(document, "visibilityState", { value: "visible", configurable: true });
    Object.defineProperty(document, "hidden", { value: false, configurable: true });
    document.dispatchEvent(new Event("visibilitychange"));
  });
  await page.getByText("Panggil pengawas").first().waitFor({ timeout: 15000 });
  await foto("s4-terkunci");
  await konteks.close();
}
