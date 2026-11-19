<script setup>
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'

// Kartu Ada yang baru untuk guru dan operator, berkepala warna sekolah
// bermotif pita layar masuk, pilihan pemilik produk 19 November 2026.
//
// Yang wajib muncul dari pemeriksaan tiap menit sesudah versi baru terpasang
// selagi halaman terbuka. Sengaja tidak menangani tutup dari KartuPopup,
// seperti AlarmWajib, jadi Esc dan ketukan di latar tidak menutupnya, dan
// satu satunya tombol memuat ulang. Yang tidak wajib muncul saat masuk atau
// pindah halaman, karena kode terbarunya sudah terpakai.
const props = defineProps({
    // { tanggal, poin }. Tanggal kosong berarti kalimat umum tanpa catatan baru.
    isi: { type: Object, required: true },
    wajib: { type: Boolean, default: false },
})

const emit = defineEmits(['tutup'])

function tutupLewatLatar() {
    if (! props.wajib) {
        emit('tutup', false)
    }
}
</script>

<template>
    <KartuPopup @tutup="tutupLewatLatar">
        <template #judul>
            <!-- Menempel ke tepi kartu, melawan padding .kartu. -->
            <div class="pita-bulatan -mx-4 -mt-4 rounded-t-[14px] px-4 pt-5 pb-5 sm:-mx-6 sm:-mt-6 sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white text-merek-700">
                        <Ikon nama="lonceng" kelas="h-6 w-6" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-xl font-semibold text-white">{{ isi.tanggal ? 'Ada yang baru' : 'Aplikasi sudah diperbarui' }}</h2>
                        <p v-if="isi.tanggal" class="text-sm text-white/80">Versi {{ isi.tanggal }}</p>
                    </div>
                </div>
            </div>
        </template>

        <ul class="mt-5 space-y-3">
            <li v-for="(satu, nomor) in isi.poin" :key="nomor" class="flex items-start gap-3">
                <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-merek-50 text-merek-700">
                    <Ikon nama="centang" kelas="h-4 w-4" />
                </span>
                <span class="text-base">{{ satu }}</span>
            </li>
        </ul>

        <p v-if="wajib" class="mt-5 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base text-merek-900">
            Muat ulang halaman supaya pembaruannya terpakai. Soal yang sedang diketik tetap aman.
        </p>

        <template #tombol>
            <button v-if="wajib" type="button" class="tombol tombol-utama w-full" @click="emit('tutup', true)">
                <Ikon nama="ulang" kelas="h-5 w-5 shrink-0" />
                Muat ulang sekarang
            </button>
            <button v-else type="button" class="tombol tombol-utama w-full" @click="emit('tutup', false)">Mengerti</button>
        </template>
    </KartuPopup>
</template>
