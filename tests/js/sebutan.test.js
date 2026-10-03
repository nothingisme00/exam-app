import { describe, expect, it, vi } from 'vitest'

// Prop bersama dari server, bentuknya sama dengan TampilanSekolah::sebutan.
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { sebutan: { UTS: 'PTS', UAS: 'PAS' } } }),
}))

const { sebutUjian } = await import('../../resources/js/sebutan.js')

// Yang tersimpan di database tetap UTS dan UAS. Tanpa ini, sekolah yang
// menyebutnya PAS tetap membaca UAS di daftar paket dan rekap nilai.
describe('sebutan jenis ujian', () => {
    it('mengganti UTS dan UAS dengan sebutan sekolah', () => {
        expect(sebutUjian('UTS')).toBe('PTS')
        expect(sebutUjian('UAS')).toBe('PAS')
    })

    // TKA dihapus 27 September 2026, tetapi paket lamanya bisa masih ada.
    // Kolomnya teks bebas, jadi yang tidak dikenal tampil apa adanya.
    it('jenis lama di luar UTS dan UAS tetap tampil apa adanya', () => {
        expect(sebutUjian('TKA')).toBe('TKA')
    })
})
