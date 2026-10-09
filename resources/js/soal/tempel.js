// Rumus yang ditempel guru dari Word, Excel, atau situs web ditulis ulang
// sebagai teks biasa yang tetap terbaca di HP siswa, keputusan pemilik produk
// 5 Oktober 2026. Soal tetap disimpan sebagai teks polos, jadi pangkat dan
// indeks memakai huruf pangkat Unicode (x², H₂O) dan pecahan ditulis sebaris.
//
// Teks polos papan klip tidak bisa dipakai, karena Word menulis rumusnya
// sebagai x^2 dan ∫_0^2▒〖x^2 dx〗, dan format pangkat biasa hilang sama sekali.
// Yang dibaca versi HTML-nya. Contoh sungguhan ada di tests/js/contoh-tempel.

// Hanya huruf dari blok pangkat dan indeks Unicode, ditambah ¹²³ dari Latin-1.
// Inter tidak memuat blok itu, jadi hurufnya diambil dari huruf bawaan HP, dan
// huruf pangkat di luar blok ini seperti ᵃ belum tentu ada di Android lama.
const PANGKAT = peta('0123456789+-−=()ni', '⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁻⁼⁽⁾ⁿⁱ')
const INDEKS = peta('0123456789+-−=()aehklmnopstx', '₀₁₂₃₄₅₆₇₈₉₊₋₋₌₍₎ₐₑₕₖₗₘₙₒₚₛₜₓ')

const HILANG = 'Ada rumus atau gambar yang tidak ikut tertempel. Tempel sebagai gambar.'
const RUMIT = 'Matriks dan rumus bertumpuk kurang rapi sebagai teks. Tempel sebagai gambar.'

// Tanda ada sesuatu yang perlu diterjemahkan. Tanpa itu tempel dibiarkan
// berjalan sendiri, supaya tempel teks biasa tidak pernah berubah.
const PERLU_DIBACA = /msEquation|<math[\s>]|<su[bp][\s>]|vertical-align:\s*su(per|b)|<v:imagedata|<o:OLEObject|src=["']?file:/i

const OPERATOR_BESAR = /^[∑∏∫∬∭∮⋃⋂]$/

function peta(dari, ke) {
    const tujuan = [...ke]

    return Object.fromEntries([...dari].map((huruf, nomor) => [huruf, tujuan[nomor]]))
}

function kecilkan(teks, daftar, tanda) {
    const rapat = teks.replace(/\s+/g, '')

    if ([...rapat].every((huruf) => daftar[huruf])) {
        return [...rapat].map((huruf) => daftar[huruf]).join('')
    }

    return tanda + ([...rapat].length === 1 ? rapat : kurung(teks.trim(), true))
}

export const naik = (teks) => kecilkan(teks, PANGKAT, '^')
export const turun = (teks) => kecilkan(teks, INDEKS, '_')

export function hurufKecil(huruf, arah) {
    return (arah === 'naik' ? PANGKAT : INDEKS)[huruf] ?? huruf
}

// Pecahan dan akar ditulis sebaris, jadi isi yang lebih dari satu suku diberi
// kurung supaya (x+1)/(x-2) tidak terbaca x+1/x-2.
function kurung(teks, selalu = false) {
    if (berkurung(teks) || (! selalu && ! /[\s+\-−±×÷·*/=<>≤≥≠]/.test(teks))) {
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

const pecahan = (atas, bawah) => kurung(atas.trim()) + '/' + kurung(bawah.trim())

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
            return pecahan(bagian('num'), bagian('den'))
        case 'm:rad':
            return akar(bagian('deg').trim(), bagian('e'))
        case 'm:nary':
            return nilaiPengaturan(anakBernama(simpul, 'm:narypr')[0], 'm:chr', '∫')
                + turun(bagian('sub')) + naik(bagian('sup')) + ' ' + bagian('e')
        case 'm:func': {
            const isi = bagian('e')

            return bagian('fname') + (isi.startsWith('(') ? '' : ' ') + isi
        }
        case 'm:limlow':
            return bagian('e') + turun(bagian('lim'))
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
            return ke(0) + turun(ke(1)) + jeda()
        case 'msubsup':
        case 'munderover':
            return ke(0) + turun(ke(1)) + naik(ke(2)) + jeda()
        case 'mover':
            return AKSEN[ke(1)] ? beriTanda(ke(0), AKSEN[ke(1)]) : ke(0) + naik(ke(1)) + jeda()
        case 'mfrac':
            return pecahan(ke(0), ke(1))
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

// Tombol x² dan x₂ yang menyala, seperti tombol yang sama di Word. Huruf yang
// tidak punya versi kecil tetap ditulis biasa. Ketikan lewat papan ketik HP
// yang menyusun kata (composition) tidak tertangkap di sini, angka tetap.
export function ketikKecil(peristiwa, arah) {
    if (! arah || peristiwa.inputType !== 'insertText' || ! peristiwa.data || ! bisaDitulis(peristiwa.target)) {
        return
    }

    const hasil = [...peristiwa.data].map((huruf) => hurufKecil(huruf, arah)).join('')

    if (hasil !== peristiwa.data) {
        peristiwa.preventDefault()
        sisipkan(peristiwa.target, hasil)
    }
}
