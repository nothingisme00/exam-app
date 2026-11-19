<script setup>
import { computed, nextTick, ref, useTemplateRef } from 'vue'
import { naik, sisipkan, turun } from '../soal/tempel.js'

// Papan simbol untuk menulis rumus tanpa Word, keputusan pemilik produk
// 5 Oktober 2026. Simbol masuk ke kotak yang terakhir dipilih guru.
//
// Semua tombol menolak mousedown, supaya kursor dan papan ketik HP tidak lepas
// dari kotak soal waktu tombolnya ditekan.
const props = defineProps({
    // Fungsi, bukan elemen, karena kotak pilihan yang terakhir dipilih bisa
    // sudah dihapus waktu tombolnya ditekan.
    kotak: { type: Function, required: true },
})

const arah = defineModel('arah', { type: String, default: null })

const KECIL = { naik: ['x²', 'Pangkat'], turun: ['x₂', 'Indeks'] }
const SIMBOL = [...'√π°±×÷≤≥≠≈∞∠∫∑αβθλμρΔΩ→⇌↑↓']

// Seperti tombol x² di Word. Tulisan yang diblok langsung diubah. Tanpa blok,
// tombolnya menyala dan ketikan berikutnya ikut kecil sampai ditekan lagi.
function tulisKecil(ke) {
    const tujuan = props.kotak()

    if (tujuan.selectionStart !== tujuan.selectionEnd) {
        const terblok = tujuan.value.slice(tujuan.selectionStart, tujuan.selectionEnd)
        sisipkan(tujuan, ke === 'naik' ? naik(terblok) : turun(terblok))

        return
    }

    arah.value = arah.value === ke ? null : ke
    tujuan.focus()
}

// Pecahan bertumpuk sejak 19 November 2026, ditulis [[atas/bawah]], lihat
// soal/rumus.js. Kotak tujuannya dicatat saat tombol ditekan, karena isian
// Atas ikut tercatat sebagai kotak terakhir begitu dipilih. Kotak soal
// menyimpan letak kursor dan bloknya walau fokus pindah, jadi pecahan masuk di
// tempat kursor tadi dan menggantikan tulisan yang diblok.
const pecahan = ref(null)
const isianAtas = useTemplateRef('isianAtas')
const isianBawah = useTemplateRef('isianBawah')
let tujuanPecahan = null

const pecahanLengkap = computed(() => Boolean(pecahan.value?.atas.trim() && pecahan.value?.bawah.trim()))

function bukaPecahan() {
    if (pecahan.value) {
        tutupPecahan()

        return
    }

    tujuanPecahan = props.kotak()
    pecahan.value = {
        atas: tujuanPecahan.value.slice(tujuanPecahan.selectionStart, tujuanPecahan.selectionEnd).trim(),
        bawah: '',
    }
    nextTick(() => (pecahan.value.atas ? isianBawah : isianAtas).value.focus())
}

function tutupPecahan() {
    const tujuan = tujuanPecahan?.isConnected ? tujuanPecahan : props.kotak()

    pecahan.value = null
    tujuanPecahan = null
    tujuan.focus()
}

function sisipkanPecahan() {
    if (! pecahanLengkap.value) {
        return
    }

    const tujuan = tujuanPecahan?.isConnected ? tujuanPecahan : props.kotak()
    const isi = '[[' + pecahan.value.atas.trim() + '/' + pecahan.value.bawah.trim() + ']]'

    pecahan.value = null
    tujuanPecahan = null
    sisipkan(tujuan, isi)
}

// Enter tidak boleh mengirim formulir soal. Di Atas ia pindah ke Bawah.
function enterAtas() {
    if (pecahan.value.bawah.trim()) {
        sisipkanPecahan()
    } else {
        isianBawah.value.focus()
    }
}
</script>

<template>
    <div>
        <div class="flex flex-wrap gap-1.5" role="group" aria-label="Simbol rumus">
            <button
                v-for="([tulisan, label], ke) in KECIL"
                :key="ke"
                type="button"
                class="tombol tombol-kecil min-w-11 px-2"
                :class="arah === ke ? 'tombol-utama' : 'tombol-sekunder'"
                :aria-pressed="arah === ke"
                :aria-label="label"
                :title="label"
                @mousedown.prevent
                @click="tulisKecil(ke)"
            >
                {{ tulisan }}
            </button>

            <button
                type="button"
                class="tombol tombol-kecil min-w-11 px-2"
                :class="pecahan ? 'tombol-utama' : 'tombol-sekunder'"
                :aria-expanded="Boolean(pecahan)"
                aria-label="Pecahan"
                title="Pecahan"
                @mousedown.prevent
                @click="bukaPecahan"
            >
                <span class="pecahan text-sm" aria-hidden="true"><span>a</span><span>b</span></span>
            </button>

            <button
                v-for="simbol in SIMBOL"
                :key="simbol"
                type="button"
                class="tombol tombol-sekunder tombol-kecil min-w-11 px-2"
                @mousedown.prevent
                @click="sisipkan(kotak(), simbol)"
            >
                {{ simbol }}
            </button>
        </div>

        <div v-if="pecahan" class="mt-3 flex flex-wrap items-center gap-3 rounded-xl bg-slate-50 p-3">
            <div class="flex w-48 flex-col gap-1.5">
                <input
                    ref="isianAtas"
                    v-model="pecahan.atas"
                    type="text"
                    class="isian text-center"
                    placeholder="Atas"
                    aria-label="Atas pecahan"
                    @keydown.enter.prevent="enterAtas"
                    @keydown.esc.prevent="tutupPecahan"
                >
                <span class="h-0.5 rounded-full bg-slate-700" aria-hidden="true" />
                <input
                    ref="isianBawah"
                    v-model="pecahan.bawah"
                    type="text"
                    class="isian text-center"
                    placeholder="Bawah"
                    aria-label="Bawah pecahan"
                    @keydown.enter.prevent="sisipkanPecahan"
                    @keydown.esc.prevent="tutupPecahan"
                >
            </div>

            <div class="flex gap-2">
                <button type="button" class="tombol tombol-utama tombol-kecil" :disabled="! pecahanLengkap" @click="sisipkanPecahan">
                    Sisipkan
                </button>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tutupPecahan">
                    Batal
                </button>
            </div>
        </div>
    </div>
</template>
