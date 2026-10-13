<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, nextTick, ref } from 'vue'
import Isian from '../Komponen/Isian.vue'
import Tamu from '../Layouts/Tamu.vue'

// Langkah kedua masuk superadmin sejak 13 Oktober 2026. Kata sandinya sudah
// cocok, tinggal kode 6 angka dari Google Authenticator, atau satu kode
// cadangan kalau HP-nya tidak ada. Servernya membedakan keduanya dari
// bentuknya, jadi tombol mode ini hanya mengganti papan ketik dan isiannya.
const merek = usePage().props.merek

const isian = useForm({ kode: '' })
const cadangan = ref(false)
const kotak = ref(null)

const bisaKirim = computed(() => cadangan.value
    ? isian.kode.replace(/[\s-]/g, '').length === 10
    : isian.kode.length === 6)

function rapikan() {
    isian.kode = cadangan.value ? isian.kode.replace(/[^a-zA-Z0-9\s-]/g, '') : isian.kode.replace(/\D/g, '')
}

async function gantiMode() {
    cadangan.value = ! cadangan.value
    isian.reset('kode')
    isian.clearErrors()
    await nextTick()
    kotak.value?.focus()
}

function kirim() {
    isian.post('/masuk/kode', { onFinish: () => isian.reset('kode') })
}
</script>

<template>
    <Tamu>
        <template #judul>
            <h1 class="text-2xl font-bold tracking-tight">{{ merek.aplikasi }}</h1>
            <p class="mt-1 text-base text-white/90">Kode dari HP</p>
        </template>

        <div class="kartu">
            <form class="space-y-4" @submit.prevent="kirim">
                <Isian
                    v-slot="{ id, salah }"
                    v-model="isian.kode"
                    :label="cadangan ? 'Kode cadangan' : '6 angka di Google Authenticator'"
                    :kesalahan="isian.errors.kode"
                >
                    <input
                        :id="id"
                        ref="kotak"
                        v-model="isian.kode"
                        type="text"
                        :inputmode="cadangan ? 'text' : 'numeric'"
                        :autocomplete="cadangan ? 'off' : 'one-time-code'"
                        autocapitalize="none"
                        spellcheck="false"
                        :maxlength="cadangan ? 12 : 6"
                        :placeholder="cadangan ? 'hkrt4-8297m' : '123456'"
                        class="isian mt-2 text-center text-2xl tabular-nums"
                        :class="[cadangan ? 'font-mono tracking-wider' : 'tracking-[0.4em]', { 'isian-salah': salah }]"
                        autofocus
                        @input="rapikan"
                    >
                </Isian>

                <button type="submit" class="tombol tombol-utama w-full" :disabled="isian.processing || ! bisaKirim">
                    Masuk
                </button>

                <button type="button" class="tombol tombol-sekunder w-full" @click="gantiMode">
                    {{ cadangan ? 'Pakai kode dari HP' : 'HP tidak ada? Pakai kode cadangan' }}
                </button>

                <Link href="/masuk" class="tombol tombol-sekunder w-full">Kembali</Link>
            </form>
        </div>
    </Tamu>
</template>
