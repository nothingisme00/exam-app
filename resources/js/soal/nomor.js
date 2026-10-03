// Keadaan tiap kotak di papan nomor layar menulis soal. Nomor sesudah soal
// terakhir sedang ditulis, sisanya sampai target belum. Kalau soal sudah
// mencapai target, papannya ikut memanjang supaya nomor yang sedang ditulis
// tetap terlihat.
export function daftarNomor(jumlah, target) {
    return Array.from({ length: Math.max(target, jumlah + 1) }, (_, urut) => ({
        nomor: urut + 1,
        keadaan: urut < jumlah ? 'ditulis' : urut === jumlah ? 'sedang' : 'belum',
    }))
}
