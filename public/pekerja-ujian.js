// Service worker layar ujian.
//
// Tugasnya satu saja: memastikan halaman pengerjaan tetap terbuka saat
// jaringan mati, termasuk kalau siswa memuat ulang halaman atau HP-nya mati
// lalu dinyalakan lagi. Isi jawabannya sendiri tidak lewat sini, melainkan
// disimpan di IndexedDB oleh halamannya.
//
// Berkas hasil bangun memakai nama berisi sidik, jadi isinya disimpan saat
// pertama kali diminta, bukan didaftar satu per satu di sini.

// Naik ke v2 November 2026, supaya gambar soal yang dulu tersimpan dari layar
// guru ikut terhapus saat pekerja baru aktif. Pasang di luar jam ujian.
const SIMPANAN = 'ujian-v2'
const HALAMAN = '/siswa/ujian'

self.addEventListener('install', () => self.skipWaiting())

self.addEventListener('activate', (peristiwa) => {
    peristiwa.waitUntil(
        caches.keys()
            .then((nama) => Promise.all(
                nama.filter((satu) => satu !== SIMPANAN).map((satu) => caches.delete(satu)),
            ))
            .then(() => self.clients.claim()),
    )
})

// Gambar soal hanya disimpan kalau diminta layar ujian. Pekerja ini juga
// melayani layar guru di komputer yang sama, dan gambar paket yang masih
// disegel tidak boleh tertinggal di sana untuk orang berikutnya. Perangkat
// yang tidak menyebut halaman pemintanya tetap disimpan seperti dulu, supaya
// gambar ujian tidak hilang saat jaringan mati.
async function dariLayarUjian(peristiwa) {
    const klien = peristiwa.clientId ? await self.clients.get(peristiwa.clientId) : null

    return klien ? new URL(klien.url).pathname === HALAMAN : true
}

// Hanya balasan yang berhasil. Galat 502 saat server sesak di pagi ujian,
// atau pengalihan ke halaman masuk, tidak boleh menimpa halaman ujian yang
// sudah tersimpan. Gambar yang sempat gagal juga tidak boleh tersimpan
// sebagai galat lalu disajikan terus walaupun servernya sudah pulih.
async function simpanKalauBerhasil(permintaan, balasan) {
    if (balasan.ok) {
        const simpanan = await caches.open(SIMPANAN)

        simpanan.put(permintaan, balasan.clone())
    }
}

// Wifi sekolah yang tersendat, bukan mati, membuat fetch menggantung entah
// berapa lama. Sesudah selang ini salinan tersimpan yang disajikan, dan
// jaringannya tetap ditunggu di belakang supaya simpanannya diperbarui.
// 20 November 2026.
const SABAR_HALAMAN_MS = 5000

async function dariJaringan(permintaan) {
    const balasan = await fetch(permintaan)

    await simpanKalauBerhasil(permintaan, balasan)

    return balasan
}

async function jaringanDuluBaruSimpanan(peristiwa) {
    const permintaan = peristiwa.request
    const jaringan = dariJaringan(permintaan)

    peristiwa.waitUntil(jaringan.catch(() => {}))

    const kelamaan = new Promise((selesai) => setTimeout(() => selesai(null), SABAR_HALAMAN_MS))

    try {
        const balasan = await Promise.race([jaringan, kelamaan])

        if (balasan === null) {
            return (await caches.match(permintaan)) ?? await jaringan
        }

        // Server yang sesak sama saja dengan jaringan mati bagi siswa.
        // Halaman ujian yang tersimpan lebih berguna daripada halaman galat.
        if (balasan.status >= 500) {
            return (await caches.match(permintaan)) ?? balasan
        }

        return balasan
    } catch (mati) {
        const tersimpan = await caches.match(permintaan)

        if (tersimpan) {
            return tersimpan
        }

        throw mati
    }
}

async function simpananDuluBaruJaringan(permintaan) {
    const tersimpan = await caches.match(permintaan)

    if (tersimpan) {
        return tersimpan
    }

    const balasan = await fetch(permintaan)

    await simpanKalauBerhasil(permintaan, balasan)

    return balasan
}

self.addEventListener('fetch', (peristiwa) => {
    const permintaan = peristiwa.request

    if (permintaan.method !== 'GET') {
        return
    }

    const alamat = new URL(permintaan.url)

    if (alamat.origin !== self.location.origin) {
        return
    }

    if (alamat.pathname === HALAMAN) {
        peristiwa.respondWith(jaringanDuluBaruSimpanan(peristiwa))

        return
    }

    if (alamat.pathname.startsWith('/build/')) {
        peristiwa.respondWith(simpananDuluBaruJaringan(permintaan))

        return
    }

    if (alamat.pathname.startsWith('/storage/soal/')) {
        peristiwa.respondWith(dariLayarUjian(peristiwa).then((ujian) => (
            ujian ? simpananDuluBaruJaringan(permintaan) : fetch(permintaan)
        )))
    }
})

// Notifikasi HP pengawas saat siswa keluar halaman, dan sejak 3 Desember 2026
// pesan dari operator, dikirim server lewat App\Support\NotifikasiPengawas.
// Tetap sampai walaupun pengawas sedang membuka aplikasi lain. Papan pantau
// yang terbuka ikut dikabari supaya langsung menyegar dan berbunyi.
self.addEventListener('push', (peristiwa) => {
    let isi = {}

    try {
        isi = peristiwa.data?.json() ?? {}
    } catch {
        // Isi rusak tetap memunculkan notifikasi umum di bawah.
    }

    const jenis = isi.jenis ?? 'keluar'

    peristiwa.waitUntil(Promise.all([
        self.registration.showNotification(isi.judul ?? 'Siswa keluar halaman', {
            body: isi.isi ?? '',
            // Tag berbeda tiap kabar supaya siswa kedua tidak menimpa yang
            // pertama tanpa bunyi.
            tag: jenis + '-' + (isi.sesi ?? '') + '-' + Date.now(),
            requireInteraction: true,
            vibrate: [400, 150, 400, 150, 400],
            data: { alamat: isi.alamat ?? '/pengawas' },
        }),
        self.clients.matchAll({ type: 'window' }).then((jendela) => {
            jendela.forEach((satu) => satu.postMessage({ jenis, sesi: isi.sesi }))
        }),
    ]))
})

self.addEventListener('notificationclick', (peristiwa) => {
    peristiwa.notification.close()

    const alamat = peristiwa.notification.data?.alamat ?? '/pengawas'

    peristiwa.waitUntil(self.clients.matchAll({ type: 'window' }).then((jendela) => {
        const terbuka = jendela.find((satu) => new URL(satu.url).pathname === alamat)

        return terbuka ? terbuka.focus() : self.clients.openWindow(alamat)
    }))
})
