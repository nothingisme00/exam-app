<script setup>
import { onMounted, ref } from 'vue'

// Kartu di tengah layar yang menutupi halaman. Memakai <dialog> supaya Esc,
// fokus yang terkunci di dalam kartu, dan latar gelap sudah diurus browser.
// Pasang dengan v-if, kartunya terbuka begitu dipasang.
//
// Isinya dibatasi tinggi layar dan digulir sendiri, sedangkan celah judul
// dan tombol tetap terlihat. Tanpa itu kartu berisi daftar panjang, misalnya
// soal yang tidak diacak, mendorong tombol Simpan keluar layar HP.
defineProps({
    lebar: { type: String, default: 'max-w-md' },
})

const emit = defineEmits(['tutup'])

const kotak = ref(null)

onMounted(() => kotak.value.showModal())

// Klik di latar gelap sampai ke <dialog> itu sendiri, bukan ke isinya.
function klik(kejadian) {
    if (kejadian.target === kotak.value) {
        emit('tutup')
    }
}
</script>

<template>
    <dialog
        ref="kotak"
        class="m-auto w-[calc(100%-2rem)] rounded-2xl bg-transparent p-0 backdrop:bg-slate-900/50"
        :class="lebar"
        @cancel.prevent="emit('tutup')"
        @click="klik"
    >
        <div class="kartu flex max-h-[calc(100vh-2rem)] flex-col shadow-xl">
            <slot name="judul" />

            <div class="-mx-1 min-h-0 overflow-y-auto px-1">
                <slot />
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <slot name="tombol" />
            </div>
        </div>
    </dialog>
</template>
