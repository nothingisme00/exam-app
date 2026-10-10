// Alarm kunci layar, permintaan pemilik produk 10 Oktober 2026. Sirene keras
// di HP siswa yang meninggalkan halaman ujian, dan tanda pendek di HP
// pengawas begitu ada siswa yang baru terkunci.
//
// Suaranya disusun di perangkat sebagai berkas WAV kecil, jadi tidak ada
// berkas yang perlu diunduh dan tetap jalan saat jaringan mati.
//
// Lamanya ditanam di berkas suaranya, tanpa loop dan tanpa pengatur waktu.
// Chrome bisa membekukan skrip halaman yang di latar, jadi pengatur waktu
// yang mematikan sirene bisa tidak pernah jalan dan sirenenya berbunyi terus.

export const LAJU = 8000
export const LAMA_SIRENE_DETIK = 6

// Delapan bit tanpa tanda, mono. Kepala RIFF standar 44 byte.
export function susunWav(sampel) {
    const berkas = new Uint8Array(44 + sampel.length)
    const tulis = new DataView(berkas.buffer)
    const teks = (letak, isi) => [...isi].forEach((huruf, i) => tulis.setUint8(letak + i, huruf.charCodeAt(0)))

    teks(0, 'RIFF')
    tulis.setUint32(4, 36 + sampel.length, true)
    teks(8, 'WAVE')
    teks(12, 'fmt ')
    tulis.setUint32(16, 16, true)
    tulis.setUint16(20, 1, true)
    tulis.setUint16(22, 1, true)
    tulis.setUint32(24, LAJU, true)
    tulis.setUint32(28, LAJU, true)
    tulis.setUint16(32, 1, true)
    tulis.setUint16(34, 8, true)
    teks(36, 'data')
    tulis.setUint32(40, sampel.length, true)
    berkas.set(sampel, 44)

    return berkas
}

// Gelombang kotak, karena paling nyaring di pengeras suara HP murah.
function nada(sampel, awal, panjang, frekuensi) {
    let fase = 0

    for (let i = 0; i < panjang; i++) {
        const hz = typeof frekuensi === 'function' ? frekuensi(i / LAJU) : frekuensi

        fase = (fase + hz / LAJU) % 1
        sampel[awal + i] = fase < 0.5 ? 255 : 0
    }
}

// Nada naik turun 700 sampai 1500 Hz, satu putaran tiap detik.
export function sirene(detik = LAMA_SIRENE_DETIK) {
    const sampel = new Uint8Array(LAJU * detik)

    nada(sampel, 0, sampel.length, (t) => {
        const segi = t % 1

        return 700 + 800 * (segi < 0.5 ? segi * 2 : (1 - segi) * 2)
    })

    return susunWav(sampel)
}

// Tiga bunyi tit untuk pengawas, sekitar satu detik.
export function tanda() {
    const bunyi = Math.round(LAJU * 0.18)
    const jeda = Math.round(LAJU * 0.12)
    const sampel = new Uint8Array((bunyi + jeda) * 3).fill(128)

    for (let i = 0; i < 3; i++) {
        nada(sampel, i * (bunyi + jeda), bunyi, 1200)
    }

    return susunWav(sampel)
}

// Pemutarnya elemen audio, bukan Web Audio, karena di Chrome Android
// pemutaran media biasa tetap jalan saat aplikasinya pindah ke latar.
//
// Browser hanya mengizinkan suara sesudah orang menyentuh halaman, jadi
// siapkan wajib dipanggil di dalam penanganan ketukan. Volume HP tidak bisa
// dinaikkan dari web, jadi pengawas memintanya sebelum token ditulis.
export function buatAlarm(susun, lingkungan = globalThis) {
    let pemutar = null
    let siap = false

    function pasang() {
        if (pemutar || ! lingkungan.Audio || ! lingkungan.URL?.createObjectURL) {
            return pemutar
        }

        const berkas = new lingkungan.Blob([susun()], { type: 'audio/wav' })

        pemutar = new lingkungan.Audio(lingkungan.URL.createObjectURL(berkas))
        pemutar.preload = 'auto'

        return pemutar
    }

    function putar(bisu) {
        if (! pemutar) {
            return Promise.resolve(false)
        }

        try {
            pemutar.muted = bisu
            pemutar.volume = 1
            pemutar.currentTime = 0

            return Promise.resolve(pemutar.play()).then(() => true, () => false)
        } catch (ditolak) {
            return Promise.resolve(false)
        }
    }

    return {
        get siap() {
            return siap
        },

        // Diputar bisu lalu dijeda, supaya pemutaran berikutnya yang datang
        // dari luar ketukan tetap diizinkan.
        async siapkan() {
            if (siap || ! pasang()) {
                return siap
            }

            siap = await putar(true)
            pemutar.pause()
            pemutar.muted = false

            return siap
        },

        bunyikan() {
            if (! siap) {
                return false
            }

            putar(false)

            return true
        },

        hentikan() {
            if (pemutar) {
                pemutar.pause()
            }
        },
    }
}

// Papan pantau menyegar tiap 30 detik. Tanda berbunyi sekali tiap ada siswa
// yang baru terkunci sejak penyegaran sebelumnya. Yang sudah terkunci saat
// halaman dibuka tidak dibunyikan, supaya membuka papan tidak langsung
// berbunyi.
export function buatPemantauKunci() {
    let lama = null

    return {
        periksa(peserta) {
            const sekarang = new Set(peserta.filter((satu) => satu.terkunci).map((satu) => satu.id))
            const ada = lama !== null && [...sekarang].some((id) => ! lama.has(id))

            lama = sekarang

            return ada
        },
    }
}
