import { ref } from 'vue'

// Pengganti confirm() bawaan browser. Kartunya dipasang sekali di Utama.vue,
// dan pemanggilnya menunggu jawaban ya atau tidak.
export const pertanyaan = ref(null)

export function tanya(isi, { tombol = 'Lanjutkan', bahaya = false } = {}) {
    return new Promise((jawab) => {
        pertanyaan.value = { isi, tombol, bahaya, jawab }
    })
}

export function jawabPertanyaan(ya) {
    pertanyaan.value?.jawab(ya)
    pertanyaan.value = null
}
