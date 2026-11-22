// Tipe soal yang boleh ditulis guru, dicentang operator per jenis ujian sejak
// 22 November 2026. Kembar dengan App\Support\TipeSoal, kalimatnya sama tanpa
// titik di akhir. Kalau satu diubah, ubah yang lain.
export const SEMUA = ['pg', 'pgk', 'kategori', 'esai']

export const NAMA = { pg: 'Pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'Esai' }

// Kosong berarti semua boleh, untuk paket lama dan ulangan harian.
export function tipeBoleh(boleh) {
    return boleh?.length ? SEMUA.filter((satu) => boleh.includes(satu)) : SEMUA
}

export function daftarTipe(jenis) {
    const nama = SEMUA.filter((satu) => jenis.includes(satu)).map((satu) => NAMA[satu])
    const akhir = nama.pop()

    return nama.length ? nama.join(', ') + ' dan ' + akhir : akhir
}

// Untuk baris ketentuan operator, "Pilihan ganda dan Esai" atau "Semua".
export function tulisTipe(boleh) {
    return boleh?.length ? daftarTipe(boleh) : 'Semua'
}

export function pesanTolakTipe(boleh, jenis, sebutan) {
    const dilarang = [...new Set(jenis)].filter((satu) => ! tipeBoleh(boleh).includes(satu))

    return dilarang.length ? 'Ketentuan ' + sebutan + ' tanpa ' + daftarTipe(dilarang) : null
}

// Hanya kalau operator mencentang tipe, karena tanpa itu tidak ada yang wajib.
export function tipeKurang(boleh, jenis) {
    const belum = (boleh ?? []).filter((satu) => ! jenis.includes(satu))

    return belum.length ? 'Belum ada soal ' + daftarTipe(belum) : null
}
