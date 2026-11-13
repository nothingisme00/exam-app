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
