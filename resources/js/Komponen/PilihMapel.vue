<script setup>
import { computed } from 'vue'
import { kelompokkanMapel } from '../mapel.js'
import Isian from './Isian.vue'

// Kotak Mata pelajaran di Paket baru dan kartu Ubah mapel dan kelas di
// halaman paket. Dipilah Umum, per jurusan, dan Agama kalau operator sudah
// mengisi mapel jurusan atau agama, selain itu kotak polos.
const props = defineProps({
    // Tiap butir { id, nama, jurusan, agama }.
    mapel: { type: Array, required: true },
    kesalahan: { type: String, default: '' },
})

const pilihan = defineModel({ type: Number, default: null })

const kelompok = computed(() => kelompokkanMapel(props.mapel))
</script>

<template>
    <Isian v-slot="{ id, salah }" label="Mata pelajaran" :kesalahan="kesalahan">
        <select :id="id" v-model="pilihan" class="isian mt-2" :class="{ 'isian-salah': salah }">
            <option :value="null" disabled>Pilih mapel</option>
            <template v-if="kelompok">
                <optgroup v-for="satu in kelompok" :key="satu.judul" :label="satu.judul">
                    <option v-for="butir in satu.mapel" :key="butir.id" :value="butir.id">{{ butir.nama }}</option>
                </optgroup>
            </template>
            <template v-else>
                <option v-for="butir in mapel" :key="butir.id" :value="butir.id">{{ butir.nama }}</option>
            </template>
        </select>
    </Isian>
</template>
