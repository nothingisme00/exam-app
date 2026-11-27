// Logika layar Jadwalkan ujian, di sini supaya bisa diuji. Siswa satu paket
// boleh dibagi ke beberapa sesi (16 November 2026), dan tiap kelas punya
// ruangnya sendiri (21 November 2026), keduanya keputusan pemilik produk.

const JEDA_MENIT = 30

const dua = (angka) => String(angka).padStart(2, '0')

// Isian datetime-local berbentuk 2026-12-01T07:30 dan dibaca sebagai jam
// perangkat. Disusun ulang dari angka, bukan toISOString, karena UTC
// menggeser jamnya tujuh jam di WIB.
export function jamBerikutnya(mulai, durasiMenit) {
    const waktu = new Date(mulai)

    if (! mulai || Number.isNaN(waktu.getTime())) {
        return ''
    }

    waktu.setMinutes(waktu.getMinutes() + durasiMenit + JEDA_MENIT)

    return `${waktu.getFullYear()}-${dua(waktu.getMonth() + 1)}-${dua(waktu.getDate())}T${dua(waktu.getHours())}:${dua(waktu.getMinutes())}`
}

// Kelas utuh tidak pernah dipotong. Kelas terbesar lebih dulu masuk sesi yang
// paling sepi, dan kalau sama sepinya sesi yang lebih awal. Hasilnya nomor
// sesi (mulai 0) untuk tiap kelas.
export function bagiKelas(kelas, jumlahSesi) {
    const isi = Array(jumlahSesi).fill(0)
    const hasil = {}

    for (const satu of [...kelas].sort((a, b) => b.jumlah - a.jumlah)) {
        const tujuan = isi.indexOf(Math.min(...isi))

        hasil[satu.id] = tujuan
        isi[tujuan] += satu.jumlah
    }

    return hasil
}

// Batas kolom sesi_ujian.ruangan.
const PANJANG_RUANG = 50

// Ruang ujian berisi kelas. Tiap kelas duduk di ruang milik satu kelas
// (rumah), bawaannya ruang kelasnya sendiri, jadi menggabung kelas cukup
// mencentangnya di ruang kelas lain tanpa mengetik. Kelas tanpa siswa
// tercentang (jumlah 0) tidak ikut. Ruang diurutkan menurut letak kelas
// pemiliknya.
//
// Nama bawaan ruang satu kelas adalah nama kelas pemiliknya. Ruang yang berisi
// lebih dari satu kelas bernama gabungan, X FARMASI A + X FARMASI B, dengan
// kelas pemiliknya di depan karena itu ruang tempat duduknya. Keputusan
// pemilik produk 27 November 2026. Nama yang diganti operator, misalnya Lab
// Komputer, tetap menang.
export function susunRuang({ kelas, rumah, nama }) {
    const ruang = new Map()
    const namaKelas = (id) => kelas.find((satu) => satu.id === id)?.nama

    for (const satu of kelas) {
        if (! satu.jumlah) {
            continue
        }

        const pemilik = rumah[satu.id] ?? satu.id

        if (! ruang.has(pemilik)) {
            ruang.set(pemilik, { id: pemilik, nama: '', bawaan: '', kelas: [], jumlah: 0 })
        }

        ruang.get(pemilik).kelas.push(satu.id)
        ruang.get(pemilik).jumlah += satu.jumlah
    }

    for (const satu of ruang.values()) {
        satu.bawaan = namaBawaan(satu, namaKelas)
        satu.nama = (nama[satu.id] ?? '').trim() || satu.bawaan
    }

    const letak = (id) => kelas.findIndex((satu) => satu.id === id)

    return [...ruang.values()].sort((a, b) => letak(a.id) - letak(b.id))
}

function namaBawaan(ruang, namaKelas) {
    if (ruang.kelas.length === 1) {
        return namaKelas(ruang.id) ?? namaKelas(ruang.kelas[0])
    }

    const urut = [...ruang.kelas].sort((a, b) => (b === ruang.id) - (a === ruang.id))
    const gabung = urut.map(namaKelas).join(' + ')

    return gabung.length <= PANJANG_RUANG
        ? gabung
        : namaKelas(urut[0]) + ' + ' + (urut.length - 1) + ' kelas lain'
}

// Satu butir per ruang pada satu jam, yang jadi satu jadwal dengan satu token.
// Kelas yang ruang dan sesinya sama digabung, karena server menolak dua jadwal
// di ruang dan jam yang sama. Ruang kosong tetap ikut, supaya layar tahu
// masih ada yang belum ditulis.
export function susunJadwal({ kelas, siswaId, ruang, sesiKelas, jam }) {
    const butir = new Map()

    jam.forEach((jadwalMulai, urut) => {
        for (const satu of kelas) {
            const siswa = satu.siswa.filter((orang) => siswaId.includes(orang.id)).map((orang) => orang.id)

            if (siswa.length === 0 || (sesiKelas[satu.id] ?? 0) !== urut) {
                continue
            }

            const ruangan = (ruang[satu.id] ?? '').trim().replace(/\s+/g, ' ')
            const kunci = urut + '|' + ruangan

            if (! butir.has(kunci)) {
                butir.set(kunci, { ruangan, jadwal_mulai: jadwalMulai, siswa_id: [], kelas: [] })
            }

            butir.get(kunci).siswa_id.push(...siswa)
            butir.get(kunci).kelas.push(satu.nama)
        }
    })

    return [...butir.values()]
}

// Daftar Jadwal ujian operator, dikelompokkan per hari lalu per sesi,
// keputusan pemilik produk 27 November 2026 karena satu hari bisa puluhan
// ruang. Urutan server (jam mulai, lalu nama ruang) dipertahankan. Satu
// kelompok satu jam dan satu susunan mapel, jadi ruang Agama Islam dan Agama
// Kristen di jam yang sama jadi dua kelompok. Hari dan kelompok yang kosong
// sesudah disaring dibuang.
export function susunJadwalHari(daftar, { cari = '', tanpaPengawas = false } = {}) {
    const kata = cari.trim().toLowerCase()
    const cocok = (jadwal) => (! tanpaPengawas || tanpaPengawasBelumDitutup(jadwal))
        && (kata === '' || [jadwal.ruangan, ...jadwal.mapel].some((teks) => teks.toLowerCase().includes(kata)))

    const hari = new Map()

    for (const jadwal of daftar.filter(cocok)) {
        if (! hari.has(jadwal.tanggal)) {
            hari.set(jadwal.tanggal, { tanggal: jadwal.tanggal, hari: jadwal.hari, ruang: 0, siswa: 0, sesi: new Map() })
        }

        const satuHari = hari.get(jadwal.tanggal)
        const mapel = jadwal.mapel.length ? jadwal.mapel.join(', ') : 'Belum ada siswa'
        const kunci = jadwal.jam + '|' + mapel

        if (! satuHari.sesi.has(kunci)) {
            satuHari.sesi.set(kunci, { kunci, nomor_sesi: jadwal.nomor_sesi, jam: jadwal.jam, mapel, ruang: [], siswa: 0, selesai: true })
        }

        const sesi = satuHari.sesi.get(kunci)

        sesi.ruang.push(jadwal)
        sesi.siswa += jadwal.jumlah_peserta
        sesi.selesai = sesi.selesai && jadwal.status === 'ditutup'
        satuHari.ruang += 1
        satuHari.siswa += jadwal.jumlah_peserta
    }

    return [...hari.values()].map((satu) => ({ ...satu, sesi: [...satu.sesi.values()] }))
}

// Ruang yang sudah ditutup tidak butuh pengawas lagi.
function tanpaPengawasBelumDitutup(jadwal) {
    return ! jadwal.pengawas && jadwal.status !== 'ditutup'
}

export function jumlahTanpaPengawas(daftar) {
    return daftar.filter(tanpaPengawasBelumDitutup).length
}
