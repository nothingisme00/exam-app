import { pesanTolakTipe, tipeKurang } from './tipe.js'

// Alasan tombol Kirim paket guru masih mati, atau null kalau sudah boleh.
// Urutan dan aturannya kembar dengan Guru\PaketUjianController::ajukan dan
// App\Support\BobotOtomatis::periksa. Server tetap penjaga terakhir, tetapi
// tombol yang hidup lalu ditolak membuat guru mengira paketnya sudah terkirim.
// Sebutan ujian dikirim pemanggil, karena sebutan.js membaca props halaman.
export function alasanBelumKirim(soal, paket, adaIsian = false, sebutan = paket.jenis_ujian) {
    const jumlah = soal.length

    if (jumlah === 0) {
        return 'Belum ada soal'
    }

    const target = paket.jumlah_soal_ditulis ?? 1

    if (jumlah < target) {
        return 'Baru ' + jumlah + ' dari ' + target + ' soal'
    }

    // Tipe yang tidak dicentang operator hanya bisa masuk lewat Salin ke
    // jenjang lain, jadi kalimatnya menyebut berapa yang dibuang.
    const jenis = soal.map((satu) => satu.jenis)
    const dilarang = pesanTolakTipe(paket.jenis_soal_boleh, jenis, sebutan)

    if (dilarang) {
        const buang = soal.filter((satu) => paket.jenis_soal_boleh?.length && ! paket.jenis_soal_boleh.includes(satu.jenis)).length

        return dilarang + ', buang ' + buang + ' soal'
    }

    const kurang = tipeKurang(paket.jenis_soal_boleh, jenis)

    if (kurang) {
        return kurang
    }

    // Kosong berarti semua soal dikerjakan, sama dengan BobotOtomatis.
    const dikerjakan = paket.jumlah_soal_dikerjakan ?? jumlah

    if (jumlah < dikerjakan) {
        return 'Baru ' + jumlah + ' soal, siswa mengerjakan ' + dikerjakan
    }

    // Guru tidak bisa mengubah jumlah dikerjakan, jadi kalimatnya menyebut
    // penyebabnya dan berapa yang harus dia kurangi.
    const ikut = hitungSelaluIkut(soal)

    if (ikut.jumlah > dikerjakan) {
        const lebih = ikut.jumlah - dikerjakan
        const bagian = [
            ikut.esai && ikut.esai + ' esai',
            ikut.cerita && ikut.cerita + ' soal cerita',
            ikut.tidakDiacak && ikut.tidakDiacak + ' soal tidak diacak',
        ].filter(Boolean)

        if (bagian.length === 1 && ikut.tidakDiacak) {
            return bagian[0] + ', siswa hanya mengerjakan ' + dikerjakan
                + '. Kosongkan nomor ' + lebih + ' soal di Pilih soal yang tidak diacak'
        }

        return bagian.join(', ').replace(/, ([^,]*)$/, ' dan $1') + ' selalu dikerjakan, siswa hanya mengerjakan '
            + dikerjakan + '. Kurangi ' + lebih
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

// Soal yang selalu dikerjakan semua siswa, sama dengan PengundiSoal::selaluIkut.
// Satu soal dihitung sekali: esai dulu, lalu soal cerita, lalu tidak diacak.
export function hitungSelaluIkut(soal) {
    const esai = soal.filter((satu) => satu.jenis === 'esai').length
    const cerita = soal.filter((satu) => satu.jenis !== 'esai' && satu.stimulus_id).length
    const tidakDiacak = soal.filter((satu) => satu.jenis !== 'esai' && ! satu.stimulus_id && satu.tetap).length

    return { esai, cerita, tidakDiacak, jumlah: esai + cerita + tidakDiacak }
}
