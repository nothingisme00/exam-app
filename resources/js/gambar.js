// Foto kamera HP bisa belasan megabita, padahal PHP membuang berkas yang
// melewati upload_max_filesize sebelum aplikasi sempat melihatnya. Jadi
// gambar dikecilkan di browser guru sebelum dikirim.
//
// Lebarnya sama dengan GambarSoal::LEBAR_MAKSIMAL. Server tetap mengecilkan
// lagi, jadi mengirim lebih lebar dari itu hanya membuang kuota.
//
// Menggambar ulang lewat kanvas sekaligus menegakkan foto yang diambil dengan
// HP tegak, karena browser membaca arah putarnya dari EXIF dan PHP tidak.
export const LEBAR_MAKSIMAL = 800
export const BATAS = 1.5 * 1024 * 1024

const MUTU = [0.9, 0.75, 0.6, 0.45]

export async function kecilkanGambar(berkas) {
    const alamat = URL.createObjectURL(berkas)

    try {
        const gambar = new Image()
        gambar.src = alamat
        await gambar.decode()

        const skala = Math.min(1, LEBAR_MAKSIMAL / gambar.naturalWidth)
        const kanvas = document.createElement('canvas')
        kanvas.width = Math.round(gambar.naturalWidth * skala)
        kanvas.height = Math.round(gambar.naturalHeight * skala)
        kanvas.getContext('2d').drawImage(gambar, 0, 0, kanvas.width, kanvas.height)

        let hasil

        for (const mutu of MUTU) {
            hasil = await new Promise((selesai) => kanvas.toBlob(selesai, 'image/webp', mutu))

            if (hasil.size <= BATAS) {
                break
            }
        }

        // Nama asli dipertahankan karena impor Excel mencocokkan gambar
        // dengan kolom GAMBAR lewat nama berkasnya.
        return new File([hasil], berkas.name, { type: hasil.type })
    } catch {
        // Berkas yang tidak bisa dibaca browser, misalnya HEIC dari iPhone,
        // dikirim apa adanya supaya server yang memberi pesannya.
        return berkas
    } finally {
        URL.revokeObjectURL(alamat)
    }
}
