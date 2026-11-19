import { beforeEach, describe, expect, it, vi } from 'vitest'
import { PAKET, bersihkanBasis, buatJaringan } from './bantuan.js'

// Urutan saat mengumpulkan tidak boleh dibalik. Kirim dulu, tunggu konfirmasi,
// baru data lokal dihapus. Kalau dibalik, satu kiriman yang gagal berarti
// seluruh jawaban siswa hilang.

let jaringan
let penyimpanan
let buatMesin

async function mesinBerjalan() {
    await bersihkanBasis()
    vi.resetModules()

    jaringan = buatJaringan()
    jaringan.aturBalasan('/api/ujian/mulai', PAKET)

    penyimpanan = await import('../../resources/js/ujian/penyimpanan.js')
    buatMesin = (await import('../../resources/js/ujian/mesin.js')).buatMesin

    const mesin = buatMesin()

    await mesin.mulai('482913')
    await mesin.muatDariPerangkat(PAKET.siswa_id)

    return mesin
}

describe('mengumpulkan', () => {
    beforeEach(async () => {
        jaringan = null
    })

    it('mengirim sisa antrian lalu membersihkan data lokal', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        await mesin.jawab(102, { teks: 'Setengah kali alas kali tinggi.' })

        jaringan.aturBalasan('/api/ujian/kumpulkan', {
            waktu_server: '2026-12-08T02:20:00+07:00',
            waktu_selesai: '2026-12-08T03:30:00+07:00',
            status: 'dikumpulkan',
            diterima: [101, 102],
        })

        const hasil = await mesin.kumpulkan()

        expect(hasil.berhasil).toBe(true)

        const terakhir = jaringan.panggilan.at(-1)

        expect(terakhir.alamat).toBe('/api/ujian/kumpulkan')
        expect(terakhir.isi.perubahan).toHaveLength(2)
        expect(terakhir.kepala['X-Token-Sesi']).toBe('token-perangkat-ini')

        expect(await penyimpanan.bacaSesi()).toBeNull()
        expect(await penyimpanan.bacaJawaban()).toHaveLength(0)
    })

    // Di 00:00 hitung mundur di halaman dan denyut mesin sama sama
    // mengumpulkan, tepat saat semua HP sekolah mengumpulkan bersamaan.
    it('dua permintaan mengumpulkan bersamaan hanya mengirim sekali', async () => {
        const mesin = await mesinBerjalan()

        jaringan.aturBalasan('/api/ujian/kumpulkan', {
            waktu_server: '2026-12-08T02:20:00+07:00',
            waktu_selesai: '2026-12-08T03:30:00+07:00',
            status: 'dikumpulkan',
            diterima: [],
        })

        const [pertama, kedua] = await Promise.all([mesin.kumpulkan(), mesin.kumpulkan()])

        expect(pertama.berhasil).toBe(true)
        expect(kedua.berhasil).toBe(true)
        expect(jaringan.panggilan.filter((satu) => satu.alamat === '/api/ujian/kumpulkan')).toHaveLength(1)
    })

    it('pengiriman yang tidak sampai tidak menghapus jawaban di perangkat', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })

        jaringan.matikan()

        const hasil = await mesin.kumpulkan()

        expect(hasil.berhasil).toBe(false)
        expect(await penyimpanan.bacaJawaban()).toHaveLength(1)
        expect(await penyimpanan.bacaSesi()).not.toBeNull()
    })

    it('penolakan sesi pindah menghentikan mesin dengan layar khusus', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })

        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'sesi_pindah' }, 422)
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.kodeBerhenti).toBe('sesi_pindah')

        // Sesudah berhenti, mesin tidak mengirim apa apa lagi.
        const sebelum = jaringan.panggilan.length
        await mesin.sinkronSekarang()

        expect(jaringan.panggilan.length).toBe(sebelum)
    })

    it('penolakan waktu habis juga menghentikan mesin', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'waktu_habis' }, 422)
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.kodeBerhenti).toBe('waktu_habis')
    })

    it('penolakan biasa tidak menghentikan mesin dan jawaban tetap aman', async () => {
        const mesin = await mesinBerjalan()

        await mesin.jawab(101, { pilihan_ids: [9011] })
        jaringan.aturBalasan('/api/ujian/sinkron', { kode: 'token_salah' }, 422)
        await mesin.sinkronSekarang()

        expect(mesin.keadaan.kodeBerhenti).toBeNull()
        expect(mesin.keadaan.tertunda).toBe(1)
        expect(await penyimpanan.bacaJawaban()).toHaveLength(1)
    })
})
