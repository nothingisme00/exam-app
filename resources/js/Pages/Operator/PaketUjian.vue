<script setup>
import Kosong from '../../Komponen/Kosong.vue'
import TabelPaket from '../../Komponen/TabelPaket.vue'
import Utama from '../../Layouts/Utama.vue'

defineProps({
    tahunAjaran: { type: Object, default: null },
    menunggu: { type: Array, required: true },
    lainnya: { type: Array, required: true },
})
</script>

<template>
    <Utama
        judul="Paket ujian"
        :keterangan="tahunAjaran ? tahunAjaran.nama + ' semester ' + tahunAjaran.semester : ''"
        lebar="max-w-none"
    >
        <section>
            <h2 class="judul-kelompok">
                Menunggu diperiksa
                <span v-if="menunggu.length" class="text-slate-600">({{ menunggu.length }})</span>
            </h2>

            <Kosong v-if="menunggu.length === 0" class="mt-3" judul="Tidak ada yang menunggu diperiksa" beres />

            <TabelPaket v-else :paket="menunggu" class="mt-3" />
        </section>

        <section class="mt-8">
            <h2 class="judul-kelompok">Paket lainnya</h2>

            <Kosong v-if="lainnya.length === 0" class="mt-3" judul="Belum ada paket lain" ikon="paket" />

            <TabelPaket v-else :paket="lainnya" class="mt-3" />
        </section>
    </Utama>
</template>
