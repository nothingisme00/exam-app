// Pembungkus fetch seperlunya. Dipakai papan pantau pengawas dan mesin ujian
// siswa, yang keduanya bicara ke alamat JSON dan bukan lewat Inertia.
//
// Token CSRF diambil dari kuki karena alamat ujian sengaja ditaruh di
// kelompok web, supaya identitas siswa tetap dipegang sesi Laravel.
export function tokenCsrf() {
    const isi = document.cookie.split('; ').find((satu) => satu.startsWith('XSRF-TOKEN='))

    return isi ? decodeURIComponent(isi.slice('XSRF-TOKEN='.length)) : ''
}

// Pembatas Laravel membalas 429 tanpa kode. Akun yang sudah dikeluarkan,
// misalnya kata sandinya diganti operator, dibalas 401, dan sesi yang
// kedaluwarsa 419. Tanpa kode, HP mengira jaringannya putus lalu menulis
// sedang dikirim selamanya.
const KODE_STATUS = { 401: 'perlu_masuk', 419: 'perlu_masuk', 429: 'terlalu_sering' }

// batasMs dan signal untuk kiriman yang menggantung, misalnya wifi sekolah
// yang tersendat di tengah jalan. Dulu kiriman seperti itu menahan semua
// kiriman berikutnya entah sampai kapan. Tanpa batasMs, kiriman ditunggu
// sampai selesai seperti biasa.
async function jalankan(alamat, { batasMs, signal, ...pengaturan }) {
    const pengendali = new AbortController()
    const jam = batasMs ? setTimeout(() => pengendali.abort(), batasMs) : null

    signal?.addEventListener('abort', () => pengendali.abort())

    let balasan
    let isi

    // Jaringan yang mati membuat fetch melempar, bukan mengembalikan balasan.
    // Kalau tidak ditangkap di sini, satu kedipan jaringan saat ujian berubah
    // jadi galat yang tidak tertangani dan mesin ujian berhenti diam diam.
    // Kiriman yang dibatalkan juga melempar, dan dianggap jaringan putus.
    try {
        balasan = await fetch(alamat, {
            credentials: 'same-origin',
            ...pengaturan,
            signal: pengendali.signal,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': tokenCsrf(),
                ...pengaturan.headers,
            },
        })

        isi = await balasan.json().catch(() => ({}))
    } catch (jaringanMati) {
        return { berhasil: false, kode: null, status: 0, isi: {} }
    } finally {
        clearTimeout(jam)
    }

    if (balasan.ok) {
        return { berhasil: true, isi }
    }

    // Kode penolakan dipetakan jadi kalimat oleh layar, bukan di sini.
    const kode = isi.kode ?? KODE_STATUS[balasan.status] ?? null

    return { berhasil: false, kode, status: balasan.status, isi }
}

// `lain` untuk batasMs dan signal, dipakai papan pantau pengawas yang bertanya
// tiap 5 detik. Tanpa batas, satu tanya yang menggantung menghentikan papan
// dan sirenenya.
export function ambil(alamat, lain = {}) {
    return jalankan(alamat, { ...lain, method: 'GET' })
}

// `lain` untuk pilihan fetch tambahan, yaitu keepalive bagi kabar keluar
// halaman yang harus tetap sampai walaupun halamannya sedang dibekukan, serta
// batasMs dan signal di atas.
export function kirim(alamat, isi = {}, kepala = {}, lain = {}) {
    return jalankan(alamat, {
        ...lain,
        method: 'POST',
        headers: { 'Content-Type': 'application/json', ...kepala },
        body: JSON.stringify(isi),
    })
}
