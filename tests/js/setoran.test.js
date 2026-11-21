import { describe, expect, it } from 'vitest'
import { durasiUntuk, hitungKertas, ringkas, saring, tulisDurasi, urutkan } from '../../resources/js/setoran.js'

// Papan setoran soal. Operator memakainya untuk mencari guru yang harus
// ditagih, jadi yang dijaga di sini adalah urutan dan penyaringnya.
const TAGIHAN = [
    { guru: 'Budi', mapel: 'Matematika', paket: 'UAS Matematika', jenis_ujian: 'UAS', tingkat: 'Kelas IX', tingkat_angka: 9, jumlah_soal: 30, minimal: 30, kurang: 0, status: 'sudah' },
    { guru: 'Ani', mapel: 'Fisika', paket: 'UAS Fisika', jenis_ujian: 'UAS', tingkat: 'Kelas XII', tingkat_angka: 12, jumlah_soal: 0, minimal: 25, kurang: 25, status: 'belum' },
    { guru: 'Candra', mapel: 'Kimia', paket: 'UTS Kimia', jenis_ujian: 'UTS', tingkat: 'Kelas VII', tingkat_angka: 7, jumlah_soal: 12, minimal: 20, kurang: 8, status: 'sebagian' },
]

describe('menyaring papan setoran', () => {
    it('tanpa penyaring apapun semuanya ikut', () => {
        expect(saring(TAGIHAN)).toHaveLength(3)
    })

    it('status dan jenis ujian bisa dipakai bersamaan', () => {
        expect(saring(TAGIHAN, { status: 'belum' }).map((satu) => satu.guru)).toEqual(['Ani'])
        expect(saring(TAGIHAN, { jenis: 'UTS' }).map((satu) => satu.guru)).toEqual(['Candra'])
        expect(saring(TAGIHAN, { status: 'belum', jenis: 'UTS' })).toHaveLength(0)
    })

    it('kotak cari membaca nama guru, mapel, dan nama paket tanpa peduli huruf besar', () => {
        expect(saring(TAGIHAN, { cari: 'bud' }).map((satu) => satu.guru)).toEqual(['Budi'])
        expect(saring(TAGIHAN, { cari: 'KIMIA' }).map((satu) => satu.guru)).toEqual(['Candra'])
        expect(saring(TAGIHAN, { cari: 'uas ' }).map((satu) => satu.guru)).toEqual(['Budi', 'Ani'])
        expect(saring(TAGIHAN, { cari: '   ' })).toHaveLength(3)
    })

    it('jenjang menyaring lewat angkanya dan bisa digabung penyaring lain', () => {
        expect(saring(TAGIHAN, { jenjang: 12 }).map((satu) => satu.guru)).toEqual(['Ani'])
        expect(saring(TAGIHAN, { jenjang: 12, status: 'sudah' })).toHaveLength(0)
        expect(saring(TAGIHAN, { cari: 'kelas ix' }).map((satu) => satu.guru)).toEqual(['Budi'])
    })
})

describe('mengurutkan papan setoran', () => {
    it('kolom angka diurutkan sebagai angka, bukan tulisan', () => {
        expect(urutkan(TAGIHAN, 'kurang').map((satu) => satu.kurang)).toEqual([0, 8, 25])
        expect(urutkan(TAGIHAN, 'kurang', false).map((satu) => satu.kurang)).toEqual([25, 8, 0])
    })

    it('status diurutkan menurut artinya, bukan abjad', () => {
        expect(urutkan(TAGIHAN, 'status').map((satu) => satu.status)).toEqual(['belum', 'sebagian', 'sudah'])
    })

    it('jenjang diurutkan menurut angkanya, bukan tulisan romawinya', () => {
        expect(urutkan(TAGIHAN, 'tingkat_angka').map((satu) => satu.tingkat)).toEqual(['Kelas VII', 'Kelas IX', 'Kelas XII'])
    })

    it('kolom tulisan diurutkan menurut abjad', () => {
        expect(urutkan(TAGIHAN, 'guru').map((satu) => satu.guru)).toEqual(['Ani', 'Budi', 'Candra'])
    })

    it('tidak mengubah daftar aslinya', () => {
        urutkan(TAGIHAN, 'guru')

        expect(TAGIHAN[0].guru).toBe('Budi')
    })
})

// Angka di atas tabel dihitung di layar, bukan di server, supaya ikut
// pilihan jenis ujian. Hitungan per keadaan adalah isi pil penyaring.
describe('meringkas papan setoran', () => {
    it('menghitung soal terkumpul terhadap target dan paket per keadaan', () => {
        expect(ringkas(TAGIHAN)).toEqual({
            terkumpul: 42,
            target: 75,
            jumlah: { semua: 3, belum: 1, sebagian: 1, sudah: 1 },
        })
    })

    // Sama dengan beranda operator. Satu paket yang kelebihan soal tidak
    // boleh menutupi paket lain yang masih kosong.
    it('soal yang melebihi target tidak ikut dihitung', () => {
        const lebih = { ...TAGIHAN[0], jumlah_soal: 40 }

        expect(ringkas([lebih, TAGIHAN[1]])).toMatchObject({ terkumpul: 30, target: 55 })
    })

    // Sejak 22 November 2026 mapel tiap jenjang yang belum ada paketnya ikut
    // jadi baris, dari SetoranSoal::belumAdaPaket. Persennya ikut turun.
    it('mapel yang belum ada paketnya menambah target dan Belum setor', () => {
        const kosong = { guru: null, mapel: 'Sejarah', paket: null, tanpa_paket: true, jenis_ujian: 'UAS', tingkat: 'Kelas X', tingkat_angka: 10, jumlah_soal: 0, minimal: 25, kurang: 25, status: 'belum' }

        expect(ringkas([...TAGIHAN, kosong])).toEqual({
            terkumpul: 42,
            target: 100,
            jumlah: { semua: 4, belum: 2, sebagian: 1, sudah: 1 },
        })
        expect(saring([...TAGIHAN, kosong], { cari: 'sejarah' })).toEqual([kosong])
    })

    it('daftar kosong tidak membuat angka aneh', () => {
        expect(ringkas([])).toEqual({ terkumpul: 0, target: 0, jumlah: { semua: 0, belum: 0, sebagian: 0, sudah: 0 } })
    })
})

// Perkiraan kertas yang dihemat, lebih akurat sejak 21 November 2026: soal
// yang dikerjakan siswa 10 per lembar, satu lembar jawaban, tambah satu tiap
// 5 esai.
describe('kertas kalau dicetak', () => {
    it('40 soal untuk 100 siswa jadi 400 lembar soal dan 100 lembar jawaban', () => {
        expect(hitungKertas([{ jumlah_soal: 40, minimal: 40, siswa: 100 }])).toMatchObject({ soal: 400, jawaban: 100, total: 500 })
    })

    it('soal pengacak tidak dicetak', () => {
        expect(hitungKertas([{ jumlah_soal: 30, target: 30, dikerjakan: 25, siswa: 2 }]).soal).toBe(6)
    })

    it('dasarnya target, jadi paket yang belum disetor sudah terhitung', () => {
        expect(hitungKertas([{ jumlah_soal: 0, minimal: 30, siswa: 10 }]).total).toBe(40)
    })

    it('esai menambah lembar jawaban tiap 5 soal', () => {
        expect(hitungKertas([{ target: 20, esai: 6, siswa: 10 }]).jawaban).toBe(30)
    })

    it('terhemat dari siswa yang sudah mengumpulkan, paling banyak siswa sasaran', () => {
        expect(hitungKertas([{ target: 20, siswa: 10, selesai: 4 }]).terhemat).toBe(12)
        expect(hitungKertas([{ target: 20, siswa: 10, selesai: 15 }]).terhemat).toBe(30)
    })

    it('dipisah per jenis ujian dan paket tanpa target dilewati', () => {
        expect(hitungKertas([
            { jenis_ujian: 'UTS', target: 20, siswa: 10 },
            { jenis_ujian: 'UAS', target: 40, siswa: 10 },
            { jenis_ujian: 'UAS', target: null, siswa: 10 },
        ]).perJenis).toEqual({ UTS: 30, UAS: 50 })
    })
})

// Keputusan pemilik produk 17 November 2026: durasi boleh berbeda per jenjang.
describe('durasi per jenjang', () => {
    const KETENTUAN = { durasi_menit: 45, durasi_per_tingkat: { 11: 30 } }

    it('jenjang yang ditulis memakai angkanya sendiri, yang lain ikut durasi umum', () => {
        expect(durasiUntuk(KETENTUAN, 11)).toBe(30)
        expect(durasiUntuk(KETENTUAN, 10)).toBe(45)
        expect(durasiUntuk({ durasi_menit: 45, durasi_per_tingkat: null }, 11)).toBe(45)
        expect(durasiUntuk(undefined, 11)).toBeNull()
    })

    it('kotak durasi menyebut jenjang yang berbeda saja', () => {
        expect(tulisDurasi(KETENTUAN)).toEqual(['45 menit', 'XI 30'])
        expect(tulisDurasi({ durasi_menit: 45, durasi_per_tingkat: { 12: 60, 10: 45 } })).toEqual(['45 menit', 'XII 60'])
        expect(tulisDurasi({ durasi_menit: null, durasi_per_tingkat: { 11: 30 } })).toEqual(['XI 30'])
        expect(tulisDurasi({ durasi_menit: null, durasi_per_tingkat: null })).toEqual([])
    })
})
