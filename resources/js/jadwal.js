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

// Ruang ujian berisi kelas. Tiap kelas duduk di ruang milik satu kelas
// (rumah), bawaannya ruang kelasnya sendiri, jadi menggabung kelas cukup
// mencentangnya di ruang kelas lain tanpa mengetik. Nama ruang bawaannya nama
// kelas pemiliknya dan bisa diganti, misalnya Lab Komputer. Kelas tanpa siswa
// tercentang (jumlah 0) tidak ikut. Ruang diurutkan menurut letak kelas
// pemiliknya.
export function susunRuang({ kelas, rumah, nama }) {
    const ruang = new Map()

    for (const satu of kelas) {
        if (! satu.jumlah) {
            continue
        }

        const pemilik = rumah[satu.id] ?? satu.id

        if (! ruang.has(pemilik)) {
            const kelasPemilik = kelas.find((lain) => lain.id === pemilik)

            ruang.set(pemilik, {
                id: pemilik,
                nama: (nama[pemilik] ?? '').trim() || kelasPemilik?.nama || satu.nama,
                kelas: [],
                jumlah: 0,
            })
        }

        ruang.get(pemilik).kelas.push(satu.id)
        ruang.get(pemilik).jumlah += satu.jumlah
    }

    const letak = (id) => kelas.findIndex((satu) => satu.id === id)

    return [...ruang.values()].sort((a, b) => letak(a.id) - letak(b.id))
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
