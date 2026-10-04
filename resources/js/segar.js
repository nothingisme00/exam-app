// Penyegaran berkala layar pengawasan. Satu tempat untuk papan pantau ruang,
// beranda pengawasan, dan papan semua siswa hari ini, supaya ketiganya
// menahan beban dengan cara yang sama.
//
// Putaran berikutnya baru dijadwalkan sesudah yang sebelumnya selesai, bukan
// lewat setInterval. Muat ulang Inertia tidak saling membatalkan, jadi server
// yang sesak lebih dari 30 detik dulu dibanjiri permintaan yang menumpuk, dan
// tiap permintaan memegang satu proses PHP yang juga dibutuhkan siswa.
//
// Tab yang tidak terlihat tidak menyegar, karena HP pengawas yang masuk saku
// tidak perlu ikut membebani server. Begitu terlihat lagi langsung disegarkan.
export const JEDA_SEGAR_DETIK = 30

function tersembunyi() {
    return typeof document !== 'undefined' && document.hidden === true
}

export function segarBerkala(segarkan, jedaDetik = JEDA_SEGAR_DETIK) {
    let denyut = null
    let sedang = false
    let berhenti = false

    function jadwalkan() {
        if (! berhenti) {
            denyut = setTimeout(putaran, jedaDetik * 1000)
        }
    }

    async function putaran() {
        clearTimeout(denyut)

        if (sedang || berhenti) {
            return
        }

        if (! tersembunyi()) {
            sedang = true

            try {
                await segarkan()
            } catch {
                // Papan yang gagal disegarkan tetap mencoba di putaran
                // berikutnya. Kalimat untuk pengawas diurus halamannya.
            } finally {
                sedang = false
            }
        }

        jadwalkan()
    }

    function saatTerlihat() {
        if (! tersembunyi()) {
            putaran()
        }
    }

    document.addEventListener?.('visibilitychange', saatTerlihat)
    jadwalkan()

    return function hentikan() {
        berhenti = true
        clearTimeout(denyut)
        document.removeEventListener?.('visibilitychange', saatTerlihat)
    }
}

// router.reload tidak mengembalikan janji, jadi dibungkus supaya
// segarBerkala bisa menunggu sampai selesai, termasuk saat gagal.
export function muatUlang(router, only) {
    return new Promise((selesai) => {
        router.reload({ only, onFinish: () => selesai() })
    })
}
