// Salin semua token di beranda Pengawasan, untuk sekolah yang mematikan mode
// pengawas, keputusan pemilik produk 27 November 2026. Operator menempelnya
// ke grup WA guru, lalu guru di tiap kelas membacakannya.
//
// Hanya ruang yang sedang berjalan dan belum waktu habis. Ruang ulangan harian
// tidak bernomor sesi dan dijaga gurunya sendiri, jadi dilewati. Kosong
// berarti belum ada token yang bisa disalin.
export function teksToken(sesi, hariIni) {
    const ruang = sesi
        .filter((satu) => satu.status === 'berjalan' && ! satu.waktu_habis && satu.token && satu.nomor_sesi)
        .sort((a, b) => a.nomor_sesi - b.nomor_sesi || a.ruangan.localeCompare(b.ruangan, 'id', { numeric: true }))

    if (ruang.length === 0) {
        return null
    }

    const baris = ['Token ujian ' + hariIni]
    let sesiTerakhir = null

    for (const satu of ruang) {
        if (satu.nomor_sesi !== sesiTerakhir) {
            baris.push('', 'Sesi ' + satu.nomor_sesi + ' · ' + satu.mulai)
            sesiTerakhir = satu.nomor_sesi
        }

        baris.push(satu.ruangan + ': ' + satu.token)
    }

    return baris.join('\n')
}
