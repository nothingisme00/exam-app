// Rumus di teks soal. Soal tetap teks polos, dan bagian rumusnya ditandai
// dengan tulisan yang bisa diketik guru sendiri, juga di Excel:
//
//   [[atas/bawah]]      pecahan bertumpuk, sejak 19 November 2026
//   x^(a+b) x^2 x^n     pangkat
//   U_(n+1) x_1         indeks
//   ^(2)log 8           logaritma, pangkat di depan log
//   ∫_(0)^(2) ∑_(i=1)^(n) lim_(x→0)   batas di samping atau di atas bawah
//   √(x+1) ∛(x) ⁵√(x)   akar bergaris atas
//
// Tanda disisipkan papan Rumus dan tempel dari Word. Layar yang menampilkan
// soal utuh menggambarnya lewat Komponen/TeksRumus.vue, ringkasan yang
// dipotong memakai datar().
//
// Berkas ini ikut terunduh ke HP siswa, jadi jangan mengimpor tempel.js.

// Hanya huruf dari blok pangkat dan indeks Unicode, ditambah ¹²³ dari Latin-1.
// Inter tidak memuat blok itu, jadi hurufnya diambil dari huruf bawaan HP, dan
// huruf pangkat di luar blok ini seperti ᵃ belum tentu ada di Android lama.
// Kembar dengan app/Support/TeksRumus.php.
const PANGKAT = peta('0123456789+-−=()ni', '⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁻⁼⁽⁾ⁿⁱ')
const INDEKS = peta('0123456789+-−=()aehklmnopstx', '₀₁₂₃₄₅₆₇₈₉₊₋₋₌₍₎ₐₑₕₖₗₘₙₒₚₛₜₓ')

// ∫ batasnya di samping kanan, ∑ ∏ dan lim di atas dan bawah lambangnya.
const SAMPING = '∫∬∭∮'
const TENGAH = '∑∏'
const AKAR = '√∛∜'

function peta(dari, ke) {
    const tujuan = [...ke]

    return Object.fromEntries([...dari].map((huruf, nomor) => [huruf, tujuan[nomor]]))
}

// Larik potongan: teks biasa, atau token { jenis, ... } yang isinya larik lagi.
// Tanda tanpa pasangan tampil apa adanya, supaya tulisan setengah jadi di
// pratinjau tidak hilang.
export function potong(teks) {
    const hasil = []
    let biasa = ''
    let nomor = 0

    const dorong = (token) => {
        if (biasa) {
            hasil.push(biasa)
            biasa = ''
        }

        hasil.push(token)
    }

    while (nomor < teks.length) {
        const pecahan = teks.startsWith('[[', nomor) ? bacaPecahan(teks, nomor) : null

        if (pecahan) {
            dorong({ jenis: 'pecahan', atas: potong(pecahan.atas.trim()), bawah: potong(pecahan.bawah.trim()) })
            nomor = pecahan.akhir

            continue
        }

        const kecil = bacaKecil(teks, nomor)

        if (kecil) {
            const lain = bacaKecil(teks, kecil.akhir)
            const pasangan = lain && lain.jenis !== kecil.jenis ? lain : null
            const operator = operatorDi(biasa)

            if (operator) {
                const isi = (jenis) => [kecil, pasangan].find((satu) => satu?.jenis === jenis)?.isi ?? ''

                biasa = biasa.slice(0, -operator.length)
                dorong({
                    jenis: 'batas',
                    operator,
                    samping: SAMPING.includes(operator),
                    atas: potong(isi('pangkat')),
                    bawah: potong(isi('indeks')),
                })
                nomor = (pasangan ?? kecil).akhir

                continue
            }

            dorong({ jenis: kecil.jenis, isi: potong(kecil.isi) })
            nomor = kecil.akhir

            continue
        }

        const tutup = AKAR.includes(teks[nomor]) && teks[nomor + 1] === '(' ? tutupKurung(teks, nomor + 1) : -1

        if (tutup > 0) {
            dorong({ jenis: 'akar', tanda: teks[nomor], isi: potong(teks.slice(nomor + 2, tutup)) })
            nomor = tutup + 1

            continue
        }

        biasa += teks[nomor]
        nomor++
    }

    if (biasa) {
        hasil.push(biasa)
    }

    return hasil
}

function operatorDi(biasa) {
    if (biasa.endsWith('lim')) {
        return 'lim'
    }

    return (SAMPING + TENGAH).includes(biasa.at(-1)) ? biasa.at(-1) : null
}

// Letak kurung tutup pasangan kurung buka di `buka`, atau -1.
export function tutupKurung(teks, buka) {
    let dalam = 0

    for (let nomor = buka; nomor < teks.length; nomor++) {
        dalam += teks[nomor] === '(' ? 1 : teks[nomor] === ')' ? -1 : 0

        if (dalam === 0) {
            return nomor
        }
    }

    return -1
}

// Pangkat atau indeks: ^ atau _ lalu kurung berpasangan, deretan angka, atau
// satu huruf, supaya x^2 yang diketik guru di Excel ikut tampil.
const SATU_SUKU = /\d+|\p{L}/uy

function bacaKecil(teks, nomor) {
    if (teks[nomor] !== '^' && teks[nomor] !== '_') {
        return null
    }

    const jenis = teks[nomor] === '^' ? 'pangkat' : 'indeks'

    if (teks[nomor + 1] === '(') {
        const tutup = tutupKurung(teks, nomor + 1)

        return tutup < 0 ? null : { jenis, isi: teks.slice(nomor + 2, tutup), akhir: tutup + 1 }
    }

    SATU_SUKU.lastIndex = nomor + 1
    const temu = SATU_SUKU.exec(teks)

    return temu ? { jenis, isi: temu[0], akhir: nomor + 1 + temu[0].length } : null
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

function sebaris(potongan) {
    return potongan.map((satu) => {
        if (typeof satu === 'string') {
            return satu
        }

        switch (satu.jenis) {
            case 'pecahan':
                return kurung(sebaris(satu.atas)) + '/' + kurung(sebaris(satu.bawah))
            case 'pangkat':
                return naik(sebaris(satu.isi))
            case 'indeks':
                return turun(sebaris(satu.isi))
            case 'akar':
                return satu.tanda + '(' + sebaris(satu.isi) + ')'
            default:
                return satu.operator
                    + (satu.bawah.length ? turun(sebaris(satu.bawah)) : '')
                    + (satu.atas.length ? naik(sebaris(satu.atas)) : '')
        }
    }).join('')
}

export const datar = (teks) => sebaris(potong(teks ?? ''))

// Pangkat dan indeks memakai huruf Unicode kalau semua hurufnya ada, supaya
// teksnya tetap rapi di ringkasan. Selain itu ditulis dengan tanda, karena
// x^q⁺¹ lebih sulit dibaca daripada x^(q+1). Pecahan di dalamnya tetap
// sebaris, x^(1/2).
function kecilkan(teks, daftar, tanda) {
    teks = datar(teks)
    const rapat = teks.replace(/\s+/g, '')

    if ([...rapat].every((huruf) => daftar[huruf])) {
        return [...rapat].map((huruf) => daftar[huruf]).join('')
    }

    return tanda + (/^\p{L}$/u.test(rapat) ? rapat : kurung(teks.trim(), true))
}

export const naik = (teks) => kecilkan(teks, PANGKAT, '^')
export const turun = (teks) => kecilkan(teks, INDEKS, '_')

// Batas integral dan sigma. Yang kosong dilewati, jadi integral tak tentu
// cukup ∫.
export const batas = (bawah, atas) => (bawah.trim() ? '_(' + bawah.trim() + ')' : '') + (atas.trim() ? '^(' + atas.trim() + ')' : '')

// Isi yang lebih dari satu suku diberi kurung supaya (x+1)/(x-2) tidak terbaca
// x+1/x-2. Satu token rumus utuh, misalnya satu pecahan, dihitung satu suku.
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

    return tutupKurung(teks, 0) === teks.length - 1
}
