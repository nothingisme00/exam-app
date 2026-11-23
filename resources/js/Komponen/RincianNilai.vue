<script setup>
import { JENIS } from './IsiSoal.vue'

// Poin tiap tipe soal dan berapa soal yang diterima tiap siswa, dari
// BobotOtomatis::rincian. Dipakai halaman paket guru dan Periksa paket
// operator, keputusan pemilik produk 23 November 2026 supaya penilaiannya
// terbuka untuk keduanya. Menggantikan "bobot 120", jumlah poin semua soal
// di paket yang terbaca seperti nilai maksimal padahal bukan.
import { computed } from 'vue'

const props = defineProps({
    penilaian: { type: Object, required: true },
})

const angka = (nilai) => Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: 2 })
const tiapSiswa = computed(() => props.penilaian.tipe.reduce((jumlah, satu) => jumlah + satu.dikerjakan, 0))
</script>

<template>
    <div class="rounded-xl bg-slate-50 p-3">
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div v-for="satu in penilaian.tipe" :key="satu.jenis" class="flex flex-col justify-between">
                <dt class="text-sm text-slate-600">{{ JENIS[satu.jenis] }}</dt>
                <dd>
                    <span class="block text-lg font-semibold tabular-nums">{{ angka(satu.poin) }} poin</span>
                    <span class="block text-sm text-slate-600 tabular-nums">
                        <template v-if="satu.dikerjakan < satu.ditulis">{{ satu.dikerjakan }} dari {{ satu.ditulis }} soal</template>
                        <template v-else>{{ satu.ditulis }} soal</template>
                    </span>
                </dd>
            </div>
        </dl>
        <p class="mt-3 border-t border-slate-200 pt-2 text-sm text-slate-600">
            <span class="font-semibold text-slate-900">Nilai maksimal 100</span>
            · tiap siswa {{ tiapSiswa }} soal
            <template v-if="penilaian.perkiraan"> · dihitung lagi saat disetujui operator</template>
        </p>
    </div>
</template>
