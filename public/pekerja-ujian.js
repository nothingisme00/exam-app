// Service worker layar ujian.
//
// Tugasnya satu saja: memastikan halaman pengerjaan tetap terbuka saat
// jaringan mati, termasuk kalau siswa memuat ulang halaman atau HP-nya mati
// lalu dinyalakan lagi. Isi jawabannya sendiri tidak lewat sini, melainkan
// disimpan di IndexedDB oleh halamannya.
//
// Berkas hasil bangun memakai nama berisi sidik, jadi isinya disimpan saat
// pertama kali diminta, bukan didaftar satu per satu di sini.

const SIMPANAN = 'ujian-v1'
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

function layakDisimpan(alamat) {
    return alamat.pathname.startsWith('/build/')
        || alamat.pathname.startsWith('/storage/soal/')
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

async function jaringanDuluBaruSimpanan(permintaan) {
    try {
        const balasan = await fetch(permintaan)

        await simpanKalauBerhasil(permintaan, balasan)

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
        peristiwa.respondWith(jaringanDuluBaruSimpanan(permintaan))

        return
    }

    if (layakDisimpan(alamat)) {
        peristiwa.respondWith(simpananDuluBaruJaringan(permintaan))
    }
})
