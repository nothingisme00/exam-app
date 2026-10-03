<script setup>
// Tombol pilih berkas bertulisan Indonesia, selebar layar di HP. Kotak
// bawaan browser menulis "Choose File" di sebagian HP, kecil untuk diketuk,
// dan nama berkasnya terpotong. Kotak aslinya tetap ada tetapi tak terlihat,
// jadi papan ketik dan pembaca layar tetap bisa memakainya.
defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    accept: { type: String, default: '' },
    multiple: { type: Boolean, default: false },
    // Nama berkas atau keterangan yang sudah dipilih, tampil di bawah tombol.
    terpilih: { type: String, default: '' },
})

const emit = defineEmits(['pilih'])
</script>

<template>
    <div class="mt-2">
        <label class="tombol tombol-sekunder w-full cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-merek-700 sm:w-auto">
            {{ label }}
            <input
                :id="id"
                type="file"
                class="sr-only"
                :accept="accept"
                :multiple="multiple"
                @change="emit('pilih', $event)"
            >
        </label>
        <p v-if="terpilih" class="mt-1 text-base break-all text-slate-600">{{ terpilih }}</p>
    </div>
</template>
