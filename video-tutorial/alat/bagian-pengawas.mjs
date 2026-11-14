// Bab Mengawas ujian, layar HP pengawas 360x740.

const SESI = process.env.SESI ?? "2";

export default async function (browser, { ALAMAT, pembantu, php }) {
  const konteks = await browser.newContext({
    viewport: { width: 360, height: 740 },
    deviceScaleFactor: 3,
    isMobile: true,
    hasTouch: true,
    locale: "id-ID",
  });
  const page = await konteks.newPage();
  const { foto, ukur, gulir, gulirKe, tunggu } = pembantu(page, "P");

  // Buka link
  await page.goto(ALAMAT + "/pengawas/masuk/videopengawasruangdua0000000000a");
  await page.waitForLoadState("networkidle");
  await ukur("linkNama", page.getByLabel("Nama Anda"));
  await ukur("linkMasuk", page.getByRole("button", { name: "Masuk sebagai pengawas" }));
  await foto("p1-link");
  await page.getByLabel("Nama Anda").fill("Rina Wulandari");
  await foto("p1-link-isi");
  await page.getByRole("button", { name: "Masuk sebagai pengawas" }).click();
  await page.waitForURL(/pantau|sesi/);
  await page.waitForLoadState("networkidle");
  await tunggu(800);

  // Daftar hadir
  const hadir = page.locator('section[aria-labelledby="judul-hadir"]');
  await ukur("hadirKartu", hadir.locator(".kartu").first());
  await ukur("centangSemua", page.getByRole("button", { name: "Hapus semua centang" }));
  await ukur("bukaSesi", page.getByRole("button", { name: /^Buka sesi/ }));
  await foto("p2-hadir");
  const joko = hadir.locator("label, li").filter({ hasText: "Joko Susilo" }).first();
  await gulirKe(joko, 330);
  await ukur("hadirJoko", joko);
  await ukur("hadirCentangJoko", joko.locator('input[type="checkbox"], .centang').first());
  await foto("p2-hadir-bawah");
  await joko.click();
  await tunggu(400);
  await foto("p2-hadir-centang");
  await page.getByRole("button", { name: /^Buka sesi/ }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(1200);
  await gulir(0);
  await ukur("token", page.locator('section[aria-labelledby="judul-token"]').locator(".kartu").first());
  await ukur("perbesar", page.getByRole("button", { name: "Perbesar" }));
  await foto("p3-token");

  // Siswa mulai mengerjakan
  php("video-tutorial/alat/keadaan-pengawas.php", SESI, "pantau");
  await page.reload();
  await page.waitForLoadState("networkidle");
  await tunggu(1000);
  await gulir(0);
  const keadaanSiswa = page.locator('section[aria-labelledby="judul-keadaan"]');
  await gulirKe(keadaanSiswa, 80);
  await ukur("keadaan", keadaanSiswa);
  await foto("p3-keadaan");
  const kartu = (nama) => page.locator('section[aria-labelledby="judul-siswa"] li').filter({ hasText: nama }).first();
  await gulirKe(kartu("Eka Saputra"), 80);
  await ukur("kartuEka", kartu("Eka Saputra"));
  await ukur("izinkanMasuk", kartu("Eka Saputra").getByRole("button", { name: "Izinkan masuk ulang" }));
  await ukur("kartuHendra", kartu("Hendra Wijaya"));
  await ukur("kartuJoko", kartu("Joko Susilo"));
  await foto("p4-daftar");
  await gulirKe(kartu("Adi Nugroho"), 80);
  await ukur("kartuAdi", kartu("Adi Nugroho"));
  await ukur("bantuAdi", kartu("Adi Nugroho").getByText("Bantu", { exact: true }));
  await foto("p5-mengerjakan");

  // Keluar halaman: alarm dan kartu terkunci
  php("video-tutorial/alat/keadaan-pengawas.php", SESI, "segar");
  await gulir(0);
  const judulSiswa = page.locator('section[aria-labelledby="judul-siswa"]');
  await gulirKe(judulSiswa, 70);
  php("video-tutorial/alat/keadaan-pengawas.php", SESI, "keluar");
  await page.getByText("baru saja keluar halaman").waitFor({ timeout: 20000 });
  await tunggu(600);
  await gulirKe(judulSiswa, 70);
  await ukur("pitaKeluar", page.getByText("baru saja keluar halaman").locator("xpath=ancestor::div[1]/.."));
  await foto("p4-terkunci");
  await gulirKe(kartu("Dewi Anggraini"), 160);
  await ukur("kartuDewi", kartu("Dewi Anggraini"));
  await ukur("izinkanLanjut", kartu("Dewi Anggraini").getByRole("button", { name: "Izinkan lanjut" }));
  await foto("p4-dewi");
  await kartu("Dewi Anggraini").getByRole("button", { name: "Izinkan lanjut" }).click();
  const tanya = page.locator("dialog[open]");
  await tanya.waitFor();
  await tunggu(600);
  await ukur("izinkanKartu", tanya.locator("> *").first());
  await ukur("izinkanYa", tanya.getByRole("button", { name: "Izinkan lanjut" }));
  await foto("p4-izinkan");
  await tanya.getByRole("button", { name: "Izinkan lanjut" }).click();
  await page.waitForLoadState("networkidle");
  await tunggu(1000);

  // Bantu
  php("video-tutorial/alat/keadaan-pengawas.php", SESI, "segar");
  await gulirKe(kartu("Adi Nugroho"), 80);
  await kartu("Adi Nugroho").click();
  const lembar = page.locator("dialog[open]");
  await lembar.waitFor();
  await tunggu(700);
  await ukur("lembarBantu", lembar.locator("> *").first());
  await ukur("kumpulkan", lembar.getByRole("button", { name: /Kumpulkan/ }));
  await foto("p5-bantu");
  await page.keyboard.press("Escape");
  await tunggu(500);

  // Akhiri ujian
  const akhiri = page.locator('section[aria-labelledby="judul-akhiri"]');
  await gulirKe(akhiri, 300);
  await ukur("cetakHadir", akhiri.getByRole("link", { name: "Cetak daftar hadir" }).or(akhiri.getByRole("button", { name: "Cetak daftar hadir" })));
  await ukur("tutupSesi", akhiri.getByRole("button", { name: "Tutup sesi" }));
  await foto("p6-akhiri");
  await akhiri.getByRole("button", { name: "Tutup sesi" }).click();
  const tutup = page.locator("dialog[open]");
  await tutup.waitFor();
  await tunggu(600);
  await ukur("tutupKartu", tutup.locator("> *").first());
  await ukur("tutupYa", tutup.getByRole("button", { name: "Tutup sesi" }));
  await foto("p6-tutup-tanya");

  await konteks.close();
}
