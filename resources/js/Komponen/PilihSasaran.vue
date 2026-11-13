<script setup>
import { computed, useId, watch } from 'vue'
import { jumlahCocok, sasaranMapel } from '../mapel.js'
import Centang from './Centang.vue'
import Lencana from './Lencana.vue'

// Untuk siapa paket ini: satu jenjang lalu kelasnya. Dipakai layar Paket baru
// dan kartu Ubah kelas tujuan di halaman paket, sejak 13 November 2026.
//
// Jenjang berupa tombol pilih satu seperti Jenis ujian, bukan kotak centang,
// keputusan pemilik produk hari itu. Kotak centang yang diam diam melepas
// jenjang lain terbaca seperti boleh lebih dari satu.
//
// Jenjang paling atas karena itu yang dipilih pertama, permintaan pemilik
// produk di hari yang sama. Celah bawaan duduk di antara jenjang dan kelas,
// dipakai Paket baru untuk kotak Mata pelajaran.
const id = useId()

const props = defineProps({
    // Tiap butir { tingkat: 10, nama: 'Kelas X', kelas: [{ id, nama, ringkas }] },
    // ringkas berisi jumlah siswa seluruhnya, per jurusan, dan per agama.
    jenjang: { type: Array, required: true },
    // { jurusan, agama } milik mapel paketnya, null kalau belum dipilih.
    mapel: { type: Object, default: null },
    kesalahan: { type: String, default: '' },
    // Paket baru menulis ringkasannya di bilah bawah, jadi di sini dimatikan.
    ringkasan: { type: Boolean, default: true },
})

const kelasIds = defineModel('kelasIds', { type: Array, required: true })
// Jenjang disimpan sendiri, bukan dibaca dari kelas yang tercentang, supaya
// daftar kelasnya tidak hilang begitu kelas terakhir dilepas.
const tingkat = defineModel('tingkat', { type: Number, default: null })

// Jurusan atau agama yang dituju mapel. Mapel umum untuk seluruh kelas,
// mapel jurusan dan agama hanya siswa yang cocok, keputusan pemilik produk 13
// November 2026. Terisi sendiri dari mapel, jadi cukup diberitahukan.
const sasaran = computed(() => sasaranMapel(props.mapel))

const terpilih = computed(() => props.jenjang.find((satu) => satu.tingkat === tingkat.value) ?? null)

// Kelas tanpa siswa yang cocok tidak ditawarkan. Jenjangnya tetap tampil
// semua, karena jenjang dipilih sebelum mapel.
function kelasCocok(satu) {
    return (satu?.kelas ?? [])
        .map((kelas) => ({ ...kelas, cocok: jumlahCocok(kelas.ringkas, props.mapel) }))
        .filter((kelas) => ! sasaran.value || kelas.cocok > 0)
}

const kelasTampil = computed(() => kelasCocok(terpilih.value))

// Dibaca dari jenjangnya langsung, bukan dari kelasTampil, karena model
// tingkat baru berganti sesudah halaman induk menerimanya.
function centangSemua(satu = terpilih.value) {
    kelasIds.value = kelasCocok(satu).map((kelas) => kelas.id)
}

// Satu paket satu jenjang. Memilih jenjang mencentang semua kelasnya, sesudah
// itu kelas boleh dilepas satu per satu.
function pilihJenjang(satu) {
    if (tingkat.value !== satu.tingkat) {
        tingkat.value = satu.tingkat
        centangSemua(satu)
    }
}

// Sekolah yang hanya punya satu jenjang tidak perlu mengetuknya.
if (tingkat.value === null && props.jenjang.length === 1) {
    pilihJenjang(props.jenjang[0])
}

// Mapel yang diganti sesudah jenjang dipilih mencentang ulang semua kelas
// yang cocok, supaya kelas yang tadi tersembunyi tidak muncul tanpa centang
// dan kelas yang kini tersaring tidak terkirim tanpa terlihat.
watch(() => props.mapel, () => {
    if (terpilih.value) {
        centangSemua()
    }
})

function pilihKelas(id, nyala) {
    kelasIds.value = nyala ? [...kelasIds.value, id] : kelasIds.value.filter((satu) => satu !== id)
}

const semuaDicentang = computed(() => kelasTampil.value.every((kelas) => kelasIds.value.includes(kelas.id)))

function alihSemua() {
    if (semuaDicentang.value) {
        kelasIds.value = []
    } else {
        centangSemua()
    }
}

const jumlahSiswa = computed(() => kelasTampil.value
    .filter((kelas) => kelasIds.value.includes(kelas.id))
    .reduce((jumlah, kelas) => jumlah + kelas.cocok, 0))

defineExpose({ jumlahSiswa })
</script>

<template>
    <div class="space-y-5">
        <div role="group" :aria-labelledby="id + '-jenjang'">
            <p :id="id + '-jenjang'" class="text-base font-medium">Jenjang</p>
            <!-- Di HP tiga kotak sebaris bertulisan X, XI, XII. Tulisan
                 "Kelas XII" utuh tidak muat tiga sebaris di 320 piksel,
                 dan yang terakhir dulu terlipat sendirian ke baris kedua. -->
            <div class="mt-2 grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                <button
                    v-for="satu in jenjang"
                    :key="satu.tingkat"
                    type="button"
                    class="tombol px-2 sm:px-5"
                    :class="tingkat === satu.tingkat ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="tingkat === satu.tingkat"
                    @click="pilihJenjang(satu)"
                >
                    <span><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                </button>
            </div>
        </div>

        <slot />

        <div role="group" :aria-labelledby="id + '-kelas'">
            <div class="flex min-h-11 flex-wrap items-center justify-between gap-x-3 gap-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <p :id="id + '-kelas'" class="text-base font-medium">Kelas</p>
                    <Lencana v-if="sasaran" warna="biru">Hanya siswa {{ sasaran }}</Lencana>
                </div>
                <button v-if="kelasTampil.length > 1" type="button" class="tombol tombol-sekunder tombol-kecil" @click="alihSemua">
                    {{ semuaDicentang ? 'Hapus semua centang' : 'Centang semua' }}
                </button>
            </div>

            <!-- Setinggi satu baris kelas, supaya kartunya tidak meloncat
                 tinggi begitu jenjang diketuk. -->
            <p
                v-if="! kelasTampil.length"
                class="mt-2 flex min-h-11 items-center rounded-tombol border-2 border-dashed border-slate-200 px-3 text-base text-slate-500"
            >
                {{ terpilih ? 'Belum ada siswa ' + sasaran + ' di ' + terpilih.nama : 'Pilih jenjang dulu' }}
            </p>

            <div v-else class="mt-2 grid gap-2 sm:grid-cols-2">
                <Centang
                    v-for="kelas in kelasTampil"
                    :key="kelas.id"
                    class="w-full"
                    :model-value="kelasIds.includes(kelas.id)"
                    @update:model-value="pilihKelas(kelas.id, $event)"
                >
                    <span class="flex items-center justify-between gap-3">
                        <span class="min-w-0 font-medium break-words">{{ kelas.nama }}</span>
                        <span class="shrink-0 text-sm font-normal text-slate-600 tabular-nums">{{ kelas.cocok }} siswa</span>
                    </span>
                </Centang>
            </div>

            <p v-if="ringkasan && kelasTampil.length" class="mt-3 text-base tabular-nums">
                <span class="font-semibold">{{ jumlahSiswa }} siswa</span>
                <span class="text-slate-600"> · {{ kelasIds.length }} kelas</span>
            </p>
        </div>

        <p v-if="kesalahan" class="text-base text-red-700">{{ kesalahan }}</p>
    </div>
</template>
