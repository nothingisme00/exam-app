<script setup>
// Kotak Urutkan untuk daftar ruang, keputusan pemilik produk 30 November 2026.
// Pilihannya dan cara mengurutkannya di resources/js/urutRuang.js.
import { useId } from 'vue'
import { URUTAN } from '../urutRuang.js'

const urut = defineModel({ type: String, required: true })
const id = useId()
</script>

<template>
    <div class="flex items-center gap-2">
        <label :for="id" class="shrink-0 text-base text-slate-600">Urutkan</label>
        <select :id="id" v-model="urut" class="isian w-auto">
            <option v-for="satu in URUTAN" :key="satu.nilai" :value="satu.nilai">{{ satu.kata }}</option>
        </select>
    </div>
</template>
