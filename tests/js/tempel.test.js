// @vitest-environment happy-dom
import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import { hurufKecil, ketikKecil, naik, sisipkan, teksTempelan, tempelTeks, turun } from '../../resources/js/soal/tempel.js'

// Isi papan klip di folder contoh-tempel diambil sungguhan dari Word dan
// Excel 16 lewat otomasi, 5 Oktober 2026, lalu bagian <head> dibuang kecuali
// di word-campur. Bentuk HTML Word tidak boleh ditebak dari ingatan, karena
// rumusnya bersembunyi di dalam komentar bersyarat dan gambar cadangannya
// menunjuk berkas di komputer guru.
const contoh = (nama) => [
    readFileSync(new URL('./contoh-tempel/' + nama + '.html', import.meta.url), 'utf8'),
    readFileSync(new URL('./contoh-tempel/' + nama + '.txt', import.meta.url), 'utf8'),
]

describe('pangkat dan indeks', () => {
    it('memakai huruf pangkat kalau semua hurufnya ada', () => {
        expect(naik('2')).toBe('²')
        expect(naik('n+1')).toBe('ⁿ⁺¹')
        expect(naik('2-')).toBe('²⁻')
        expect(turun('2')).toBe('₂')
        expect(turun('n')).toBe('ₙ')
    })

    // Dicampur seperti x^q⁺¹ lebih sulit dibaca daripada ditulis utuh.
    it('menulis utuh dengan tanda kalau ada satu huruf yang tidak punya versi kecil', () => {
        expect(naik('q')).toBe('^q')
        expect(naik('q+1')).toBe('^(q+1)')
        expect(naik('(q+1)')).toBe('^(q+1)')
        expect(turun('i=1')).toBe('_(i=1)')
    })

    it('mengubah satu huruf ketikan dan membiarkan yang tidak punya versi kecil', () => {
        expect(hurufKecil('2', 'naik')).toBe('²')
        expect(hurufKecil('2', 'turun')).toBe('₂')
        expect(hurufKecil('q', 'naik')).toBe('q')
    })
})

describe('tempel dari Word', () => {
    it('menerjemahkan rumus Insert Equation di tengah kalimat', () => {
        const hasil = teksTempelan(...contoh('word-campur'))

        expect(hasil.teks).toBe([
            'Tentukan akar dari x²-5x+6=0 dengan cara memfaktorkan.',
            'Hasil dari [[x+1/x-2]] untuk x = 3 adalah',
            'Nilai √(x+1) dan ∛8 adalah',
            'Hitung ∫₀² x²dx dan ∑_(i=1)ⁿ i',
            'Akar akarnya x₁+x₂=-[[b/a]] dan sudut sin θ=[[1/2]]',
            'Ion SO₄²⁻ dan Fe³⁺',
            'Matriks A=[1, 2; 3, 4]',
            'Rumus air H₂O dan ion SO₄²⁻ serta x² + yⁿ⁺¹',
        ].join('\n'))
    })

    // Matriks tetap ditulis supaya tidak ada yang hilang, tetapi guru diberi
    // tahu bahwa bentuk sebarisnya sulit dibaca siswa.
    it('memperingatkan matriks', () => {
        expect(teksTempelan(...contoh('word-campur')).peringatan).toMatch(/matriks/i)
    })

    it('menerjemahkan rumus yang disalin sendirian', () => {
        expect(teksTempelan(...contoh('word-rumus-saja'))).toEqual({ teks: 'x²-5x+6=0', peringatan: null })
    })

    it('menerjemahkan pangkat dan indeks biasa yang bukan rumus', () => {
        expect(teksTempelan(...contoh('word-format-biasa')))
            .toEqual({ teks: 'Rumus air H₂O dan ion SO₄²⁻ serta x² + yⁿ⁺¹', peringatan: null })
    })

    // Gambar cadangan rumus Word dibuang dengan tenang karena rumusnya sudah
    // terbaca. Gambar lain, termasuk rumus MathType, tidak bisa dibaca browser
    // karena menunjuk file:/// di komputer guru, dan tanpa peringatan kalimatnya
    // tertempel bolong tanpa guru sadar.
    it('memperingatkan gambar yang tidak ikut tertempel', () => {
        const hasil = teksTempelan(...contoh('word-gambar'))

        expect(hasil.teks).toBe('Perhatikan rumus berikut lalu hitung.')
        expect(hasil.peringatan).toMatch(/tidak ikut tertempel/)
    })
})

describe('tempel dari Excel dan situs', () => {
    it('menerjemahkan sel Excel berformat', () => {
        expect(teksTempelan(...contoh('excel-sel'))).toEqual({ teks: 'Rumus x² dan H₂O', peringatan: null })
    })

    // Bentuk keluaran KaTeX. Tampilannya aria-hidden, jadi rumusnya tidak
    // tertulis dua kali.
    it('membaca MathML dari KaTeX tanpa tampilan gandanya', () => {
        const html = '<p>Hitung <span class="katex"><span class="katex-mathml"><math xmlns="http://www.w3.org/1998/Math/MathML">'
            + '<semantics><mrow><msup><mi>x</mi><mn>2</mn></msup><mo>+</mo><mfrac><mn>1</mn><mn>2</mn></mfrac></mrow>'
            + '<annotation encoding="application/x-tex">x^2+\\frac{1}{2}</annotation></semantics></math></span>'
            + '<span class="katex-html" aria-hidden="true"><span class="mord mathnormal">x</span><span class="mord mtight">2</span>'
            + '<span class="mbin">+</span><span class="mfrac">12</span></span></span>.</p>'

        expect(teksTempelan(html, 'Hitung x2+12x^2+\\frac{1}{2}.')).toEqual({ teks: 'Hitung x²+[[1/2]].', peringatan: null })
    })

    it('membaca MathML dari MathJax', () => {
        const html = '<mjx-container class="MathJax" jax="CHTML"><mjx-math aria-hidden="true"><mjx-msqrt>x+1</mjx-msqrt></mjx-math>'
            + '<mjx-assistive-mml display="inline"><math><msqrt><mi>x</mi><mo>+</mo><mn>1</mn></msqrt>'
            + '<mo>=</mo><msubsup><mo>∑</mo><mi>k</mi><mi>n</mi></msubsup><mi>k</mi></math></mjx-assistive-mml></mjx-container>'

        expect(teksTempelan(html, '').teks).toBe('√(x+1)=∑ₖⁿ k')
    })
})

// Sejak 19 November 2026 pecahan bergaris jadi [[atas/bawah]] yang tampil
// bertumpuk. Yang di sumbernya memang sebaris atau miring tetap sebaris.
describe('pecahan', () => {
    const word = (isi) => '<p>A <!--[if gte msEquation 12]><m:oMath>' + isi + '</m:oMath><![endif]--></p>'
    const mathml = (isi) => '<p><math>' + isi + '</math></p>'

    it('menulis pecahan Word yang sebaris atau miring tetap sebaris', () => {
        const lin = '<m:f><m:fPr><m:type m:val="lin"/></m:fPr><m:num><m:r>x+1</m:r></m:num><m:den><m:r>2</m:r></m:den></m:f>'
        const bar = '<m:f><m:num><m:r>x+1</m:r></m:num><m:den><m:r>2</m:r></m:den></m:f>'

        expect(teksTempelan(word(lin), '').teks).toBe('A (x+1)/2')
        expect(teksTempelan(word(bar), '').teks).toBe('A [[x+1/2]]')
    })

    it('menulis pecahan MathML miring atau tanpa garis tetap sebaris', () => {
        expect(teksTempelan(mathml('<mfrac bevelled="true"><mi>a</mi><mi>b</mi></mfrac>'), '').teks).toBe('a/b')
        expect(teksTempelan(mathml('<mfrac linethickness="0"><mi>n</mi><mi>k</mi></mfrac>'), '').teks).toBe('n/k')
    })

    it('menulis pecahan di dalam pangkat tetap sebaris', () => {
        expect(teksTempelan(mathml('<msup><mi>x</mi><mfrac><mn>1</mn><mn>2</mn></mfrac></msup>'), '').teks).toBe('x^(1/2)')
    })

    it('tidak memberi kurung pada pecahan di dalam akar', () => {
        expect(teksTempelan(mathml('<msqrt><mfrac><mn>1</mn><mn>2</mn></mfrac></msqrt>'), '').teks).toBe('√[[1/2]]')
    })
})

describe('tempel teks polos', () => {
    // Huruf miring rumus tampil normal di laptop guru tetapi bisa jadi kotak
    // kosong di Android lama.
    it('meratakan huruf miring rumus dan karakter tak terlihat', () => {
        expect(teksTempelan('', '𝑥² + 𝑦 = ℎ dan sin⁡𝜃, 2⁢𝑥'))
            .toEqual({ teks: 'x² + y = h dan sin θ, 2x', peringatan: null })
    })

    it('membiarkan tempel biasa berjalan sendiri', () => {
        expect(teksTempelan('', 'Siapa presiden pertama?')).toBeNull()
        expect(teksTempelan('<p>Siapa presiden pertama?</p>', 'Siapa presiden pertama?')).toBeNull()
    })
})

describe('menyisipkan ke kotak', () => {
    function kotak(jenis, isi, kursor) {
        const satu = document.createElement(jenis)
        if (jenis === 'input') satu.type = 'text'
        document.body.append(satu)
        satu.value = isi
        satu.setSelectionRange(kursor, kursor)

        return satu
    }

    it('menyisipkan di kursor dan memberi tahu v-model', () => {
        const soal = kotak('textarea', 'ab', 1)
        let diketik = 0
        soal.addEventListener('input', () => diketik++)

        sisipkan(soal, 'X')

        expect(soal.value).toBe('aXb')
        expect(diketik).toBe(1)
    })

    it('menyatukan baris di kotak pilihan yang hanya satu baris', () => {
        const pilihan = kotak('input', '', 0)

        sisipkan(pilihan, 'x²\n+ 1')

        expect(pilihan.value).toBe('x² + 1')
    })

    it('menempel hasil terjemahan dan menolak tempel bawaan', () => {
        const soal = kotak('textarea', '', 0)
        let ditolak = false
        const [html, polos] = contoh('excel-sel')

        const hasil = tempelTeks({
            target: soal,
            clipboardData: { getData: (jenis) => (jenis === 'text/html' ? html : polos) },
            preventDefault: () => { ditolak = true },
        })

        expect(soal.value).toBe('Rumus x² dan H₂O')
        expect(ditolak).toBe(true)
        expect(hasil.peringatan).toBeNull()
    })

    it('mengetik pangkat selama tombolnya menyala', () => {
        const soal = kotak('textarea', 'x', 1)
        let ditolak = false

        ketikKecil({ target: soal, inputType: 'insertText', data: '2', preventDefault: () => { ditolak = true } }, 'naik')

        expect(soal.value).toBe('x²')
        expect(ditolak).toBe(true)
    })
})
