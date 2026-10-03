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

async function jaringanDuluBaruSimpanan(permintaan) {
    try {
        const balasan = await fetch(permintaan)
        const simpanan = await caches.open(SIMPANAN)

        simpanan.put(permintaan, balasan.clone())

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
    const simpanan = await caches.open(SIMPANAN)

    simpanan.put(permintaan, balasan.clone())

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
