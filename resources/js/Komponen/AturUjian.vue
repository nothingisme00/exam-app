<script setup>
import { router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'

// Sakelar kunci layar ujian satu sekolah, keputusan pemilik produk 10 Oktober
// 2026. Tersimpan begitu digeser, karena dipakai juga di tengah ujian untuk
// mematikan kunci kalau ada HP yang terkunci terus. Alamatnya di kelompok
// /pengawas, lihat Pengawas\KunciLayarController.
const props = defineProps({
    kunciLayar: { type: Boolean, required: true },
})

const nyala = ref(props.kunciLayar)
const menyimpan = ref(false)

watch(() => props.kunciLayar, (baru) => {
    nyala.value = baru
})

function simpan() {
    router.put('/pengawas/kunci-layar', { kunci_layar: nyala.value }, {
        preserveScroll: true,
        onStart: () => (menyimpan.value = true),
        onFinish: () => (menyimpan.value = false),
        onError: () => (nyala.value = props.kunciLayar),
    })
}
</script>

<template>
    <section>
        <h2 class="text-lg font-bold">Ujian</h2>

        <div class="kartu mt-4">
            <label class="flex min-h-12 items-center gap-3">
                <input
                    v-model="nyala"
                    type="checkbox"
                    role="switch"
                    class="sakelar"
                    :disabled="menyimpan"
                    @change="simpan"
                >
                <span class="text-base">Kunci layar siswa yang keluar dari halaman ujian</span>
            </label>
        </div>
    </section>
</template>
