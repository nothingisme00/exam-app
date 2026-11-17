<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import { jumlahCocok, sasaranMapel } from '../mapel.js'
import Centang from './Centang.vue'
import KartuPopup from './KartuPopup.vue'
import Lencana from './Lencana.vue'

// Kartu Salin ke jenjang lain, keputusan pemilik produk 17 November 2026.
// Semua kelas jenjang lain tampil dan guru mencentang sendiri, karena tidak
// ada data guru mengajar di kelas mana. Tiap jenjang yang dicentang jadi satu
// paket, jadi aturan satu paket satu jenjang tetap.
const props = defineProps({
    alamat: { type: String, required: true },
    // { jurusan, agama } milik mapel paket ini.
    mapel: { type: Object, required: true },
    jumlahSoal: { type: Number, required: true },
    // Bentuknya sama dengan prop jenjang di Paket baru, tanpa jenjang paket ini.
    jenjang: { type: Array, required: true },
})

const emit = defineEmits(['tutup'])

const isian = useForm({ kelas_ids: [] })

const sasaran = computed(() => sasaranMapel(props.mapel))

// Kelas tanpa siswa yang cocok dengan mapel jurusan atau agama tidak ditawarkan.
const daftar = computed(() => props.jenjang
    .map((satu) => ({
        ...satu,
        kelas: satu.kelas
            .map((kelas) => ({ ...kelas, cocok: jumlahCocok(kelas.ringkas, props.mapel) }))
            .filter((kelas) => ! sasaran.value || kelas.cocok > 0),
    }))
    .filter((satu) => satu.kelas.length))

const jumlahPaket = computed(() => daftar.value
    .filter((satu) => satu.kelas.some((kelas) => isian.kelas_ids.includes(kelas.id)))
    .length)

function pilihKelas(id, nyala) {
    isian.kelas_ids = nyala ? [...isian.kelas_ids, id] : isian.kelas_ids.filter((satu) => satu !== id)
}

function semuaDicentang(satu) {
    return satu.kelas.every((kelas) => isian.kelas_ids.includes(kelas.id))
}

function alihSemua(satu) {
    const milik = satu.kelas.map((kelas) => kelas.id)
    const lain = isian.kelas_ids.filter((id) => ! milik.includes(id))

    isian.kelas_ids = semuaDicentang(satu) ? lain : [...lain, ...milik]
}

function salin() {
    isian.post(props.alamat + '/salin', { preserveScroll: true })
}
</script>

<template>
    <KartuPopup lebar="max-w-xl" @tutup="emit('tutup')">
        <template #judul>
            <!-- Fokus awal di judul supaya papan ketik HP tidak langsung naik. -->
            <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Salin ke jenjang lain</h2>
        </template>

        <form id="kartu-salin-paket" class="mt-3 space-y-5" @submit.prevent="salin">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-base text-slate-600 tabular-nums">{{ jumlahSoal }} soal ikut disalin.</p>
                <Lencana v-if="sasaran" warna="biru">Hanya siswa {{ sasaran }}</Lencana>
            </div>

            <p
                v-if="! daftar.length"
                class="flex min-h-11 items-center rounded-tombol border-2 border-dashed border-slate-200 px-3 text-base text-slate-500"
            >
                Belum ada kelas di jenjang lain
            </p>

            <div v-for="satu in daftar" :key="satu.tingkat" role="group" :aria-labelledby="'salin-jenjang-' + satu.tingkat">
                <div class="flex min-h-11 flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <p :id="'salin-jenjang-' + satu.tingkat" class="text-base font-medium">{{ satu.nama }}</p>
                    <button v-if="satu.kelas.length > 1" type="button" class="tombol tombol-sekunder tombol-kecil" @click="alihSemua(satu)">
                        {{ semuaDicentang(satu) ? 'Hapus semua centang' : 'Centang semua' }}
                    </button>
                </div>

                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <Centang
                        v-for="kelas in satu.kelas"
                        :key="kelas.id"
                        class="w-full"
                        :model-value="isian.kelas_ids.includes(kelas.id)"
                        @update:model-value="pilihKelas(kelas.id, $event)"
                    >
                        <span class="flex items-center justify-between gap-3">
                            <span class="min-w-0 font-medium break-words">{{ kelas.nama }}</span>
                            <span class="shrink-0 text-sm font-normal text-slate-600 tabular-nums">{{ kelas.cocok }} siswa</span>
                        </span>
                    </Centang>
                </div>
            </div>

            <p v-if="isian.errors.kelas_ids" class="text-base text-red-700">{{ isian.errors.kelas_ids }}</p>
            <p v-if="isian.errors.jenis_ujian" class="text-base text-red-700">{{ isian.errors.jenis_ujian }}</p>
        </form>

        <template #tombol>
            <p v-if="! jumlahPaket" class="self-center text-sm text-slate-600 sm:mr-auto">Pilih kelas</p>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Batal</button>
            <button type="submit" form="kartu-salin-paket" class="tombol tombol-utama" :disabled="isian.processing || ! jumlahPaket">
                {{ jumlahPaket > 1 ? 'Buat ' + jumlahPaket + ' paket' : 'Salin' }}
            </button>
        </template>
    </KartuPopup>
</template>
