import { describe, expect, it } from 'vitest'
import { pesanGagal } from '../../resources/js/pertolongan.js'

describe('pesan tombol pertolongan pengawas', () => {
    it('kalimat milik aplikasi di balasan 422 ditulis apa adanya', () => {
        expect(pesanGagal({ status: 422, isi: { message: 'Ruang ini sudah ditutup. Minta operator membukanya lagi.' } }))
            .toBe('Ruang ini sudah ditutup. Minta operator membukanya lagi.')
        expect(pesanGagal({ status: 422, isi: { errors: { catatan: ['Alasan lainnya wajib disertai catatan.'] } } }))
            .toBe('Alasan lainnya wajib disertai catatan.')
    })

    // Pesan bawaan Laravel berbahasa Inggris dan bisa menyebut nama model.
    // Dulu siswa yang paketnya dihapus operator ditulis "No query results for
    // model [App\Models\PesertaUjian] 42" di papan pantau.
    it('pesan bawaan server tidak pernah ditulis', () => {
        const kasus = [
            [0, '', 'Belum tersambung. Coba lagi.'],
            [401, 'Unauthenticated.', 'Anda perlu masuk lagi. Muat ulang halaman ini.'],
            [419, 'CSRF token mismatch.', 'Anda perlu masuk lagi. Muat ulang halaman ini.'],
            [403, '', 'Ruang ini sudah tidak Anda pegang.'],
            [404, 'No query results for model [App\\Models\\PesertaUjian] 42', 'Siswa ini sudah tidak ada di ruang ini.'],
            [500, 'Server Error', 'Belum berhasil. Coba lagi.'],
        ]

        for (const [status, message, kalimat] of kasus) {
            expect(pesanGagal({ status, isi: { message } })).toBe(kalimat)
        }
    })
})
