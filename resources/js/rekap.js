// Rekap nilai guru dipilah per jenjang lalu per kelas, satu kelas sekali
// tampil, keputusan pemilik produk 4 Desember 2026. Siswa urut buku absen,
// sama dengan daftar hadir, bukan urutan nilai karena DESIGN.md melarang
// peringkat. Siswa tanpa kelas di tahun ajaran paket masuk Tanpa kelas, dan
// jenjangnya Lainnya, keduanya paling akhir.
const bandingNama = (a, b) => a.localeCompare(b, 'id', { numeric: true, sensitivity: 'base' })

export function rataRata(siswa) {
    const nilai = siswa.filter((satu) => satu.nilai !== null).map((satu) => satu.nilai)

    return nilai.length ? Math.round((nilai.reduce((a, b) => a + b, 0) / nilai.length) * 100) / 100 : null
}

export function kelompokRekap(rekap) {
    const jenjang = new Map()

    for (const satu of rekap) {
        const kunciJenjang = satu.tingkat ?? null

        if (! jenjang.has(kunciJenjang)) {
            jenjang.set(kunciJenjang, { kunci: kunciJenjang, nama: satu.jenjang ?? 'Lainnya', kelas: new Map() })
        }

        const kelas = jenjang.get(kunciJenjang).kelas
        const kunciKelas = satu.kelas_id ?? null

        if (! kelas.has(kunciKelas)) {
            kelas.set(kunciKelas, { kunci: kunciKelas, nama: satu.kelas || 'Tanpa kelas', siswa: [] })
        }

        kelas.get(kunciKelas).siswa.push(satu)
    }

    return [...jenjang.values()]
        .sort((a, b) => (a.kunci === null) - (b.kunci === null) || a.kunci - b.kunci)
        .map((satu) => {
            const kelas = [...satu.kelas.values()]
                .sort((a, b) => (a.kunci === null) - (b.kunci === null) || bandingNama(a.nama, b.nama))
                .map((isi) => {
                    const siswa = [...isi.siswa].sort((a, b) => (a.absen === null) - (b.absen === null)
                        || (a.absen ?? 0) - (b.absen ?? 0)
                        || bandingNama(a.nama, b.nama))

                    return {
                        ...isi,
                        siswa,
                        jumlah: siswa.length,
                        sudah_dinilai: siswa.filter((s) => s.nilai !== null).length,
                        rata_rata: rataRata(siswa),
                    }
                })

            return { ...satu, kelas, jumlah: kelas.reduce((n, isi) => n + isi.jumlah, 0) }
        })
}
