<script setup>
import { onBeforeUnmount, ref } from 'vue'

// Tombol merah yang harus ditekan dan ditahan 1,5 detik, untuk tindakan yang
// menghapus banyak sekaligus, misalnya Batalkan ujian dan Hapus semua. Lewat
// mouse, jari, Spasi, atau Enter. Dilepas sebelum penuh berarti batal.
// Jawabannya dari pengatur waktu, bukan transitionend, supaya tetap jalan di
// browser yang tidak menggerakkan isinya.
defineProps({
    tulisan: { type: String, required: true },
    keterangan: { type: String, default: null },
})

const emit = defineEmits(['selesai'])

const LAMA_MS = 1500
const jalan = ref(false)
let jeda = null

function mulai() {
    if (jalan.value) {
        return
    }

    jalan.value = true
    jeda = setTimeout(() => {
        jalan.value = false
        emit('selesai')
    }, LAMA_MS)
}

function lepas() {
    clearTimeout(jeda)
    jalan.value = false
}

function tekanTombol(kejadian) {
    if (! kejadian.repeat) {
        mulai()
    }
}

onBeforeUnmount(lepas)
</script>

<template>
    <button
        type="button"
        class="tombol tombol-bahaya relative overflow-hidden select-none [-webkit-touch-callout:none]"
        :aria-describedby="keterangan ?? undefined"
        @pointerdown="$event.button === 0 && mulai()"
        @pointerup="lepas"
        @pointerleave="lepas"
        @pointercancel="lepas"
        @keydown.space.prevent="tekanTombol"
        @keydown.enter.prevent="tekanTombol"
        @keyup.space="lepas"
        @keyup.enter="lepas"
        @blur="lepas"
        @contextmenu.prevent
    >
        <span class="isi-tahan absolute inset-0 bg-red-200" :class="{ 'isi-tahan-jalan': jalan }" aria-hidden="true" />
        <span class="relative">{{ tulisan }}</span>
    </button>
</template>
