// Notifikasi HP pengawas saat siswa keluar halaman, pasangan
// App\Support\NotifikasiPengawas dan penangan push di pekerja-ujian.js.
// Hanya jalan lewat https, dan izinnya hanya bisa diminta dari ketukan.
import { kirim } from './ujian/kirim.js'

export function notifikasiDidukung() {
    return window.isSecureContext === true
        && 'serviceWorker' in navigator
        && 'PushManager' in window
        && 'Notification' in window
}

export function kunciMentah(teks) {
    const biasa = (teks + '='.repeat((4 - (teks.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/')

    return Uint8Array.from(atob(biasa), (huruf) => huruf.charCodeAt(0))
}

function samaIsi(a, b) {
    return a.length === b.length && a.every((satu, i) => satu === b[i])
}

// Mengembalikan 'nyala', 'ditolak', atau 'mati'. mintaIzin hanya boleh true
// dari ketukan pengawas. Tanpa ketukan, HP yang sudah mengizinkan tetap
// didaftarkan untuk ruang ini, supaya guru yang mengawas dua ruang tidak
// perlu menekan lagi.
export async function nyalakanNotifikasi(kunciPublik, sesiId, mintaIzin = false) {
    if (Notification.permission === 'denied') {
        return 'ditolak'
    }

    if (Notification.permission !== 'granted') {
        if (! mintaIzin) {
            return 'mati'
        }

        const izin = await Notification.requestPermission()

        if (izin !== 'granted') {
            return izin === 'denied' ? 'ditolak' : 'mati'
        }
    }

    try {
        const kunci = kunciMentah(kunciPublik)
        const daftar = await navigator.serviceWorker.ready
        let langganan = await daftar.pushManager.getSubscription()

        // Kunci server yang diganti membuat langganan lama tidak bisa dipakai.
        const kunciLama = langganan?.options?.applicationServerKey

        if (langganan && kunciLama && ! samaIsi(new Uint8Array(kunciLama), kunci)) {
            await langganan.unsubscribe()
            langganan = null
        }

        langganan ??= await daftar.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: kunci })

        const hasil = await kirim('/pengawas/sesi/' + sesiId + '/notifikasi', langganan.toJSON())

        return hasil.berhasil ? 'nyala' : 'mati'
    } catch {
        return 'mati'
    }
}
