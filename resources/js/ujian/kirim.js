// Pembungkus fetch seperlunya. Dipakai papan pantau pengawas dan mesin ujian
// siswa, yang keduanya bicara ke alamat JSON dan bukan lewat Inertia.
//
// Token CSRF diambil dari kuki karena alamat ujian sengaja ditaruh di
// kelompok web, supaya identitas siswa tetap dipegang sesi Laravel.
function tokenCsrf() {
    const isi = document.cookie.split('; ').find((satu) => satu.startsWith('XSRF-TOKEN='))

    return isi ? decodeURIComponent(isi.slice('XSRF-TOKEN='.length)) : ''
}

async function jalankan(alamat, pengaturan) {
    let balasan

    // Jaringan yang mati membuat fetch melempar, bukan mengembalikan balasan.
    // Kalau tidak ditangkap di sini, satu kedipan jaringan saat ujian berubah
    // jadi galat yang tidak tertangani dan mesin ujian berhenti diam diam.
    try {
        balasan = await fetch(alamat, {
            credentials: 'same-origin',
            ...pengaturan,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': tokenCsrf(),
                ...pengaturan.headers,
            },
        })
    } catch (jaringanMati) {
        return { berhasil: false, kode: null, status: 0, isi: {} }
    }

    const isi = await balasan.json().catch(() => ({}))

    if (balasan.ok) {
        return { berhasil: true, isi }
    }

    // Kode penolakan dipetakan jadi kalimat oleh layar, bukan di sini.
    // Pembatas Laravel membalas 429 tanpa kode, jadi diberi kode di sini.
    const kode = isi.kode ?? (balasan.status === 429 ? 'terlalu_sering' : null)

    return { berhasil: false, kode, status: balasan.status, isi }
}

export function ambil(alamat) {
    return jalankan(alamat, { method: 'GET' })
}

// keepalive membuat kiriman tetap sampai walaupun halamannya sedang
// ditinggalkan, dipakai kabar keluar halaman. Isinya dibatasi browser 64 KB,
// jadi jangan dipakai untuk kiriman yang membawa jawaban.
export function kirim(alamat, isi = {}, kepala = {}, { keepalive = false } = {}) {
    return jalankan(alamat, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', ...kepala },
        body: JSON.stringify(isi),
        ...(keepalive ? { keepalive: true } : {}),
    })
}
