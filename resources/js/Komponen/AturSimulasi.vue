<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import { tanya } from '../tanya.js'
import Isian from './Isian.vue'

// Gladi bersih operator, guru, pengawas, dan siswa di sekolah latihan
// tersendiri, keputusan pemilik produk 18 November 2026. Sejak 22 November
// 2026 dua sesi, boleh dua ruang, durasi dipilih, dan ada operator latihan.
// Isinya dibuat SimulasiSekolah.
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

const buat = useForm({ jumlah_siswa: '30', durasi_menit: '15', dua_ruang: false, jadwal_mulai: sekarang() })
const ulang = useForm({ durasi_menit: String(props.latihan?.durasi ?? 15), jadwal_mulai: sekarang() })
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

// Browser menolak clipboard di alamat http biasa. Linknya tetap tertulis di
// layar, jadi operator tinggal memilihnya sendiri.
async function salin(kunci, isi) {
    try {
        await navigator.clipboard.writeText(isi)
        tersalin.value = kunci
        setTimeout(() => (tersalin.value = ''), 2000)
    } catch {
        // Dibiarkan.
    }
}
</script>

<template>
    <section>
        <h2 class="text-lg font-bold">Simulasi</h2>

        <form v-if="! props.latihan" class="kartu mt-4 space-y-4" @submit.prevent="simpan">
            <div class="grid gap-4 sm:grid-cols-3">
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

                <Isian v-slot="{ id, salah }" v-model="buat.durasi_menit" label="Durasi (menit)" :kesalahan="buat.errors.durasi_menit">
                    <input
                        :id="id"
                        v-model="buat.durasi_menit"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        placeholder="5 sampai 120"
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

            <label class="flex min-h-11 cursor-pointer items-center gap-3">
                <input v-model="buat.dua_ruang" type="checkbox" role="switch" class="sakelar">
                <span class="text-base">Dua ruang</span>
            </label>

            <button type="submit" class="tombol tombol-utama" :disabled="buat.processing">Buat simulasi</button>
        </form>

        <div v-else class="kartu mt-4 space-y-5">
            <dl class="grid gap-3 rounded-xl bg-slate-50 p-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <dt class="text-sm text-slate-600">Alamat masuk operator, guru, dan siswa</dt>
                    <dd class="text-base font-medium break-all">{{ latihan.alamat }}</dd>
                </div>
                <div v-for="[judul, orang] in [['Operator', latihan.operator], ['Guru', latihan.guru]]" :key="judul">
                    <template v-if="orang">
                        <dt class="text-sm text-slate-600">{{ judul }}</dt>
                        <dd class="text-base"><span class="text-slate-600">Username</span> <span class="font-mono font-medium">{{ orang.username }}</span></dd>
                        <dd v-if="orang.kata_sandi" class="text-base"><span class="text-slate-600">Kata sandi</span> <span class="font-mono font-medium">{{ orang.kata_sandi }}</span></dd>
                        <dd v-else class="text-base text-slate-600">Kata sandi sudah diganti sendiri</dd>
                    </template>
                </div>
                <div>
                    <dt class="text-sm text-slate-600">Siswa</dt>
                    <dd class="text-base font-medium">{{ latihan.jumlah_siswa }} orang di {{ latihan.sesi[0]?.ruang.length ?? 0 }} ruang</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-600">Durasi</dt>
                    <dd class="text-base font-medium">{{ latihan.durasi }} menit</dd>
                </div>
            </dl>

            <div class="flex flex-wrap gap-2">
                <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="salin('alamat', latihan.alamat)">
                    {{ tersalin === 'alamat' ? 'Tersalin' : 'Salin alamat masuk' }}
                </button>
                <a
                    v-for="kelas in latihan.kelas"
                    :key="kelas.id"
                    :href="'/operator/simulasi/kartu?kelas=' + kelas.id"
                    target="_blank"
                    class="tombol tombol-sekunder tombol-kecil"
                >
                    {{ latihan.kelas.length > 1 ? 'Cetak kartu ' + kelas.nama : 'Cetak kartu siswa' }}
                </a>
            </div>

            <div v-if="latihan.link_bersama">
                <h3 class="text-base font-semibold">Link pengawas bersama</h3>
                <div class="mt-2 flex items-center gap-2">
                    <p class="min-w-0 grow rounded-xl border-2 border-slate-200 px-3 py-2.5 font-mono text-base break-all select-all">{{ latihan.link_bersama }}</p>
                    <button type="button" class="tombol tombol-utama shrink-0" @click="salin('bersama', latihan.link_bersama)">
                        {{ tersalin === 'bersama' ? 'Tersalin' : 'Salin' }}
                    </button>
                </div>
            </div>

            <div v-for="sesi in latihan.sesi" :key="sesi.nomor + sesi.jam">
                <h3 class="text-base font-semibold">
                    Sesi {{ sesi.nomor }}
                    <span class="font-normal text-slate-600">· {{ sesi.hari }}, {{ sesi.jam }}</span>
                </h3>
                <ul class="daftar mt-2">
                    <li v-for="ruang in sesi.ruang" :key="ruang.id" class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 grow">
                            <p class="text-base font-medium">{{ ruang.nama }} <span class="font-normal text-slate-600">· {{ ruang.keadaan }}</span></p>
                            <p v-if="ruang.link" class="font-mono text-sm break-all text-slate-600 select-all">{{ ruang.link }}</p>
                        </div>
                        <button
                            v-if="ruang.link"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil shrink-0"
                            @click="salin('ruang-' + ruang.id, ruang.link)"
                        >
                            {{ tersalin === 'ruang-' + ruang.id ? 'Tersalin' : 'Salin link' }}
                        </button>
                    </li>
                </ul>
            </div>

            <form class="flex flex-wrap items-end gap-2 border-t border-slate-200 pt-4" @submit.prevent="ulangi">
                <Isian v-slot="{ id, salah }" v-model="ulang.durasi_menit" label="Durasi (menit)" :kesalahan="ulang.errors.durasi_menit" class="w-36">
                    <input
                        :id="id"
                        v-model="ulang.durasi_menit"
                        type="text"
                        inputmode="numeric"
                        maxlength="3"
                        placeholder="5 sampai 120"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>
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
