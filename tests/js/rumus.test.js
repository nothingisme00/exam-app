import { describe, expect, it } from 'vitest'
import { datar, kurung, potong } from '../../resources/js/soal/rumus.js'

const bagi = (atas, bawah) => ({ atas, bawah })

describe('potong', () => {
    it('membiarkan teks tanpa tanda', () => {
        expect(potong('Siapa presiden pertama?')).toEqual(['Siapa presiden pertama?'])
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
    })
})

describe('datar', () => {
    it('menulis pecahan bertumpuk jadi sebaris berkurung', () => {
        expect(datar('Hasil [[x+1/x−2]] dan [[1/2]]')).toBe('Hasil (x+1)/(x−2) dan 1/2')
        expect(datar('[[1/[[1/2]]]]')).toBe('1/(1/2)')
        expect(datar(null)).toBe('')
    })
})

describe('kurung', () => {
    it('memberi kurung pada lebih dari satu suku saja', () => {
        expect(kurung('x+1')).toBe('(x+1)')
        expect(kurung('x')).toBe('x')
        expect(kurung('(x+1)')).toBe('(x+1)')
        expect(kurung('x', true)).toBe('(x)')
    })

    it('menganggap satu pecahan bertumpuk satu suku', () => {
        expect(kurung('[[1/2]]')).toBe('[[1/2]]')
        expect(kurung('[[1/2]]+1')).toBe('([[1/2]]+1)')
    })
})
