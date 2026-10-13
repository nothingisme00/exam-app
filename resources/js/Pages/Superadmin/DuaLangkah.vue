<script setup>
import { useForm } from '@inertiajs/vue3'
import qrcode from 'qrcode-generator'
import { computed } from 'vue'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'

// Wajib sekali sebelum layar superadmin lain bisa dibuka, lihat
// WajibDuaLangkah. QR digambar di sini, bukan di server, karena komposer tidak
// ada di laptop pemilik produk. Pustakanya hanya dimuat di halaman ini.
const props = defineProps({
    rahasia: { type: String, required: true },
    alamat: { type: String, required: true },
})

const gambar = computed(() => {
    const qr = qrcode(0, 'M')
    qr.addData(props.alamat)
    qr.make()

    return qr.createSvgTag({ cellSize: 5, margin: 2, scalable: true })
})

// Dikelompokkan empat huruf supaya mudah diketik kalau QR tidak bisa dipindai.
const kunci = computed(() => props.rahasia.match(/.{1,4}/g).join(' '))

const isian = useForm({ kode: '' })

function kirim() {
    isian.post('/superadmin/dua-langkah', { onFinish: () => isian.reset('kode') })
}
</script>

<template>
    <Utama judul="Kode dari HP" lebar="max-w-xl">
        <div class="kartu space-y-5">
            <ol class="space-y-5">
                <li>
                    <p class="text-base font-semibold">1. Pasang Google Authenticator di HP</p>
                </li>

                <li>
                    <p class="text-base font-semibold">2. Pindai QR ini</p>
                    <!-- v-html aman: isinya hanya kotak SVG buatan pustaka QR. -->
                    <div class="mx-auto mt-3 w-56 rounded-xl border-2 border-slate-200 bg-white p-2" v-html="gambar" />
                    <p class="mt-3 text-sm text-slate-600">Tidak bisa dipindai? Ketik kunci ini:</p>
                    <p class="mt-1 break-all font-mono text-base font-semibold tracking-wide select-all">{{ kunci }}</p>
                </li>

                <li>
                    <form class="space-y-4" @submit.prevent="kirim">
                        <Isian v-slot="{ id, salah }" v-model="isian.kode" label="3. Ketik 6 angka yang tampil" :kesalahan="isian.errors.kode">
                            <input
                                :id="id"
                                v-model="isian.kode"
                                type="text"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="6"
                                placeholder="123456"
                                class="isian mt-2 text-center text-2xl tracking-[0.4em] tabular-nums"
                                :class="{ 'isian-salah': salah }"
                                @input="isian.kode = isian.kode.replace(/\D/g, '')"
                            >
                        </Isian>

                        <button type="submit" class="tombol tombol-utama w-full" :disabled="isian.processing || isian.kode.length !== 6">
                            Nyalakan
                        </button>
                    </form>
                </li>
            </ol>
        </div>
    </Utama>
</template>
