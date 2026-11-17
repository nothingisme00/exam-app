import { ref } from 'vue'

// Pengganti confirm() bawaan browser. Kartunya dipasang sekali di Utama.vue,
// dan pemanggilnya menunggu jawaban ya atau tidak.
export const pertanyaan = ref(null)

// Tulisan tombol kedua boleh diganti lewat batal, misalnya Hanya paket baru,
// untuk pertanyaan yang jawaban tidaknya tetap melanjutkan sesuatu.
export function tanya(isi, { tombol = 'Lanjutkan', batal = 'Batal', bahaya = false } = {}) {
    return new Promise((jawab) => {
        pertanyaan.value = { isi, tombol, batal, bahaya, jawab }
    })
}

export function jawabPertanyaan(ya) {
    pertanyaan.value?.jawab(ya)
    pertanyaan.value = null
}
