<script setup>
import { computed, useId, watch } from 'vue'
import { diJenjang, kelasCocok, sasaranMapel } from '../mapel.js'
import Centang from './Centang.vue'
import DaftarGerak from './DaftarGerak.vue'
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
    // { jurusan, agama, tingkat } milik mapel paketnya, atau sasaranKelompok
    // selama baru jurusannya yang dipilih. Null kalau belum dipilih.
    mapel: { type: Object, default: null },
    kesalahan: { type: String, default: '' },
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
const kelasTampil = computed(() => kelasCocok(terpilih.value, props.mapel))

// Dibaca dari jenjangnya langsung, bukan dari kelasTampil, karena model
// tingkat baru berganti sesudah halaman induk menerimanya.
function centangSemua(satu = terpilih.value) {
    kelasIds.value = kelasCocok(satu, props.mapel).map((kelas) => kelas.id)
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

// Jurusan atau mapel yang diganti sampai daftar kelasnya berubah mencentang
// ulang semua kelas yang cocok, supaya kelas yang tadi tersembunyi tidak muncul
// tanpa centang dan kelas yang kini tersaring tidak terkirim tanpa terlihat.
// Yang diawasi daftar kelasnya, bukan mapelnya, supaya kelas yang sudah dilepas
// guru tidak tercentang lagi begitu mapelnya dipilih.
watch(() => kelasTampil.value.map((kelas) => kelas.id).join(), () => {
    if (terpilih.value) {
        centangSemua()
    }
})

const pesanKosong = computed(() => {
    if (! terpilih.value) return 'Pilih jenjang dulu'

    return diJenjang(props.mapel, terpilih.value.tingkat)
        ? 'Belum ada siswa ' + sasaran.value + ' di ' + terpilih.value.nama
        : 'Mapel ini tidak ada di ' + terpilih.value.nama
})

function pilihKelas(id, nyala) {
    kelasIds.value = nyala ? [...kelasIds.value, id] : kelasIds.value.filter((satu) => satu !== id)
}

const kelasDicentang = computed(() => kelasTampil.value.filter((kelas) => kelasIds.value.includes(kelas.id)))
const jumlahSiswa = computed(() => kelasDicentang.value.reduce((jumlah, kelas) => jumlah + kelas.cocok, 0))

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
                    class="tombol tombol-sekunder px-2 sm:px-5"
                    :class="{ 'pilihan-nyala': tingkat === satu.tingkat }"
                    :aria-pressed="tingkat === satu.tingkat"
                    @click="pilihJenjang(satu)"
                >
                    <span><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                </button>
            </div>
        </div>

        <slot />

        <div role="group" :aria-labelledby="id + '-kelas'">
            <div class="flex min-h-11 flex-wrap items-center justify-between gap-x-3 gap-y-2">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <p :id="id + '-kelas'" class="text-base font-medium">Kelas</p>
                    <p v-if="kelasTampil.length" class="text-sm text-slate-600 tabular-nums" aria-live="polite">
                        {{ kelasDicentang.length }} dari {{ kelasTampil.length }} dipilih · {{ jumlahSiswa }} siswa
                    </p>
                    <Lencana v-if="sasaran" warna="biru">Hanya siswa {{ sasaran }}</Lencana>
                </div>
                <div v-if="kelasTampil.length > 1" class="flex gap-2">
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :disabled="kelasDicentang.length === kelasTampil.length"
                        @click="centangSemua()"
                    >
                        Pilih semua
                    </button>
                    <button type="button" class="tombol tombol-sekunder tombol-kecil" :disabled="! kelasDicentang.length" @click="kelasIds = []">
                        Hapus semua
                    </button>
                </div>
            </div>

            <!-- Setinggi satu baris kelas, supaya kartunya tidak meloncat
                 tinggi begitu jenjang diketuk. -->
            <p
                v-if="! kelasTampil.length"
                class="mt-2 flex min-h-11 items-center rounded-tombol border-2 border-dashed border-slate-200 px-3 text-base text-slate-500"
            >
                {{ pesanKosong }}
            </p>

            <DaftarGerak v-else tag="div" class="mt-2 grid grid-cols-[repeat(auto-fill,minmax(min(13rem,100%),1fr))] gap-2">
                <!-- Dibungkus, karena transisi warna kotak centang menimpa
                     transisi letak milik DaftarGerak dan kelasnya melompat. -->
                <div v-for="kelas in kelasTampil" :key="kelas.id">
                    <Centang class="w-full" :model-value="kelasIds.includes(kelas.id)" @update:model-value="pilihKelas(kelas.id, $event)">
                        <span class="flex items-center justify-between gap-3">
                            <span class="min-w-0 font-medium break-words">{{ kelas.nama }}</span>
                            <span class="shrink-0 text-sm font-normal text-slate-600 tabular-nums">{{ kelas.cocok }} siswa</span>
                        </span>
                    </Centang>
                </div>
            </DaftarGerak>
        </div>

        <p v-if="kesalahan" class="text-base text-red-700">{{ kesalahan }}</p>
    </div>
</template>
