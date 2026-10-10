<script setup>
import { computed, ref } from 'vue'
import Ikon from './Ikon.vue'
import { layarSm } from '../layar.js'
import { daftarNomor } from '../soal/nomor.js'

// Papan nomor di layar menulis soal. Warnanya sama artinya dengan papan nomor
// di layar siswa: hijau tersimpan, putih belum. Hijau di sini bukan tindakan.
//
// Nomor tersimpan bisa diklik untuk menampilkan soalnya di pratinjau HP siswa,
// dan nomor yang sedang ditulis untuk kembali ke isian formulir.
const props = defineProps({
    jumlah: { type: Number, required: true },
    // Kosong kalau operator belum memberi target. Papannya cukup sampai nomor
    // yang sedang ditulis.
    target: { type: Number, default: null },
    dikerjakan: { type: Number, default: null },
    // Urutan soal yang sedang tampil di pratinjau, atau null untuk isian formulir.
    dilihat: { type: Number, default: null },
})

const emit = defineEmits(['pilih'])

const daftar = computed(() => daftarNomor(props.jumlah, props.target ?? 0))

const WARNA = {
    ditulis: 'border-emerald-600 bg-emerald-100 text-emerald-900',
    sedang: 'border-merek-700 bg-merek-50 text-merek-800',
    belum: 'border-slate-300 bg-white text-slate-500',
}

function tampil(satu) {
    return satu.keadaan === 'sedang' ? props.dilihat === null : props.dilihat === satu.nomor - 1
}

// Di HP papannya terlipat dan judulnya jadi tombol pembuka, supaya formulir,
// papan, dan daftar soal bertumpuk rapi tanpa menggulir jauh. Jumlah soalnya
// tetap terbaca di judul. Permintaan pemilik produk 3 Oktober 2026. Di layar
// lebar papannya selalu terbuka.
const terbuka = ref(false)
const papanTampil = computed(() => layarSm.value || terbuka.value)
const ringkasan = computed(() => (props.target ? props.jumlah + ' dari ' + props.target : props.jumlah + ' soal'))
</script>

<template>
    <!-- Dirapatkan supaya papan dan pratinjau muat bersama di laptop 1366x768. -->
    <div class="kartu p-4 sm:p-4">
        <h2 class="text-base font-semibold">
            <button
                v-if="! layarSm"
                type="button"
                class="-my-2 flex min-h-11 w-full items-center justify-between gap-2 text-left"
                :aria-expanded="terbuka"
                aria-controls="papan-nomor"
                @click="terbuka = ! terbuka"
            >
                Nomor soal
                <span class="flex items-center gap-1.5 text-sm tabular-nums">
                    {{ ringkasan }}
                    <Ikon nama="panah" :kelas="'h-5 w-5 transition-transform ' + (terbuka ? '-rotate-90' : 'rotate-90')" />
                </span>
            </button>
            <span v-else class="flex items-baseline justify-between gap-2 whitespace-nowrap">
                Nomor soal
                <span class="text-sm tabular-nums">{{ ringkasan }}</span>
            </span>
        </h2>

        <div v-show="papanTampil" id="papan-nomor">
            <p v-if="dikerjakan && dikerjakan < (target ?? jumlah)" class="text-sm text-slate-500">
                Siswa mengerjakan {{ dikerjakan }} · {{ (target ?? jumlah) - dikerjakan }} pengacak
            </p>

            <ol class="mt-3 grid grid-cols-5 gap-1.5 min-[22.5rem]:grid-cols-6 sm:grid-cols-10 sm:gap-1" aria-label="Nomor soal">
                <li v-for="satu in daftar" :key="satu.nomor">
                    <span
                        v-if="satu.keadaan === 'belum'"
                        class="flex h-11 items-center justify-center rounded-md border text-base tabular-nums sm:h-7 sm:text-sm"
                        :class="WARNA.belum"
                        :title="'Soal ' + satu.nomor + ' belum ditulis'"
                    >
                        {{ satu.nomor }}
                    </span>
                    <button
                        v-else
                        type="button"
                        class="flex h-11 w-full items-center justify-center rounded-md border text-base font-semibold tabular-nums sm:h-7 sm:text-sm"
                        :class="[WARNA[satu.keadaan], tampil(satu) ? 'ring-2 ring-merek-700 ring-offset-1' : '']"
                        :aria-pressed="tampil(satu)"
                        :aria-label="satu.keadaan === 'sedang'
                            ? 'Kembali ke soal ' + satu.nomor + ' yang sedang ditulis'
                            : 'Lihat soal ' + satu.nomor"
                        @click="emit('pilih', satu.keadaan === 'sedang' ? null : satu.nomor - 1)"
                    >
                        {{ satu.nomor }}
                    </button>
                </li>
            </ol>

            <button
                v-if="dilihat !== null"
                type="button"
                class="tombol tombol-sekunder tombol-kecil mt-1"
                @click="emit('pilih', null)"
            >
                Kembali ke soal {{ jumlah + 1 }}
            </button>

            <div v-else class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                <span class="flex items-center gap-1.5">
                    <span class="block h-3.5 w-3.5 rounded border" :class="WARNA.ditulis" />
                    Tersimpan
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="block h-3.5 w-3.5 rounded border" :class="WARNA.sedang" />
                    Sedang ditulis
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="block h-3.5 w-3.5 rounded border" :class="WARNA.belum" />
                    Belum
                </span>
            </div>
        </div>
    </div>
</template>
