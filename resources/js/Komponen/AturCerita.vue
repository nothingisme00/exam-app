<script setup>
// Kartu tempat guru menghubungkan soal yang sudah ditulis ke satu cerita,
// keputusan pemilik produk 16 Oktober 2026. Dibuka dari daftar soal: Buat
// soal cerita untuk cerita baru, atau Ubah di judul cerita untuk cerita lama.
// Yang bisa dicentang hanya soal lepas dan anggota cerita ini, sama dengan
// SoalDalamPaket::aturCerita yang tetap jadi penjaga terakhir.
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { kecilkanGambar } from '../gambar.js'
import { keDataUrl } from '../soal/draf.js'
import { datar } from '../soal/rumus.js'
import { tempelTeks } from '../soal/tempel.js'
import KartuPopup from './KartuPopup.vue'

const props = defineProps({
    alamat: { type: String, required: true },
    soal: { type: Array, required: true },
    // Kosong untuk cerita baru.
    cerita: { type: Object, default: null },
})

const emit = defineEmits(['tutup'])

// Nomor dihitung dari daftar utuh, supaya sama dengan nomor di daftar soal.
const pilihan = props.soal
    .map((satu, urut) => ({ ...satu, nomor: urut + 1 }))
    .filter((satu) => ! satu.stimulus_id || satu.stimulus_id === props.cerita?.id)

const isian = useForm({
    teks: props.cerita?.teks ?? '',
    gambar: null,
    hapus_gambar: false,
    soal: pilihan.filter((satu) => satu.stimulus_id).map((satu) => satu.id),
})

const gambarTampil = ref(props.cerita?.gambar ?? null)
const menyiapkanGambar = ref(false)
const peringatanTempel = ref(null)

async function pasangGambar(asli) {
    menyiapkanGambar.value = true
    isian.gambar = await kecilkanGambar(asli)
    gambarTampil.value = await keDataUrl(isian.gambar)
    menyiapkanGambar.value = false
}

function buangGambar() {
    isian.gambar = null
    isian.hapus_gambar = true
    gambarTampil.value = null
}

// Sama dengan formulir tulis soal: papan klip yang hanya berisi gambar jadi
// gambar cerita, dan rumus dari Word diterjemahkan jadi teks.
function tempel(peristiwa) {
    const data = peristiwa.clipboardData
    const gambar = [...data.files].find((satu) => satu.type.startsWith('image/'))

    if (gambar && ! data.getData('text/plain').trim()) {
        peristiwa.preventDefault()
        pasangGambar(gambar)

        return
    }

    peringatanTempel.value = tempelTeks(peristiwa)?.peringatan ?? null
}

const kurang = computed(() => {
    if (! isian.teks.trim()) {
        return 'Tulis ceritanya'
    }

    return isian.soal.length ? null : 'Pilih paling sedikit satu soal'
})

function simpan() {
    if (kurang.value || isian.processing || menyiapkanGambar.value) {
        return
    }

    isian.post(props.alamat + '/cerita' + (props.cerita ? '/' + props.cerita.id : ''), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('tutup'),
    })
}
</script>

<template>
    <KartuPopup lebar="max-w-xl" @tutup="emit('tutup')">
        <template #judul>
            <!-- Fokus awal di judul, bukan di kotak cerita. Kalau kotaknya yang
                 mendapat fokus, papan ketik HP langsung naik menutupi daftar. -->
            <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">
                {{ cerita ? 'Ubah ' + cerita.nama : 'Buat soal cerita' }}
            </h2>
        </template>

        <form id="kartu-cerita" class="mt-3 space-y-5" @submit.prevent="simpan">
            <div>
                <label for="teks-cerita" class="block text-base font-medium">Cerita</label>
                <textarea
                    id="teks-cerita"
                    v-model="isian.teks"
                    rows="4"
                    class="isian mt-2"
                    :class="{ 'isian-salah': isian.errors.teks }"
                    placeholder="Cerita, tabel, atau kasus"
                    @paste="tempel"
                />
                <p v-if="isian.errors.teks" class="mt-1 text-base text-red-700">{{ isian.errors.teks }}</p>
                <p v-if="peringatanTempel" role="status" class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900">
                    {{ peringatanTempel }}
                </p>

                <img v-if="gambarTampil" :src="gambarTampil" alt="" class="mt-2 max-h-40 rounded-lg border border-slate-200">
                <p v-if="isian.errors.gambar" class="mt-1 text-base text-red-700">{{ isian.errors.gambar }}</p>

                <label v-if="! gambarTampil" class="tombol tombol-sekunder tombol-kecil mt-2 cursor-pointer">
                    {{ menyiapkanGambar ? 'Menyiapkan gambar' : 'Tambah gambar cerita' }}
                    <input type="file" accept="image/*" class="sr-only" @change="$event.target.files[0] && pasangGambar($event.target.files[0])">
                </label>
                <button v-else type="button" class="tombol tombol-sekunder tombol-kecil mt-2" @click="buangGambar">
                    Buang gambar cerita
                </button>
            </div>

            <!-- Memilih dari daftar tetap kotak centang, bukan sakelar. Seluruh
                 baris adalah labelnya, jadi area sentuhnya selebar baris. -->
            <fieldset>
                <legend class="text-base font-medium">Soal untuk cerita ini</legend>
                <p v-if="isian.errors.soal" class="mt-1 text-base text-red-700">{{ isian.errors.soal }}</p>

                <ul class="mt-2 space-y-1">
                    <li v-for="satu in pilihan" :key="satu.id">
                        <label
                            class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl px-2 py-2"
                            :class="isian.soal.includes(satu.id) ? 'bg-merek-50' : 'hover:bg-slate-50'"
                        >
                            <input v-model="isian.soal" type="checkbox" :value="satu.id" class="mt-1 h-5 w-5 shrink-0 accent-merek-700">
                            <span class="flex h-7 min-w-7 shrink-0 items-center justify-center rounded-md border border-slate-300 bg-white px-1 text-sm font-semibold tabular-nums text-slate-700">
                                {{ satu.nomor }}
                            </span>
                            <span class="line-clamp-2 pt-0.5 text-base">{{ datar(satu.teks) }}</span>
                        </label>
                    </li>
                </ul>
            </fieldset>
        </form>

        <template #tombol>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Batal</button>
            <button
                type="submit"
                form="kartu-cerita"
                class="tombol tombol-utama"
                :aria-describedby="kurang ? 'kurang-cerita' : undefined"
                :disabled="Boolean(kurang) || isian.processing || menyiapkanGambar"
            >
                Simpan
            </button>
            <!-- Tanpa ini guru tidak tahu kenapa Simpan mati. Di HP tombolnya
                 bertumpuk terbalik, jadi tulisan ini muncul paling atas. -->
            <p v-if="kurang" id="kurang-cerita" class="text-center text-sm text-slate-600 sm:order-first sm:mr-auto sm:self-center">{{ kurang }}</p>
        </template>
    </KartuPopup>
</template>
