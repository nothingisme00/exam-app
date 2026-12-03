<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import KartuPopup from './KartuPopup.vue'

// Pesan operator ke pengawas, keputusan pemilik produk 3 Desember 2026. Tanpa
// sesi berarti semua ruang yang sedang dijaga, lihat
// App\Http\Controllers\Pengawas\PesanController::ruangDijaga.
const props = defineProps({
    sesi: { type: Object, default: null },
    ruangDijaga: { type: Number, default: 0 },
})

const emit = defineEmits(['tutup'])

// Untuk pagi hari ujian yang sibuk. Mengetuknya mengisi kotak, dan operator
// masih bisa mengubahnya sebelum mengirim.
const PESAN_CEPAT = [
    'Mohon segera buka sesi.',
    'Waktu tinggal 10 menit, ingatkan siswa untuk mengumpulkan.',
    'Ada siswa terkunci di ruang Anda, mohon diperiksa.',
    'Mohon tutup sesi setelah semua siswa selesai.',
    'Mohon datang ke ruang panitia.',
]

const BATAS = 200

const isian = useForm({ isi: '' })
const kotak = ref(null)

const adaTujuan = computed(() => props.sesi !== null || props.ruangDijaga > 0)
const bisaKirim = computed(() => adaTujuan.value && isian.isi.trim() !== '' && ! isian.processing)

function pakai(kalimat) {
    isian.isi = kalimat
    kotak.value?.focus()
}

function kirim() {
    if (! bisaKirim.value) {
        return
    }

    isian.post(props.sesi ? '/pengawas/sesi/' + props.sesi.id + '/pesan' : '/pengawas/pesan', {
        preserveScroll: true,
        onSuccess: () => emit('tutup'),
    })
}
</script>

<template>
    <KartuPopup lembar @tutup="emit('tutup')">
        <template #judul>
            <div class="mb-4">
                <h2 class="text-lg font-bold tracking-tight">Kirim pesan ke pengawas</h2>
                <p class="mt-1 text-base wrap-break-word text-slate-600">
                    <template v-if="sesi">{{ sesi.ruangan }}</template>
                    <template v-else>Semua ruang yang sedang dijaga · {{ ruangDijaga }} ruang</template>
                </p>
            </div>
        </template>

        <form id="kirim-pesan" @submit.prevent="kirim">
            <div class="flex flex-col gap-2">
                <button
                    v-for="kalimat in PESAN_CEPAT"
                    :key="kalimat"
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil w-full justify-start text-left"
                    @click="pakai(kalimat)"
                >
                    {{ kalimat }}
                </button>
            </div>

            <label for="isi-pesan" class="mt-4 block text-base font-medium">Pesan</label>
            <textarea
                id="isi-pesan"
                ref="kotak"
                v-model="isian.isi"
                rows="3"
                :maxlength="BATAS"
                class="isian mt-1"
                :class="{ 'isian-salah': isian.errors.isi }"
                @keydown.ctrl.enter.prevent="kirim"
            />
            <div class="mt-1 flex gap-3 text-sm">
                <p v-if="isian.errors.isi" class="grow text-red-700">{{ isian.errors.isi }}</p>
                <p v-else-if="! adaTujuan" class="grow text-amber-800">Belum ada ruang yang sedang dijaga.</p>
                <p class="ml-auto text-slate-500 tabular-nums">{{ isian.isi.length }}/{{ BATAS }}</p>
            </div>
        </form>

        <template #tombol>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Batal</button>
            <button type="submit" form="kirim-pesan" class="tombol tombol-utama" :disabled="! bisaKirim">Kirim</button>
        </template>
    </KartuPopup>
</template>
