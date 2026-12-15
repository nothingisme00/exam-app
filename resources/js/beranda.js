// Grafik ringkasan beranda operator, permintaan pemilik produk 19 November
// 2026. Semua angka dihitung dari daftar paket yang sudah dikirim beranda,
// jadi tidak ada query baru. Tiap grafik bisa diklik dan menyaring tabel
// Semua paket lewat saring di bawah.

// Dikembalikan adalah draf yang membawa catatan operator. Nama di sini juga
// tulisan lencana lewat lencanaPaket.
export const STATUS = [
    { kunci: 'draf', nama: 'Draf', warna: '#64748b' },
    { kunci: 'dikembalikan', nama: 'Dikembalikan', warna: '#ef4444' },
    { kunci: 'diajukan', nama: 'Diajukan', warna: '#f59e0b' },
    { kunci: 'terkunci', nama: 'Disetujui', warna: '#2563eb' },
    { kunci: 'selesai', nama: 'Selesai', warna: '#059669' },
]

export function statusPaket(satu) {
    return satu.dikembalikan ? 'dikembalikan' : satu.status
}

// Warna lencana status, dipakai tabel paket operator dan beranda guru. Satu
// tingkat lebih pucat dari warna donat di atas, kecuali Disetujui yang hijau
// bercentang sejak 23 November 2026. Donatnya tetap biru supaya tidak punya
// dua hijau. Ulangan harian tidak lewat operator, jadi terkuncinya Dijadwalkan.
const WARNA_LENCANA = { draf: 'netral', dikembalikan: 'merah', diajukan: 'kuning', terkunci: 'hijau', selesai: 'hijau' }

export function lencanaPaket(satu) {
    const kunci = statusPaket(satu)

    if (kunci === 'terkunci' && satu.jenis_ujian === 'UH') {
        return { nama: 'Dijadwalkan', warna: 'biru', centang: false }
    }

    return { nama: STATUS.find((isi) => isi.kunci === kunci).nama, warna: WARNA_LENCANA[kunci], centang: kunci === 'terkunci' }
}

// Tanda Disetujui di samping nama paket, untuk tempat yang lencana statusnya
// terpisah. Paket selesai memang sudah disetujui.
export function disetujui(satu) {
    return ['terkunci', 'selesai'].includes(satu.status) && satu.jenis_ujian !== 'UH'
}

// Daftar paket guru, 19 November 2026: tombol status berangka dan kotak cari
// nama, mapel, atau kelas.
export function saringDaftarPaket(paket, status, cari = '') {
    const kata = cari.trim().toLowerCase()

    return paket.filter((satu) => (status === 'semua' || statusPaket(satu) === status)
        && (kata === '' || [satu.nama, satu.mapel, satu.kelas].some((isi) => isi?.toLowerCase().includes(kata))))
}

export function perStatus(paket) {
    return STATUS.map((satu) => ({ ...satu, jumlah: paket.filter((p) => statusPaket(p) === satu.kunci).length }))
}

// Soal yang melebihi target tidak dihitung, sama dengan ringkasan beranda.
function jumlahkan(paket, kunciKelompok, namaKelompok) {
    const kelompok = new Map()

    for (const satu of paket) {
        if (! satu.target) {
            continue
        }

        const kunci = satu[kunciKelompok]
        const isi = kelompok.get(kunci) ?? { kunci, nama: namaKelompok(satu), terkumpul: 0, target: 0 }
        isi.terkumpul += Math.min(satu.jumlah_soal, satu.target)
        isi.target += satu.target
        kelompok.set(kunci, isi)
    }

    return [...kelompok.values()]
}

// Paket lama tanpa jenjang paling bawah.
export function perJenjang(paket) {
    return jumlahkan(paket, 'tingkat_angka', (satu) => satu.jenjang ?? 'Tanpa jenjang')
        .sort((a, b) => (a.kunci ?? 99) - (b.kunci ?? 99))
}

export function perJenis(paket, sebut = (jenis) => jenis) {
    const urutan = ['UTS', 'UAS']

    return jumlahkan(paket, 'jenis_ujian', (satu) => sebut(satu.jenis_ujian))
        .sort((a, b) => urutan.indexOf(a.kunci) - urutan.indexOf(b.kunci))
}

// pilihan berbentuk { jenis: 'status' | 'jenjang' | 'ujian', kunci }.
export function saringPaket(paket, pilihan) {
    if (! pilihan) {
        return paket
    }

    return paket.filter((satu) => ({
        status: statusPaket(satu),
        jenjang: satu.tingkat_angka,
        ujian: satu.jenis_ujian,
    })[pilihan.jenis] === pilihan.kunci)
}

// Dibulatkan ke bawah, supaya 100% hanya kalau benar benar lengkap. Dengan
// Math.round, 1109 dari 1110 soal tertulis 100%.
export function persenBulat(terkumpul, target) {
    return target > 0 ? Math.floor((terkumpul / target) * 100) : null
}

// Tabel Paket soal beranda operator, rancangan Opsi A 14 Desember 2026: pil
// Semua, Terlambat, atau satu jenjang (tingkat_angka), lalu cari mapel atau
// guru. Saringan grafik dipasang lebih dulu lewat saringPaket.
export function saringTabelBeranda(paket, pil = 'semua', cari = '') {
    const kata = cari.trim().toLowerCase()

    return paket.filter((satu) => (pil === 'semua' || (pil === 'terlambat' ? satu.terlambat : satu.tingkat_angka === pil))
        && (kata === '' || [satu.nama, satu.mapel, satu.guru].some((isi) => isi?.toLowerCase().includes(kata))))
}

// Nomor halaman yang ditulis, dengan null sebagai titik tiga. Semua kalau
// tujuh atau kurang, selain itu halaman pertama, terakhir, dan tetangga.
export function nomorHalaman(sekarang, jumlah) {
    if (jumlah <= 7) {
        return Array.from({ length: jumlah }, (_, urut) => urut + 1)
    }

    const tampil = [...new Set([1, sekarang - 1, sekarang, sekarang + 1, jumlah])]
        .filter((nomor) => nomor >= 1 && nomor <= jumlah)
        .sort((a, b) => a - b)

    return tampil.flatMap((nomor, urut) => (urut > 0 && nomor - tampil[urut - 1] > 1 ? [null, nomor] : [nomor]))
}

// Halaman Paket soal operator, gambar pemilik produk 15 Desember 2026. Soal
// lebih banyak dari target hanya terjadi kalau target diturunkan sesudah guru
// menulis, dan paket itu tetap boleh dikirim.
export function melebihiKuota(satu) {
    return satu.target > 0 && satu.jumlah_soal > satu.target
}

// Perlu perhatian: yang menunggu diperiksa, lalu melebihi kuota, lalu
// terlambat. Seri selalu jatuh ke terbaru dibuat (id turun).
function bobotPerhatian(satu) {
    return satu.status === 'diajukan' ? 0 : melebihiKuota(satu) ? 1 : satu.terlambat ? 2 : 3
}

const PEMBANDING = {
    perhatian: (a, b) => bobotPerhatian(a) - bobotPerhatian(b),
    terbaru: () => 0,
    mapel: (a, b) => a.mapel.localeCompare(b.mapel, 'id') || (a.jenjang ?? '').localeCompare(b.jenjang ?? '', 'id', { numeric: true }),
}

export function urutkanPaket(paket, cara = 'perhatian') {
    return [...paket].sort((a, b) => PEMBANDING[cara](a, b) || b.id - a.id)
}

// Kosong atau 'semua' berarti tidak menyaring. cepat: null, 'kuota', atau
// 'terlambat'.
export function saringPaketOperator(paket, { status, jenis, jenjang, cepat, cari = '' }) {
    const kata = cari.trim().toLowerCase()
    const cocok = (pilihan, nilai) => ! pilihan || pilihan === 'semua' || pilihan === nilai

    return paket.filter((satu) => cocok(status, statusPaket(satu))
        && cocok(jenis, satu.jenis_ujian)
        && cocok(jenjang, satu.jenjang)
        && (cepat !== 'kuota' || melebihiKuota(satu))
        && (cepat !== 'terlambat' || satu.terlambat)
        && (kata === '' || [satu.nama, satu.mapel, satu.guru, satu.kelas].some((isi) => isi?.toLowerCase().includes(kata))))
}
