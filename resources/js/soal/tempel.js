import { batas, kurung, naik, turun } from './rumus.js'

// Rumus yang ditempel guru dari Word, Excel, atau situs web ditulis ulang
// sebagai teks biasa yang tetap terbaca di HP siswa, keputusan pemilik produk
// 5 Oktober 2026. Soal tetap disimpan sebagai teks polos, memakai huruf
// pangkat Unicode (x², H₂O) dan tanda rumus di soal/rumus.js.
//
// Teks polos papan klip tidak bisa dipakai, karena Word menulis rumusnya
// sebagai x^2 dan ∫_0^2▒〖x^2 dx〗, dan format pangkat biasa hilang sama sekali.
// Yang dibaca versi HTML-nya. Contoh sungguhan ada di tests/js/contoh-tempel.

const HILANG = 'Ada rumus atau gambar yang tidak ikut tertempel. Tempel sebagai gambar.'
const RUMIT = 'Matriks dan rumus bertumpuk kurang rapi sebagai teks. Tempel sebagai gambar.'

// Tanda ada sesuatu yang perlu diterjemahkan. Tanpa itu tempel dibiarkan
// berjalan sendiri, supaya tempel teks biasa tidak pernah berubah.
const PERLU_DIBACA = /msEquation|<math[\s>]|<su[bp][\s>]|vertical-align:\s*su(per|b)|<v:imagedata|<o:OLEObject|src=["']?file:/i

const OPERATOR_BESAR = /^[∑∏∫∬∭∮⋃⋂]$/

// Integral, sigma, dan limit memakai batas bertumpuk, lihat soal/rumus.js.
// Lambang lain tetap pangkat dan indeks biasa.
const bawahAtas = (dasar, bawah, atas) => (OPERATOR_BESAR.test(dasar) || dasar === 'lim'
    ? dasar + batas(bawah, atas)
    : dasar + turun(bawah) + naik(atas))

// Pecahan Word dan MathML jadi pecahan bertumpuk, lihat soal/rumus.js. Yang di
// sumbernya memang sebaris, miring, atau tanpa garis tetap ditulis sebaris.
const pecahan = (atas, bawah, sebaris = false) => (sebaris
    ? kurung(atas.trim()) + '/' + kurung(bawah.trim())
    : '[[' + atas.trim() + '/' + bawah.trim() + ']]')

const AKAR = { '': '√', 2: '√', 3: '∛', 4: '∜' }
const akar = (derajat, isi) => (AKAR[derajat] ?? naik(derajat) + '√') + kurung(isi.trim())

const beriTanda = (dasar, tanda) => [...dasar].map((huruf) => huruf + tanda).join('')

// Huruf miring rumus (𝑥, U+1D400 ke atas, dan ℎ) jadi huruf biasa. NFKC
// dipakai per huruf, bukan ke seluruh teks, karena NFKC juga meratakan ² jadi 2.
function rapikan(teks) {
    return teks
        .replace(/[\u{1D400}-\u{1D7FF}ℎ]/gu, (huruf) => huruf.normalize('NFKC'))
        .replace(/⁡/g, ' ')
        .replace(/[⁢-⁤]/g, '')
        .replace(/ /g, ' ')
}

export function teksTempelan(html, polos) {
    if (html && PERLU_DIBACA.test(html)) {
        const hasil = dariHtml(html)

        return hasil.teks === polos && ! hasil.peringatan ? null : hasil
    }

    const rapi = rapikan(polos ?? '')

    return rapi === polos ? null : { teks: rapi, peringatan: null }
}

function dariHtml(html) {
    const awal = html.indexOf('<!--StartFragment-->')
    const akhir = html.indexOf('<!--EndFragment-->')

    if (awal >= 0 && akhir > awal) {
        html = html.slice(awal + '<!--StartFragment-->'.length, akhir)
    }

    html = buangCadangan(html)

    const hilang = /<v:imagedata|<o:OLEObject|<img[^>]*\ssrc=["']?file:/i.test(html)

    // Rumus Word ada di dalam komentar bersyarat, jadi pembungkusnya dilepas.
    // Komentar bersyarat lain dan penandanya dibuang, karena tidak semua
    // pembaca HTML memperlakukannya sebagai komentar.
    html = html
        .replace(/<!--\[if gte msEquation 12\]>([\s\S]*?)<!\[endif\]-->/g, '$1')
        .replace(/<!--\[if [^\]]*\]>[\s\S]*?<!\[endif\]-->/g, '')
        .replace(/<!\[(if [^\]]*|endif)\]>/g, '')

    const keadaan = { rumit: false }
    const dokumen = new DOMParser().parseFromString(html, 'text/html')
    const teks = tulisHtml(dokumen.body, keadaan)
        .replace(/ {2,}/g, ' ')
        .replace(/ *\n */g, '\n')
        .replace(/\t+\n/g, '\n')
        .trim()

    return {
        teks: rapikan(teks),
        peringatan: hilang ? HILANG : keadaan.rumit ? RUMIT : null,
    }
}

// Word menaruh gambar cadangan tiap rumus di <![if !msEquation]> sampai
// <![endif]> pasangannya. Di dalamnya ada bersyarat lain, jadi dihitung
// kedalamannya, bukan dicocokkan dengan pola.
function buangCadangan(html) {
    let hasil = ''
    let dari = 0
    let dalam = 0

    for (const temu of html.matchAll(/<!(?:--)?\[if ([^\]]*)\]>|<!\[endif\](?:--)?>/g)) {
        if (dalam === 0) {
            if (temu[1] === '!msEquation') {
                hasil += html.slice(dari, temu.index)
                dalam = 1
            }

            continue
        }

        dalam += temu[1] === undefined ? -1 : 1

        if (dalam === 0) {
            dari = temu.index + temu[0].length
        }
    }

    return dalam ? hasil : hasil + html.slice(dari)
}

const LEWATI = new Set(['script', 'style', 'head', 'title', 'img', 'svg', 'template'])
const BLOK = new Set(['p', 'div', 'li', 'tr', 'table', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'dt', 'dd'])

// nodeName, bukan localName. Chrome menyimpan m:f utuh sebagai localName,
// sedangkan pembaca lain memisahkan awalannya jadi f, dan m:sup tertukar
// dengan <sup> biasa.
const nama = (simpul) => simpul.nodeName.toLowerCase()

function tulisHtml(simpul, keadaan) {
    if (simpul.nodeType === 3) {
        return simpul.data.replace(/\s+/g, ' ')
    }

    if (simpul.nodeType !== 1 || LEWATI.has(nama(simpul)) || simpul.getAttribute('aria-hidden') === 'true') {
        return ''
    }

    if (nama(simpul) === 'm:omath') {
        return rumusWord(simpul, keadaan)
    }

    if (nama(simpul) === 'math') {
        return rumusMathMl(simpul, keadaan)
    }

    if (nama(simpul) === 'br') {
        return '\n'
    }

    const isi = [...simpul.childNodes].map((anak) => tulisHtml(anak, keadaan)).join('')
    const gaya = simpul.getAttribute('style') ?? ''

    if (nama(simpul) === 'sup' || /vertical-align:\s*super/i.test(gaya)) {
        return naik(isi)
    }

    if (nama(simpul) === 'sub' || /vertical-align:\s*sub/i.test(gaya)) {
        return turun(isi)
    }

    if (nama(simpul) === 'td' || nama(simpul) === 'th') {
        return isi + '\t'
    }

    return BLOK.has(nama(simpul)) && ! isi.endsWith('\n') ? isi + '\n' : isi
}

const anakBernama = (induk, dicari) => [...induk.children].filter((anak) => nama(anak) === dicari)

// Pengaturan seperti <m:chr m:val="∑"/> ditulis Word sebagai tag yang tidak
// pernah ditutup, jadi pembaca HTML bisa menyarangkannya. Dicari di semua
// turunan, bukan hanya anak langsung.
function nilaiPengaturan(pengaturan, dicari, bawaan) {
    const temu = pengaturan && [...pengaturan.getElementsByTagName('*')].find((satu) => nama(satu) === dicari)

    return temu ? (temu.getAttribute('m:val') ?? '') : bawaan
}

// Rumus Insert Equation Word (OMML). Teks hanya ada di m:r, sisanya susunan.
function rumusWord(simpul, keadaan) {
    const bagian = (dicari) => {
        const temu = anakBernama(simpul, 'm:' + dicari)[0]

        return temu ? rumusWord(temu, keadaan) : ''
    }
    const semua = (dicari) => anakBernama(simpul, 'm:' + dicari).map((anak) => rumusWord(anak, keadaan))

    switch (nama(simpul)) {
        case 'm:r':
            return simpul.textContent.replace(/\s+/g, ' ')
        case 'm:ssup':
            return bagian('e') + naik(bagian('sup'))
        case 'm:ssub':
            return bagian('e') + turun(bagian('sub'))
        case 'm:ssubsup':
            return bagian('e') + turun(bagian('sub')) + naik(bagian('sup'))
        case 'm:spre':
            return naik(bagian('sup')) + turun(bagian('sub')) + bagian('e')
        case 'm:f':
            return pecahan(bagian('num'), bagian('den'), nilaiPengaturan(anakBernama(simpul, 'm:fpr')[0], 'm:type', 'bar') !== 'bar')
        case 'm:rad':
            return akar(bagian('deg').trim(), bagian('e'))
        case 'm:nary':
            return bawahAtas(nilaiPengaturan(anakBernama(simpul, 'm:narypr')[0], 'm:chr', '∫'), bagian('sub'), bagian('sup')) + ' ' + bagian('e')
        case 'm:func': {
            const isi = bagian('e')

            return bagian('fname') + (isi.startsWith('(') ? '' : ' ') + isi
        }
        case 'm:limlow':
            return bawahAtas(bagian('e'), bagian('lim'), '')
        case 'm:limupp':
            return bagian('e') + naik(bagian('lim'))
        case 'm:d': {
            const pengaturan = anakBernama(simpul, 'm:dpr')[0]

            return nilaiPengaturan(pengaturan, 'm:begchr', '(')
                + semua('e').join(nilaiPengaturan(pengaturan, 'm:sepchr', '|'))
                + nilaiPengaturan(pengaturan, 'm:endchr', ')')
        }
        case 'm:bar':
            return beriTanda(bagian('e'), '̅')
        case 'm:acc':
            return beriTanda(bagian('e'), nilaiPengaturan(anakBernama(simpul, 'm:accpr')[0], 'm:chr', '̂'))
        case 'm:m':
            keadaan.rumit = true

            return anakBernama(simpul, 'm:mr')
                .map((baris) => anakBernama(baris, 'm:e').map((sel) => rumusWord(sel, keadaan)).join(', '))
                .join('; ')
        case 'm:eqarr':
            keadaan.rumit = true

            return semua('e').join('; ')
    }

    if (nama(simpul).endsWith('pr')) {
        return ''
    }

    return [...simpul.children].map((anak) => rumusWord(anak, keadaan)).join('')
}

const AKSEN = { '¯': '̅', '‾': '̅', '→': '⃗', '^': '̂', 'ˆ': '̂', '˙': '̇', '~': '̃', '˜': '̃' }

// MathML dari situs yang memakai MathJax atau KaTeX.
function rumusMathMl(simpul, keadaan) {
    const anak = [...simpul.children]
    const ke = (nomor) => (anak[nomor] ? rumusMathMl(anak[nomor], keadaan) : '')
    const semua = () => anak.map((satu) => rumusMathMl(satu, keadaan)).join('')
    const jeda = () => (OPERATOR_BESAR.test(ke(0)) ? ' ' : '')

    switch (nama(simpul)) {
        case 'mi':
        case 'mn':
        case 'mo':
        case 'mtext':
        case 'ms':
            return simpul.textContent.trim()
        case 'annotation':
        case 'annotation-xml':
        case 'mphantom':
            return ''
        case 'msup':
            return ke(0) + naik(ke(1)) + jeda()
        case 'msub':
        case 'munder':
            return bawahAtas(ke(0), ke(1), '') + jeda()
        case 'msubsup':
        case 'munderover':
            return bawahAtas(ke(0), ke(1), ke(2)) + jeda()
        case 'mover':
            return AKSEN[ke(1)] ? beriTanda(ke(0), AKSEN[ke(1)]) : ke(0) + naik(ke(1)) + jeda()
        case 'mfrac':
            return pecahan(ke(0), ke(1), simpul.getAttribute('bevelled') === 'true' || /^0(\D|$)/.test(simpul.getAttribute('linethickness') ?? ''))
        case 'msqrt':
            return akar('', semua())
        case 'mroot':
            return akar(ke(1), ke(0))
        case 'mfenced':
            return (simpul.getAttribute('open') ?? '(')
                + anak.map((satu) => rumusMathMl(satu, keadaan)).join(simpul.getAttribute('separators')?.trim()[0] ?? ',')
                + (simpul.getAttribute('close') ?? ')')
        case 'mtable':
            keadaan.rumit = true

            return anak.map((baris) => [...baris.children].map((sel) => rumusMathMl(sel, keadaan)).join(', ')).join('; ')
    }

    return semua()
}

export function bisaDitulis(kotak) {
    return kotak?.localName === 'textarea' || (kotak?.localName === 'input' && kotak.type === 'text')
}

// insertText menjaga Ctrl+Z guru dan memicu v-model seperti ketikan biasa.
// setRangeText hanya cadangan untuk browser yang menolaknya.
export function sisipkan(kotak, teks) {
    const isi = kotak.localName === 'input' ? teks.replace(/\s*\n\s*/g, ' ') : teks

    kotak.focus()

    if (document.execCommand?.('insertText', false, isi)) {
        return
    }

    kotak.setRangeText(isi, kotak.selectionStart, kotak.selectionEnd, 'end')
    kotak.dispatchEvent(new Event('input', { bubbles: true }))
}

// Satu soal yang disalin dari naskah Word beserta pilihannya, misalnya
// "1. Hasil 12 × 5 adalah ... A. 50 B. 60 C. 70 Kunci: B", dipecah jadi
// kalimat soal, pilihan, dan kunci, permintaan pemilik produk 19 November
// 2026. Penanda pilihan wajib berurutan mulai A dan paling sedikit sampai B,
// supaya kalimat biasa seperti "vitamin A. Banyak" tidak ikut terpecah.
// Mengembalikan null kalau bukan soal berpilihan.
const HURUF_PILIHAN = ['A', 'B', 'C', 'D', 'E']
const PENANDA = /(^|\s)([A-Ea-e])[.)][ \t]+/g
const BARIS_KUNCI = /(?:^|\n)[ \t]*(?:kunci(?:[ \t]+jawaban)?|jawaban(?:[ \t]+benar)?)[ \t]*[:=][ \t]*([A-Ea-e](?:[ \t]*(?:[,;/&]|dan)?[ \t]*[A-Ea-e])*)[ \t]*\.?[ \t]*(?=\n|$)/i
const rapat = (teks) => teks.replace(/\s+/g, ' ').trim()

export function pecahSoal(asli) {
    let teks = (asli ?? '').replace(/\r\n?/g, '\n')
    let hurufKunci = ''
    const kunci = teks.match(BARIS_KUNCI)

    if (kunci) {
        hurufKunci = kunci[1].replace(/dan/gi, '')
        teks = teks.slice(0, kunci.index) + teks.slice(kunci.index + kunci[0].length)
    }

    // Diambil awal A yang terakhir, karena pilihan selalu di ujung soal dan
    // huruf A bisa saja muncul di kalimat soalnya.
    const tanda = [...teks.matchAll(PENANDA)]
    let urutan = []

    tanda.forEach((satu, mulai) => {
        if (satu[2].toUpperCase() !== 'A') {
            return
        }

        const calon = [satu]

        for (const berikut of tanda.slice(mulai + 1)) {
            if (calon.length < HURUF_PILIHAN.length && berikut[2].toUpperCase() === HURUF_PILIHAN[calon.length]) {
                calon.push(berikut)
            }
        }

        if (calon.length >= 2) {
            urutan = calon
        }
    })

    if (! urutan.length) {
        return null
    }

    const awal = (satu) => satu.index + satu[1].length
    const pilihan = urutan.map((satu, ke) => rapat(teks.slice(satu.index + satu[0].length, urutan[ke + 1] ? awal(urutan[ke + 1]) : undefined)))

    if (pilihan.some((isi) => ! isi)) {
        return null
    }

    return {
        teks: teks.slice(0, awal(urutan[0])).replace(/^\s*\d{1,3}[.)]\s+/, '').trim(),
        pilihan,
        kunci: [...new Set([...hurufKunci.toUpperCase()].map((huruf) => HURUF_PILIHAN.indexOf(huruf)))]
            .filter((nomor) => nomor >= 0 && nomor < pilihan.length)
            .sort((a, b) => a - b),
    }
}

// Dipasang di @paste formulir. Mengembalikan hasil terjemahan beserta
// peringatannya, atau null kalau tempelnya dibiarkan berjalan biasa.
export function tempelTeks(peristiwa) {
    if (! bisaDitulis(peristiwa.target)) {
        return null
    }

    const data = peristiwa.clipboardData
    const hasil = teksTempelan(data.getData('text/html'), data.getData('text/plain'))

    if (hasil) {
        peristiwa.preventDefault()
        sisipkan(peristiwa.target, hasil.teks)
    }

    return hasil
}
