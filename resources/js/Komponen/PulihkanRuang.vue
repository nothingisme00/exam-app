<script setup>
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import KartuPopup from './KartuPopup.vue'

// Kartu Pulihkan ruang milik operator, dipakai beranda Pengawasan dan papan
// pantau. Untuk ruang yang salah dipegang atau tidak sengaja ditutup
// pengawas, keputusan pemilik produk 30 November 2026. Server yang memilih
// bentuknya lewat App\Support\PulihkanRuang, kartu ini hanya menuliskannya.
const props = defineProps({
    sesi: { type: Object, required: true },
    // ulang, buka_lagi, atau lepas.
    mode: { type: String, required: true },
    pengawas: { type: String, default: null },
    sudahMulai: { type: Number, default: 0 },
    // Tab Gladi simulasi lewat alamatnya sendiri, karena ruang latihan bukan
    // milik sekolah operator asli.
    alamat: { type: String, default: null },
})

const emit = defineEmits(['tutup'])

const lepas = ref(true)
const sedang = ref(false)

function pulihkan() {
    sedang.value = true

    router.post(props.alamat ?? '/pengawas/sesi/' + props.sesi.id + '/pulihkan', { kosongkan_pengawas: lepas.value }, {
        preserveScroll: true,
        onSuccess: () => emit('tutup'),
        onFinish: () => { sedang.value = false },
    })
}
</script>

<template>
    <KartuPopup @tutup="emit('tutup')">
        <template #judul>
            <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">
                {{ mode === 'lepas' ? 'Lepas pengawas ' : 'Pulihkan ' }}{{ sesi.ruangan }}
            </h2>
        </template>

        <p v-if="mode === 'ulang'" class="mt-3 text-base">
            Belum ada siswa yang mulai. Ruang kembali ke Belum dibuka dan daftar hadirnya dicentang lagi.
        </p>
        <p v-else-if="mode === 'buka_lagi'" class="mt-3 text-base">
            {{ sudahMulai }} siswa sudah mulai. Ruang dibuka lagi dengan token baru.
        </p>
        <p v-else class="mt-3 text-base">
            Pengawas {{ pengawas }} dilepas. Pengawas lain bisa memilih ruang ini lewat link.
        </p>

        <label v-if="mode !== 'lepas' && pengawas" class="mt-4 flex min-h-11 cursor-pointer items-center gap-3">
            <input v-model="lepas" type="checkbox" role="switch" class="sakelar">
            <span class="text-base">Lepas pengawas {{ pengawas }}</span>
        </label>

        <template #tombol>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Batal</button>
            <button type="button" class="tombol tombol-utama" :disabled="sedang" @click="pulihkan">
                {{ mode === 'lepas' ? 'Lepas pengawas' : 'Pulihkan ruang' }}
            </button>
        </template>
    </KartuPopup>
</template>
