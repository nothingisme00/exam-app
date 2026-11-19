import { describe, expect, it } from 'vitest'
import { batas, datar, kurung, naik, potong, tutupKurung } from '../../resources/js/soal/rumus.js'

const bagi = (atas, bawah) => ({ jenis: 'pecahan', atas, bawah })
const pangkat = (...isi) => ({ jenis: 'pangkat', isi })
const indeks = (...isi) => ({ jenis: 'indeks', isi })

describe('potong', () => {
    it('membiarkan teks tanpa tanda', () => {
        expect(potong('Siapa presiden pertama?')).toEqual(['Siapa presiden pertama?'])
        expect(potong('x² + H₂O')).toEqual(['x² + H₂O'])
        expect(potong('')).toEqual([])
    })

    it('membaca pecahan di tengah kalimat', () => {
        expect(potong('Hasil dari [[x+1 / x−2]] = ...')).toEqual(['Hasil dari ', bagi(['x+1'], ['x−2']), ' = ...'])
    })

    it('membaca pecahan bersarang', () => {
        expect(potong('[[1/[[1/2]]]]')).toEqual([bagi(['1'], [bagi(['1'], ['2'])])])
        expect(potong('[[[[1/2]]/3]]')).toEqual([bagi([bagi(['1'], ['2'])], ['3'])])
    })

    // Garis miring di dalam kurung bukan pembelah, supaya pecahan sebaris
    // dari Word yang ada di atas tidak terbelah di tempat yang salah.
    it('membelah di garis miring yang tidak berkurung', () => {
        expect(potong('[[(a/b)/c]]')).toEqual([bagi(['(a/b)'], ['c'])])
        expect(potong('[[(a/b]]')).toEqual([bagi(['(a'], ['b'])])
    })

    // Tulisan setengah jadi di pratinjau tidak boleh hilang.
    it('menampilkan tanda yang belum lengkap apa adanya', () => {
        expect(potong('a [[x+1')).toEqual(['a [[x+1'])
        expect(potong('a [[x+1]] b')).toEqual(['a [[x+1]] b'])
        expect(potong('[[ [[1/2]]')).toEqual(['[[ ', bagi(['1'], ['2'])])
        expect(potong('x^(n+1')).toEqual(['x^(n+1'])
        expect(potong('2 ^ 3')).toEqual(['2 ^ 3'])
        expect(potong('√(x')).toEqual(['√(x'])
    })

    it('membaca pangkat dan indeks apa saja', () => {
        expect(potong('x^(a+b) + y')).toEqual(['x', pangkat('a+b'), ' + y'])
        expect(potong('x^2y')).toEqual(['x', pangkat('2'), 'y'])
        expect(potong('2^10')).toEqual(['2', pangkat('10')])
        expect(potong('U_(n+1) dan x_1')).toEqual(['U', indeks('n+1'), ' dan x', indeks('1')])
        expect(potong('e^(x^(2))')).toEqual(['e', pangkat('x', pangkat('2'))])
        expect(potong('2^([[1/2]])')).toEqual(['2', pangkat(bagi(['1'], ['2']))])
    })

    // Logaritma tidak punya tanda sendiri, pangkatnya cukup di depan log.
    it('membaca basis logaritma', () => {
        expect(potong('^(a)log b')).toEqual([pangkat('a'), 'log b'])
    })

    it('membaca batas integral, sigma, dan limit', () => {
        expect(potong('∫_(0)^(2) x dx')).toEqual([
            { jenis: 'batas', operator: '∫', samping: true, atas: ['2'], bawah: ['0'] }, ' x dx',
        ])
        expect(potong('∑^(n)_(i=1) i')).toEqual([
            { jenis: 'batas', operator: '∑', samping: false, atas: ['n'], bawah: ['i=1'] }, ' i',
        ])
        expect(potong('Nilai lim_(x→0) f(x)')).toEqual([
            'Nilai ', { jenis: 'batas', operator: 'lim', samping: false, atas: [], bawah: ['x→0'] }, ' f(x)',
        ])
    })

    it('membaca akar berkurung saja', () => {
        expect(potong('√(x+1) dan √8')).toEqual([{ jenis: 'akar', tanda: '√', isi: ['x+1'] }, ' dan √8'])
        expect(potong('⁵√(x)')).toEqual(['⁵', { jenis: 'akar', tanda: '√', isi: ['x'] }])
        expect(potong('∛((a+b))')).toEqual([{ jenis: 'akar', tanda: '∛', isi: ['(a+b)'] }])
    })
})

describe('datar', () => {
    it('menulis rumus jadi sebaris untuk ringkasan', () => {
        expect(datar('Hasil [[x+1/x−2]] dan [[1/2]]')).toBe('Hasil (x+1)/(x−2) dan 1/2')
        expect(datar('[[1/[[1/2]]]]')).toBe('1/(1/2)')
        expect(datar('x^(2) + x^(a+b) + U_(n)')).toBe('x² + x^(a+b) + Uₙ')
        expect(datar('∫_(0)^(2) x dx')).toBe('∫₀² x dx')
        expect(datar('^(2)log 8')).toBe('²log 8')
        expect(datar('√(x+1)')).toBe('√(x+1)')
        expect(datar(null)).toBe('')
    })
})

describe('pembantu', () => {
    it('memberi kurung pada lebih dari satu suku saja', () => {
        expect(kurung('x+1')).toBe('(x+1)')
        expect(kurung('x')).toBe('x')
        expect(kurung('(x+1)')).toBe('(x+1)')
        expect(kurung('(a)(b)', true)).toBe('((a)(b))')
        expect(kurung('x', true)).toBe('(x)')
    })

    it('menganggap satu rumus utuh satu suku', () => {
        expect(kurung('[[1/2]]')).toBe('[[1/2]]')
        expect(kurung('[[1/2]]+1')).toBe('([[1/2]]+1)')
    })

    it('mencari kurung tutup pasangannya', () => {
        expect(tutupKurung('(a(b)c)d', 0)).toBe(6)
        expect(tutupKurung('(a(b', 0)).toBe(-1)
    })

    it('menyusun batas dan melewati yang kosong', () => {
        expect(batas('0', '2')).toBe('_(0)^(2)')
        expect(batas(' ', '')).toBe('')
        expect(batas('i=1', '')).toBe('_(i=1)')
    })

    it('menulis pangkat huruf sebagai tanda', () => {
        expect(naik('a')).toBe('^a')
        expect(naik('x+y')).toBe('^(x+y)')
        expect(naik('[[1/2]]')).toBe('^(1/2)')
    })
})
