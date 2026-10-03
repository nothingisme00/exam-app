<script setup>
import Ikon from './Ikon.vue'

// Keadaan kosong: ikon, judul, satu baris keterangan, lalu tindakan.
// Halaman kosong adalah ajakan bertindak, bukan satu kalimat sepi di tengah
// kotak putih.
//
// Nada beres untuk kosong yang berarti kabar baik, misalnya tidak ada yang
// perlu ditindak. Hijaunya sesuai aturan warna, karena artinya sudah beres.
defineProps({
    judul: { type: String, required: true },
    ikon: { type: String, default: 'kosong' },
    beres: { type: Boolean, default: false },
})
</script>

<template>
    <div class="kartu text-center">
        <div
            class="mx-auto flex h-14 w-14 items-center justify-center rounded-full"
            :class="beres ? 'bg-emerald-50 text-emerald-700' : 'bg-merek-50 text-merek-700'"
        >
            <Ikon :nama="beres ? 'centang' : ikon" kelas="h-7 w-7" />
        </div>

        <p class="mt-3 text-base font-semibold">{{ judul }}</p>

        <div v-if="$slots.default" class="mt-1 text-base text-slate-600">
            <slot />
        </div>

        <div v-if="$slots.aksi" class="mt-4 flex flex-wrap justify-center gap-3">
            <slot name="aksi" />
        </div>
    </div>
</template>
