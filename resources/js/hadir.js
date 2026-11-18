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
