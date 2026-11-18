<script setup>
import Ikon from './Ikon.vue'
import KartuPopup from './KartuPopup.vue'

// Kotak besar yang wajib muncul di papan pantau selama HP pengawas belum
// mengizinkan notifikasi, keputusan pemilik produk 18 November 2026. Tanpa
// izin itu alarm diam selama pengawas membuka aplikasi lain.
//
// Sengaja tidak menangani tutup dari KartuPopup, jadi Esc dan ketukan di latar
// tidak menutupnya. Satu satunya jalan keluar tanpa mengizinkan adalah Lanjut
// tanpa alarm, dan itu hanya ada kalau Chrome sudah memblokir, supaya pengawas
// tidak tertahan di pagi hari ujian.
defineProps({
    ditolak: { type: Boolean, default: false },
    sedang: { type: Boolean, default: false },
})

defineEmits(['nyalakan', 'periksa', 'lanjut'])
</script>

<template>
    <KartuPopup>
        <div class="flex flex-col items-center text-center">
            <span
                class="flex size-20 items-center justify-center rounded-full"
                :class="ditolak ? 'bg-amber-100 text-amber-800' : 'bg-merek-50 text-merek-700'"
            >
                <Ikon nama="lonceng" kelas="h-10 w-10" />
            </span>

            <template v-if="! ditolak">
                <h2 class="mt-4 text-2xl font-semibold">Nyalakan alarm di HP ini</h2>
                <p class="mt-2 text-base text-slate-600">
                    Supaya HP berbunyi saat siswa keluar halaman, walaupun Anda sedang membuka aplikasi lain.
                </p>
                <button type="button" class="tombol tombol-utama mt-6 w-full text-lg" :disabled="sedang" @click="$emit('nyalakan')">
                    Nyalakan alarm
                </button>
                <p class="mt-3 text-base font-medium text-slate-700">Tekan Izinkan di kotak berikutnya.</p>
            </template>

            <template v-else>
                <h2 class="mt-4 text-2xl font-semibold">Alarm diblokir Chrome</h2>
                <ol class="mt-4 w-full list-decimal space-y-2 pl-6 text-left text-base">
                    <li>Ketuk ikon di samping alamat situs di atas layar.</li>
                    <li>Pilih Izin atau Setelan situs.</li>
                    <li>Nyalakan Notifikasi, lalu kembali ke sini.</li>
                </ol>
                <button type="button" class="tombol tombol-utama mt-6 w-full text-lg" @click="$emit('periksa')">
                    Periksa lagi
                </button>
                <button type="button" class="tombol tombol-sekunder tombol-kecil mt-3" @click="$emit('lanjut')">
                    Lanjut tanpa alarm
                </button>
            </template>
        </div>
    </KartuPopup>
</template>
