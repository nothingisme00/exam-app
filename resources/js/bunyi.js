// Bunyi papan pantau saat siswa keluar halaman. Digambar lewat oscillator,
// tanpa berkas suara yang harus diunduh di jaringan sekolah. Sejak 13
// November 2026 selalu nyala, tanpa sakelar.

let konteks = null

// Wajib dipanggil dari ketukan (click atau keydown), karena browser menolak
// suara dari halaman yang belum pernah disentuh. Dipanggil di setiap ketukan,
// bukan sekali, karena konteks suara jatuh lagi ke suspended sesudah HP
// terkunci.
export function siapkanBunyi() {
    const Konteks = window.AudioContext || window.webkitAudioContext

    if (! Konteks) {
        return Promise.resolve(false)
    }

    konteks ??= new Konteks()

    return Promise.resolve(konteks.resume?.())
        .then(() => bunyiSiap(), () => false)
}

export function bunyiSiap() {
    return konteks?.state === 'running'
}

let sirene = null

// Sirene gelombang kotak yang naik turun, karena gelombang kotak terdengar
// jauh lebih keras dari gelombang halus pada volume HP yang sama. Kalau masih
// berbunyi saat siswa lain keluar, dimulai lagi dari awal, tidak bertumpuk.
//
// Konteks yang jatuh sesudah HP terkunci dibangunkan dulu. Chrome
// mengizinkannya tanpa ketukan baru karena halamannya pernah disentuh. Dulu
// sirenenya diam saja tanpa kabar.
export function bunyikan(detik = 10) {
    if (! konteks) {
        return
    }

    if (konteks.state !== 'running') {
        Promise.resolve(konteks.resume?.())
            .then(() => bunyiSiap() && mainkan(detik), () => {})

        return
    }

    mainkan(detik)
}

function mainkan(detik) {
    hentikanBunyi()

    const mulai = konteks.currentTime
    const nada = konteks.createOscillator()
    const kuat = konteks.createGain()

    nada.type = 'square'
    kuat.gain.value = 0.9

    for (let jeda = 0; jeda < detik; jeda += 0.25) {
        nada.frequency.setValueAtTime(jeda % 0.5 === 0 ? 960 : 640, mulai + jeda)
    }

    nada.connect(kuat)
    kuat.connect(konteks.destination)
    nada.start(mulai)
    nada.stop(mulai + detik)
    nada.onended = () => {
        if (sirene === nada) {
            sirene = null
        }
    }

    sirene = nada
}

export function hentikanBunyi() {
    sirene?.stop()
    sirene = null
}
