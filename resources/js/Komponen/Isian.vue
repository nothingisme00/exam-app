<script setup>
import { useId } from 'vue'

// Contoh isian dan "Tidak wajib" ditulis sebagai placeholder, bukan
// keterangan, supaya tidak ada kalimat tambahan di bawah label.
defineProps({
    label: { type: String, required: true },
    keterangan: { type: String, default: '' },
    kesalahan: { type: String, default: '' },
    placeholder: { type: String, default: '' },
})

const nilai = defineModel({ type: [String, Number], default: '' })
const id = useId()
</script>

<template>
    <div>
        <label :for="id" class="block text-base font-medium">{{ label }}</label>

        <p v-if="keterangan" class="mt-1 text-base text-slate-600">{{ keterangan }}</p>

        <slot :id="id" :salah="Boolean(kesalahan)">
            <input
                :id="id"
                v-model="nilai"
                type="text"
                :placeholder="placeholder"
                class="isian mt-2"
                :class="{ 'isian-salah': kesalahan }"
            >
        </slot>

        <p v-if="kesalahan" class="mt-1 text-base text-red-700">{{ kesalahan }}</p>
    </div>
</template>
