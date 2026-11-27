import { describe, expect, it, vi } from 'vitest'
import { nextTick, ref } from 'vue'
import { bacaTema, ikutiTema, pasangTema, simpanTema } from '../../resources/js/tema.js'

// Sama dengan merek.test.js: cukup reaktivitas dan watch.
vi.mock('vue', () => import('@vue/runtime-core'))

// Kuki palsu yang meniru browser: menulis satu kuki menimpa yang namanya sama,
// dan max-age=0 menghapusnya.
function dokumenPalsu(kuki = '', protocol = 'https:') {
    const isi = new Map(kuki ? kuki.split('; ').map((satu) => satu.split('=')) : [])
    const tertulis = []

    return {
        tertulis,
        location: { protocol },
        documentElement: { dataset: {} },
        get cookie() {
            return [...isi].map(([nama, nilai]) => nama + '=' + nilai).join('; ')
        },
        set cookie(baris) {
            tertulis.push(baris)
            const [pasangan] = baris.split('; ')
            const [nama, nilai] = pasangan.split('=')

            if (baris.includes('max-age=0')) {
                isi.delete(nama)
            } else {
                isi.set(nama, nilai)
            }
        },
    }
}

describe('tema', () => {
    it('bawaannya terang', () => {
        expect(bacaTema(dokumenPalsu('lain=1'))).toBe(false)
    })

    it('gelap disimpan setahun dan terang menghapus kukinya', () => {
        const dokumen = dokumenPalsu()

        simpanTema(true, dokumen)
        expect(bacaTema(dokumen)).toBe(true)
        expect(dokumen.tertulis[0]).toContain('max-age=31536000')
        expect(dokumen.tertulis[0]).toContain('Secure')

        simpanTema(false, dokumen)
        expect(bacaTema(dokumen)).toBe(false)
    })

    it('tanpa Secure di http, supaya laptop di jaringan sekolah tetap bisa', () => {
        const dokumen = dokumenPalsu('', 'http:')

        simpanTema(true, dokumen)
        expect(dokumen.tertulis[0]).not.toContain('Secure')
    })

    it('hanya staf yang bisa gelap', () => {
        for (const peran of ['operator', 'guru', 'superadmin']) {
            const dokumen = dokumenPalsu()
            pasangTema(peran, true, dokumen)
            expect(dokumen.documentElement.dataset.tema).toBe('gelap')
        }

        for (const peran of ['siswa', 'pengawas', undefined]) {
            const dokumen = dokumenPalsu()
            dokumen.documentElement.dataset.tema = 'gelap'
            pasangTema(peran, true, dokumen)
            expect(dokumen.documentElement.dataset.tema).toBeUndefined()
        }
    })

    it('keluar dari akun staf yang gelap kembali terang di layar masuk', async () => {
        const dokumen = dokumenPalsu('tema=gelap')
        const pengguna = ref({ peran: 'operator' })

        ikutiTema(() => pengguna.value, dokumen)
        expect(dokumen.documentElement.dataset.tema).toBe('gelap')

        pengguna.value = null
        await nextTick()
        expect(dokumen.documentElement.dataset.tema).toBeUndefined()
    })
})
