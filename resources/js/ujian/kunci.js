// Kunci layar ujian, keputusan pemilik produk 10 Oktober 2026. Siswa yang
// meninggalkan halaman ujian terkunci sampai pengawas membukanya, waktunya
// tetap berjalan, dan HP-nya membunyikan sirene.
//
// Isinya fungsi yang bisa diuji tanpa layar: penentu kapan siswa disebut
// keluar, sidik kode buka, dan kalimat lama keluar. Mesin ujian yang
// menyimpan hitungannya, layar yang memasang pendengar peristiwa.

// Fokus yang hilang sementara halaman tetap terlihat, misalnya layar terbagi,
// jendela mengambang, tirai notifikasi, atau alt-tab di PC lab. Di bawah tiga
// detik dianggap tersenggol, bukan keluar. Pindah aplikasi dan layar mati
// selalu dihitung.
export const BATAS_LIRIK_DETIK = 3

// Halaman yang dimuat ulang lebih cepat dari ini dianggap muat ulang biasa.
// Lebih lama berarti siswa sempat pergi, misalnya membuka situs lain di tab
// yang sama atau menutup Chrome lalu membukanya lagi.
export const BATAS_MUAT_ULANG_DETIK = 5

const KUNCI_TANDA = 'ujian-pergi'

// ---------- Sidik kode buka ----------

// SHA-256 ditulis sendiri karena crypto.subtle hanya ada di HTTPS, sedangkan
// laptop di jaringan sekolah bisa dibuka lewat HTTP. Pasangannya
// KunciLayar::sidik di server, dan hasilnya diuji sama persis.
const K = new Uint32Array([
    0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
    0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
    0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
    0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
    0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
    0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
    0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
    0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2,
])

function putar(x, n) {
    return (x >>> n) | (x << (32 - n))
}

export function sha256(teks) {
    const isi = new TextEncoder().encode(String(teks))
    const panjang = Math.ceil((isi.length + 9) / 64) * 64
    const pesan = new Uint8Array(panjang)

    pesan.set(isi)
    pesan[isi.length] = 0x80

    // Panjang dalam bit, 64 bit di ujung. Teks di sini selalu pendek, jadi
    // separuh atasnya nol.
    new DataView(pesan.buffer).setUint32(panjang - 4, isi.length * 8)

    const h = new Uint32Array([
        0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19,
    ])
    const w = new Uint32Array(64)
    const baca = new DataView(pesan.buffer)

    for (let awal = 0; awal < panjang; awal += 64) {
        for (let i = 0; i < 16; i++) {
            w[i] = baca.getUint32(awal + i * 4)
        }

        for (let i = 16; i < 64; i++) {
            const s0 = putar(w[i - 15], 7) ^ putar(w[i - 15], 18) ^ (w[i - 15] >>> 3)
            const s1 = putar(w[i - 2], 17) ^ putar(w[i - 2], 19) ^ (w[i - 2] >>> 10)

            w[i] = w[i - 16] + s0 + w[i - 7] + s1
        }

        let [a, b, c, d, e, f, g, hh] = h

        for (let i = 0; i < 64; i++) {
            const t1 = (hh + (putar(e, 6) ^ putar(e, 11) ^ putar(e, 25)) + ((e & f) ^ (~e & g)) + K[i] + w[i]) >>> 0
            const t2 = ((putar(a, 2) ^ putar(a, 13) ^ putar(a, 22)) + ((a & b) ^ (a & c) ^ (b & c))) >>> 0

            hh = g
            g = f
            f = e
            e = (d + t1) >>> 0
            d = c
            c = b
            b = a
            a = (t1 + t2) >>> 0
        }

        h[0] += a
        h[1] += b
        h[2] += c
        h[3] += d
        h[4] += e
        h[5] += f
        h[6] += g
        h[7] += hh
    }

    return [...h].map((satu) => satu.toString(16).padStart(8, '0')).join('')
}

// Bentuk teksnya wajib sama dengan KunciLayar::sidik.
export function sidikKode(pesertaId, kode) {
    return sha256(pesertaId + ':' + kode)
}

// Kode yang diketik pengawas di HP siswa saat jaringan putus. Selain angka
// dibuang, supaya spasi dari papan ketik tidak membuat kode benar ditolak.
export function cocokKode(kode, pesertaId, sidik) {
    const bersih = String(kode ?? '').replace(/\D/g, '')

    return Boolean(sidik) && bersih.length === 6 && sidikKode(pesertaId, bersih) === sidik
}

// Bunyinya wajib sama dengan KunciLayar::tulisKeluar untuk rekap Excel.
export function tulisKeluar(jumlah, detik) {
    if (! jumlah) {
        return null
    }

    const lama = detik < 60 ? detik + ' detik' : Math.floor(detik / 60) + ' menit'

    return 'Keluar halaman ' + jumlah + ' kali, ' + lama
}

// ---------- Tanda pergi ----------

// Ditulis sinkron ke localStorage saat siswa pergi, karena IndexedDB yang
// asinkron tidak sempat selesai kalau halamannya langsung ditutup. Tanda
// inilah yang membuat Chrome yang ditutup paksa lalu dibuka lagi tetap
// tercatat keluar. Gagal menulis tidak boleh menghentikan apapun.
function penyimpan() {
    try {
        return globalThis.localStorage ?? null
    } catch (ditolak) {
        return null
    }
}

export function tulisTanda(tanda) {
    try {
        penyimpan()?.setItem(KUNCI_TANDA, JSON.stringify(tanda))
    } catch (ditolak) {
        // Jendela penyamaran atau penyimpanan penuh. Kejadiannya tetap
        // dihitung di memori.
    }
}

export function hapusTanda() {
    try {
        penyimpan()?.removeItem(KUNCI_TANDA)
    } catch (ditolak) {
        // Sama seperti di atas.
    }
}

// Dibaca sekali saat halaman dimuat, lalu dihapus. Tanda milik siswa lain,
// misalnya di PC lab, dibuang.
export function ambilTanda(pesertaId) {
    let tanda = null

    try {
        tanda = JSON.parse(penyimpan()?.getItem(KUNCI_TANDA) ?? 'null')
    } catch (rusak) {
        tanda = null
    }

    hapusTanda()

    return tanda && tanda.peserta === pesertaId && typeof tanda.waktu === 'number' ? tanda : null
}

// ---------- Pengamat kejadian keluar ----------

// Satu kejadian keluar dimulai saat halaman tersembunyi atau fokusnya hilang,
// dan selesai saat halaman terlihat lagi sekaligus memegang fokus. Blur dan
// hidden yang beruntun tetap satu kejadian.
//
// Kunci dan sirene diputuskan saat mulai keluar, bukan saat kembali, supaya
// sirene berbunyi selagi siswa masih di aplikasi lain.
//
// pagehide terpicu sebelum hidden menurut spesifikasi HTML. Muat ulang dan
// pindah ke layar selesai lewat pagehide, jadi sesudahnya hidden diabaikan
// dan tanda yang ditulis belum dihitung. Halaman berikutnya yang memutuskan.
export function buatPengamat({
    boleh = () => true,
    saatKeluar,
    saatKembali,
    pesertaId,
    jam = () => Date.now(),
    tunda = (fungsi, ms) => setTimeout(fungsi, ms),
    batal = (penanda) => clearTimeout(penanda),
}) {
    let mulai = null
    let dihitung = false
    let pergi = false
    let penanda = null

    function hitung() {
        if (dihitung || mulai === null) {
            return
        }

        dihitung = true

        const hasil = saatKeluar() ?? {}

        tulisTanda({ peserta: pesertaId(), waktu: mulai, dihitung: true, ...hasil })
    }

    function bersih() {
        batal(penanda)
        penanda = null
        mulai = null
        dihitung = false
    }

    return {
        tersembunyi() {
            if (pergi || ! boleh()) {
                return
            }

            mulai ??= jam()
            batal(penanda)
            hitung()
        },

        hilangFokus() {
            if (pergi || mulai !== null || ! boleh()) {
                return
            }

            mulai = jam()
            penanda = tunda(hitung, BATAS_LIRIK_DETIK * 1000)
        },

        kembali() {
            if (mulai === null) {
                return
            }

            const detik = Math.max(0, Math.round((jam() - mulai) / 1000))
            const sudah = dihitung

            bersih()
            hapusTanda()

            if (sudah) {
                saatKembali(detik)
            }
        },

        // Muat ulang, pindah situs di tab yang sama, atau menuju layar
        // selesai. Kejadian yang sudah dihitung tandanya dibiarkan.
        pergi() {
            pergi = true
            batal(penanda)

            if (! dihitung && boleh()) {
                tulisTanda({ peserta: pesertaId(), waktu: mulai ?? jam(), dihitung: false })
            }
        },

        // Halaman yang dipulihkan dari tembolok kembali-maju browser tidak
        // dimuat ulang, jadi penandanya harus dibuka lagi di sini.
        muncul() {
            pergi = false
            bersih()
        },

        get sedangKeluar() {
            return mulai !== null
        },
    }
}

// Halaman yang baru dimuat membaca tanda dari kepergian sebelumnya. Hasilnya
// salah satu dari tiga: tidak ada apa apa, kejadian yang sudah dihitung dan
// tinggal ditambah lamanya, atau kepergian baru yang belum dihitung.
export function nilaiTanda(tanda, sekarang = Date.now()) {
    if (! tanda) {
        return null
    }

    const detik = Math.max(0, Math.round((sekarang - tanda.waktu) / 1000))

    if (tanda.dihitung) {
        return { jenis: 'lanjut', detik, keluar: tanda.keluar ?? 0, tutupKe: tanda.tutupKe ?? 0 }
    }

    return detik > BATAS_MUAT_ULANG_DETIK ? { jenis: 'baru', detik } : null
}
