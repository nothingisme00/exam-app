<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { batas, naik, turun, tutupKurung } from '../soal/rumus.js'
import { sisipkan } from '../soal/tempel.js'

// Papan simbol untuk menulis rumus tanpa Word, keputusan pemilik produk
// 5 Oktober 2026. Simbol masuk ke kotak yang terakhir dipilih guru. Tanda
// rumusnya dijelaskan di soal/rumus.js.
//
// Semua tombol menolak mousedown, supaya kursor dan papan ketik HP tidak lepas
// dari kotak soal waktu tombolnya ditekan.
const props = defineProps({
    // Fungsi, bukan elemen, karena kotak pilihan yang terakhir dipilih bisa
    // sudah dihapus waktu tombolnya ditekan.
    kotak: { type: Function, required: true },
})

const arah = defineModel('arah', { type: String, default: null })

const KECIL = { naik: ['x²', 'Pangkat', '^', naik], turun: ['x₂', 'Indeks', '_', turun] }
const SIMBOL = [...'π°±×÷≤≥≠≈∞∠αβθλμρΔΩ→⇌↑↓']

// Seperti tombol x² di Word, sejak 19 November 2026 untuk pangkat apa saja.
// Tulisan yang diblok langsung diubah. Tanpa blok, tombolnya menyisipkan ^()
// dan kursor masuk ke kurungnya, jadi huruf dan tanda apa saja yang diketik
// masuk pangkat. Ketikan biasa di dalam kurung juga jalan dengan papan ketik
// HP yang menyusun kata, yang dulu lolos dari pengubah huruf pangkat.
//
// Keadaan menyalanya dipegang `ketikan`, bukan dibaca dari `arah`, karena
// nilai v-model baru kembali dari induk sesudah halaman digambar ulang.
let ketikan = null

function tulisKecil(ke) {
    const tujuan = props.kotak()

    if (tujuan.selectionStart !== tujuan.selectionEnd) {
        const terblok = tujuan.value.slice(tujuan.selectionStart, tujuan.selectionEnd)
        sisipkan(tujuan, KECIL[ke][3](terblok))

        return
    }

    const menyala = ketikan?.ke
    tutupKecil()

    if (menyala === ke) {
        return
    }

    sisipkan(tujuan, KECIL[ke][2] + '()')
    const kursor = tujuan.selectionEnd - 1
    tujuan.setSelectionRange(kursor, kursor)
    ketikan = { kotak: tujuan, awal: kursor - 2, ke }
    arah.value = ke
}

// Kurung yang kosong dibuang, dan yang semua hurufnya punya huruf pangkat
// diganti Unicode (^(2) jadi ²), supaya ringkasan tetap rapi. Lalu kursor
// keluar dari kurungnya.
function tutupKecil() {
    const sedang = ketikan
    ketikan = null
    arah.value = null

    if (! sedang?.kotak.isConnected) {
        return
    }

    const { kotak, awal } = sedang
    const tanda = kotak.value[awal]
    const akhir = kotak.value[awal + 1] === '(' && '^_'.includes(tanda) ? tutupKurung(kotak.value, awal + 1) : -1

    if (akhir < 0) {
        kotak.focus()

        return
    }

    const isi = kotak.value.slice(awal + 2, akhir)
    kotak.setSelectionRange(awal, akhir + 1)
    sisipkan(kotak, isi.trim() ? (tanda === '^' ? naik(isi) : turun(isi)) : '')
}

// Simpan, tutup papan, dan pindah soal mematikan mode dari luar. Kurung yang
// tertinggal dibiarkan, karena tetap tampil benar.
watch(arah, (baru) => {
    if (! baru) {
        ketikan = null
    }
})

const AKAR = { '': '√', 2: '√', 3: '∛', 4: '∜' }

// Spasi sesudah ∫ dan ∑ tidak bisa dipatahkan, supaya lambangnya tidak
// tertinggal sendirian di ujung baris HP.
const SPASI_LEKAT = ' '

// Tombol berisian. `blok` adalah isian yang diisi tulisan yang sedang diblok.
const RUMUS = {
    pecahan: {
        label: 'Pecahan',
        isian: { atas: 'Atas', bawah: 'Bawah' },
        wajib: ['atas', 'bawah'],
        blok: 'atas',
        susun: (isi) => '[[' + isi.atas + '/' + isi.bawah + ']]',
    },
    akar: {
        tombol: '√',
        label: 'Akar',
        isian: { isi: 'Isi akar', derajat: 'Pangkat akar' },
        wajib: ['isi'],
        blok: 'isi',
        susun: (isi) => (AKAR[isi.derajat] ?? naik(isi.derajat) + '√') + '(' + isi.isi + ')',
    },
    log: {
        tombol: 'log',
        label: 'Logaritma',
        isian: { basis: 'Basis', numerus: 'Numerus' },
        wajib: ['basis', 'numerus'],
        blok: 'numerus',
        susun: (isi) => naik(isi.basis) + 'log ' + isi.numerus,
    },
    integral: {
        tombol: '∫',
        label: 'Integral',
        isian: { bawah: 'Batas bawah', atas: 'Batas atas', fungsi: 'Fungsi' },
        wajib: ['fungsi'],
        blok: 'fungsi',
        susun: (isi) => '∫' + batas(isi.bawah, isi.atas) + SPASI_LEKAT + isi.fungsi + ' dx',
    },
    sigma: {
        tombol: '∑',
        label: 'Sigma',
        isian: { bawah: 'Bawah', atas: 'Atas', isi: 'Isi' },
        wajib: ['isi'],
        blok: 'isi',
        susun: (isi) => '∑' + batas(isi.bawah, isi.atas) + SPASI_LEKAT + isi.isi,
    },
    limit: {
        tombol: 'lim',
        label: 'Limit',
        isian: { variabel: 'Variabel', tuju: 'Mendekati', fungsi: 'Fungsi' },
        wajib: ['variabel', 'tuju', 'fungsi'],
        blok: 'fungsi',
        susun: (isi) => 'lim_(' + isi.variabel + '→' + isi.tuju + ') ' + isi.fungsi,
    },
}

// Kotak tujuannya dicatat saat tombol ditekan, karena isian di sini ikut
// tercatat sebagai kotak terakhir begitu dipilih. Kotak soal menyimpan letak
// kursor dan bloknya walau fokus pindah, jadi rumus masuk di tempat kursor tadi
// dan menggantikan tulisan yang diblok.
const terbuka = ref(null)
const isian = ref({})
// Diisi lewat ref fungsi menurut urutan isian. Larik ref bawaan v-for tidak
// menjamin urutannya, padahal Enter pindah ke isian berikutnya.
const kotakIsian = []
let tujuanRumus = null

const rumus = computed(() => RUMUS[terbuka.value])
const lengkap = computed(() => rumus.value?.wajib.every((kunci) => isian.value[kunci]?.trim()))

function buka(nama) {
    const menyala = terbuka.value
    tutup()

    if (menyala === nama) {
        return
    }

    tujuanRumus = props.kotak()
    const blok = tujuanRumus.value.slice(tujuanRumus.selectionStart, tujuanRumus.selectionEnd).trim()

    terbuka.value = nama
    isian.value = Object.fromEntries(Object.keys(RUMUS[nama].isian).map((kunci) => [kunci, kunci === RUMUS[nama].blok ? blok : '']))
    nextTick(() => (kotakIsian.find((satu) => satu && ! satu.value) ?? kotakIsian[0]).focus())
}

function tutup(kembali = false) {
    const tujuan = tujuanRumus?.isConnected ? tujuanRumus : props.kotak()

    terbuka.value = null
    tujuanRumus = null

    if (kembali) {
        tujuan.focus()
    }
}

function sisipkanRumus() {
    if (! lengkap.value) {
        return
    }

    const tujuan = tujuanRumus?.isConnected ? tujuanRumus : props.kotak()
    const isi = Object.fromEntries(Object.entries(isian.value).map(([kunci, nilai]) => [kunci, nilai.trim()]))
    const teks = rumus.value.susun(isi)

    tutup()
    sisipkan(tujuan, teks)
}

// Enter tidak boleh mengirim formulir soal. Ia pindah ke isian berikutnya, dan
// di isian terakhir menyisipkan.
function enter(urut) {
    if (urut < Object.keys(rumus.value.isian).length - 1) {
        kotakIsian[urut + 1].focus()
    } else {
        sisipkanRumus()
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
                v-for="(satu, nama) in RUMUS"
                :key="nama"
                type="button"
                class="tombol tombol-kecil min-w-11 px-2"
                :class="terbuka === nama ? 'tombol-utama' : 'tombol-sekunder'"
                :aria-expanded="terbuka === nama"
                :aria-label="satu.label"
                :title="satu.label"
                @mousedown.prevent
                @click="buka(nama)"
            >
                <span v-if="nama === 'pecahan'" class="pecahan text-sm" aria-hidden="true"><span>a</span><span>b</span></span>
                <template v-else>{{ satu.tombol }}</template>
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

        <div v-if="rumus" class="mt-3 flex flex-wrap items-end gap-3 rounded-xl bg-slate-50 p-3">
            <!-- Pecahan digambar bertumpuk dengan garis, supaya langsung terbaca
                 mana atas dan mana bawah. -->
            <div v-if="terbuka === 'pecahan'" class="flex w-48 flex-col gap-1.5">
                <template v-for="(label, kunci, urut) in rumus.isian" :key="kunci">
                    <span v-if="urut" class="h-0.5 rounded-full bg-slate-700" aria-hidden="true" />
                    <input
                        :ref="(satu) => { kotakIsian[urut] = satu }"
                        v-model="isian[kunci]"
                        type="text"
                        class="isian text-center"
                        :placeholder="label"
                        :aria-label="label + ' pecahan'"
                        @keydown.enter.prevent="enter(urut)"
                        @keydown.esc.prevent="tutup(true)"
                    >
                </template>
            </div>

            <template v-else>
                <label v-for="(label, kunci, urut) in rumus.isian" :key="kunci" class="w-32 grow sm:grow-0">
                    <span class="text-sm text-slate-600">{{ label }}</span>
                    <input
                        :ref="(satu) => { kotakIsian[urut] = satu }"
                        v-model="isian[kunci]"
                        type="text"
                        class="isian mt-1"
                        :placeholder="rumus.wajib.includes(kunci) ? '' : 'Tidak wajib'"
                        @keydown.enter.prevent="enter(urut)"
                        @keydown.esc.prevent="tutup(true)"
                    >
                </label>
            </template>

            <div class="flex gap-2">
                <button type="button" class="tombol tombol-utama tombol-kecil" :disabled="! lengkap" @click="sisipkanRumus">
                    Sisipkan
                </button>
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="tutup(true)">
                    Batal
                </button>
            </div>
        </div>
    </div>
</template>
