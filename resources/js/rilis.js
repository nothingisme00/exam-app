import { tanya } from './tanya.js'

// Satu kartu tanya untuk tombol Rilis nilai di daftar Hasil, Rekap nilai, dan
// layar selesai Koreksi esai. Info dari HasilController::infoRilis.
//
// Hasilnya 'rilis', 'periksa', atau null. Kalau ada soal yang mungkin salah
// kunci, tombol keduanya Periksa soal, jadi menutup kartu juga berarti
// periksa dulu, bukan merilis.
export async function tanyaRilis(nama, info) {
    // Siswa hanya melihat nilainya kalau operator menyalakan Siswa boleh melihat
    // nilai di aturan paket, sesuai PRD 7.3.
    const akibat = info.tampilkan_nilai
        ? 'Sesudah dirilis, siswa langsung bisa melihat nilainya.'
        : 'Operator tidak mengizinkan siswa melihat nilai paket ini, jadi nilainya hanya masuk rekap.'

    if (info.perlu_diperiksa > 0) {
        const ya = await tanya(
            info.perlu_diperiksa + ' soal di ' + nama + ' mungkin salah kunci. Rilis nilai sekarang? ' + akibat,
            { tombol: 'Rilis saja', batal: 'Periksa soal' },
        )

        return ya ? 'rilis' : 'periksa'
    }

    return (await tanya('Rilis nilai ' + nama + '? ' + akibat, { tombol: 'Rilis' })) ? 'rilis' : null
}
