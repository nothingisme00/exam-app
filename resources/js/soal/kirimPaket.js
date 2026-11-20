// Alasan tombol Kirim paket guru masih mati, atau null kalau sudah boleh.
// Urutan dan aturannya kembar dengan Guru\PaketUjianController::ajukan dan
// App\Support\BobotOtomatis::periksa. Server tetap penjaga terakhir, tetapi
// tombol yang hidup lalu ditolak membuat guru mengira paketnya sudah terkirim.
export function alasanBelumKirim(soal, paket, adaIsian = false) {
    const jumlah = soal.length

    if (jumlah === 0) {
        return 'Belum ada soal'
    }

    const target = paket.jumlah_soal_ditulis ?? 1

    if (jumlah < target) {
        return 'Baru ' + jumlah + ' dari ' + target + ' soal'
    }

    // Kosong berarti semua soal dikerjakan, sama dengan BobotOtomatis.
    const dikerjakan = paket.jumlah_soal_dikerjakan ?? jumlah

    if (jumlah < dikerjakan) {
        return 'Baru ' + jumlah + ' soal, siswa mengerjakan ' + dikerjakan
    }

    // Esai, soal cerita, dan soal yang tidak diacak selalu ikut semua siswa,
    // sama dengan PengundiSoal::selaluIkut. Guru tidak bisa mengubah jumlah
    // dikerjakan, jadi kalimatnya menyebut yang bisa dia kurangi.
    const selaluIkut = soal.filter((satu) => satu.jenis === 'esai' || satu.stimulus_id || satu.tetap).length

    if (selaluIkut > dikerjakan) {
        return 'Soal cerita, esai, dan soal yang tidak diacak ada ' + selaluIkut + ', siswa hanya mengerjakan ' + dikerjakan
            + '. Kurangi soal yang tidak diacak atau keluarkan soal dari cerita'
    }

    const esai = soal.filter((satu) => satu.jenis === 'esai')
    const skorEsai = esai.reduce((total, satu) => total + Number(satu.bobot), 0)

    // Tiap esai bernilai 10 dan guru tidak bisa mengubahnya, jadi yang
    // dikurangi jumlah esainya, bukan skornya.
    if (dikerjakan > esai.length && skorEsai >= 100) {
        return 'Esai terlalu banyak, kurangi supaya soal lain bernilai'
    }

    // Soal yang setengah ditulis hilang begitu paketnya terkirim.
    if (adaIsian) {
        return 'Simpan dulu soal yang sedang ditulis'
    }

    return null
}
