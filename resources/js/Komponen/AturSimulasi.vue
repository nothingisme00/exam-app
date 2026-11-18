<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import { tanya } from '../tanya.js'
import Isian from './Isian.vue'

// Gladi bersih guru, pengawas, dan siswa di sekolah latihan tersendiri,
// keputusan pemilik produk 18 November 2026. Isinya dibuat SimulasiSekolah.
const props = defineProps({
    latihan: { type: Object, default: null },
    paling: { type: Number, required: true },
})

// Dirangkai dari angka, bukan toISOString, karena UTC menggeser jam di WIB.
function sekarang() {
    const d = new Date()
    const dua = (n) => String(n).padStart(2, '0')

    return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate()) + 'T' + dua(d.getHours()) + ':' + dua(d.getMinutes())
}

const buat = useForm({ jumlah_siswa: '30', jadwal_mulai: sekarang() })
const ulang = useForm({ jadwal_mulai: sekarang() })
const tersalin = ref('')

function simpan() {
    buat.post('/operator/simulasi', { preserveScroll: true })
}

async function ulangi() {
    if (await tanya('Jawaban siswa latihan dan soal buatan guru latihan akan hilang. Akunnya tetap. Ulangi?', { tombol: 'Ulangi' })) {
        ulang.post('/operator/simulasi/ulangi', { preserveScroll: true })
    }
}

async function hapus() {
    if (await tanya('Hapus simulasi beserta semua akun latihannya?', { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/simulasi', { preserveScroll: true })
    }
}

async function salin(apa, isi) {
    try {
        await navigator.clipboard.writeText(isi)
        tersalin.value = apa
        setTimeout(() => (tersalin.value = ''), 2000)
    } catch {
        // Browser menolak clipboard di alamat http biasa. Isi link dipilih
        // supaya operator tinggal menekan salin sendiri.
        if (apa === 'link') {
            document.getElementById('link-latihan')?.select()
        }
    }
}
</script>

<template>
    <section>
        <h2 class="text-lg font-bold">Simulasi</h2>

        <form v-if="! props.latihan" class="kartu mt-4 space-y-4" @submit.prevent="simpan">
            <div class="grid gap-4 sm:grid-cols-2">
                <Isian v-slot="{ id, salah }" v-model="buat.jumlah_siswa" label="Jumlah siswa" :kesalahan="buat.errors.jumlah_siswa">
                    <input
                        :id="id"
                        v-model="buat.jumlah_siswa"
                        type="text"
                        inputmode="numeric"
                        maxlength="2"
                        :placeholder="'1 sampai ' + paling"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>

                <Isian v-slot="{ id, salah }" v-model="buat.jadwal_mulai" label="Jam mulai" :kesalahan="buat.errors.jadwal_mulai">
                    <input
                        :id="id"
                        v-model="buat.jadwal_mulai"
                        type="datetime-local"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>
            </div>

            <button type="submit" class="tombol tombol-utama" :disabled="buat.processing">Buat simulasi</button>
        </form>

        <div v-else class="kartu mt-4 space-y-4">
            <dl class="grid gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-slate-600">Alamat masuk guru dan siswa</dt>
                    <dd class="text-base font-medium break-all">{{ latihan.alamat }}</dd>
                </div>
                <div v-if="latihan.guru">
                    <dt class="text-sm text-slate-600">Username guru</dt>
                    <dd class="font-mono text-base font-medium">{{ latihan.guru.username }}</dd>
                </div>
                <div v-if="latihan.guru">
                    <dt class="text-sm text-slate-600">Kata sandi guru</dt>
                    <dd class="font-mono text-base font-medium">{{ latihan.guru.kata_sandi }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-600">Siswa</dt>
                    <dd class="text-base font-medium">{{ latihan.jumlah_siswa }} orang</dd>
                </div>
                <div v-if="latihan.sesi">
                    <dt class="text-sm text-slate-600">Jadwal</dt>
                    <dd class="text-base font-medium">{{ latihan.sesi.hari }}, {{ latihan.sesi.jam }}</dd>
                    <dd class="text-base text-slate-600">{{ latihan.sesi.keadaan }}</dd>
                </div>
            </dl>

            <div class="flex flex-wrap gap-2">
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="salin('alamat', latihan.alamat)">
                    {{ tersalin === 'alamat' ? 'Tersalin' : 'Salin alamat masuk' }}
                </button>
                <a href="/operator/simulasi/kartu" target="_blank" class="tombol tombol-sekunder tombol-kecil">Cetak kartu siswa</a>
            </div>

            <div v-if="latihan.sesi?.link">
                <label for="link-latihan" class="block text-base font-medium">Link pengawas</label>
                <div class="mt-2 flex gap-2">
                    <input
                        id="link-latihan"
                        :value="latihan.sesi.link"
                        type="text"
                        readonly
                        class="isian"
                        @focus="$event.target.select()"
                    >
                    <button type="button" class="tombol tombol-utama shrink-0" @click="salin('link', latihan.sesi.link)">
                        {{ tersalin === 'link' ? 'Tersalin' : 'Salin' }}
                    </button>
                </div>
            </div>

            <form class="flex flex-wrap items-end gap-2 border-t border-slate-200 pt-4" @submit.prevent="ulangi">
                <Isian v-slot="{ id, salah }" v-model="ulang.jadwal_mulai" label="Jam mulai" :kesalahan="ulang.errors.jadwal_mulai" class="grow sm:grow-0">
                    <input
                        :id="id"
                        v-model="ulang.jadwal_mulai"
                        type="datetime-local"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>
                <button type="submit" class="tombol tombol-sekunder" :disabled="ulang.processing">Ulangi ujian</button>
            </form>

            <button type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapus">Hapus simulasi</button>
        </div>
    </section>
</template>
