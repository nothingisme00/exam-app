<script setup>
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    jatuhTempo: { type: Array, required: true },
    terbaru: { type: Array, required: true },
    pemasukan: { type: Array, required: true },
})

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}

// Dihitung dari tanggal pembayaran, bukan tanggal periode, lihat
// LanggananController::pemasukan.
const total = computed(() => props.pemasukan.reduce((jumlah, satu) => jumlah + satu.jumlah, 0))

// Batang terpanjang dipakai sebagai patokan lebar, supaya perbandingan antar
// bulan terbaca tanpa perlu membaca angkanya satu satu.
const tertinggi = computed(() => Math.max(1, ...props.pemasukan.map((satu) => satu.jumlah)))

function kabar(satu) {
    if (satu.sisa_hari === null) {
        return 'Belum pernah berlangganan'
    }

    return satu.sisa_hari < 0
        ? 'Habis ' + Math.abs(satu.sisa_hari) + ' hari lalu'
        : 'Habis ' + satu.sisa_hari + ' hari lagi · ' + satu.berlaku_sampai
}
</script>

<template>
    <Utama judul="Langganan" lebar="max-w-4xl">
        <section class="mb-8">
            <Kosong v-if="jatuhTempo.length === 0" judul="Tidak ada yang segera habis" beres />

            <KotakDaftar v-else judul="Segera habis" :jumlah="jatuhTempo.length" satuan="sekolah">
                <DaftarGerak tag="ul" class="divide-y divide-slate-100">
                    <li v-for="satu in jatuhTempo" :key="satu.id">
                        <Link :href="'/superadmin/sekolah/' + satu.id" class="tekan flex items-center gap-3 px-4 py-3 hover:bg-slate-50 sm:px-5">
                            <span class="min-w-0 grow">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="text-base font-semibold text-slate-900">{{ satu.nama }}</span>
                                    <Lencana :warna="satu.sisa_hari !== null && satu.sisa_hari < 0 ? 'merah' : 'kuning'">
                                        {{ satu.sisa_hari !== null && satu.sisa_hari < 0 ? 'Habis' : 'Segera habis' }}
                                    </Lencana>
                                </span>
                                <span class="mt-1 block text-sm text-slate-600">{{ kabar(satu) }}</span>
                            </span>
                            <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400" />
                        </Link>
                    </li>
                </DaftarGerak>
            </KotakDaftar>
        </section>

        <section class="mb-8">
            <Kosong v-if="terbaru.length === 0" judul="Belum ada pembayaran" ikon="langganan" />

            <KotakDaftar v-else judul="Pembayaran terbaru" :jumlah="terbaru.length" satuan="pembayaran">
                <DaftarGerak tag="ul" class="divide-y divide-slate-100">
                    <li v-for="satu in terbaru" :key="satu.id" class="flex items-center gap-3 px-4 py-3 sm:px-5">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold wrap-break-word">{{ satu.sekolah }}</p>
                                <Lencana v-if="satu.tripay" warna="biru">Tripay</Lencana>
                            </div>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ satu.dibayar_pada }}<template v-if="satu.cara_bayar"> · {{ satu.cara_bayar }}</template>
                            </p>
                        </div>

                        <span class="shrink-0 text-base font-semibold tabular-nums">{{ rupiah(satu.harga) }}</span>
                    </li>
                </DaftarGerak>
            </KotakDaftar>
        </section>

        <section>
            <h2 class="mb-3 text-lg font-semibold">
                Pemasukan 12 bulan
                <span class="ml-1 font-normal text-slate-600 tabular-nums">· {{ rupiah(total) }}</span>
            </h2>

            <Kosong v-if="pemasukan.length === 0" judul="Belum ada pemasukan" ikon="langganan" />

            <ul v-else class="kartu space-y-3">
                <li v-for="satu in pemasukan" :key="satu.bulan">
                    <div class="flex items-baseline justify-between gap-4">
                        <span class="text-base">{{ satu.terbaca }}</span>
                        <span class="text-base font-semibold tabular-nums">{{ rupiah(satu.jumlah) }}</span>
                    </div>

                    <div class="mt-1 h-2 rounded-full bg-slate-100">
                        <div
                            class="h-2 rounded-full bg-merek-700"
                            :style="{ width: Math.round((satu.jumlah / tertinggi) * 100) + '%' }"
                        />
                    </div>

                    <p class="mt-1 text-sm text-slate-600">{{ satu.banyak }} pembayaran</p>
                </li>
            </ul>
        </section>
    </Utama>
</template>
