<script setup>
import { computed, ref } from 'vue'
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'

// Kartu Ada yang baru untuk guru dan operator. Sejak sore 19 November 2026
// dibaca per halaman, satu hal baru satu halaman, meniru contoh gambar
// pemilik produk: panel ikon biru muda, baris versi, judul, kalimat, titik
// halaman, lalu Lewati dan Berikutnya. Kepala pita-bulatan yang lama dibuang.
//
// Yang wajib muncul dari pemeriksaan tiap menit sesudah versi baru terpasang
// selagi halaman terbuka. Tanpa tombol X, Esc dan latar tidak menutupnya,
// Lewati melompat ke halaman terakhir, dan tombol di halaman terakhir memuat
// ulang. Pola yang sama dengan AlarmWajib. Yang tidak wajib muncul saat
// masuk atau pindah halaman, karena kode terbarunya sudah terpakai.
const props = defineProps({
    // { versi, tanggal, halaman: [{ ikon, judul, isi: [poin] }] }, dari
    // isiKartu di resources/js/pembaruan.js.
    isi: { type: Object, required: true },
    wajib: { type: Boolean, default: false },
})

const emit = defineEmits(['tutup'])

const ke = ref(0)
const jumlah = computed(() => props.isi.halaman.length)
const halaman = computed(() => props.isi.halaman[ke.value])
const terakhir = computed(() => ke.value === jumlah.value - 1)

// Isi berupa poin sejak 20 November 2026. concat supaya isi berupa satu
// kalimat dari halaman yang masih terbuka sebelum pembaruan tetap tampil.
const poin = computed(() => [].concat(halaman.value.isi ?? []))

function tutupLewatLatar() {
    if (! props.wajib) {
        emit('tutup', false)
    }
}

function lewati() {
    if (props.wajib) {
        ke.value = jumlah.value - 1
    } else {
        emit('tutup', false)
    }
}

function lanjut() {
    if (terakhir.value) {
        emit('tutup', props.wajib)
    } else {
        ke.value++
    }
}
</script>

<template>
    <KartuPopup lebar="max-w-sm" @tutup="tutupLewatLatar">
        <template #judul>
            <div class="relative flex h-36 shrink-0 items-center justify-center rounded-xl bg-merek-50">
                <span class="flex size-20 items-center justify-center rounded-2xl border-2 border-merek-200 bg-white text-merek-700">
                    <Ikon :nama="halaman.ikon" kelas="h-10 w-10" />
                </span>
                <button
                    v-if="! wajib"
                    type="button"
                    aria-label="Tutup"
                    class="absolute top-0 right-0 flex size-11 items-center justify-center rounded-tombol text-slate-600 hover:bg-white hover:text-slate-900"
                    @click="emit('tutup', false)"
                >
                    <Ikon nama="tutup" kelas="h-5 w-5" />
                </button>
            </div>
        </template>

        <div aria-live="polite">
            <p v-if="isi.versi || isi.tanggal" class="mt-5 text-sm">
                <span v-if="isi.versi" class="font-semibold text-merek-700">Versi {{ isi.versi }}</span>
                <span v-if="isi.versi && isi.tanggal" class="text-slate-400" aria-hidden="true"> · </span>
                <span v-if="isi.tanggal" class="text-slate-600">{{ isi.tanggal }}</span>
            </p>
            <h2 class="text-xl font-semibold text-slate-900" :class="isi.versi || isi.tanggal ? 'mt-1' : 'mt-5'">{{ halaman.judul }}</h2>
            <ul class="mt-3 space-y-2">
                <li v-for="(satu, nomor) in poin" :key="nomor" class="flex items-start gap-2.5">
                    <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-merek-50 text-merek-700">
                        <Ikon nama="centang" kelas="h-3.5 w-3.5" />
                    </span>
                    <span class="text-base text-slate-700">{{ satu }}</span>
                </li>
            </ul>
        </div>

        <p v-if="wajib && terakhir" class="mt-4 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base text-merek-900">
            Muat ulang halaman supaya pembaruannya terpakai. Soal yang sedang diketik tetap aman.
        </p>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <div v-if="jumlah > 1" class="flex items-center gap-2">
                <span aria-hidden="true" class="flex items-center gap-1.5">
                    <span
                        v-for="nomor in jumlah"
                        :key="nomor"
                        class="h-2 rounded-full transition-all duration-200 motion-reduce:transition-none"
                        :class="nomor - 1 === ke ? 'w-5 bg-merek-700' : 'w-2 bg-slate-300'"
                    />
                </span>
                <span class="text-sm whitespace-nowrap text-slate-500">{{ ke + 1 }} dari {{ jumlah }}</span>
            </div>

            <div class="ml-auto flex items-center gap-2">
                <button v-if="! terakhir" type="button" class="tombol tombol-kecil text-slate-700 hover:bg-slate-100" @click="lewati">Lewati</button>
                <!-- Fokus awal di sini, bukan di X yang tergambar bercincin. -->
                <button type="button" autofocus class="tombol tombol-utama tombol-kecil" @click="lanjut">
                    <template v-if="! terakhir">Berikutnya</template>
                    <template v-else-if="wajib">
                        <Ikon nama="ulang" kelas="h-5 w-5 shrink-0" />
                        Muat ulang sekarang
                    </template>
                    <template v-else>Mengerti</template>
                </button>
            </div>
        </div>
    </KartuPopup>
</template>
