import { vi } from 'vitest'

export const PAKET = {
    peserta_id: 7,
    siswa_id: 31,
    token_sesi: 'token-perangkat-ini',
    waktu_server: '2026-12-08T02:00:00+07:00',
    waktu_selesai: '2026-12-08T03:30:00+07:00',
    status: 'mengerjakan',
    soal: [
        {
            id: 101,
            jenis: 'pg',
            teks: 'Ibu kota Provinsi Jawa Barat adalah',
            gambar: null,
            bobot: 1,
            pilihan: [
                { id: 9011, teks: 'Bandung' },
                { id: 9012, teks: 'Bogor' },
            ],
        },
        {
            id: 102,
            jenis: 'esai',
            teks: 'Jelaskan cara mencari luas segitiga.',
            gambar: null,
            bobot: 10,
            pilihan: [],
        },
    ],
}

// Pengganti jaringan. Bisa dimatikan sewaktu waktu untuk meniru jaringan
// sekolah yang terputus di tengah ujian.
export function buatJaringan() {
    const jaringan = {
        hidup: true,
        panggilan: [],
        balasan: {},

        matikan() {
            jaringan.hidup = false
        },

        hidupkan() {
            jaringan.hidup = true
        },

        aturBalasan(alamat, isi, status = 200) {
            jaringan.balasan[alamat] = { isi, status }
        },
    }

    globalThis.fetch = vi.fn(async (alamat, pengaturan) => {
        if (! jaringan.hidup) {
            throw new TypeError('Failed to fetch')
        }

        jaringan.panggilan.push({
            alamat,
            isi: pengaturan.body ? JSON.parse(pengaturan.body) : null,
            kepala: pengaturan.headers ?? {},
            keepalive: pengaturan.keepalive === true,
        })

        const disiapkan = jaringan.balasan[alamat] ?? { isi: {}, status: 200 }

        return {
            ok: disiapkan.status >= 200 && disiapkan.status < 300,
            status: disiapkan.status,
            json: async () => disiapkan.isi,
        }
    })

    return jaringan
}

export function balasanSinkron(diterima, tambahan = {}) {
    return {
        waktu_server: '2026-12-08T02:05:00+07:00',
        waktu_selesai: '2026-12-08T03:30:00+07:00',
        status: 'mengerjakan',
        diterima,
        ...tambahan,
    }
}

export async function bersihkanBasis() {
    const { default: FDBFactory } = await import('fake-indexeddb/lib/FDBFactory')

    globalThis.indexedDB = new FDBFactory()
}
