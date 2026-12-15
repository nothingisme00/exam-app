// Mapel jurusan dan mapel agama hanya untuk siswa yang cocok, keputusan
// pemilik produk 13 Oktober dan 13 November 2026. Kotak mapel dipilah Umum,
// DKV, TKJ, lalu Agama hanya kalau operator sudah mengisi salah satunya. Kalau
// belum, hasilnya null dan kotaknya polos. Dipakai layar Paket baru dan Ambil
// buku nilai.
export function kelompokkanMapel(mapel) {
    if (! mapel.some((satu) => satu.jurusan || satu.agama)) {
        return null
    }

    const jurusan = [...new Set(mapel.map((satu) => satu.jurusan).filter(Boolean))].sort()

    return [
        { judul: 'Umum', mapel: mapel.filter((satu) => ! satu.jurusan && ! satu.agama) },
        ...jurusan.map((nama) => ({ judul: nama, mapel: mapel.filter((satu) => satu.jurusan === nama) })),
        { judul: 'Agama', mapel: mapel.filter((satu) => satu.agama) },
    ].filter((kelompok) => kelompok.mapel.length)
}

// Judul kelompok satu mapel, kembar dengan judul di kelompokkanMapel. Dipakai
// tombol Mapel untuk di PilihMapel.
export function kelompokMapel(mapel) {
    if (mapel?.agama) return 'Agama'

    return mapel?.jurusan || 'Umum'
}

// Pengganti mapel selama guru baru memilih jurusannya di Mapel untuk, supaya
// kelas dan nama paketnya langsung tersaring, permintaan pemilik produk 15
// Desember 2026. Agama tidak, karena agamanya baru diketahui dari mapelnya.
export function sasaranKelompok(kelompok) {
    return ! kelompok || kelompok === 'Umum' || kelompok === 'Agama'
        ? null
        : { nama: '', jurusan: kelompok, agama: null }
}

// Jurusan atau agama yang dituju mapel, null untuk mapel umum.
export function sasaranMapel(mapel) {
    return mapel?.jurusan ?? mapel?.agama ?? null
}

// Berapa siswa satu kelas yang ikut mapel itu, dari ringkasan per kelas yang
// disusun SasaranMapel::ringkasKelas. Kembar dengan SasaranMapel::jumlahCocok.
export function jumlahCocok(ringkas, mapel) {
    if (mapel?.jurusan) return ringkas.jurusan[mapel.jurusan] ?? 0
    if (mapel?.agama) return ringkas.agama[mapel.agama] ?? 0

    return ringkas.jumlah
}

// Operator menandai jenjang tempat mapel diajarkan sejak 15 Desember 2026.
// Kosong berarti semua jenjang. Kembar dengan Mapel::diJenjang.
export function diJenjang(mapel, tingkat) {
    return ! mapel?.tingkat || mapel.tingkat.includes(tingkat)
}

// Kelas satu jenjang yang bisa dituju mapel itu, masing masing dengan jumlah
// siswa yang ikut. Kelas tanpa siswa yang cocok tidak ditawarkan, dan mapel
// yang bukan untuk jenjang itu tidak punya kelas sama sekali. Dipakai
// PilihSasaran, SalinKeJenjang, dan namaPaket.
export function kelasCocok(jenjang, mapel) {
    const sasaran = sasaranMapel(mapel)

    return (diJenjang(mapel, jenjang?.tingkat) ? jenjang?.kelas ?? [] : [])
        .map((kelas) => ({ ...kelas, cocok: jumlahCocok(kelas.ringkas, mapel) }))
        .filter((kelas) => ! sasaran || kelas.cocok > 0)
}

// Kelas dan siswa yang dituju satu kelompok di kartu Mapel untuk. Null sebelum
// jenjang dipilih, dan untuk Agama karena siswanya tergantung mapel agamanya.
export function ringkasKelompok(jenjang, judul) {
    if (! jenjang || ! judul || judul === 'Agama') {
        return null
    }

    const kelas = kelasCocok(jenjang, sasaranKelompok(judul))

    return { kelas: kelas.length, siswa: kelas.reduce((jumlah, satu) => jumlah + satu.cocok, 0) }
}

// Nama paket yang terisi sendiri di Paket baru dan kartu Ubah. Sejak 28
// November 2026 menyebut tujuan kelasnya, keputusan pemilik produk, karena
// paket DPK tiap jurusan dulu sama sama tertulis "UAS - Dasar Program
// Keahlian - Kelas X". Semua kelas yang bisa dituju berarti jenjang ditambah
// jurusan atau agama mapelnya, sebagian kelas berarti nama kelasnya. Kembar
// dengan PaketUjian::namaUsulan untuk Salin ke jenjang lain.
export function namaPaket(sebutan, mapel, jenjang, kelasIds) {
    return [sebutan, mapel?.nama, tujuanKelas(mapel, jenjang, kelasIds)].filter(Boolean).join(' - ')
}

function tujuanKelas(mapel, jenjang, kelasIds) {
    if (! jenjang) {
        return null
    }

    const bisa = kelasCocok(jenjang, mapel)
    const dipilih = bisa.filter((kelas) => kelasIds.includes(kelas.id)).map((kelas) => kelas.nama)

    if (! dipilih.length || dipilih.length === bisa.length) {
        const sasaran = sasaranMapel(mapel)

        return sasaran && ! mapel.nama.toLowerCase().includes(sasaran.toLowerCase())
            ? jenjang.nama + ' ' + sasaran
            : jenjang.nama
    }

    return dipilih.length > 3
        ? dipilih.slice(0, 2).join(' + ') + ' + ' + (dipilih.length - 2) + ' kelas lain'
        : dipilih.join(' + ')
}
