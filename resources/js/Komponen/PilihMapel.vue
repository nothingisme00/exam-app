<script setup>
import { computed, ref, useId, watch } from 'vue'
import { kelasCocok, kelompokMapel, kelompokkanMapel } from '../mapel.js'
import Isian from './Isian.vue'

// Kotak Mata pelajaran di Paket baru dan kartu Ubah mapel dan kelas di
// halaman paket. Kotak polos kalau operator belum mengisi mapel jurusan atau
// agama.
//
// Sejak 5 Desember 2026 guru memilih kelompoknya dulu lewat tombol Mapel
// untuk (Umum, tiap jurusan, Agama), lalu kotaknya hanya berisi mapel
// kelompok itu, permintaan pemilik produk. Dulu satu daftar panjang berpilah,
// dan Dasar Program Keahlian yang ada di tiap jurusan gampang salah ambil.
const id = useId()

const props = defineProps({
    // Tiap butir { id, nama, jurusan, agama }.
    mapel: { type: Array, required: true },
    // Jenjang terpilih, bentuknya sama dengan PilihSasaran. Jurusan tanpa
    // siswa di jenjang ini memudar, bukan disembunyikan, pilihan pemilik produk.
    jenjang: { type: Object, default: null },
    kesalahan: { type: String, default: '' },
})

const pilihan = defineModel({ type: Number, default: null })

const daftar = computed(() => kelompokkanMapel(props.mapel))

const mapelTerpilih = computed(() => props.mapel.find((satu) => satu.id === pilihan.value) ?? null)
const kelompok = ref(mapelTerpilih.value ? kelompokMapel(mapelTerpilih.value) : null)

const isiKelompok = computed(() => daftar.value?.find((satu) => satu.judul === kelompok.value)?.mapel ?? [])

function kosong(judul) {
    if (! props.jenjang || judul === 'Umum' || judul === 'Agama') {
        return false
    }

    return ! kelasCocok(props.jenjang, { jurusan: judul, agama: null }).length
}

function pilihKelompok(judul) {
    kelompok.value = judul

    const isi = isiKelompok.value

    if (isi.length === 1) {
        pilihan.value = isi[0].id
    } else if (! isi.some((satu) => satu.id === pilihan.value)) {
        pilihan.value = null
    }
}

// Jenjang yang diganti sampai jurusan terpilih tidak punya siswa lagi
// mengosongkan pilihannya, supaya tidak tersisa mapel jurusan tanpa siswa.
watch(() => props.jenjang, () => {
    if (kelompok.value && kosong(kelompok.value)) {
        kelompok.value = null
        pilihan.value = null
    }
})
</script>

<template>
    <div v-if="daftar" class="space-y-5">
        <div role="group" :aria-labelledby="id + '-kelompok'">
            <p :id="id + '-kelompok'" class="text-base font-medium">Mapel untuk</p>
            <!-- Di HP tiga sebaris sama lebar seperti tombol Jenjang, supaya
                 Agama tidak terlipat sendirian dengan lebar lain. -->
            <div class="mt-2 grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                <button
                    v-for="satu in daftar"
                    :key="satu.judul"
                    type="button"
                    class="tombol px-2 break-all sm:px-5"
                    :class="kelompok === satu.judul ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="kelompok === satu.judul"
                    :disabled="kosong(satu.judul)"
                    :title="kosong(satu.judul) ? 'Belum ada siswa ' + satu.judul + ' di ' + jenjang.nama : null"
                    @click="pilihKelompok(satu.judul)"
                >
                    {{ satu.judul }}
                </button>
            </div>
        </div>

        <Isian v-slot="{ id: idKotak, salah }" label="Mata pelajaran" :kesalahan="kesalahan">
            <select :id="idKotak" v-model="pilihan" class="isian mt-2" :class="{ 'isian-salah': salah }" :disabled="! kelompok">
                <option :value="null" disabled>{{ kelompok ? 'Pilih mapel' : 'Pilih Umum, jurusan, atau Agama dulu' }}</option>
                <option v-for="butir in isiKelompok" :key="butir.id" :value="butir.id">{{ butir.nama }}</option>
            </select>
        </Isian>
    </div>

    <Isian v-else v-slot="{ id: idKotak, salah }" label="Mata pelajaran" :kesalahan="kesalahan">
        <select :id="idKotak" v-model="pilihan" class="isian mt-2" :class="{ 'isian-salah': salah }">
            <option :value="null" disabled>Pilih mapel</option>
            <option v-for="butir in mapel" :key="butir.id" :value="butir.id">{{ butir.nama }}</option>
        </select>
    </Isian>
</template>
