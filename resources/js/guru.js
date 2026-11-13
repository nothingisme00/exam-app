// Penyaring tabel guru di menu Guru milik operator. Ditaruh di sini, bukan di
// dalam komponennya, supaya bisa diuji sendiri. Satu sekolah paling banyak
// puluhan guru, jadi semuanya dikerjakan di layar tanpa bertanya ke server.

export function saring(daftar, { wali = 'semua', mapel = 'semua', status = 'semua', cari = '' } = {}) {
    const kata = cari.trim().toLowerCase()

    return daftar.filter((guru) => {
        if (wali === 'ya' && guru.wali.length === 0) {
            return false
        }

        if (wali === 'bukan' && guru.wali.length > 0) {
            return false
        }

        if (mapel !== 'semua' && ! guru.mapel.includes(mapel)) {
            return false
        }

        if (status !== 'semua' && guru.aktif !== (status === 'aktif')) {
            return false
        }

        return kata === '' || [guru.nama, guru.identitas].some((isi) => isi.toLowerCase().includes(kata))
    })
}

// Hanya mapel yang memang diajar seseorang, supaya pilihannya tidak pernah
// berakhir di tabel kosong.
export function pilihanMapel(daftar) {
    return [...new Set(daftar.flatMap((guru) => guru.mapel))].sort((a, b) => a.localeCompare(b, 'id'))
}
