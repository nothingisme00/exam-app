<script setup>
import { onMounted, ref } from 'vue'

// Kartu di tengah layar yang menutupi halaman. Memakai <dialog> supaya Esc,
// fokus yang terkunci di dalam kartu, dan latar gelap sudah diurus browser.
// Pasang dengan v-if, kartunya terbuka begitu dipasang.
//
// Isinya dibatasi tinggi layar dan digulir sendiri, sedangkan celah judul
// dan tombol tetap terlihat. Tanpa itu kartu berisi daftar panjang, misalnya
// soal yang tidak diacak, mendorong tombol Simpan keluar layar HP.
//
// Dengan lembar, kartunya menempel di bawah layar HP supaya tombolnya
// terjangkau ibu jari, dan kembali ke tengah mulai 640 piksel.
defineProps({
    lebar: { type: String, default: 'max-w-md' },
    lembar: { type: Boolean, default: false },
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
        class="popup rounded-2xl bg-transparent p-0 backdrop:bg-black/50"
        :class="lembar
            ? 'popup-lembar mx-0 mt-auto mb-0 w-full max-w-none rounded-b-none sm:m-auto sm:w-[calc(100%-2rem)] sm:max-w-md sm:rounded-b-2xl'
            : ['m-auto w-[calc(100%-2rem)]', lebar]"
        @cancel.prevent="emit('tutup')"
        @click="klik"
    >
        <div
            class="kartu flex flex-col shadow-xl"
            :class="lembar ? 'max-h-[calc(100vh-1rem)] rounded-b-none pb-6 sm:max-h-[calc(100vh-2rem)] sm:rounded-b-2xl' : 'max-h-[calc(100vh-2rem)]'"
        >
            <slot name="judul" />

            <div class="-mx-1 min-h-0 overflow-y-auto px-1">
                <slot />
            </div>

            <div v-if="$slots.tombol" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <slot name="tombol" />
            </div>
        </div>
    </dialog>
</template>
