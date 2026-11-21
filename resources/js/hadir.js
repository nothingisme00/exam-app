// Daftar hadir sebelum Buka sesi dipisah per mapel yang diujikan, keputusan
// pemilik produk 18 November 2026, sama dengan lembar cetaknya. Ruang satu
// mapel tetap satu kelompok walaupun kelasnya lebih dari satu.
const urut = (a, b) => a.localeCompare(b, 'id', { numeric: true })

export function kelompokkanHadir(peserta) {
    const kelompok = new Map()

    for (const orang of peserta) {
        if (! kelompok.has(orang.mapel)) {
            kelompok.set(orang.mapel, [])
        }

        kelompok.get(orang.mapel).push(orang)
    }

    return [...kelompok.entries()]
        .sort(([a], [b]) => urut(a, b))
        .map(([mapel, isi]) => ({
            mapel,
            peserta: isi.sort((a, b) => urut(a.kelas, b.kelas) || urut(a.nama, b.nama)),
        }))
}

// Nomor urut papan pantau, sama dengan urutan daftar hadir dan lembar
// cetaknya (mapel, kelas, nama). Dihitung dari urutan itu, bukan urutan
// tampil, karena server menaikkan siswa yang terputus ke atas dan nomornya
// tidak boleh melompat tiap penyegaran.
//
// Mulai dari 1 lagi di tiap mapel, sama dengan lembar cetak per mapel, karena
// sejak 22 November 2026 kertasnya dicetak operator lebih dulu dan pengawas
// mencentang sambil melihat nomor di kertas. Dulu ruang gabungan bernomor
// terus di layar.
export function nomorUrut(peserta) {
    return new Map(kelompokkanHadir(peserta).flatMap((satu) => satu.peserta.map((orang, i) => [orang.id, i + 1])))
}

export function cocokCari(orang, cari) {
    const kata = cari.trim().toLowerCase()

    return kata === '' || orang.nama.toLowerCase().includes(kata) || (orang.identitas ?? '').toLowerCase().startsWith(kata)
}
