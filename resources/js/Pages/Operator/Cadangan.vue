<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import TulisanTetap from '../../Komponen/TulisanTetap.vue'
import Utama from '../../Layouts/Utama.vue'
import { BATAS_KIRIMAN, ukuran } from '../../berkas.js'
import { tanya } from '../../tanya.js'
import { tokenCsrf } from '../../ujian/kirim.js'

// Menu Cadangan data, keputusan pemilik produk 10 Desember 2026. Unduh
// seluruh data sekolah dalam satu zip berkata sandi, lalu pulihkan di server
// ini atau server baru. Isinya disusun CadanganSekolah.
const props = defineProps({
    periksa: { type: Object, default: null },
    kosong: { type: Boolean, required: true },
    sebelumPulih: { type: String, default: null },
})

// Diunduh lewat fetch supaya tombolnya bisa menulis Menyiapkan dan tidak
// ditekan dua kali, sama dengan Unduh zip di Hasil ujian.
const unduh = ref({ kata_sandi: '', kata_sandi_confirmation: '' })
const salahUnduh = ref('')
const menyiapkan = ref(false)

async function unduhCadangan() {
    if (menyiapkan.value) {
        return
    }

    menyiapkan.value = true
    salahUnduh.value = ''

    try {
        const balasan = await fetch('/operator/cadangan/unduh', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': tokenCsrf() },
            body: JSON.stringify(unduh.value),
        })

        if (balasan.status === 422) {
            salahUnduh.value = (await balasan.json()).errors?.kata_sandi?.[0] ?? 'Periksa kata sandinya.'

            return
        }

        if (! balasan.ok || ! balasan.headers.get('content-type')?.includes('zip')) {
            salahUnduh.value = 'Cadangan belum bisa dibuat. Coba lagi sebentar lagi.'

            return
        }

        const sebut = balasan.headers.get('content-disposition') ?? ''
        const tautan = document.createElement('a')
        tautan.href = URL.createObjectURL(await balasan.blob())
        tautan.download = decodeURIComponent(sebut.match(/filename\*=utf-8''([^;]+)/i)?.[1] ?? sebut.match(/filename="?([^";]+)/i)?.[1] ?? 'Cadangan.zip')
        tautan.click()
        setTimeout(() => URL.revokeObjectURL(tautan.href), 1000)
        unduh.value = { kata_sandi: '', kata_sandi_confirmation: '' }
    } catch {
        salahUnduh.value = 'Jaringan terputus. Coba lagi.'
    } finally {
        menyiapkan.value = false
    }
}

const unggah = useForm({ berkas: null, kata_sandi: '' })
const terlaluBesar = computed(() => (unggah.berkas?.size ?? 0) > BATAS_KIRIMAN)

function pilih(peristiwa) {
    unggah.berkas = peristiwa.target.files[0] ?? null
    peristiwa.target.value = ''
}

function kirimPeriksa() {
    unggah.post('/operator/cadangan/periksa', { preserveScroll: true, onSuccess: () => unggah.reset() })
}

const RINGKASAN = [['siswa', 'Siswa'], ['guru', 'Guru'], ['paket', 'Paket'], ['soal', 'Soal'], ['nilai', 'Nilai']]

// Menimpa sekolah berisi hanya dengan berkas buatan server ini untuk sekolah
// ini. Servernya tetap penjaga terakhir.
const ditolak = computed(() => ! props.kosong && ! props.periksa?.sah)
const memulihkan = ref(false)

async function pulihkan() {
    const ya = props.kosong
        ? await tanya('Pulihkan data dari cadangan ' + props.periksa.asal + '?', { tombol: 'Pulihkan' })
        : await tanya(
            'Semua siswa, guru, soal, jadwal, dan nilai sekolah ini diganti isi cadangan ' + props.periksa.dibuat_pada + '. Keadaan sekarang dicadangkan dulu.',
            { tombol: 'Pulihkan', bahaya: true, tahan: true },
        )

    if (ya) {
        router.post('/operator/cadangan/pulihkan', {}, {
            preserveScroll: true,
            onStart: () => (memulihkan.value = true),
            onFinish: () => (memulihkan.value = false),
        })
    }
}

function batal() {
    router.delete('/operator/cadangan/periksa', { preserveScroll: true })
}
</script>

<template>
    <Utama atas-judul="Pengaturan" judul="Cadangan data">
        <div class="space-y-10">
            <section>
                <h2 class="text-lg font-bold">Unduh cadangan</h2>

                <form class="kartu mt-4 space-y-4" @submit.prevent="unduhCadangan">
                    <p class="text-base text-slate-700">
                        Kata sandi ini diminta saat memulihkan. Kalau lupa, berkasnya tidak bisa dibuka siapa pun.
                    </p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Isian v-slot="{ id }" v-model="unduh.kata_sandi" label="Kata sandi berkas">
                            <input :id="id" v-model="unduh.kata_sandi" type="password" maxlength="64" autocomplete="new-password" placeholder="8 sampai 64 huruf" class="isian mt-2" :class="{ 'isian-salah': salahUnduh }">
                        </Isian>
                        <Isian v-slot="{ id }" v-model="unduh.kata_sandi_confirmation" label="Ketik ulang kata sandi">
                            <input :id="id" v-model="unduh.kata_sandi_confirmation" type="password" maxlength="64" autocomplete="new-password" class="isian mt-2" :class="{ 'isian-salah': salahUnduh }">
                        </Isian>
                    </div>

                    <p v-if="salahUnduh" class="text-base text-red-700" role="alert">{{ salahUnduh }}</p>

                    <button type="submit" class="tombol tombol-utama" :disabled="menyiapkan">
                        <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                        <TulisanTetap :tulisan="['Unduh cadangan', 'Menyiapkan']" :tampil="menyiapkan ? 'Menyiapkan' : 'Unduh cadangan'" />
                    </button>
                </form>
            </section>

            <section>
                <h2 class="text-lg font-bold">Pulihkan</h2>

                <div v-if="periksa" class="kartu mt-4 space-y-4">
                    <div>
                        <p class="text-base font-semibold">{{ periksa.asal }}</p>
                        <p class="text-sm text-slate-600">Dicadangkan {{ periksa.dibuat_pada }}</p>
                    </div>

                    <dl class="grid grid-cols-3 gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-5">
                        <div v-for="[kunci, label] in RINGKASAN" :key="kunci">
                            <dt class="text-sm text-slate-600">{{ label }}</dt>
                            <dd class="text-base font-semibold tabular-nums">{{ periksa.ringkasan[kunci] ?? 0 }}</dd>
                        </div>
                    </dl>

                    <p v-if="ditolak" class="text-base text-red-700">
                        Berkas ini dari sekolah atau server lain, jadi hanya bisa dipulihkan ke sekolah yang masih kosong.
                    </p>
                    <p v-else-if="! kosong" class="text-base text-amber-800">
                        Semua data sekolah sekarang diganti isi berkas ini.
                    </p>

                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="tombol tombol-sekunder" :disabled="memulihkan" @click="batal">Batal</button>
                        <button type="button" class="tombol" :class="kosong ? 'tombol-utama' : 'tombol-bahaya'" :disabled="ditolak || memulihkan" @click="pulihkan">
                            <TulisanTetap :tulisan="['Pulihkan', 'Memulihkan']" :tampil="memulihkan ? 'Memulihkan' : 'Pulihkan'" />
                        </button>
                    </div>
                </div>

                <form v-else class="kartu mt-4 space-y-4" @submit.prevent="kirimPeriksa">
                    <div>
                        <label class="flex min-h-28 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-merek-200 bg-merek-50 px-4 py-5 text-center hover:border-merek-600 hover:bg-merek-100 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-merek-700">
                            <Ikon nama="unggah" kelas="mb-1 h-7 w-7 text-merek-700" />
                            <span class="text-base font-semibold text-slate-900 break-all">{{ unggah.berkas ? unggah.berkas.name : 'Pilih berkas cadangan' }}</span>
                            <span class="text-sm text-slate-600">{{ unggah.berkas ? ukuran(unggah.berkas.size) : 'Berkas .zip dari tombol Unduh cadangan' }}</span>
                            <input type="file" class="sr-only" accept=".zip" :disabled="unggah.processing" @change="pilih">
                        </label>
                        <p v-if="terlaluBesar" class="mt-1 text-base text-red-700">Berkasnya lebih dari {{ ukuran(BATAS_KIRIMAN) }}. Hubungi pengelola aplikasi.</p>
                        <p v-else-if="unggah.errors.berkas" class="mt-1 text-base text-red-700">{{ unggah.errors.berkas }}</p>
                    </div>

                    <Isian v-slot="{ id, salah }" v-model="unggah.kata_sandi" label="Kata sandi berkas" :kesalahan="unggah.errors.kata_sandi">
                        <input :id="id" v-model="unggah.kata_sandi" type="password" maxlength="64" autocomplete="off" class="isian mt-2 sm:max-w-sm" :class="{ 'isian-salah': salah }">
                    </Isian>

                    <button type="submit" class="tombol tombol-sekunder" :disabled="! unggah.berkas || ! unggah.kata_sandi || terlaluBesar || unggah.processing">
                        <TulisanTetap :tulisan="['Periksa berkas', 'Memeriksa']" :tampil="unggah.processing ? 'Memeriksa' : 'Periksa berkas'" />
                    </button>
                </form>
            </section>

            <section v-if="sebelumPulih">
                <h2 class="text-lg font-bold">Sebelum pemulihan terakhir</h2>

                <div class="kartu mt-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-base font-semibold">{{ sebelumPulih }}</p>
                        <p class="text-sm text-slate-600">Kata sandinya sama dengan berkas yang dipulihkan saat itu.</p>
                    </div>
                    <a href="/operator/cadangan/sebelum-pulih" class="tombol tombol-sekunder tombol-kecil">
                        <Ikon nama="unduh" kelas="h-5 w-5 shrink-0" />
                        Unduh
                    </a>
                </div>
            </section>
        </div>
    </Utama>
</template>
