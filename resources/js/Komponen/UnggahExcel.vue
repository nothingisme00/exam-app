<script setup>
import { computed, ref } from 'vue'
import { BATAS_BERKAS, melebihiKiriman, tambahBerkas, ukuran } from '../berkas.js'
import Ikon from './Ikon.vue'

// Pilihan berkas Excel di tiga layar impor, sampai tiga berkas sekaligus.
// Seluruh kotak adalah label isian berkas, jadi mengetuknya membuka pemilih
// berkas dan tidak ada tombol terpisah, atas permintaan pemilik produk 12
// Oktober 2026. Di layar bertetikus berkasnya juga bisa diseret ke sini.
// Isian aslinya tetap ada tetapi tak terlihat, jadi papan ketik dan pembaca
// layar tetap bisa memakainya, dan kotak bawaan browser yang menulis "Choose
// File" tidak pernah tampil.
const berkas = defineModel({ type: Array, required: true })

const props = defineProps({
    id: { type: String, required: true },
    // isian.progress dari useForm. Semua berkas terkirim dalam satu kiriman,
    // jadi kemajuannya satu batang.
    kemajuan: { type: Object, default: null },
    mengirim: { type: Boolean, default: false },
    salah: { type: String, default: '' },
})

const pesan = ref('')
const diseret = ref(false)
const terlaluBesar = computed(() => melebihiKiriman(berkas.value))

function tambah(baru) {
    if (props.mengirim) {
        return
    }

    const hasil = tambahBerkas(berkas.value, baru)

    berkas.value = hasil.berkas
    pesan.value = hasil.pesan
}

function hapus(urut) {
    berkas.value = berkas.value.filter((_, ke) => ke !== urut)
    pesan.value = ''
}

function lepas(peristiwa) {
    diseret.value = false
    tambah(Array.from(peristiwa.dataTransfer.files))
}

// Isian dikosongkan supaya berkas yang sudah dihapus dari daftar bisa dipilih
// lagi.
function pilih(peristiwa) {
    tambah(Array.from(peristiwa.target.files))
    peristiwa.target.value = ''
}
</script>

<template>
    <div class="mt-2">
        <!-- dragleave juga terpicu saat tetikus lewat di atas anak kotak ini,
             jadi sorotnya baru hilang kalau tetikus benar benar keluar. -->
        <label
            class="flex min-h-36 flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed px-4 py-6 text-center transition-colors focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-merek-700"
            :class="[
                diseret ? 'border-merek-600 bg-merek-100' : 'border-merek-200 bg-merek-50',
                mengirim ? 'cursor-default opacity-60' : 'cursor-pointer hover:border-merek-600 hover:bg-merek-100',
            ]"
            @dragover.prevent="diseret = true"
            @dragleave="diseret = $event.currentTarget.contains($event.relatedTarget)"
            @drop.prevent="lepas"
        >
            <Ikon nama="unggah" kelas="mb-1 h-7 w-7 text-merek-700" />
            <span class="text-base font-semibold text-slate-900">Pilih berkas Excel</span>
            <!-- Di HP tidak ada seret lepas, jadi yang ditulis cuma batasnya. -->
            <span class="hidden text-sm text-balance text-slate-600 pointer-fine:inline">
                atau tarik berkas .xlsx ke area ini, paling banyak {{ BATAS_BERKAS }} berkas
            </span>
            <span class="text-sm text-slate-600 pointer-fine:hidden">Paling banyak {{ BATAS_BERKAS }} berkas</span>
            <input
                :id="id"
                type="file"
                class="sr-only"
                accept=".xlsx,.xls"
                multiple
                :disabled="mengirim"
                @change="pilih"
            >
        </label>

        <ul v-if="berkas.length" class="mt-3 space-y-2">
            <li
                v-for="(satu, urut) in berkas"
                :key="satu.name + satu.size"
                class="flex items-center gap-3 rounded-lg bg-slate-50 pl-3"
            >
                <span class="min-w-0 grow text-base break-all">{{ satu.name }}</span>
                <span class="shrink-0 text-sm text-slate-600 tabular-nums">{{ ukuran(satu.size) }}</span>
                <button
                    type="button"
                    class="tombol tombol-kecil w-11 shrink-0 px-0 text-slate-600 hover:bg-slate-100"
                    :aria-label="'Hapus ' + satu.name"
                    title="Hapus"
                    :disabled="mengirim"
                    @click="hapus(urut)"
                >
                    <Ikon nama="tutup" kelas="h-5 w-5" />
                </button>
            </li>
        </ul>

        <p v-if="terlaluBesar" class="mt-2 text-base text-red-700">
            Berkasnya terlalu besar untuk dikirim sekaligus. Kirim sebagian dulu.
        </p>
        <p v-else-if="pesan" class="mt-2 text-base text-amber-800">{{ pesan }}</p>

        <!-- Sesudah 100% server masih membaca isinya, bisa beberapa detik
             kalau ada gambar yang ditempel di Excel. -->
        <div v-if="kemajuan" class="mt-3 flex items-center gap-3">
            <div
                class="h-2.5 grow overflow-hidden rounded-full bg-slate-100"
                role="progressbar"
                :aria-valuenow="kemajuan.percentage"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-label="Mengunggah berkas"
            >
                <div class="h-full rounded-full bg-merek-700 transition-[width]" :style="{ width: kemajuan.percentage + '%' }" />
            </div>
            <span class="shrink-0 text-base text-slate-600 tabular-nums">
                {{ kemajuan.percentage < 100 ? 'Mengunggah ' + kemajuan.percentage + '%' : 'Membaca berkas' }}
            </span>
        </div>
    </div>

    <p v-if="salah" class="mt-1 text-base text-red-700">{{ salah }}</p>
</template>
