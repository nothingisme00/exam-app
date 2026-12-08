// Daftar hadir sebelum Buka sesi dipisah per mapel yang diujikan, keputusan
// pemilik produk 18 November 2026, sama dengan lembar cetaknya. Ruang satu
// mapel tetap satu kelompok walaupun kelasnya lebih dari satu.
const urut = (a, b) => a.localeCompare(b, 'id', { numeric: true })

// Absen kosong paling akhir. Infinity dikurangi Infinity bernilai NaN, yang
// dibaca || sebagai seri, lalu nama yang menentukan.
const urutAbsen = (a, b) => (a.absen ?? Infinity) - (b.absen ?? Infinity)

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
            peserta: isi.sort((a, b) => urut(a.kelas, b.kelas) || urutAbsen(a, b) || urut(a.nama, b.nama)),
        }))
}

// Daftar siswa sesudah ruang dibuka dipilah per mapel di ruang campur,
// keputusan pemilik produk 2 Desember 2026. Berbeda dari kelompokkanHadir,
// urutan server di dalam tiap mapel tetap, supaya siswa yang terkunci dan
// terputus tetap paling atas. Mapelnya urut abjad.
export function pilahMapel(peserta) {
    const kelompok = new Map()

    for (const orang of peserta) {
        if (! kelompok.has(orang.mapel)) {
            kelompok.set(orang.mapel, [])
        }

        kelompok.get(orang.mapel).push(orang)
    }

    return [...kelompok.entries()]
        .sort(([a], [b]) => urut(a ?? '', b ?? ''))
        .map(([mapel, isi]) => ({ mapel, peserta: isi }))
}

// Nomor papan pantau sama dengan nomor di lembar cetak, karena sejak 22
// November 2026 kertasnya dicetak operator lebih dulu dan pengawas mencentang
// sambil melihat nomor di kertas. Nomornya baris buku absen seisi kelas yang
// dihitung server, keputusan pemilik produk 30 November 2026, jadi siswa yang
// ujian mapel lain meninggalkan celah dan ruang kedua kelas yang dibagi
// melanjutkan nomornya. Dulu tiap mapel bernomor ulang dari 1. Siswa tanpa
// kelas tidak bernomor, sama dengan kertasnya.
export function nomorUrut(peserta) {
    return new Map(kelompokkanHadir(peserta).flatMap((satu) => satu.peserta.map((orang) => [orang.id, orang.absen ?? null])))
}

export function cocokCari(orang, cari) {
    const kata = cari.trim().toLowerCase()

    return kata === '' || orang.nama.toLowerCase().includes(kata) || (orang.identitas ?? '').toLowerCase().startsWith(kata)
}

// Siswa susulan yang ujian pertamanya sudah dikumpulkan punya dua baris di
// daftar: yang selesai dan giliran berikutnya. Kartunya cukup satu, yaitu
// giliran paling akhir, karena urutan ujiannya sudah ditulis di kartu itu.
// 8 Desember 2026.
export function satuPerSiswa(daftar) {
    // Per jadwal, karena Semua siswa hari ini berisi beberapa ruang.
    const kunci = (orang) => orang.sesi_id + '|' + orang.identitas
    const ke = (orang) => orang.urutan.findIndex((satu) => satu.ini)
    const akhir = new Map()

    for (const orang of daftar) {
        if (orang.urutan && ke(orang) > (akhir.has(kunci(orang)) ? ke(akhir.get(kunci(orang))) : -1)) {
            akhir.set(kunci(orang), orang)
        }
    }

    return daftar.filter((orang) => ! orang.urutan || akhir.get(kunci(orang)) === orang)
}
