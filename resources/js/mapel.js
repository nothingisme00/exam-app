// Mapel jurusan hanya untuk kelas jurusannya, keputusan pemilik produk 13
// Oktober 2026. Kotak mapel dipilah Umum, DKV, TKJ hanya kalau operator sudah
// mengisi mapel jurusan. Kalau belum, hasilnya null dan kotaknya polos.
// Dipakai layar Paket baru dan Ambil buku nilai.
export function kelompokkanMapel(mapel) {
    if (! mapel.some((satu) => satu.jurusan)) {
        return null
    }

    const jurusan = [...new Set(mapel.map((satu) => satu.jurusan).filter(Boolean))].sort()

    return [
        { judul: 'Umum', mapel: mapel.filter((satu) => ! satu.jurusan) },
        ...jurusan.map((nama) => ({ judul: nama, mapel: mapel.filter((satu) => satu.jurusan === nama) })),
    ].filter((kelompok) => kelompok.mapel.length)
}
