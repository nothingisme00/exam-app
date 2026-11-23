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

// Letak potongan donat. Tiap potongan dikurangi celah dan dua ujung bulat
// (ujung = setengah tebal cincin dibagi jari jari, dalam radian). Porsi yang
// terlalu kecil untuk itu jadi satu titik di tengah porsinya, kalau tidak
// akhirnya jatuh sebelum awalnya dan busurnya tergambar terbalik.
export function potonganDonat(status, { celah = 0.06, ujung = 0 } = {}) {
    const ada = status.filter((satu) => satu.jumlah > 0)
    const total = ada.reduce((jumlah, satu) => jumlah + satu.jumlah, 0)
    let sudut = 0

    return ada.map((satu) => {
        const lebar = (satu.jumlah / total) * Math.PI * 2
        const awal = sudut
        sudut += lebar
        const tengah = awal + lebar / 2

        if (ada.length === 1) {
            return { ...satu, porsi: 1, tengah, penuh: true }
        }

        if (lebar <= celah + ujung * 2) {
            return { ...satu, porsi: satu.jumlah / total, tengah, titik: true, mulai: tengah, akhir: tengah }
        }

        return { ...satu, porsi: satu.jumlah / total, tengah, mulai: awal + celah / 2 + ujung, akhir: awal + lebar - celah / 2 - ujung }
    })
}

// Potongan donat sebagai busur SVG. Sudut dimulai dari atas, searah jarum jam.
export function busur(cx, cy, r, mulai, akhir) {
    const titik = (sudut) => [cx + r * Math.sin(sudut), cy - r * Math.cos(sudut)]
    const [x1, y1] = titik(mulai)
    const [x2, y2] = titik(akhir)
    const besar = akhir - mulai > Math.PI ? 1 : 0

    return `M ${x1.toFixed(2)} ${y1.toFixed(2)} A ${r} ${r} 0 ${besar} 1 ${x2.toFixed(2)} ${y2.toFixed(2)}`
}
