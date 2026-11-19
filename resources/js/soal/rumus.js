// Pecahan bertumpuk di teks soal, keputusan pemilik produk 19 November 2026.
// Soal tetap teks polos, dan pecahannya ditandai [[atas/bawah]]. Tandanya
// disisipkan tombol Pecahan di papan Rumus, ditulis tempel dari Word, atau
// diketik guru sendiri di Excel. Layar yang menampilkan soal utuh menggambarnya
// lewat Komponen/TeksRumus.vue, ringkasan yang dipotong memakai datar().
//
// Berkas ini ikut terunduh ke HP siswa, jadi jangan mengimpor tempel.js.

// Larik potongan: teks biasa, atau { atas, bawah } yang isinya larik lagi.
// Tanda tanpa pasangan atau tanpa garis miring tampil apa adanya, supaya
// tulisan setengah jadi di pratinjau tidak hilang.
export function potong(teks) {
    const hasil = []
    let biasa = ''
    let nomor = 0

    while (nomor < teks.length) {
        const pecahan = teks.startsWith('[[', nomor) ? bacaPecahan(teks, nomor) : null

        if (! pecahan) {
            biasa += teks[nomor]
            nomor++

            continue
        }

        if (biasa) {
            hasil.push(biasa)
            biasa = ''
        }

        hasil.push({ atas: potong(pecahan.atas.trim()), bawah: potong(pecahan.bawah.trim()) })
        nomor = pecahan.akhir
    }

    if (biasa) {
        hasil.push(biasa)
    }

    return hasil
}

// Mencari ]] pasangan [[ di awal lewat hitungan kedalaman. Garis pembelahnya
// garis miring pertama yang tidak bersarang dan tidak di dalam kurung, supaya
// [[(a/b)/c]] terbelah di garis kedua. Kalau semua garis berkurung, misalnya
// kurungnya tidak lengkap, dipakai garis pertama.
function bacaPecahan(teks, awal) {
    let dalam = 0
    let kurung = 0
    let garis = -1
    let garisPertama = -1

    for (let nomor = awal; nomor < teks.length; nomor++) {
        if (teks.startsWith('[[', nomor)) {
            dalam++
            nomor++
        } else if (teks.startsWith(']]', nomor)) {
            dalam--

            if (dalam === 0) {
                const belah = garis >= 0 ? garis : garisPertama

                return belah < 0 ? null : { atas: teks.slice(awal + 2, belah), bawah: teks.slice(belah + 1, nomor), akhir: nomor + 2 }
            }

            nomor++
        } else if (dalam === 1) {
            kurung += teks[nomor] === '(' ? 1 : teks[nomor] === ')' ? -1 : 0

            if (teks[nomor] === '/') {
                garisPertama = garisPertama < 0 ? nomor : garisPertama
                garis = garis < 0 && kurung === 0 ? nomor : garis
            }
        }
    }

    return null
}

const sebaris = (potongan) => potongan
    .map((satu) => (typeof satu === 'string' ? satu : kurung(sebaris(satu.atas)) + '/' + kurung(sebaris(satu.bawah))))
    .join('')

export const datar = (teks) => sebaris(potong(teks ?? ''))

// Isi yang lebih dari satu suku diberi kurung supaya (x+1)/(x-2) tidak terbaca
// x+1/x-2. Satu pecahan bertumpuk utuh dihitung satu suku.
export function kurung(teks, selalu = false) {
    const potongan = potong(teks)

    if (berkurung(teks) || (potongan.length === 1 && typeof potongan[0] !== 'string')) {
        return teks
    }

    if (! selalu && ! /[\s+\-−±×÷·*/=<>≤≥≠]/.test(teks)) {
        return teks
    }

    return '(' + teks + ')'
}

function berkurung(teks) {
    if (! teks.startsWith('(') || ! teks.endsWith(')')) {
        return false
    }

    let dalam = 0

    for (let nomor = 0; nomor < teks.length; nomor++) {
        dalam += teks[nomor] === '(' ? 1 : teks[nomor] === ')' ? -1 : 0

        if (dalam === 0 && nomor < teks.length - 1) {
            return false
        }
    }

    return true
}
