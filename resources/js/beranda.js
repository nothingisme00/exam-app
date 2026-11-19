// Grafik ringkasan beranda operator, permintaan pemilik produk 19 November
// 2026. Semua angka dihitung dari daftar paket yang sudah dikirim beranda,
// jadi tidak ada query baru. Tiap grafik bisa diklik dan menyaring tabel
// Semua paket lewat saring di bawah.

// Urutan dan nama kembar dengan status() di TabelPaket.vue. Dikembalikan
// adalah draf yang membawa catatan operator.
export const STATUS = [
    { kunci: 'draf', nama: 'Draf', warna: '#64748b' },
    { kunci: 'dikembalikan', nama: 'Dikembalikan', warna: '#ef4444' },
    { kunci: 'diajukan', nama: 'Diajukan', warna: '#f59e0b' },
    { kunci: 'terkunci', nama: 'Terkunci', warna: '#2563eb' },
    { kunci: 'selesai', nama: 'Selesai', warna: '#059669' },
]

export function statusPaket(satu) {
    return satu.dikembalikan ? 'dikembalikan' : satu.status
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

// Potongan donat sebagai busur SVG. Sudut dimulai dari atas, searah jarum jam.
export function busur(cx, cy, r, mulai, akhir) {
    const titik = (sudut) => [cx + r * Math.sin(sudut), cy - r * Math.cos(sudut)]
    const [x1, y1] = titik(mulai)
    const [x2, y2] = titik(akhir)
    const besar = akhir - mulai > Math.PI ? 1 : 0

    return `M ${x1.toFixed(2)} ${y1.toFixed(2)} A ${r} ${r} 0 ${besar} 1 ${x2.toFixed(2)} ${y2.toFixed(2)}`
}
