<script setup>
import { router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import { tanya } from '../tanya.js'

// Mode pengawas satu sakelar per sekolah, keputusan pemilik produk 27
// November 2026. Disimpan lewat /pengawas/mode, yang tidak ikut terkunci saat
// langganan habis, karena sakelar ini biasanya diganti di pagi ujian.
const props = defineProps({
    pakai: { type: Boolean, required: true },
})

const nyala = ref(props.pakai)
const sedang = ref(false)

watch(() => props.pakai, (baru) => (nyala.value = baru))

// Sakelar kembali ke keadaan tersimpan kalau pertanyaannya dibatalkan atau
// kirimannya tidak sampai.
async function ubah() {
    const pakai = nyala.value
    const setuju = await tanya(pakai
        ? 'Nyalakan mode pengawas? Ruang yang belum dibuka kembali menunggu pengawas mencentang daftar hadir.'
        : 'Matikan mode pengawas? Ruang ujian terbuka sendiri 10 menit sebelum mulai tanpa daftar hadir, dan link pengawas tidak berlaku.',
    { tombol: pakai ? 'Nyalakan' : 'Matikan' })

    if (! setuju) {
        nyala.value = props.pakai

        return
    }

    router.put('/pengawas/mode', { pakai_pengawas: pakai }, {
        preserveScroll: true,
        onStart: () => (sedang.value = true),
        onFinish: () => {
            sedang.value = false
            nyala.value = props.pakai
        },
    })
}
</script>

<template>
    <section>
        <h2 class="text-lg font-bold">Pengawas ujian</h2>

        <div class="kartu mt-4">
            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input
                    v-model="nyala"
                    type="checkbox"
                    role="switch"
                    class="sakelar"
                    :disabled="sedang"
                    @change="ubah"
                >
                <span class="text-base">Ujian dijaga pengawas</span>
            </label>

            <!-- Keadaan yang tersimpan, bukan sakelar yang baru digeser. -->
            <p v-if="! pakai" class="mt-2 text-base text-slate-600">
                Ruang terbuka sendiri 10 menit sebelum mulai tanpa daftar hadir. Siswa yang terkunci dibuka operator.
            </p>
        </div>
    </section>
</template>
