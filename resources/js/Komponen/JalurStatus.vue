<script setup>
// Jalur kecil perjalanan paket ujian, supaya terlihat paket ada di tahap mana
// tanpa membaca lencana satu per satu. Tiap titik selalu bertulisan, jadi
// warna tidak pernah menjadi satu satunya penanda.
//
// Di HP keempat tahapnya terlipat jadi dua baris yang sulit dibaca, jadi di
// sana cukup tahap sekarang beserta urutannya.
//
// Ulangan harian tidak lewat operator, jadi tanpa tahap Diajukan, dan
// terkuncinya terjadi saat guru menjadwalkan.
const props = defineProps({
    status: { type: String, required: true },
    ulangan: { type: Boolean, default: false },
})

const TAHAP = props.ulangan
    ? [
        { kunci: 'draf', nama: 'Draf' },
        { kunci: 'terkunci', nama: 'Dijadwalkan' },
        { kunci: 'selesai', nama: 'Selesai' },
    ]
    : [
        { kunci: 'draf', nama: 'Draf' },
        { kunci: 'diajukan', nama: 'Diajukan' },
        { kunci: 'terkunci', nama: 'Disetujui' },
        { kunci: 'selesai', nama: 'Selesai' },
    ]

const sekarang = TAHAP.findIndex((satu) => satu.kunci === props.status)
</script>

<template>
    <div>
        <p class="flex items-center gap-2 text-sm sm:hidden">
            <span class="h-2.5 w-2.5 rounded-full bg-merek-700 ring-4 ring-merek-100" aria-hidden="true" />
            <span class="font-semibold text-slate-900">{{ TAHAP[sekarang].nama }}</span>
            <span class="text-slate-500">· tahap {{ sekarang + 1 }} dari {{ TAHAP.length }}</span>
        </p>

        <ol class="hidden flex-wrap items-center gap-x-2 gap-y-1 text-sm sm:flex" :aria-label="'Status: ' + TAHAP[sekarang].nama">
            <li v-for="(satu, urut) in TAHAP" :key="satu.kunci" class="flex items-center gap-2">
                <span
                    class="h-2.5 w-2.5 rounded-full"
                    :class="urut < sekarang
                        ? 'bg-merek-700'
                        : urut === sekarang
                            ? 'bg-merek-700 ring-4 ring-merek-100'
                            : 'border border-slate-300 bg-white'"
                    aria-hidden="true"
                />
                <span :class="urut === sekarang ? 'font-semibold text-slate-900' : 'text-slate-500'">{{ satu.nama }}</span>
                <span v-if="urut < TAHAP.length - 1" class="h-px w-4 bg-slate-300" aria-hidden="true" />
            </li>
        </ol>
    </div>
</template>
