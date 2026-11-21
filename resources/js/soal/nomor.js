// Keadaan tiap kotak di papan nomor layar menulis soal. Nomor sesudah soal
// terakhir sedang ditulis, sisanya sampai target belum.
//
// Sejak 21 November 2026 soal berhenti di target, keputusan pemilik produk.
// Begitu target tercapai tidak ada nomor yang sedang ditulis, dan paket yang
// sudah lebih karena targetnya diturunkan cukup menampilkan soal yang ada.
// Target 0 berarti tanpa target.
export function daftarNomor(jumlah, target) {
    const penuh = target > 0 && jumlah >= target

    return Array.from({ length: penuh ? jumlah : Math.max(target, jumlah + 1) }, (_, urut) => ({
        nomor: urut + 1,
        keadaan: urut < jumlah ? 'ditulis' : urut === jumlah ? 'sedang' : 'belum',
    }))
}

// Alasan soal yang mau ditambahkan ditolak, atau null kalau masih muat.
// Kembar dengan SoalDalamPaket::pesanTarget, yang memakai titik di akhir
// karena tampil di kartu pesan.
export function pesanTarget(sebelum, sesudah, target) {
    if (! target || sesudah <= sebelum || sesudah <= target) {
        return null
    }

    return sebelum >= target
        ? 'Target ' + target + ' soal sudah tercapai'
        : 'Paket tinggal ' + (target - sebelum) + ' soal lagi, kurangi ' + (sesudah - target)
}
