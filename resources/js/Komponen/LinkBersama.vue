<script setup>
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import { tanya } from '../tanya.js'
import TulisanTetap from './TulisanTetap.vue'

// Link pengawas bersama, tempat pengawas mengetik nama lalu memilih ruangnya
// sendiri. Operator saja. Dipakai Papan pantau ruang pada hari ujian dan
// halaman Jadwal ujian kapan saja, keputusan pemilik produk 27 November 2026,
// supaya linknya bisa dikirim ke grup WA pengawas sebelum minggu ujian.
const props = defineProps({
    link: { type: String, default: null },
    keterangan: { type: String, default: null },
})

const kotakLink = ref(null)
const tersalin = ref(false)

function buatLink() {
    router.post('/pengawas/link-bersama', {}, { preserveScroll: true })
}

async function gantiLink() {
    if (await tanya('Ganti link pengawas bersama? Link lama langsung tidak berlaku. Pengawas yang sudah memilih ruang tetap memegangnya.', { tombol: 'Ganti link', bahaya: true })) {
        buatLink()
    }
}

async function salin() {
    try {
        await navigator.clipboard.writeText(props.link)
        tersalin.value = true
        setTimeout(() => (tersalin.value = false), 2000)
    } catch {
        // Browser menolak clipboard di alamat http biasa. Isinya dipilih
        // supaya operator tinggal menekan salin sendiri.
        kotakLink.value?.select()
    }
}
</script>

<template>
    <section class="kartu">
        <h2 class="text-base font-semibold">Link pengawas bersama</h2>
        <p v-if="keterangan" class="mt-1 text-base text-slate-600">{{ keterangan }}</p>

        <!-- Bentuknya sama sebelum dan sesudah link dibuat, supaya isi halaman
             di bawahnya tidak melompat begitu linknya tiba dari server. -->
        <input
            ref="kotakLink"
            type="text"
            readonly
            class="isian mt-2"
            aria-label="Link pengawas bersama"
            :value="link ?? ''"
            :placeholder="link ? '' : 'Belum ada link'"
            @focus="$event.target.select()"
        >
        <div class="mt-3 flex flex-wrap gap-2">
            <template v-if="link">
                <button type="button" class="tombol tombol-utama tombol-kecil" @click="salin">
                    <TulisanTetap :tulisan="['Salin link', 'Tersalin']" :tampil="tersalin ? 'Tersalin' : 'Salin link'" />
                </button>
                <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="gantiLink">Ganti link</button>
            </template>
            <button v-else type="button" class="tombol tombol-utama tombol-kecil" @click="buatLink">Buat link</button>
        </div>
    </section>
</template>
