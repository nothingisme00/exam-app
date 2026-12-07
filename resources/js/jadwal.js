// Logika layar Jadwalkan ujian, di sini supaya bisa diuji. Siswa satu paket
// boleh dibagi ke beberapa sesi (16 November 2026), tiap kelas punya ruangnya
// sendiri (21 November 2026), dan satu kelas boleh dibagi ke dua ruang (27
// November 2026), semuanya keputusan pemilik produk.

const JEDA_MENIT = 30

const dua = (angka) => String(angka).padStart(2, '0')

// Isian datetime-local berbentuk 2026-12-01T07:30 dan dibaca sebagai jam
// perangkat. Disusun ulang dari angka, bukan toISOString, karena UTC
// menggeser jamnya tujuh jam di WIB.
export function jamBerikutnya(mulai, durasiMenit) {
    return tambahMenit(mulai, durasiMenit + JEDA_MENIT)
}

export function tambahMenit(mulai, menit) {
    const waktu = new Date(mulai)

    if (! mulai || Number.isNaN(waktu.getTime())) {
        return ''
    }

    waktu.setMinutes(waktu.getMinutes() + menit)

    return `${waktu.getFullYear()}-${dua(waktu.getMonth() + 1)}-${dua(waktu.getDate())}T${dua(waktu.getHours())}:${dua(waktu.getMinutes())}`
}

// Kelas, atau bagian kelas yang dibagi dua ruang, tidak pernah dipotong lagi
// di antara dua sesi. Yang terbesar lebih dulu masuk sesi yang paling sepi,
// dan kalau sama sepinya sesi yang lebih awal. Hasilnya nomor sesi (mulai 0)
// untuk tiap kelas atau bagian.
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

// Satu kelas boleh dibagi ke dua ruang menurut absen, keputusan pemilik produk
// 27 November 2026: absen 1 sampai batas di ruang pertama, sisanya ruang
// kedua. Absennya urut, letak siswa di daftar seisi kelas (nomor absen, lalu
// abjad nama), yang dihitung server sebelum disaring sasaran mapel. Jadi siswa
// paket agama tetap duduk di ruang teman sekelasnya. batas berisi absen
// terakhir di ruang pertama per kelas.
//
// Hasilnya bagian, yang dipakai susunRuang, susunJadwal, dan bagiKelas sebagai
// pengganti kelas. Bagian pertama berkunci nomor kelasnya, jadi kelas yang
// tidak dibagi tetap seperti dulu, dan bagian kedua berkunci 12:2. nama adalah
// nama bawaan ruangnya sendiri, label tulisan barisnya.
export function bagianKelas(kelas, batas) {
    return kelas.flatMap((satu) => {
        const utuh = { id: String(satu.id), kelasId: satu.id, nama: satu.nama, label: satu.nama, absen: null, siswa: satu.siswa }
        const akhir = batasBagian(satu, batas[satu.id])

        if (akhir === null) {
            return [utuh]
        }

        return [
            { ...utuh, label: satu.nama + ' (1)', absen: rentang(1, akhir), siswa: satu.siswa.filter((orang) => orang.urut <= akhir) },
            {
                ...utuh,
                id: satu.id + ':2',
                nama: satu.nama + ' (2)',
                label: satu.nama + ' (2)',
                absen: rentang(akhir + 1, satu.jumlah),
                siswa: satu.siswa.filter((orang) => orang.urut > akhir),
            },
        ]
    })
}

// Absen terakhir di ruang pertama, atau null kalau kelasnya tidak dibagi.
// Isian kosong berarti separuh, dan yang di luar jangkauan dirapikan.
export function batasBagian(kelas, isi) {
    if (isi === undefined || isi === null || kelas.jumlah < 2) {
        return null
    }

    return Math.min(Math.max(Number(isi) || Math.ceil(kelas.jumlah / 2), 1), kelas.jumlah - 1)
}

const rentang = (dari, sampai) => (dari === sampai ? String(dari) : dari + '-' + sampai)

// Pratinjau Bagi kelas di rinci jadwal, untuk kelas yang sudah terlanjur
// dijadwalkan, keputusan pemilik produk 1 Desember 2026: tiap jadwal ruang ini
// yang belum dimulai dan berisi siswa yang pindah, beserta isi ruang tujuan di
// jam itu kalau sudah ada. bagi dari prop server, absennya baris buku absen
// seisi kelas. Server tetap memeriksa sendiri.
export function rencanaBagi(bagi, kelasId, batas, tujuan) {
    const nama = tujuan.trim()

    return bagi.jadwal.flatMap((satu) => {
        const pindah = satu.siswa.filter((orang) => orang.kelas_id === kelasId && orang.absen > batas)

        if (pindah.length === 0) {
            return []
        }

        const ada = bagi.ada.find((lain) => lain.ruangan === nama && lain.mulai === satu.mulai)

        return [{
            id: satu.id,
            hari: satu.hari,
            jam: satu.jam,
            mapel: [...new Set(pindah.map((orang) => orang.mapel))].sort(),
            pindah: pindah.length,
            gabung: ada ? ada.siswa : 0,
        }]
    })
}

// Susunan ruang dari jadwal terakhir tiap kelas, supaya kelas yang sudah diatur
// ruangnya tidak diatur lagi untuk mapel berikutnya, keputusan pemilik produk
// 28 November 2026. Dulu susunannya hanya diingat selama halaman Jadwalkan
// terbuka. ruangTerakhir dari server berisi ruang terakhir tiap siswa di UTS
// atau UAS semester ini. Hasilnya sama bentuknya dengan isi halaman: rumah,
// nama ruang yang diganti, dan batas kelas yang dibagi dua ruang.
//
// - Kelas yang siswanya di satu ruang duduk utuh di ruang itu. Siswa di dua
//   ruang atau lebih berarti kelas dibagi, kalau absen tiap ruangnya
//   berurutan: batasnya urut terbesar di ruang berisi urut terkecil, dan
//   bagian kedua di ruang yang paling banyak dipakai sisanya. Yang tercecer,
//   misalnya diatur sendiri di rincian jadwal, duduk utuh di ruang yang paling
//   banyak siswanya (audit 29 November 2026).
// - Bagian yang ruangnya bernama sama digabung jadi satu ruang. Pemiliknya
//   bagian yang namanya sama dengan nama ruang, kalau ada. Nama ruang hanya
//   dicatat sebagai nama yang diganti kalau bukan nama bawaannya, supaya ruang
//   gabungan tetap bernama gabungan sesuai kelas yang ikut.
// - Kelas tanpa siswa yang pernah dijadwalkan memakai ruangnya sendiri.
//
// Ruang campur jenjang ikut teringat, karena dari server ruang pilihan Jam
// yang sama tidak bisa dibedakan dari ruang biasa. Operator tetap bisa
// memindahkannya.
export function susunanTerakhir(kelas, ruangTerakhir) {
    const batas = {}
    const tempat = []

    for (const satu of kelas) {
        const per = new Map()

        for (const orang of satu.siswa) {
            const ruang = ruangTerakhir[orang.id]

            if (ruang) {
                per.set(ruang, [...(per.get(ruang) ?? []), orang.urut])
            }
        }

        if (! per.size) {
            continue
        }

        const urut = [...per.entries()].sort((a, b) => Math.min(...a[1]) - Math.min(...b[1]))
        const berurutan = urut.every(([, isi], ke) => ke === 0 || Math.min(...isi) > Math.max(...urut[ke - 1][1]))

        if (urut.length > 1 && berurutan && satu.jumlah >= 2) {
            tempat.push({ id: String(satu.id), nama: satu.nama, ruang: urut[0][0] })
            batas[satu.id] = Math.max(...urut[0][1])
            const kedua = urut.slice(1).sort((a, b) => b[1].length - a[1].length)[0][0]
            tempat.push({ id: satu.id + ':2', nama: satu.nama + ' (2)', ruang: kedua })
        } else {
            const terbanyak = urut.reduce((paling, butir) => (butir[1].length > paling[1].length ? butir : paling))
            tempat.push({ id: String(satu.id), nama: satu.nama, ruang: terbanyak[0] })
        }
    }

    const rumah = {}
    const nama = {}
    const kelompok = kelompokkan(tempat)

    for (const [ruang, isi] of kelompok) {
        const pemilik = isi.find((satu) => satu.nama === ruang) ?? isi[0]

        for (const satu of isi) {
            rumah[satu.id] = pemilik.id
        }

        if (ruang !== pemilik.nama && ! ruang.startsWith(pemilik.nama + ' + ')) {
            nama[pemilik.id] = ruang
        }
    }

    return { rumah, nama, batas }
}

// Ruang tempat kelas sudah ditempatkan operator di jam ini untuk ujian lain,
// supaya siswa yang ujiannya lain, misalnya Agama Kristen, ikut ruang teman
// sekelasnya, keputusan pemilik produk 1 Desember 2026. Dulu mereka ditaruh di
// ruang bernama kelasnya, yang bisa sudah dipakai kelas lain. ada dari server
// membawa kelas tiap jadwal, { id, siswa, dari, sampai }, dengan absen baris
// buku absen seperti urut siswa paket. Bentuk hasilnya rumah dan batas seperti
// susunanTerakhir, hanya untuk kelas yang ditemukan.
//
// - Ruang kelas adalah jadwal berisi paling sedikit seperempat kelas itu, aturan
//   yang sama dengan ruangTerakhir, jadi siswa yang terlanjur tercecer tidak
//   dihitung.
// - Dua ruang yang absennya berurutan berarti kelas dibagi, jadi siswa ujian
//   lain ikut terbagi di absen yang sama. Selain itu utuh di ruang terbanyak.
export function susunanDiJam(kelas, ada, jam) {
    const rumah = {}
    const batas = {}

    for (const satu of kelas) {
        const tempat = ada
            .filter((jadwal) => jadwal.mulai === jam)
            .flatMap((jadwal) => (jadwal.kelas ?? [])
                .filter((isi) => isi.id === satu.id && isi.siswa * 4 >= satu.jumlah)
                .map((isi) => ({ ...isi, ruangan: jadwal.ruangan })))
            .sort((a, b) => a.dari - b.dari)

        if (! tempat.length) {
            continue
        }

        if (tempat.length === 2 && tempat[1].dari > tempat[0].sampai) {
            rumah[satu.id] = RUANG_LUAR + tempat[0].ruangan
            rumah[satu.id + ':2'] = RUANG_LUAR + tempat[1].ruangan
            batas[satu.id] = tempat[0].sampai
        } else {
            rumah[satu.id] = RUANG_LUAR + tempat.reduce((paling, isi) => (isi.siswa > paling.siswa ? isi : paling)).ruangan
        }
    }

    return { rumah, batas }
}

// Bukan Map.groupBy, karena Chrome lama di HP operator belum mengenalnya.
function kelompokkan(tempat) {
    const hasil = new Map()

    for (const satu of tempat) {
        hasil.set(satu.ruang, [...(hasil.get(satu.ruang) ?? []), satu])
    }

    return hasil
}

// Batas kolom sesi_ujian.ruangan.
const PANJANG_RUANG = 50

// Ruang di luar kelas paket ini, misalnya ruang kelas jenjang lain atau ruang
// yang sudah dijadwalkan ujian lain di jam yang sama, keputusan pemilik produk
// 28 November 2026. Disimpan di rumah sebagai ruang:X DKV. Server menyambungnya
// lewat nama ruang dan jam mulai yang sama, jadi namanya tidak bisa diganti.
export const RUANG_LUAR = 'ruang:'

// Ruang ujian berisi kelas, atau bagian kelas yang dibagi dua ruang. Tiap
// bagian duduk di ruang milik satu bagian (rumah), bawaannya ruangnya sendiri,
// jadi menggabung kelas cukup memilih ruang kelas lain tanpa mengetik. Bagian
// tanpa siswa tercentang (jumlah 0) tidak ikut. Ruang diurutkan menurut letak
// bagian pemiliknya.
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
        if (! satu.jumlah || rumah[satu.id] === null) {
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
        if (String(satu.id).startsWith(RUANG_LUAR)) {
            satu.bawaan = satu.nama = satu.id.slice(RUANG_LUAR.length)
            satu.luar = true

            continue
        }

        satu.bawaan = namaBawaan(satu, namaKelas)
        satu.nama = (nama[satu.id] ?? '').trim() || satu.bawaan
    }

    // Ruang di luar paket tidak punya letak, jadi paling akhir.
    const letak = (id) => {
        const urut = kelas.findIndex((satu) => satu.id === id)

        return urut === -1 ? kelas.length : urut
    }

    return [...ruang.values()].sort((a, b) => letak(a.id) - letak(b.id))
}

// Dua kelompok tambahan di kotak Ruang tiap baris Pembagian kelas: ruang yang
// sudah dijadwalkan ujian lain di jam mulai baris itu, lalu ruang kelas lain.
// Nama yang sudah ada di pilihan ruang paket ini (sendiri) atau di kelompok
// sebelumnya tidak diulang. ada berbentuk { ruangan, mulai, siswa, mapel }
// dari server, mulai seperti isian datetime-local. kelasLain sudah tanpa kelas
// paket ini. Isi ruangnya ditulis di bawah baris lewat gabungDengan, bukan di
// pilihannya, supaya kotak di HP tidak terlipat tiga baris.
export function ruangLuar({ ada, kelasLain, jam, sendiri }) {
    const dipakai = new Set(sendiri)
    const dijadwalkan = ada
        .filter((satu) => satu.mulai === jam && ! dipakai.has(satu.ruangan))
        .map((satu) => ({ id: RUANG_LUAR + satu.ruangan, nama: satu.ruangan }))

    for (const satu of dijadwalkan) {
        dipakai.add(satu.nama)
    }

    return {
        dijadwalkan,
        kelas: kelasLain
            .filter((satu) => ! dipakai.has(satu.nama))
            .map((satu) => ({ id: RUANG_LUAR + satu.nama, nama: satu.nama, tingkat: satu.tingkat ?? null })),
    }
}

// Jadwal ujian lain di ruang dan jam mulai yang sama, yang akan ditumpangi
// server, atau null. Dipakai tulisan Bergabung dengan di baris Pembagian kelas.
export function gabungDengan(ada, ruangan, jam) {
    const satu = ada.find((butir) => butir.ruangan === ruangan && butir.mulai === jam)

    return satu ? isiRuang(satu) : null
}

function isiRuang(satu) {
    return satu.siswa + ' siswa' + (satu.mapel.length ? ' ' + satu.mapel.join(', ') : '')
}

// Isi daftar Pembagian ruang untuk satu sesi, seperti papan pengumuman ruang:
// tiap ruang satu baris berisi kelasnya, keputusan pemilik produk 28 November
// 2026. bagian berisi semua bagian paket beserta jumlah siswa tercentangnya,
// sesiKelas nomor sesi tiap bagian, rumah ruang tiap bagian (null berarti
// belum dapat ruang), dan jam jam mulai sesi ini.
//
// - belum: bagian bersiswa di sesi ini yang belum dapat ruang.
// - terisi: ruang berisi kelas. Namanya dihitung hanya dari kelas di sesi ini,
//   karena satu ruang di dua jam berarti dua jadwal. Bagian di sesi lain tetap
//   dikirim ke susunRuang dengan jumlah 0, supaya nama pemiliknya terbaca.
// - dijadwalkan: jadwal ujian lain di jam ini, supaya kelas bisa dipindah ke
//   ruang campur jenjang.
// - kosong dan lain: ruang kelas paket ini yang kosong dan ruang kelas lain.
//
// dijadwalkan, kosong, dan lain hanya pilihan lembar Pindahkan, lewat
// tujuanPindah. Nama yang sudah ada di kelompok sebelumnya tidak diulang.
export function papanSesi({ bagian, rumah, nama, sesiKelas, sesi, ada, jam, kelasLain = [] }) {
    const diSesi = (satu) => (sesiKelas[satu.id] ?? 0) === sesi
    const ruang = susunRuang({
        kelas: bagian.map((satu) => ({ id: satu.id, nama: satu.nama, jumlah: diSesi(satu) ? satu.jumlah : 0 })),
        rumah,
        nama,
    })

    const terisi = ruang.map((satu) => ({
        ...satu,
        kartu: satu.kelas.map((id) => bagian.find((butir) => butir.id === id)),
        gabung: gabungDengan(ada, rapikanNama(satu.nama), jam),
    }))

    // Ruang kosong yang namanya sama dengan ruang terisi tidak ditawarkan,
    // misalnya ruang XI FARMASI A yang kini dipakai kelas lain sesudah siswa
    // XI FARMASI A ikut ruang kelasnya lewat susunanDiJam.
    const pemilik = new Set(terisi.map((satu) => satu.id))
    const namaTerisi = new Set(terisi.map((satu) => satu.nama))
    const semuaKosong = bagian
        .filter((satu) => ! pemilik.has(satu.id))
        .map((satu) => ({ id: satu.id, nama: (nama[satu.id] ?? '').trim() || satu.nama }))
        .filter((satu) => ! namaTerisi.has(satu.nama))

    const luar = ruangLuar({ ada, kelasLain, jam, sendiri: [...terisi, ...semuaKosong].map((satu) => satu.nama) })

    return {
        belum: bagian.filter((satu) => diSesi(satu) && satu.jumlah > 0 && rumah[satu.id] === null),
        terisi,
        dijadwalkan: luar.dijadwalkan.map((satu) => ({ ...satu, isi: gabungDengan(ada, satu.nama, jam) })),
        kosong: semuaKosong,
        lain: luar.kelas,
    }
}

// Pilihan lembar Pindahkan untuk satu sesi, dari satu butir papanSesi,
// keputusan pemilik produk 29 November 2026 yang menggantikan seret. Dipilah
// jadi Ujian ini (ruang yang dipakai dan ruang kelas paket ini yang kosong),
// Sudah dijadwalkan (ruang campur jenjang), lalu ruang kelas lain per jenjang,
// supaya pindah ke jenjang lain cukup dua ketukan. kelas berisi bagian yang
// sudah duduk di ruang itu, untuk tanda Sekarang di sini.
export function tujuanPindah(isi) {
    return {
        ujian: [
            ...isi.terisi.map((satu) => ({ id: satu.id, nama: satu.nama, kelas: satu.kelas, isi: satu.jumlah + ' siswa' })),
            ...isi.kosong.map((satu) => ({ id: satu.id, nama: satu.nama, kelas: [], isi: 'Kosong' })),
        ],
        dijadwalkan: isi.dijadwalkan.map((satu) => ({ id: satu.id, nama: satu.nama, kelas: [], isi: satu.isi })),
        jenjang: ruangPerJenjang(isi.lain),
    }
}

// Ruang kelas lain di lembar Pindahkan dipilah per jenjang, keputusan pemilik
// produk 28 November 2026, supaya 19 kelas tidak berderet sekaligus. Urut
// tingkat, kelas tanpa jenjang di Lainnya paling akhir.
const ROMAWI = { 7: 'VII', 8: 'VIII', 9: 'IX', 10: 'X', 11: 'XI', 12: 'XII', 13: 'XIII' }

export function ruangPerJenjang(lain) {
    const jenjang = new Map()

    for (const satu of lain) {
        const kunci = satu.tingkat ?? null

        if (! jenjang.has(kunci)) {
            jenjang.set(kunci, { kunci, nama: ROMAWI[kunci] ?? 'Lainnya', ruang: [] })
        }

        jenjang.get(kunci).ruang.push(satu)
    }

    return [...jenjang.values()].sort((a, b) => (a.kunci ?? 99) - (b.kunci ?? 99))
}

// Riwayat Urungkan dan Ulangi di Pembagian ruang, keputusan pemilik produk 28
// November 2026. Yang disimpan salinan keadaan sebelum tiap perubahan.
// Perubahan baru mengosongkan Ulangi.
export function riwayatBaru(batas = 50) {
    const mundur = []
    const maju = []

    return {
        simpan(sekarang) {
            mundur.push(structuredClone(sekarang))
            mundur.splice(0, Math.max(0, mundur.length - batas))
            maju.length = 0
        },
        urungkan(sekarang) {
            if (! mundur.length) return null
            maju.push(structuredClone(sekarang))

            return mundur.pop()
        },
        ulangi(sekarang) {
            if (! maju.length) return null
            mundur.push(structuredClone(sekarang))

            return maju.pop()
        },
        get bisaUrungkan() {
            return mundur.length > 0
        },
        get bisaUlangi() {
            return maju.length > 0
        },
        kosongkan() {
            mundur.length = 0
            maju.length = 0
        },
    }
}

// Sama dengan perapian nama ruang di susunJadwal, karena itulah yang dikirim.
function rapikanNama(teks) {
    return teks.trim().replace(/\s+/g, ' ')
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
// Kelas atau bagian yang ruang dan sesinya sama digabung, karena server menolak dua jadwal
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

            const ruangan = rapikanNama(ruang[satu.id] ?? '')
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
// ruang. Urutan server (jam mulai, lalu nama ruang) dipertahankan. Hari dan
// kelompok yang kosong sesudah disaring dibuang.
//
// Satu kelompok satu jam mulai sejak 29 November 2026, sama dengan nomor Sesi.
// `sesi` per hari dipakai kepala kartu yang terlipat.
//
// Isi kartu yang dibuka satu tabel per jenjang lewat `jenjang`, mengikuti
// contoh desain pemilik produk 29 November 2026: tiap sesi satu baris, tiap
// mapel di dalamnya satu baris yang dibuka untuk melihat ruangnya, dan jeda di
// antara sesi yang berjarak. Jenjangnya jenjang kelas siswa, dari `isi` yang
// satu butir per mapel per jenjang. Siswa tanpa kelas dan ruang tanpa siswa
// masuk tabel Lainnya. Ruang campur muncul di tiap mapel dan jenjangnya dengan
// kelas dan siswa miliknya saja, dan `bersama` menyebut isi lain di ruang itu.
// Cari dicocokkan per pasangan ruang dan isi, jadi cari Kristen tidak ikut
// menampilkan ruang campur di bawah Agama Islam.
//
// `warna` satu peta per hari dari mapel yang paralel di tabel manapun, supaya
// titik di kepala kartu, keterangan warna, baris mapel, dan Bersama sama.
export function susunJadwalHari(daftar, { cari = '', tanpaPengawas = false } = {}) {
    const kata = cari.trim().toLowerCase()
    const memuat = (...teks) => kata === '' || teks.some((satu) => satu.toLowerCase().includes(kata))
    const cocok = (jadwal) => (! tanpaPengawas || tanpaPengawasBelumDitutup(jadwal))
        && memuat(jadwal.ruangan, ...jadwal.mapel, ...(jadwal.kelas ?? []).map((satu) => satu.nama))

    // Ruang tanpa siswa satu pasangan tanpa mapel.
    const pasangan = (jadwal) => (jadwal.isi?.length
        ? jadwal.isi.filter((isi) => memuat(jadwal.ruangan, isi.mapel, ...isi.kelas.map((satu) => satu.nama)))
        : [null])

    const berjalan = (jadwal) => jadwal.status === 'berjalan' && ! jadwal.waktu_habis
    const hari = new Map()

    for (const jadwal of daftar.filter(cocok)) {
        if (! hari.has(jadwal.tanggal)) {
            hari.set(jadwal.tanggal, {
                tanggal: jadwal.tanggal,
                hari: jadwal.hari,
                ubin: ubinTanggal(jadwal.hari),
                // Ruang dihitung lewat namanya dan siswa lewat nomornya, karena
                // satu ruang dan satu siswa muncul di beberapa sesi sehari.
                namaRuang: new Set(),
                idSiswa: new Set(),
                tanpaPengawas: 0,
                berjalan: false,
                selesai: true,
                sesi: new Map(),
                jenjang: new Map(),
            })
        }

        const satuHari = hari.get(jadwal.tanggal)
        const [jamMulai, jamSelesai] = jadwal.jam.split(' - ')

        if (! satuHari.sesi.has(jadwal.mulai)) {
            satuHari.sesi.set(jadwal.mulai, { kunci: jadwal.mulai, mulai: jadwal.mulai, nomor_sesi: jadwal.nomor_sesi, jamMulai, jamSelesai, mapel: new Set(), ruang: [], siswa: 0, tanpaPengawas: 0, selesai: true })
        }

        const sesi = satuHari.sesi.get(jadwal.mulai)

        // Jam ditulis HH:MM, jadi dibandingkan sebagai teks.
        if (jamSelesai > sesi.jamSelesai) {
            sesi.jamSelesai = jamSelesai
        }

        jadwal.mapel.forEach((satu) => sesi.mapel.add(satu))
        sesi.ruang.push(jadwal)
        sesi.siswa += jadwal.jumlah_peserta
        sesi.tanpaPengawas += tanpaPengawasBelumDitutup(jadwal) ? 1 : 0
        sesi.selesai = sesi.selesai && jadwal.status === 'ditutup'
        satuHari.namaRuang.add(jadwal.ruangan)
        satuHari.tanpaPengawas += tanpaPengawasBelumDitutup(jadwal) ? 1 : 0
        satuHari.berjalan = satuHari.berjalan || berjalan(jadwal)
        satuHari.selesai = satuHari.selesai && jadwal.status === 'ditutup'

        for (const isi of pasangan(jadwal)) {
            const tingkat = isi?.tingkat ?? null
            const mapel = isi?.mapel ?? null

            if (! satuHari.jenjang.has(tingkat)) {
                satuHari.jenjang.set(tingkat, { tingkat, sesi: new Map(), kelas: new Map(), namaRuang: new Set(), idSiswa: new Set(), kosong: new Set() })
            }

            const tabel = satuHari.jenjang.get(tingkat)

            if (! tabel.sesi.has(jadwal.mulai)) {
                tabel.sesi.set(jadwal.mulai, { kunci: tingkat + '|' + jadwal.mulai, mulai: jadwal.mulai, nomor_sesi: jadwal.nomor_sesi, jamMulai, jamSelesai, ruang: new Map(), ujian: new Map() })
            }

            const baris = tabel.sesi.get(jadwal.mulai)

            if (jamSelesai > baris.jamSelesai) {
                baris.jamSelesai = jamSelesai
            }

            if (! baris.ujian.has(mapel)) {
                baris.ujian.set(mapel, { mapel, ruang: [], siswa: 0, tanpaPengawas: 0, berjalan: false, selesai: true })
            }

            const ujian = baris.ujian.get(mapel)
            const siswa = isi?.siswa ?? jadwal.jumlah_peserta

            ujian.ruang.push({
                ...jadwal,
                kelas: isi?.kelas ?? jadwal.kelas ?? [],
                siswa,
                bersama: (jadwal.isi ?? []).filter((lain) => lain !== isi).map((lain) => ({
                    mapel: lain.mapel,
                    label: lain.label + (lain.tingkat !== null && lain.tingkat !== tingkat ? ' ' + (ROMAWI[lain.tingkat] ?? lain.tingkat) : ''),
                    siswa: lain.siswa,
                })),
            })
            ujian.siswa += siswa
            ujian.tanpaPengawas += tanpaPengawasBelumDitutup(jadwal) ? 1 : 0
            ujian.berjalan = ujian.berjalan || berjalan(jadwal)
            ujian.selesai = ujian.selesai && jadwal.status === 'ditutup'
            baris.ruang.set(jadwal.id, jadwal)
            tabel.namaRuang.add(jadwal.ruangan)
            isi?.siswa_id.forEach((id) => {
                tabel.idSiswa.add(id)
                satuHari.idSiswa.add(id)
            })

            if (tanpaPengawasBelumDitutup(jadwal)) {
                tabel.kosong.add(jadwal.id)
            }

            // Tabel kelas kali jam: tiap kelas satu baris, tiap jam mulai satu
            // kolom. Kelas yang dibagi dua ruang mendapat dua isi di satu sel.
            // Ruang tanpa kelas masuk baris tanpa nama.
            const kelasIsi = isi?.kelas?.length ? isi.kelas : [{ nama: null, siswa }]

            for (const kelas of kelasIsi) {
                if (! tabel.kelas.has(kelas.nama)) {
                    tabel.kelas.set(kelas.nama, { nama: kelas.nama, sel: new Map() })
                }

                const sel = tabel.kelas.get(kelas.nama).sel

                sel.set(jadwal.mulai, [...(sel.get(jadwal.mulai) ?? []), {
                    id: jadwal.id,
                    mapel,
                    ruangan: jadwal.ruangan,
                    siswa: kelas.siswa,
                    status: jadwal.status,
                    waktu_habis: jadwal.waktu_habis,
                    tanpaPengawas: tanpaPengawasBelumDitutup(jadwal),
                    // Hanya dikirim beranda Pengawasan operator, untuk isi
                    // sel tabel pantau sejak 2 Desember 2026.
                    pengawas: jadwal.pengawas,
                    token: jadwal.token ?? null,
                    ringkasan: jadwal.ringkasan ?? {},
                    terkunci: jadwal.terkunci ?? 0,
                }])
            }
        }
    }

    // Kelas di tiap ruang urut nama, lalu ruang urut kelas pertamanya sejak 28
    // November 2026, karena kolom pertama daftar adalah kelas. Ruang tanpa
    // siswa paling akhir.
    const banding = (a, b) => a.localeCompare(b, 'id', { numeric: true, sensitivity: 'base' })
    const urutKelas = (jadwal) => ({ ...jadwal, kelas: [...(jadwal.kelas ?? [])].sort((a, b) => banding(a.nama, b.nama)) })
    const kelasPertama = (jadwal) => jadwal.kelas[0]?.nama ?? null
    const urutRuang = (a, b) => {
        if (kelasPertama(a) === null || kelasPertama(b) === null) {
            return (kelasPertama(a) === null) - (kelasPertama(b) === null)
        }

        return banding(kelasPertama(a), kelasPertama(b))
    }

    // Mapel urut abjad, ruang tanpa siswa paling akhir. Jenjang urut angka,
    // Lainnya paling akhir.
    const urutNull = (a, b, lalu) => (a === null || b === null ? (a === null) - (b === null) : lalu(a, b))
    const menit = (jam) => Number(jam.slice(0, 2)) * 60 + Number(jam.slice(3, 5))

    return [...hari.values()].map((satu) => {
        const jenjang = [...satu.jenjang.values()]
            .sort((a, b) => urutNull(a.tingkat, b.tingkat, (x, y) => x - y))
            .map(({ sesi, kelas, namaRuang, idSiswa, kosong, ...tabel }) => {
                const daftarSesi = [...sesi.values()].map(({ jamMulai, jamSelesai, ruang: ruangSesi, ujian, ...baris }, urut, semua) => {
                    const sebelumnya = semua[urut - 1]
                    const jeda = sebelumnya ? menit(jamMulai) - menit(sebelumnya.jamSelesai) : 0

                    return {
                        ...baris,
                        jamMulai,
                        jamSelesai,
                        jam: jamMulai + ' - ' + jamSelesai,
                        menit: menit(jamSelesai) - menit(jamMulai),
                        jeda: jeda > 0 ? { menit: jeda, jam: sebelumnya.jamSelesai + ' - ' + jamMulai } : null,
                        ruang: [...ruangSesi.values()],
                        ujian: [...ujian.values()]
                            .sort((a, b) => urutNull(a.mapel, b.mapel, banding))
                            .map((isi) => ({ ...isi, ruang: isi.ruang.map(urutKelas).sort(urutRuang) })),
                    }
                })

                return {
                    ...tabel,
                    nama: tabel.tingkat === null ? 'Lainnya' : 'Kelas ' + (ROMAWI[tabel.tingkat] ?? tabel.tingkat),
                    ruang: namaRuang.size,
                    siswa: idSiswa.size,
                    tanpaPengawas: kosong.size,
                    jam: daftarSesi[0].jamMulai + ' - ' + daftarSesi.reduce((akhir, baris) => (baris.jamSelesai > akhir ? baris.jamSelesai : akhir), ''),
                    // Mapel yang diujikan bersamaan di satu sesi jenjang ini.
                    paralel: [...new Set(daftarSesi.filter((baris) => baris.ujian.filter((isi) => isi.mapel).length > 1)
                        .flatMap((baris) => baris.ujian.map((isi) => isi.mapel)).filter(Boolean))],
                    sesi: daftarSesi.map(({ jamMulai, jamSelesai, ...baris }) => baris),
                    // Satu baris per kelas urut nama, sel berkunci jam mulai
                    // kolomnya. siswa adalah isi kelas terbesar di satu jam.
                    kelas: [...kelas.values()]
                        .sort((a, b) => urutNull(a.nama, b.nama, banding))
                        .map((baris) => ({
                            nama: baris.nama,
                            siswa: Math.max(...[...baris.sel.values()].map((isi) => isi.reduce((jumlah, satu) => jumlah + satu.siswa, 0))),
                            sel: Object.fromEntries([...baris.sel].map(([mulai, isi]) => [mulai, isi.sort((a, b) => urutNull(a.mapel, b.mapel, banding))])),
                        })),
                }
            })

        return {
            ...satu,
            ruang: satu.namaRuang.size,
            siswa: satu.idSiswa.size,
            // Untuk Ringkasan, yang menggabung semua hari yang tampil.
            namaRuang: [...satu.namaRuang],
            idSiswa: [...satu.idSiswa],
            sesi: [...satu.sesi.values()].map(({ jamMulai, jamSelesai, ...sesi }) => ({
                ...sesi,
                jam: jamMulai + ' - ' + jamSelesai,
                mapel: [...sesi.mapel].sort(banding),
                ruang: sesi.ruang.map(urutKelas).sort(urutRuang),
            })),
            jenjang,
            warna: Object.fromEntries([...new Set(jenjang.flatMap((tabel) => tabel.paralel))].map((mapel, urut) => [mapel, urut])),
        }
    })
}

// Mapel yang diujikan bersamaan, misalnya Agama Islam dan Agama Kristen,
// mendapat satu warna titik per hari dari `warna` di susunJadwalHari, dipakai
// kepala kartu, keterangan warna tabel, isi sel, dan tulisan Bersama.
// Keputusan pemilik produk 29 November 2026. Empat warna pertama sama dengan
// warna sesi di Jadwalkan ujian, tanpa hijau dan merah, dan nama mapelnya
// selalu tertulis. Mapel yang tidak paralel tanpa titik. Dipakai Jadwal ujian
// dan beranda Pengawasan.
const TITIK = ['bg-merek-700', 'bg-orange-500', 'bg-cyan-600', 'bg-slate-500', 'bg-violet-600', 'bg-pink-500']

export function titikMapel(hari, mapel) {
    return mapel in hari.warna ? TITIK[hari.warna[mapel] % TITIK.length] : null
}

// Lama sesi dan jeda, misalnya 45 menit atau 1 jam 30 menit.
export function lamaWaktu(menit) {
    const jam = Math.floor(menit / 60)
    const sisa = menit % 60

    return [jam ? jam + ' jam' : '', sisa || ! jam ? sisa + ' menit' : ''].filter(Boolean).join(' ')
}

// Kalender kecil di kartu hari, misalnya Rab, 2, Des, dipotong dari tulisan
// hari server yang bentuknya tetap 'l, j F Y' (Rabu, 2 Desember 2026).
function ubinTanggal(hari) {
    const [nama, sisa = ''] = hari.split(', ')
    const [tanggal = '', bulan = ''] = sisa.split(' ')

    return { hari: nama.slice(0, 3), tanggal, bulan: bulan.slice(0, 3) }
}

// Ujian yang bisa dibatalkan dari satu kelompok sesi, satu butir per paket.
// Jumlah siswa dan ruangnya dihitung dari seluruh daftar pada jam itu, bukan
// hanya ruang yang lolos saringan, karena server membatalkan semua ruangnya.
// Dari tabel jenjang hanya paket jenjang itu atau paket tanpa jenjang, supaya
// ruang campur dua jenjang tidak menawarkan paket jenjang lain.
export function ujianDiSesi(daftar, sesi, tingkat = null) {
    const jenjangCocok = (paket) => tingkat === null || paket.tingkat == null || paket.tingkat === tingkat
    const dipakai = new Set(sesi.ruang.flatMap((jadwal) => jadwal.paket.filter(jenjangCocok).map((paket) => paket.id)))
    const ujian = new Map()

    for (const jadwal of daftar) {
        if (jadwal.mulai !== sesi.mulai) continue

        for (const paket of jadwal.paket) {
            if (! dipakai.has(paket.id)) continue

            if (! ujian.has(paket.id)) {
                ujian.set(paket.id, { id: paket.id, nama: paket.nama, siswa: 0, ruang: 0 })
            }

            ujian.get(paket.id).siswa += paket.siswa
            ujian.get(paket.id).ruang += 1
        }
    }

    return [...ujian.values()]
}

// Ruang yang sudah ditutup tidak butuh pengawas lagi.
function tanpaPengawasBelumDitutup(jadwal) {
    return ! jadwal.pengawas && jadwal.status !== 'ditutup'
}

export function jumlahTanpaPengawas(daftar) {
    return daftar.filter(tanpaPengawasBelumDitutup).length
}

// Paket di langkah Ujian Jadwalkan ujian, satu kelompok per jenjang supaya
// operator melihat satu jenjang sekali tampil, keputusan pemilik produk 27
// November 2026. Paket tanpa jenjang (paket lama dan simulasi campur jenjang)
// di kelompok Lainnya paling akhir. Paket yang siswanya sudah dijadwalkan
// semua turun ke bawah kelompoknya, urutan server tetap di antara sesamanya.
// Judulnya nama mapel. Kalau mapel itu ada dua di kelompoknya, ditambah jurusan
// atau agamanya (Dasar Program Keahlian · DKV), atau nama paket kalau itu pun
// kembar, misalnya UTS dan UAS Matematika yang sama sama terkunci.
//
// Tiap jenjang dipilah lagi jadi Umum, Jurusan, Agama lewat `kategori`, pilihan
// pemilik produk 28 November 2026, karena satu jenjang SMK masih belasan baris.
// Hanya kategori yang berisi. `paket` rata tetap ada untuk pencarian.
const KATEGORI = [['umum', 'Umum'], ['jurusan', 'Jurusan'], ['agama', 'Agama']]

function kategoriPaket(paket) {
    if (paket.agama) {
        return 'agama'
    }

    return paket.jurusan ? 'jurusan' : 'umum'
}

// Pembuat judul untuk paket satu jenjang, dipakai Jadwalkan ujian dan Jadwal
// susulan.
function judulPaket(daftar) {
    const lengkap = (butir) => [butir.mapel, butir.jurusan ?? butir.agama].filter(Boolean).join(' · ')
    const kembar = (semua, nama) => semua.filter((lain) => lain === nama).length > 1
    const mapel = daftar.map((butir) => butir.mapel)
    const sebutan = daftar.map(lengkap)

    return (butir) => {
        if (! kembar(mapel, butir.mapel)) {
            return butir.mapel
        }

        return kembar(sebutan, lengkap(butir)) ? butir.nama : lengkap(butir)
    }
}

export function kelompokPaket(paket) {
    const jenjang = new Map()

    for (const satu of paket) {
        const kunci = satu.tingkat_angka ?? null

        if (! jenjang.has(kunci)) {
            jenjang.set(kunci, { kunci, nama: kunci === null ? 'Lainnya' : satu.tingkat, paket: [] })
        }

        const sudah = new Set(satu.sudah_dijadwalkan)
        const siswa = satu.kelas.flatMap((kelas) => kelas.siswa)
        const terjadwal = siswa.filter((orang) => sudah.has(orang.id)).length

        jenjang.get(kunci).paket.push({
            ...satu,
            jumlah_siswa: siswa.length,
            terjadwal,
            penuh: siswa.length > 0 && terjadwal === siswa.length,
        })
    }

    return [...jenjang.values()]
        .sort((a, b) => (a.kunci ?? Infinity) - (b.kunci ?? Infinity))
        .map((satu) => {
            const judul = judulPaket(satu.paket)
            const daftar = satu.paket
                .map((butir) => ({ ...butir, judul: judul(butir), kategori: kategoriPaket(butir) }))
                .sort((a, b) => a.penuh - b.penuh)

            return {
                ...satu,
                paket: daftar,
                kategori: KATEGORI
                    .map(([kunci, nama]) => ({ kunci, nama, paket: daftar.filter((butir) => butir.kategori === kunci) }))
                    .filter((butir) => butir.paket.length > 0),
            }
        })
}

// Jadwal susulan per jenjang, keputusan pemilik produk 7 Desember 2026:
// operator memilih jenjang, lalu semua siswa yang tidak datang beserta semua
// ujiannya terpilih sendiri. Satu baris per siswa. Urutan ujian tiap siswa
// adalah urutan paket dari server (paling banyak tidak datang dulu), sama
// untuk semua siswa, dan itulah urutan pengerjaannya. Paket
// yang belum punya siswa tidak datang, biasanya ujian yang belum digelar,
// tidak ikut. Judul mapel kembar dibedakan per jenjang lewat judulPaket.
export function siswaSusulan(paket) {
    const judul = new Map()

    for (const kunci of new Set(paket.map((satu) => satu.tingkat_angka ?? null))) {
        const sejenjang = paket.filter((satu) => (satu.tingkat_angka ?? null) === kunci)
        const tulis = judulPaket(sejenjang)

        sejenjang.forEach((satu) => judul.set(satu.id, tulis(satu)))
    }

    const baris = new Map()

    for (const satu of paket.filter((butir) => butir.tidak_datang > 0)) {
        for (const siswa of satu.siswa) {
            if (! baris.has(siswa.id)) {
                baris.set(siswa.id, {
                    id: siswa.id,
                    nama: siswa.nama,
                    kelas: siswa.kelas,
                    tingkat: satu.tingkat_angka ?? null,
                    jenjang: satu.tingkat_angka ? satu.tingkat : 'Lainnya',
                    tidakDatang: false,
                    ujian: [],
                })
            }

            const isi = baris.get(siswa.id)

            isi.tidakDatang ||= siswa.tidak_datang
            isi.ujian.push({ paket_id: satu.id, judul: judul.get(satu.id), tidak_datang: siswa.tidak_datang })
        }
    }

    return [...baris.values()].sort((a, b) => a.kelas.localeCompare(b.kelas, 'id', { numeric: true })
        || a.nama.localeCompare(b.nama, 'id'))
}

// Rekap siswa yang belum ujian satu jenjang untuk ditempel di WhatsApp,
// keputusan pemilik produk 7 Desember 2026. Satu nomor per siswa, urut kelas
// lalu nama, dengan mapel yang belum dikerjakannya menjorok di bawahnya
// menurut urutan server. Sebutan ujian hanya ditulis kalau semua paket
// jenjang itu satu jenis, lewat sebut dari halaman, karena sebutUjian membaca
// props Inertia. Null kalau tidak ada siswa yang belum ujian.
export function rekapSusulan(paket, tingkat, sebut = (jenis) => jenis) {
    const isi = paket.filter((satu) => (satu.tingkat_angka ?? null) === tingkat)
    const judul = judulPaket(isi)
    const siswa = new Map()
    const ujian = new Set()

    for (const satu of isi) {
        for (const orang of satu.siswa.filter((butir) => butir.tidak_datang)) {
            if (! siswa.has(orang.id)) {
                siswa.set(orang.id, { nama: orang.nama, kelas: orang.kelas, mapel: [] })
            }

            siswa.get(orang.id).mapel.push(judul(satu))
            ujian.add(satu.id)
        }
    }

    if (siswa.size === 0) {
        return null
    }

    const jenis = new Set(isi.filter((satu) => satu.tidak_datang > 0).map((satu) => satu.jenis_ujian))
    const nama = tingkat === null ? 'Lainnya' : isi[0].tingkat
    const baris = ['*SISWA BELUM UJIAN ' + (jenis.size === 1 ? sebut([...jenis][0]) + ' - ' : '- ') + nama.toUpperCase() + '*', '']

    const urut = [...siswa.values()]
        .sort((a, b) => a.kelas.localeCompare(b.kelas, 'id', { numeric: true }) || a.nama.localeCompare(b.nama, 'id'))

    urut.forEach((orang, nomor) => {
        baris.push((nomor + 1) + '. *' + orang.nama + '* - ' + orang.kelas)
        orang.mapel.forEach((mapel) => baris.push('     • ' + mapel))
    })

    baris.push('', 'Jumlah: ' + siswa.size + ' siswa, ' + ujian.size + ' ujian')

    return baris.join('\n')
}

// Siswa yang bolong beberapa ujian mengerjakannya satu per satu di jadwal
// susulan yang sama dan langsung lanjut, keputusan pemilik produk 7 Desember
// 2026. Dari [{ nama, durasi: [menit tiap ujian menurut urutan] }]:
// - terlama: siswa yang paling lama selesai kalau semua dikerjakan penuh,
//   untuk mengisi jam selesai sendiri.
// - mulaiTerakhir: siswa yang ujian terakhirnya paling lambat bisa dimulai.
//   Jam selesai tidak boleh sebelum itu, kembar dengan simpanSusulan.
export function lamaSusulan(siswa) {
    let terlama = null
    let mulaiTerakhir = null

    for (const satu of siswa) {
        const menit = satu.durasi.reduce((jumlah, butir) => jumlah + butir, 0)
        const terakhir = menit - (satu.durasi.at(-1) ?? 0)

        if (! terlama || menit > terlama.menit) {
            terlama = { nama: satu.nama, jumlah: satu.durasi.length, menit }
        }

        if (! mulaiTerakhir || terakhir > mulaiTerakhir.menit) {
            mulaiTerakhir = { nama: satu.nama, menit: terakhir }
        }
    }

    return { terlama, mulaiTerakhir }
}
