// Kalimat untuk tombol pertolongan pengawas yang ditolak, dipakai
// Komponen/BarisPeserta.vue. Hanya balasan 422 yang ditulis apa adanya, karena
// hanya itu kalimat milik aplikasi sendiri. Pesan bawaan Laravel berbahasa
// Inggris dan bisa menyebut nama model, misalnya "No query results for model
// [App\Models\PesertaUjian] 42". Audit sisi pengawas 21 November 2026.
export function pesanGagal(hasil) {
    switch (hasil.status) {
        case 0:
            return 'Belum tersambung. Coba lagi.'
        case 401:
        case 419:
            return 'Anda perlu masuk lagi. Muat ulang halaman ini.'
        case 403:
            return 'Ruang ini sudah tidak Anda pegang.'
        case 404:
            return 'Siswa ini sudah tidak ada di ruang ini.'
        case 422:
            return Object.values(hasil.isi.errors ?? {}).flat().join(' ') || hasil.isi.message || 'Isian belum lengkap.'
        default:
            return 'Belum berhasil. Coba lagi.'
    }
}
