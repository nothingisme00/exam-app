<script setup>
import { computed } from 'vue'
import Ikon from './Ikon.vue'

// Urutan ujian siswa susulan di satu jadwal, dari KeadaanPeserta::daftar.
// Bentuk langkah dari contoh desain pemilik produk 8 Desember 2026: mendatar
// mulai wadah 40rem, menurun di bawahnya. Dua daftar digambar dan satu
// disembunyikan lewat container query, jadi Chrome lama yang belum mengenal
// @container tetap mendapat bentuk menurun.
const props = defineProps({
    urutan: { type: Array, required: true },
    // Keadaan baris giliran sekarang, untuk membedakan belum masuk dari
    // sedang dikerjakan.
    keadaan: { type: String, required: true },
})

const langkah = computed(() => props.urutan.map((satu, i) => {
    const sedang = satu.ini && ! satu.selesai && props.keadaan !== 'belum_masuk'

    return {
        ...satu,
        nomor: i + 1,
        jenis: satu.selesai ? 'selesai' : sedang ? 'sedang' : 'belum',
        kabar: satu.selesai
            ? 'Selesai · ' + satu.terjawab + '/' + satu.jumlah_soal
            : sedang ? 'Dikerjakan · ' + satu.terjawab + '/' + satu.jumlah_soal : satu.ini ? 'Belum masuk' : 'Belum dimulai',
        persen: satu.jumlah_soal ? Math.round((satu.terjawab / satu.jumlah_soal) * 100) : 0,
    }
}))

const keluar = computed(() => props.urutan.filter((satu) => satu.keluar > 0))

const BULATAN = {
    selesai: 'bg-emerald-600 text-white',
    sedang: 'border-2 border-merek-700 bg-white text-merek-700 ring-4 ring-merek-50',
    belum: 'border-2 border-slate-300 bg-white text-slate-600',
}

const TULISAN = {
    selesai: 'text-emerald-700',
    sedang: 'font-semibold text-merek-700',
    belum: 'text-slate-600',
}

// Garis sesudah langkah ke-i hijau kalau langkah itu sudah selesai.
const garis = (i) => (langkah.value[i]?.selesai ? 'bg-emerald-600' : 'bg-slate-200')
</script>

<template>
    <div class="@container">
        <!-- Menurun, untuk HP dan wadah sempit. -->
        <ol class="@min-[40rem]:hidden" aria-label="Urutan ujian">
            <li v-for="(satu, i) in langkah" :key="i" class="flex gap-3" :aria-current="satu.ini ? 'step' : undefined">
                <span class="flex w-7 shrink-0 flex-col items-center">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-bold" :class="BULATAN[satu.jenis]">
                        <Ikon v-if="satu.selesai" nama="centang" kelas="h-4 w-4" />
                        <template v-else>{{ satu.nomor }}</template>
                    </span>
                    <span v-if="i < langkah.length - 1" class="min-h-3 w-0.5 grow" :class="garis(i)" aria-hidden="true" />
                </span>
                <span class="min-w-0 grow pt-0.5" :class="i < langkah.length - 1 ? 'pb-3' : ''">
                    <span class="block text-sm leading-snug font-semibold wrap-break-word" :class="satu.jenis === 'belum' ? 'text-slate-600' : 'text-slate-900'">{{ satu.mapel }}</span>
                    <span class="block text-sm" :class="TULISAN[satu.jenis]">{{ satu.kabar }}</span>
                    <span v-if="satu.jenis === 'sedang'" class="mt-1.5 block h-1 rounded-full bg-merek-50" aria-hidden="true">
                        <span class="block h-1 rounded-full bg-merek-700" :style="{ width: satu.persen + '%' }" />
                    </span>
                </span>
            </li>
        </ol>

        <!-- Mendatar, garis penghubung di kiri dan kanan tiap bulatan. Lebih
             dari enam ujian digeser ke samping. -->
        <div class="hidden overflow-x-auto @min-[40rem]:block">
            <ol
                class="grid"
                :style="{ gridTemplateColumns: 'repeat(' + langkah.length + ', minmax(7.5rem, 1fr))' }"
                aria-label="Urutan ujian"
            >
                <li v-for="(satu, i) in langkah" :key="i" class="flex flex-col items-center gap-2 text-center" :aria-current="satu.ini ? 'step' : undefined">
                    <span class="flex w-full items-center" aria-hidden="true">
                        <span class="h-0.5 grow" :class="i === 0 ? 'bg-transparent' : garis(i - 1)" />
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-bold" :class="BULATAN[satu.jenis]">
                            <Ikon v-if="satu.selesai" nama="centang" kelas="h-4 w-4" />
                            <template v-else>{{ satu.nomor }}</template>
                        </span>
                        <span class="h-0.5 grow" :class="i === langkah.length - 1 ? 'bg-transparent' : garis(i)" />
                    </span>
                    <span class="px-1.5">
                        <span class="block text-sm leading-snug font-semibold" :class="satu.jenis === 'belum' ? 'text-slate-600' : 'text-slate-900'">{{ satu.mapel }}</span>
                        <span class="block text-sm" :class="TULISAN[satu.jenis]">{{ satu.kabar }}</span>
                    </span>
                    <span v-if="satu.jenis === 'sedang'" class="block h-1 w-3/4 rounded-full bg-merek-50" aria-hidden="true">
                        <span class="block h-1 rounded-full bg-merek-700" :style="{ width: satu.persen + '%' }" />
                    </span>
                </li>
            </ol>
        </div>

        <p
            v-for="satu in keluar"
            :key="satu.mapel"
            class="mt-3 flex items-center gap-2 rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800"
        >
            <Ikon nama="peringatan" kelas="h-4 w-4 shrink-0" />
            Keluar halaman {{ satu.keluar }} kali saat {{ satu.mapel }}
        </p>
    </div>
</template>
