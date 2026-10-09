import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { PAKET, balasanSinkron, bersihkanBasis, buatJaringan } from './bantuan.js'

// Waktu selesai milik server. Mengubah jam HP tidak boleh berpengaruh, dan
// perpanjangan dari pengawas harus terbawa sendiri lewat balasan sinkron.

let jaringan
let buatMesin

async function mesinBerjalan() {
    await bersihkanBasis()
    vi.resetModules()

    jaringan = buatJaringan()
    jaringan.aturBalasan('/api/ujian/mulai', PAKET)

    buatMesin = (await import('../../resources/js/ujian/mesin.js')).buatMesin

    const mesin = buatMesin()

    await mesin.mulai('482913')
    await mesin.muatDariPerangkat(PAKET.siswa_id)

    return mesin
}

describe('perhitungan waktu', () => {
    beforeEach(() => {
        // Hanya Date yang dipalsukan. Kalau setTimeout ikut dibekukan,
        // IndexedDB tiruan tidak pernah menyelesaikan permintaannya.
        vi.useFakeTimers({ toFake: ['Date'] })
        // Jam perangkat sengaja dibuat meleset sepuluh menit dari jam server.
        vi.setSystemTime(new Date('2026-12-08T02:10:00+07:00'))
    })

    afterEach(() => {
        vi.useRealTimers()
    })

    it('memakai selisih jam server, bukan jam perangkat', async () => {
        const mesin = await mesinBerjalan()

        // Jam server 02:00, selesai 03:30, jadi sisanya sembilan puluh menit
        // walaupun jam perangkat sudah menunjukkan 02:10.
        expect(mesin.sisaDetik()).toBe(90 * 60)
    })

    it('mengubah jam perangkat di tengah ujian tidak menambah waktu', async () => {
        const mesin = await mesinBerjalan()

        vi.setSystemTime(new Date('2026-12-08T01:00:00+07:00'))

        expect(mesin.sisaDetik()).toBe(90 * 60)
    })

    // Perangkat yang mati lalu dinyalakan berarti halaman dimuat ulang. Sisa
    // waktunya dihitung dari titik waktu mutlak milik server, jadi waktu tetap
    // berjalan selama HP-nya mati.
    it('waktu berjalan terus walaupun perangkat sempat mati', async () => {
        const mesin = await mesinBerjalan()

        vi.setSystemTime(new Date('2026-12-08T02:40:00+07:00'))
        await mesin.muatDariPerangkat(PAKET.siswa_id)

        expect(mesin.sisaDetik()).toBe(60 * 60)
    })

    it('perpanjangan dari pengawas terbawa lewat balasan sinkron', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })

        jaringan.aturBalasan('/api/ujian/sinkron', balasanSinkron([101], {
            waktu_selesai: '2026-12-08T03:45:00+07:00',
        }))

        await mesin.sinkronSekarang()

        // Menurut jam server sekarang 02:05 dan selesai jadi 03:45.
        expect(mesin.sisaDetik()).toBe(100 * 60)
    })

    it('sisa waktu tidak pernah kurang dari nol', async () => {
        const mesin = await mesinBerjalan()

        vi.setSystemTime(new Date('2026-12-08T05:00:00+07:00'))
        await mesin.muatDariPerangkat(PAKET.siswa_id)

        expect(mesin.sisaDetik()).toBe(0)
    })
})
