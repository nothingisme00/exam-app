<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import Isian from './Isian.vue'
import Lencana from './Lencana.vue'

// Sekolah membayar langganannya sendiri lewat payment gateway sejak 13 Oktober
// 2026. Tombol Bayar membuka halaman bayar milik Tripay, dan langganan
// diperpanjang sendiri begitu kabar lunasnya tiba. Susunannya dari
// PerpanjangLangganan::ringkasan.
const props = defineProps({
    langganan: { type: Object, required: true },
    surel: { type: String, default: '' },
})

const isian = useForm({
    metode: Object.keys(props.langganan.metode)[0],
    surel: props.surel,
})

const sisa = computed(() => props.langganan.sisa_hari)

const tulisanTombol = computed(() => props.langganan.paket?.lama_bulan === 6
    ? 'Bayar semester berikutnya'
    : 'Bayar ' + props.langganan.paket?.lama_bulan + ' bulan berikutnya')

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}

function bayar() {
    isian.post('/operator/langganan/bayar', { preserveScroll: true })
}
</script>

<template>
    <section>
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-lg font-bold">Langganan</h2>
            <Lencana v-if="sisa !== null && sisa < 0" warna="merah">Sudah habis</Lencana>
            <Lencana v-else-if="sisa !== null && sisa <= langganan.ambang_hari" warna="kuning">Sisa {{ sisa }} hari</Lencana>
        </div>

        <div class="kartu mt-4 space-y-4">
            <dl class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-3">
                <div class="flex flex-col justify-between">
                    <dt class="text-sm text-slate-600">Berlaku sampai</dt>
                    <dd class="text-base font-medium">{{ langganan.berlaku_sampai ?? 'Tanpa batas' }}</dd>
                </div>
                <div v-if="langganan.paket" class="flex flex-col justify-between">
                    <dt class="text-sm text-slate-600">Paket</dt>
                    <dd class="text-base font-medium">{{ langganan.paket.nama }}</dd>
                </div>
                <div v-if="langganan.paket" class="flex flex-col justify-between">
                    <dt class="text-sm text-slate-600">Harga</dt>
                    <dd class="text-base font-medium tabular-nums">{{ rupiah(langganan.paket.harga) }}</dd>
                </div>
            </dl>

            <form v-if="langganan.bisa_bayar" class="space-y-4" @submit.prevent="bayar">
                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian v-slot="{ id, salah }" v-model="isian.metode" label="Cara bayar" :kesalahan="isian.errors.metode">
                        <select :id="id" v-model="isian.metode" class="isian mt-2" :class="{ 'isian-salah': salah }">
                            <option v-for="(nama, kode) in langganan.metode" :key="kode" :value="kode">{{ nama }}</option>
                        </select>
                    </Isian>

                    <Isian v-slot="{ id, salah }" v-model="isian.surel" label="Surel untuk bukti bayar" :kesalahan="isian.errors.surel">
                        <input
                            :id="id"
                            v-model="isian.surel"
                            type="email"
                            maxlength="150"
                            placeholder="bendahara@sekolah.sch.id"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">{{ tulisanTombol }}</button>
                    <span class="text-sm text-slate-600">Belum termasuk biaya admin</span>
                </div>
            </form>

            <p v-else class="text-base text-slate-600">
                Hubungi pengelola aplikasi untuk memperpanjang<template v-if="langganan.kontak">: <span class="font-semibold">{{ langganan.kontak }}</span></template>.
            </p>
        </div>
    </section>
</template>
