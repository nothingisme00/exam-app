import { describe, expect, it } from 'vitest'
import { saring, urutkan } from '../../resources/js/setoran.js'

// Papan setoran soal. Operator memakainya untuk mencari guru yang harus
// ditagih, jadi yang dijaga di sini adalah urutan dan penyaringnya.
const TAGIHAN = [
    { guru: 'Budi', mapel: 'Matematika', paket: 'UAS Matematika', jenis_ujian: 'UAS', jumlah_soal: 30, minimal: 30, kurang: 0, status: 'sudah' },
    { guru: 'Ani', mapel: 'Fisika', paket: 'UAS Fisika', jenis_ujian: 'UAS', jumlah_soal: 0, minimal: 25, kurang: 25, status: 'belum' },
    { guru: 'Candra', mapel: 'Kimia', paket: 'UTS Kimia', jenis_ujian: 'UTS', jumlah_soal: 12, minimal: 20, kurang: 8, status: 'sebagian' },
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
})

describe('mengurutkan papan setoran', () => {
    it('kolom angka diurutkan sebagai angka, bukan tulisan', () => {
        expect(urutkan(TAGIHAN, 'kurang').map((satu) => satu.kurang)).toEqual([0, 8, 25])
        expect(urutkan(TAGIHAN, 'kurang', false).map((satu) => satu.kurang)).toEqual([25, 8, 0])
    })

    it('status diurutkan menurut artinya, bukan abjad', () => {
        expect(urutkan(TAGIHAN, 'status').map((satu) => satu.status)).toEqual(['belum', 'sebagian', 'sudah'])
    })

    it('kolom tulisan diurutkan menurut abjad', () => {
        expect(urutkan(TAGIHAN, 'guru').map((satu) => satu.guru)).toEqual(['Ani', 'Budi', 'Candra'])
    })

    it('tidak mengubah daftar aslinya', () => {
        urutkan(TAGIHAN, 'guru')

        expect(TAGIHAN[0].guru).toBe('Budi')
    })
})
