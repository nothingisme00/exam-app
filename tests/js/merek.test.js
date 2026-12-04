import { describe, expect, it, vi } from 'vitest'
import { nextTick, ref } from 'vue'
import { ikonTab, ikutiMerek, pasangMerek, singkatan } from '../../resources/js/merek.js'

// Vue lengkap menolak dimuat di atas dokumen palsu dari persiapan.js. Yang
// dipakai hanya reaktivitas dan watch, jadi cukup intinya.
vi.mock('vue', () => import('@vue/runtime-core'))

function dokumenPalsu(warna = 'biru', judul = 'Ujian Sekolah') {
    const ikon = { href: '' }
    const palet = { biru: '#2a62b8', ungu: '#7e22ce' }
    const dokumen = {
        documentElement: { dataset: { warna } },
        title: judul,
        ikon,
        querySelector: (pemilih) => (pemilih === 'link[rel="icon"]' ? ikon : null),
        defaultView: {
            getComputedStyle: (elemen) => ({
                getPropertyValue: () => ` ${palet[elemen.dataset.warna]}`,
            }),
        },
    }

    return dokumen
}

function isiSvg(alamat) {
    return decodeURIComponent(alamat.replace('data:image/svg+xml,', ''))
}

// Masuk dan keluar tidak memuat ulang halaman. Tanpa ini, orang yang masuk
// dari layar masuk yang polos tetap melihat biru dan judul tab bawaan sampai
// halamannya dimuat ulang sendiri.
describe('merek sekolah saat pindah halaman', () => {
    it('mengganti warna dan judul tab sesuai sekolah yang sedang dibuka', () => {
        const dokumen = dokumenPalsu()

        pasangMerek({ warna: 'ungu', aplikasi: 'CBT SMK Uji' }, dokumen)

        expect(dokumen.documentElement.dataset.warna).toBe('ungu')
        expect(dokumen.title).toBe('CBT SMK Uji')
    })

    // Operator yang menyimpan warna baru kembali ke alamat yang sama, dan
    // Inertia tidak memicu peristiwa navigate untuk itu. Warnanya harus tetap
    // berganti tanpa menunggu halaman dimuat ulang.
    it('mengikuti merek yang berganti tanpa pindah alamat', async () => {
        const dokumen = dokumenPalsu('biru', 'SMK Uji')
        const halaman = ref({ merek: { warna: 'biru', aplikasi: 'SMK Uji' } })

        ikutiMerek(() => halaman.value.merek, dokumen)
        halaman.value = { merek: { warna: 'ungu', aplikasi: 'CBT SMK Uji', logo: '/storage/logo/baru.webp' } }
        await nextTick()

        expect(dokumen.documentElement.dataset.warna).toBe('ungu')
        expect(dokumen.title).toBe('CBT SMK Uji')
        expect(dokumen.ikon.href).toBe('/storage/logo/baru.webp')
    })

    // Bulatan huruf hanya bisa digambar di browser, jadi halaman pertama
    // langsung dipasang tanpa menunggu merek berganti.
    it('memasang ikon tab di halaman pertama', () => {
        const dokumen = dokumenPalsu('ungu')

        ikutiMerek(() => ({ warna: 'ungu', aplikasi: 'CBT', nama: 'SMK Galang Insan Mandiri' }), dokumen)

        expect(isiSvg(dokumen.ikon.href)).toContain('fill="#7e22ce"')
        expect(isiSvg(dokumen.ikon.href)).toContain('>G</text>')
    })
})

describe('ikon tab', () => {
    it('memakai logo sekolah apa adanya', () => {
        expect(ikonTab({ logo: '/storage/logo/a.webp', nama: 'SMK Uji' }, '#2a62b8')).toBe('/storage/logo/a.webp')
    })

    it('tanpa logo jadi bulatan huruf awal berwarna sekolah', () => {
        const svg = isiSvg(ikonTab({ logo: null, nama: 'SMK Galang Insan Mandiri' }, '#7e22ce'))

        expect(svg).toContain('fill="#7e22ce"')
        expect(svg).toContain('>G</text>')
    })

    // Kalau kata jenjang tidak dilewati, semua SMK berhuruf S.
    it.each([
        ['SMKN 2 Bandung', '2'],
        ['MTs Al Hikmah', 'A'],
        ['sma negeri 1', '1'],
        ['SMK Swasta Galang Insan Mandiri', 'G'],
        ['Ujian Sekolah', 'U'],
        ['Smart School', 'S'],
    ])('%s berhuruf %s', (nama, huruf) => {
        expect(isiSvg(ikonTab({ nama }, '#2a62b8'))).toContain(`>${huruf}</text>`)
    })
})

// Ubin di kepala bilah samping staf, menggantikan tombol tiga garis sejak 4
// Desember 2026. Huruf pertama sampai tiga kata sesudah kata jenjang.
describe('singkatan sekolah', () => {
    it.each([
        ['SMKS Galang Insan Mandiri', 'GIM'],
        ['SMK Swasta Galang Insan Mandiri', 'GIM'],
        ['SMK Contoh', 'C'],
        ['SMKN 2 Bandung', '2B'],
        ['Ujian Sekolah', 'US'],
        ['Sekolah Menengah Kejuruan Bina Bangsa', 'SMK'],
        ['', ''],
    ])('%s jadi %s', (nama, hasil) => {
        expect(singkatan(nama)).toBe(hasil)
    })
})
