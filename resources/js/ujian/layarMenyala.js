// Layar HP ditahan tetap menyala selama halaman ujian terbuka, karena layar
// yang mati sendiri terhitung keluar halaman dan mengunci soal. Dipakai juga
// papan pantau, yang hanya bisa berbunyi selama layar HP pengawas menyala.
//
// Dulu diminta sekali saja saat halaman terbuka, jadi HP yang menolak atau
// melepasnya di tengah ujian, misalnya mode hemat baterai, tidak pernah
// diminta lagi. Sekarang pemanggil memanggil tahan() berulang, tiap detik di
// layar ujian, dan yang sudah dipegang tidak diminta dua kali. Permintaan
// pemilik produk 30 November 2026.
//
// Alamat http dan peramban yang sangat lama tidak punya fiturnya sama sekali,
// dan halaman web tidak bisa menggantinya. bisaMenyala() memberi tahu layar
// supaya siswanya diminta mengatur sendiri.

// Sesudah ditolak, dicoba lagi tiap sepuluh detik, bukan tiap detik.
const JEDA_COBA_LAGI_MS = 10000

export function buatPenahanLayar({
    nav = navigator,
    dok = document,
    jam = () => performance.now(),
    saatBerubah = () => {},
} = {}) {
    let penahan = null
    let sedangMinta = false
    let ditolakPada = null
    let bisa = Boolean(nav.wakeLock)

    function ubah(nilai) {
        if (nilai !== bisa) {
            bisa = nilai
            saatBerubah(nilai)
        }
    }

    async function tahan() {
        if (! nav.wakeLock || dok.visibilityState !== 'visible' || sedangMinta || penahan) {
            return
        }

        if (ditolakPada !== null && jam() - ditolakPada < JEDA_COBA_LAGI_MS) {
            return
        }

        sedangMinta = true

        try {
            const baru = await nav.wakeLock.request('screen')

            // Dilepas HP, misalnya halaman tersembunyi atau hemat baterai
            // menyala. Panggilan tahan() berikutnya meminta lagi.
            baru.addEventListener('release', () => {
                if (penahan === baru) {
                    penahan = null
                }
            })

            penahan = baru
            ditolakPada = null
            ubah(true)
        } catch {
            ditolakPada = jam()
            ubah(false)
        } finally {
            sedangMinta = false
        }
    }

    function lepas() {
        penahan?.release().catch(() => {})
        penahan = null
    }

    return { tahan, lepas, bisaMenyala: () => bisa }
}
