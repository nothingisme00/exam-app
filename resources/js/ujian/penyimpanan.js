// IndexedDB, bukan localStorage.
//
// localStorage hanya muat sekitar 5 MB, menulis ke dalamnya membuat layar
// tersendat, dan isinya hanya bisa berupa teks sehingga gambar soal tidak bisa
// ikut. Patokan perangkatnya Android RAM 2 GB dengan Chrome versi lama, jadi
// pustakanya ditulis sendiri seperlunya tanpa dependensi.

const NAMA = 'ujian-sekolah'
const VERSI = 1
const LEMARI = ['meta', 'soal', 'jawaban']

let sambungan = null

function buka() {
    if (sambungan) {
        return Promise.resolve(sambungan)
    }

    return new Promise((selesai, gagal) => {
        const permintaan = indexedDB.open(NAMA, VERSI)

        permintaan.onupgradeneeded = () => {
            const basis = permintaan.result

            if (! basis.objectStoreNames.contains('meta')) {
                basis.createObjectStore('meta', { keyPath: 'kunci' })
            }

            if (! basis.objectStoreNames.contains('soal')) {
                basis.createObjectStore('soal', { keyPath: 'id' })
            }

            if (! basis.objectStoreNames.contains('jawaban')) {
                basis.createObjectStore('jawaban', { keyPath: 'soal_id' })
            }
        }

        permintaan.onsuccess = () => {
            sambungan = permintaan.result
            selesai(sambungan)
        }

        permintaan.onerror = () => gagal(permintaan.error)
    })
}

function jalankan(lemari, mode, kerja) {
    return buka().then((basis) => new Promise((selesai, gagal) => {
        const urusan = basis.transaction(lemari, mode)
        const hasil = kerja(urusan)

        urusan.oncomplete = () => selesai(hasil.nilai)
        urusan.onerror = () => gagal(urusan.error)
        urusan.onabort = () => gagal(urusan.error)
    }))
}

function semua(gudang, wadah) {
    const permintaan = gudang.getAll()

    permintaan.onsuccess = () => {
        wadah.nilai = permintaan.result
    }
}

// Satu transaksi untuk paket dan jawaban awalnya, supaya halaman yang mati di
// tengah jalan tidak meninggalkan paket baru dengan jawaban yang kosong.
export function simpanPaket(paket, jawaban = []) {
    return jalankan(LEMARI, 'readwrite', (urusan) => {
        const meta = urusan.objectStore('meta')
        const soal = urusan.objectStore('soal')
        const gudangJawaban = urusan.objectStore('jawaban')

        soal.clear()
        paket.soal.forEach((satu) => soal.add(satu))

        gudangJawaban.clear()
        jawaban.forEach((satu) => gudangJawaban.put(satu))

        meta.put({ kunci: 'sesi', ...paket })

        return {}
    })
}

export function bacaSesi() {
    return jalankan(['meta'], 'readonly', (urusan) => {
        const wadah = {}
        const permintaan = urusan.objectStore('meta').get('sesi')

        permintaan.onsuccess = () => {
            wadah.nilai = permintaan.result ?? null
        }

        return wadah
    })
}

export function perbaruiSesi(perubahan) {
    return jalankan(['meta'], 'readwrite', (urusan) => {
        const gudang = urusan.objectStore('meta')
        const permintaan = gudang.get('sesi')

        permintaan.onsuccess = () => {
            const isi = permintaan.result

            if (isi) {
                gudang.put({ ...isi, ...perubahan })
            }
        }

        return {}
    })
}

export function bacaSoal() {
    return jalankan(['soal'], 'readonly', (urusan) => {
        const wadah = {}
        semua(urusan.objectStore('soal'), wadah)

        return wadah
    })
}

export function bacaJawaban() {
    return jalankan(['jawaban'], 'readonly', (urusan) => {
        const wadah = {}
        semua(urusan.objectStore('jawaban'), wadah)

        return wadah
    })
}

export function simpanJawaban(jawaban) {
    return jalankan(['jawaban'], 'readwrite', (urusan) => {
        urusan.objectStore('jawaban').put(jawaban)

        return {}
    })
}

// Dipanggil hanya sesudah server memastikan jawabannya sudah diterima. Jawaban
// lokal tidak pernah dihapus sebelum konfirmasi itu datang.
//
// Yang dicatat versi yang dikirim, bukan versi yang tersimpan sekarang.
// Jawaban yang diganti selagi kiriman di jalan versinya sudah lebih besar,
// jadi tetap terhitung belum terkirim.
export function tandaiTerkirim(terkirim) {
    return jalankan(['jawaban'], 'readwrite', (urusan) => {
        const gudang = urusan.objectStore('jawaban')

        terkirim.forEach(({ soal_id: soalId, versi_lokal: versi }) => {
            const permintaan = gudang.get(soalId)

            permintaan.onsuccess = () => {
                const isi = permintaan.result

                if (isi) {
                    gudang.put({ ...isi, terkirim: versi })
                }
            }
        })

        return {}
    })
}

export async function bersihkan() {
    await jalankan(LEMARI, 'readwrite', (urusan) => {
        LEMARI.forEach((nama) => urusan.objectStore(nama).clear())

        return {}
    })

    await buangGambarSoal()
}

// Gambar soal ikut dibuang bersama teksnya. Service worker menyimpannya supaya
// ujian tetap jalan saat jaringan mati, dan dulu gambarnya tertinggal untuk
// siswa sesi berikutnya di PC lab yang sama, yang bisa membukanya lewat alat
// pengembang sebelum ujiannya mulai. Simpanan ini hanya ada lewat https dan
// localhost, dan gagal membuangnya tidak boleh menahan apapun.
async function buangGambarSoal() {
    if (typeof caches === 'undefined') {
        return
    }

    try {
        for (const nama of await caches.keys()) {
            const simpanan = await caches.open(nama)

            for (const permintaan of await simpanan.keys()) {
                if (new URL(permintaan.url).pathname.startsWith('/storage/soal/')) {
                    await simpanan.delete(permintaan)
                }
            }
        }
    } catch {
        // Gambarnya tertinggal, tetapi ujiannya tetap jalan.
    }
}

// PRD 9.1: paket disimpan beserta gambarnya. Dulu gambar baru tersimpan saat
// soalnya tampil, jadi siswa yang masih di soal 5 saat wifi mati melihat
// gambar rusak di soal 15. Dipanggil dari layar ujian, jadi service worker
// menyimpannya, dan yang sudah tersimpan tidak meminta ke server lagi. Satu
// per satu, supaya ratusan HP yang mulai bersamaan tidak menyerbu server.
// Gagal tidak menahan apapun, gambarnya diminta lagi saat soalnya tampil.
// 20 November 2026.
export async function simpanGambarSoal(soal) {
    const alamat = new Set(soal.flatMap((satu) => [
        satu.gambar,
        satu.stimulus?.gambar,
        ...(satu.pilihan ?? []).map((pilihan) => pilihan.gambar),
    ]).filter(Boolean))

    for (const satu of alamat) {
        try {
            await fetch(satu, { credentials: 'same-origin' })
        } catch {
            // Jaringan putus. Gambar berikutnya tetap dicoba.
        }
    }
}

// Sama dengan PesertaUjianAktif::KELONGGARAN_DETIK di server.
const KELONGGARAN_MS = 60 * 1000

// Teks soal dibuang begitu perangkat ini tidak bisa lagi melanjutkan tanpa
// memuat ulang paket lewat token, supaya PC lab yang dipakai bergantian tidak
// menyimpan soal untuk sesi berikutnya. Audit 9 Oktober 2026.
//
// Jawaban yang belum terkirim dan nomor pesertanya tetap ada, aturan 7, supaya
// mulai sesudah Buka kembali masih bisa menggabungkannya. Yang sudah terkirim
// ikut dibuang karena server sudah memegangnya. Daftar soal juga tersimpan di
// catatan sesi, jadi ikut dikosongkan di sana. Gambarnya juga.
export async function buangSoal() {
    await jalankan(LEMARI, 'readwrite', (urusan) => {
        urusan.objectStore('soal').clear()

        const meta = urusan.objectStore('meta')
        const bacaMeta = meta.get('sesi')

        bacaMeta.onsuccess = () => {
            if (bacaMeta.result) {
                meta.put({ ...bacaMeta.result, soal: [] })
            }
        }

        const gudangJawaban = urusan.objectStore('jawaban')
        const bacaJawaban = gudangJawaban.getAll()

        bacaJawaban.onsuccess = () => {
            bacaJawaban.result
                .filter((satu) => satu.terkirim === satu.versi_lokal)
                .forEach((satu) => gudangJawaban.delete(satu.soal_id))
        }

        return {}
    })

    await buangGambarSoal()
}

// Dipanggil halaman masuk. PC yang mati di tengah ujian tidak pernah menerima
// kode berhenti, jadi soalnya dibuang begitu waktunya lewat, karena sesudah
// itu perangkat ini memang tidak bisa melanjutkan tanpa token.
export async function buangSoalKalauLewat() {
    const sesi = await bacaSesi()

    if (! sesi?.waktu_selesai) {
        return
    }

    const sekarangDiServer = Date.now() + (sesi.selisih_jam ?? 0)

    if (sekarangDiServer > Date.parse(sesi.waktu_selesai) + KELONGGARAN_MS) {
        await buangSoal()
    }
}
