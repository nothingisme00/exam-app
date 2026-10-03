<script setup>
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    jatuhTempo: { type: Array, required: true },
    pemasukan: { type: Array, required: true },
})

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}

const total = computed(() => props.pemasukan.reduce((jumlah, satu) => jumlah + satu.jumlah, 0))

// Batang terpanjang dipakai sebagai patokan lebar, supaya perbandingan antar
// bulan terbaca tanpa perlu membaca angkanya satu satu.
const tertinggi = computed(() => Math.max(1, ...props.pemasukan.map((satu) => satu.jumlah)))

function kabar(satu) {
    if (satu.sisa_hari === null) {
        return 'Belum pernah berlangganan.'
    }

    return satu.sisa_hari < 0
        ? 'Habis ' + Math.abs(satu.sisa_hari) + ' hari lalu.'
        : 'Habis ' + satu.sisa_hari + ' hari lagi.'
}
</script>

<template>
    <Utama
        judul="Langganan"
        keterangan="Yang perlu ditagih dan uang yang sudah masuk."
        lebar="max-w-4xl"
    >
        <section class="mb-8">
            <h2 class="mb-3 text-lg font-semibold">Perlu ditagih</h2>

            <p v-if="jatuhTempo.length === 0" class="kartu text-base text-slate-600">
                Tidak ada yang jatuh tempo dalam waktu dekat.
            </p>

            <ul v-else class="space-y-3">
                <li v-for="satu in jatuhTempo" :key="satu.id" class="kartu">
                    <div class="sm:flex sm:items-center sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ satu.nama }}</p>
                                <Lencana :warna="satu.sisa_hari !== null && satu.sisa_hari < 0 ? 'merah' : 'kuning'">
                                    {{ satu.sisa_hari !== null && satu.sisa_hari < 0 ? 'Habis' : 'Segera habis' }}
                                </Lencana>
                            </div>

                            <p class="mt-1 text-base text-slate-600">
                                {{ kabar(satu) }}
                                <template v-if="satu.berlaku_sampai"> Berlaku sampai {{ satu.berlaku_sampai }}.</template>
                            </p>
                        </div>

                        <Link
                            :href="'/superadmin/sekolah/' + satu.id"
                            class="tombol tombol-utama tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                        >
                            Perpanjang
                        </Link>
                    </div>
                </li>
            </ul>
        </section>

        <section>
            <h2 class="mb-1 text-lg font-semibold">Pemasukan dua belas bulan terakhir</h2>
            <p class="mb-3 text-base text-slate-600">
                Dihitung dari tanggal pembayaran, bukan tanggal periodenya. Total {{ rupiah(total) }}.
            </p>

            <p v-if="pemasukan.length === 0" class="kartu text-base text-slate-600">
                Belum ada pembayaran yang tercatat. Isi tanggal pembayaran saat memperpanjang
                supaya angkanya muncul di sini.
            </p>

            <ul v-else class="kartu space-y-3">
                <li v-for="satu in pemasukan" :key="satu.bulan">
                    <div class="flex items-baseline justify-between gap-4">
                        <span class="text-base">{{ satu.terbaca }}</span>
                        <span class="text-base font-semibold">{{ rupiah(satu.jumlah) }}</span>
                    </div>

                    <div class="mt-1 h-2 rounded-full bg-slate-100">
                        <div
                            class="h-2 rounded-full bg-merek-700"
                            :style="{ width: Math.round((satu.jumlah / tertinggi) * 100) + '%' }"
                        />
                    </div>

                    <p class="mt-1 text-base text-slate-600">{{ satu.banyak }} pembayaran</p>
                </li>
            </ul>
        </section>
    </Utama>
</template>
