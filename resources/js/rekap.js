// Rekap nilai guru dipilah per jenjang lalu per kelas, satu kelas sekali
// tampil, keputusan pemilik produk 4 Desember 2026. Siswa urut buku absen,
// sama dengan daftar hadir. Urut nama, waktu, dan nilai hanya kalau guru
// sendiri menekan judul kolom, lewat urutkanSiswa. Siswa tanpa kelas di tahun
// ajaran paket masuk Tanpa kelas, dan jenjangnya Lainnya, keduanya paling akhir.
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

// Urut nama, waktu, atau nilai lewat judul kolom, keputusan pemilik produk
// 6 Desember 2026. Bawaannya tetap absen (kolom null). Yang kosong, misalnya
// belum mengumpulkan, selalu paling akhir di kedua arah. Sort bawaan stabil,
// jadi yang sama tetap urut absen.
const NILAI_KOLOM = { waktu: 'lama_menit', nilai: 'nilai' }

export function urutkanSiswa(siswa, kolom, naik = true) {
    if (! kolom) {
        return siswa
    }

    const arah = naik ? 1 : -1

    if (kolom === 'nama') {
        return [...siswa].sort((a, b) => arah * bandingNama(a.nama, b.nama))
    }

    const isi = (satu) => satu[NILAI_KOLOM[kolom]] ?? null

    return [...siswa].sort((a, b) => (isi(a) === null) - (isi(b) === null)
        || (isi(a) === null ? 0 : arah * (isi(a) - isi(b))))
}

// Warna ubin papan nomor analisis soal, 6 Desember 2026. Ambangnya sama dengan
// saran server di AnalisisButir: daya beda di bawah 0,30 perlu diperbaiki,
// kesukaran di atas 0,90 pertimbangkan diganti.
export function keadaanButir(satu) {
    if (satu.perlu_diperiksa) {
        return 'periksa'
    }

    if ((satu.daya_beda !== null && satu.daya_beda < 0.3) || satu.kesukaran > 0.9) {
        return 'revisi'
    }

    return 'baik'
}
