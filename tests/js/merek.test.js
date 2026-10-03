import { describe, expect, it, vi } from 'vitest'
import { nextTick, ref } from 'vue'
import { ikutiMerek, pasangMerek } from '../../resources/js/merek.js'

// Vue lengkap menolak dimuat di atas dokumen palsu dari persiapan.js. Yang
// dipakai hanya reaktivitas dan watch, jadi cukup intinya.
vi.mock('vue', () => import('@vue/runtime-core'))

// Masuk dan keluar tidak memuat ulang halaman. Tanpa ini, orang yang masuk
// dari layar masuk yang polos tetap melihat biru dan judul tab bawaan sampai
// halamannya dimuat ulang sendiri.
describe('merek sekolah saat pindah halaman', () => {
    it('mengganti warna dan judul tab sesuai sekolah yang sedang dibuka', () => {
        const dokumen = { documentElement: { dataset: { warna: 'biru' } }, title: 'Ujian Sekolah' }

        pasangMerek({ warna: 'ungu', aplikasi: 'CBT SMK Uji' }, dokumen)

        expect(dokumen.documentElement.dataset.warna).toBe('ungu')
        expect(dokumen.title).toBe('CBT SMK Uji')
    })

    // Operator yang menyimpan warna baru kembali ke alamat yang sama, dan
    // Inertia tidak memicu peristiwa navigate untuk itu. Warnanya harus tetap
    // berganti tanpa menunggu halaman dimuat ulang.
    it('mengikuti merek yang berganti tanpa pindah alamat', async () => {
        const dokumen = { documentElement: { dataset: { warna: 'biru' } }, title: 'SMK Uji' }
        const halaman = ref({ merek: { warna: 'biru', aplikasi: 'SMK Uji' } })

        ikutiMerek(() => halaman.value.merek, dokumen)
        halaman.value = { merek: { warna: 'ungu', aplikasi: 'CBT SMK Uji' } }
        await nextTick()

        expect(dokumen.documentElement.dataset.warna).toBe('ungu')
        expect(dokumen.title).toBe('CBT SMK Uji')
    })
})
