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

export function bersihkan() {
    return jalankan(LEMARI, 'readwrite', (urusan) => {
        LEMARI.forEach((nama) => urusan.objectStore(nama).clear())

        return {}
    })
}
