// Uji beban mesin ujian dengan k6, dijalankan dari laptop terhadap server yang
// belum berisi data sungguhan. Cara memakainya ada di PANDUAN bagian Uji beban.
//
// Setiap perangkat maya meniru satu HP siswa: masuk, mengetik token, lalu
// mengirim jawaban tiap JEDA detik sampai waktunya habis dan mengumpulkan.
// Ada tiga lonjakan yang ditiru:
// 1. Semua siswa masuk dalam lima menit pertama, dan tiap masuk memakan
//    bcrypt di server.
// 2. Kiriman jawaban tiap 5 detik selalu berisi perubahan, irama terberat HP
//    sejak 18 November 2026. HP yang diam berkabar tiap 10 detik dan tidak
//    setiap kiriman berisi, jadi JEDA=10 meniru ujian biasa.
// 3. Semua perangkat mengumpulkan dalam satu menit yang sama, seperti saat
//    waktu seluruh ruang habis bersamaan.
//
// Semua perangkat maya keluar lewat satu alamat IP laptop, sama seperti satu
// sekolah di balik satu sambungan internet.

import http from 'k6/http'
import { check, sleep } from 'k6'
import { SharedArray } from 'k6/data'
import exec from 'k6/execution'

const ALAMAT = __ENV.ALAMAT
const PERANGKAT = Number(__ENV.PERANGKAT || 2500)
const MENIT = Number(__ENV.MENIT || 15)
const JEDA_KIRIM_DETIK = Number(__ENV.JEDA || 5)

if (! ALAMAT) {
    throw new Error('Isi dulu ALAMAT, misalnya https://ujian.namadomain.id')
}

// Dibaca sekali lalu dipakai bersama, supaya ribuan perangkat maya tidak
// masing masing menyimpan salinan daftar di memori laptop.
const daftar = new SharedArray('daftar', () => {
    const isi = JSON.parse(open('./uji-beban.json'))

    return [isi.kata_sandi, ...isi.akun]
})

export const options = {
    scenarios: {
        ujian: {
            executor: 'per-vu-iterations',
            vus: Math.min(PERANGKAT, daftar.length - 1),
            iterations: 1,
            maxDuration: `${MENIT + 10}m`,
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        'http_req_duration{jenis:sinkron}': ['p(95)<500'],
        'http_req_duration{jenis:kumpulkan}': ['p(95)<1000'],
        'http_req_duration{jenis:mulai}': ['p(95)<2000'],
        'http_req_duration{jenis:masuk}': ['p(95)<3000'],
    },
}

function tokenCsrf() {
    const isi = http.cookieJar().cookiesForURL(ALAMAT)['XSRF-TOKEN']

    return isi ? decodeURIComponent(isi[0]) : ''
}

function kirim(alamat, isi, jenis, kepala = {}) {
    return http.post(`${ALAMAT}${alamat}`, JSON.stringify(isi), {
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': tokenCsrf(),
            ...kepala,
        },
        tags: { jenis },
    })
}

export default function () {
    const kataSandi = daftar[0]
    const akun = daftar[exec.vu.idInTest]

    // Masuk tersebar dalam lima menit pertama, seperti siswa yang datang
    // ke ruang satu per satu.
    sleep(Math.random() * 300)

    http.get(`${ALAMAT}/masuk`, { tags: { jenis: 'halaman' } })

    const masuk = http.post(`${ALAMAT}/masuk`, {
        identitas: akun.identitas,
        kata_sandi: kataSandi,
        sekolah_id: String(akun.sekolah_id),
    }, {
        headers: { 'X-XSRF-TOKEN': tokenCsrf() },
        tags: { jenis: 'masuk' },
    })

    if (! check(masuk, { 'masuk sampai beranda siswa': (b) => b.status === 200 && b.url.endsWith('/siswa') })) {
        return
    }

    const mulai = kirim('/api/ujian/mulai', { token: akun.token }, 'mulai')

    if (! check(mulai, { 'mulai menerima paket soal': (b) => b.status === 200 })) {
        return
    }

    const paket = mulai.json()
    const tokenSesi = paket.token_sesi

    http.get(`${ALAMAT}/siswa/ujian`, { tags: { jenis: 'halaman' } })

    // Waktu habis bersamaan untuk semua ruang, lalu tiap perangkat
    // mengumpulkan dalam satu menit sesudahnya.
    const selesaiPada = exec.scenario.startTime + (5 + MENIT) * 60 * 1000 + Math.random() * 60 * 1000
    let versi = 0

    while (Date.now() + JEDA_KIRIM_DETIK * 1000 < selesaiPada) {
        sleep(JEDA_KIRIM_DETIK)

        const soal = paket.soal[Math.floor(Math.random() * paket.soal.length)]
        const pilihan = soal.pilihan[Math.floor(Math.random() * soal.pilihan.length)]
        versi++

        const sinkron = kirim('/api/ujian/sinkron', {
            perubahan: [{ soal_id: soal.id, pilihan_ids: [pilihan.id], ragu: false, versi_lokal: versi }],
        }, 'sinkron', { 'X-Token-Sesi': tokenSesi })

        check(sinkron, { 'jawaban diterima': (b) => b.status === 200 })
    }

    sleep(Math.max(0, (selesaiPada - Date.now()) / 1000))

    const kumpulkan = kirim('/api/ujian/kumpulkan', { perubahan: [] }, 'kumpulkan', { 'X-Token-Sesi': tokenSesi })

    check(kumpulkan, { 'ujian terkumpul': (b) => b.status === 200 })
}
