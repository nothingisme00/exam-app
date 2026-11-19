// Soal yang sedang ditulis guru disimpan di perangkatnya sendiri, keputusan
// pemilik produk 16 Oktober 2026. Soal baru masuk server saat Soal
// selanjutnya ditekan, jadi tanpa ini soal yang setengah diketik hilang kalau
// halaman tertutup atau Chrome HP dimatikan karena memorinya penuh. Satu draf
// per paket, dan hanya satu soal, bukan antrean.
//
// Seluruh akses dibungkus try seperti bilah.js. Gagal mengingat bukan alasan
// untuk menghentikan halaman tulis soal.

const AWALAN = 'draf-soal-'

export function bacaDraf(paketId) {
    try {
        return JSON.parse(localStorage.getItem(AWALAN + paketId))
    } catch {
        return null
    }
}

// Isi null berarti formulirnya kosong, jadi drafnya dihapus.
export function simpanDraf(paketId, isi) {
    try {
        if (! isi) {
            localStorage.removeItem(AWALAN + paketId)

            return
        }

        try {
            localStorage.setItem(AWALAN + paketId, JSON.stringify(isi))
        } catch {
            // Penyimpanan situs penuh. Gambar yang besar dibuang supaya
            // tulisannya tetap selamat, gambarnya masih ada di galeri guru.
            // Gambar pilihan ikut dibuang, karena enam gambar sudah
            // melewati batas penyimpanan kebanyakan browser.
            localStorage.setItem(AWALAN + paketId, JSON.stringify({ ...isi, gambar: null, gambar_pilihan: null }))
        }
    } catch {
        // Diabaikan. Soalnya hanya tidak kembali kalau halamannya tertutup.
    }
}

// Dipanggil tombol Keluar, supaya soal setengah jadi tidak tertinggal di PC
// lab yang dipakai bergantian. Ikut membuang draf-nilai- dari buku nilai
// (resources/js/nilai.js), jadi yang dicari awalan draf- saja.
export function buangSemuaDraf() {
    try {
        const kunci = []

        for (let urut = 0; urut < localStorage.length; urut++) {
            kunci.push(localStorage.key(urut))
        }

        kunci.filter((satu) => satu?.startsWith('draf-')).forEach((satu) => localStorage.removeItem(satu))
    } catch {
        // Diabaikan.
    }
}

// Gambar disimpan sebagai data URL karena localStorage hanya menerima teks.
export function keDataUrl(berkas) {
    return new Promise((selesai) => {
        const pembaca = new FileReader()

        pembaca.onload = () => selesai(pembaca.result)
        pembaca.onerror = () => selesai(null)
        pembaca.readAsDataURL(berkas)
    })
}

// Dikembalikan jadi berkas supaya terkirim lewat FormData seperti hasil
// kecilkanGambar.
export function dariDataUrl(url) {
    const [kepala, isi] = url.split(',')
    const jenis = kepala.slice(5, kepala.indexOf(';'))
    const byte = Uint8Array.from(atob(isi), (huruf) => huruf.charCodeAt(0))

    return new File([byte], 'gambar.' + (jenis.split('/')[1] ?? 'webp'), { type: jenis })
}
