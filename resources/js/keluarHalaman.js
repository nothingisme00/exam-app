// Siswa yang hitungan keluar halamannya naik sejak penyegaran papan pantau
// sebelumnya. Muat pertama (lama kosong) tidak dianggap baru, supaya membuka
// papan pantau tidak langsung berbunyi untuk kejadian yang sudah lewat.
export function catatanKeluar(peserta) {
    return new Map(peserta.map((orang) => [orang.id, orang.jumlah_keluar ?? 0]))
}

// Papan pantau bertanya ringkas tiap 5 detik dan baru mengambil daftar
// lengkap kalau penandanya berubah atau gagal dibaca. Tiap putaran keenam
// (30 detik) tetap lengkap, karena keadaan terputus dan angka terjawab tidak
// ikut penanda.
export const JEDA_PANTAU_DETIK = 5
export const PUTARAN_PENUH = 6

export function perluSegarPenuh(putaranKe, penandaBaru, penandaLama) {
    return putaranKe % PUTARAN_PENUH === 0 || penandaBaru == null || penandaBaru !== penandaLama
}

export function keluarBaru(lama, peserta) {
    if (! lama) {
        return []
    }

    return peserta
        .filter((orang) => (orang.jumlah_keluar ?? 0) > (lama.get(orang.id) ?? 0))
        .map((orang) => orang.id)
}
