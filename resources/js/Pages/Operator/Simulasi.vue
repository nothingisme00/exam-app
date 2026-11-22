<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Isian from '../../Komponen/Isian.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

// Gladi bersih operator, guru, pengawas, dan siswa di sekolah latihan
// tersendiri, keputusan pemilik produk 18 November 2026. Isinya dibuat
// SimulasiSekolah. Menu sendiri di Data induk sejak 22 November 2026, dulu
// satu kartu di tengah halaman Pengaturan. Satu halaman empat bagian,
// pilihan pemilik produk: Ringkasan, Akun latihan, Link pengawas, Atur ulang.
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

// Sesudah Buat simulasi halamannya tidak dipasang ulang, jadi isian Ulangi
// ikut durasi yang baru dari sini.
watch(() => props.latihan?.durasi, (durasi) => {
    if (durasi) {
        ulang.durasi_menit = String(durasi)
    }
})

// Warna lencana sama dengan beranda Pengawasan.
const WARNA = { 'Sedang berjalan': 'hijau', 'Sudah ditutup': 'biru' }

const semuaRuang = computed(() => props.latihan?.sesi.flatMap((sesi) => sesi.ruang) ?? [])

const keadaan = computed(() => {
    if (semuaRuang.value.some((ruang) => ruang.keadaan === 'Sedang berjalan')) {
        return 'Sedang berjalan'
    }

    return semuaRuang.value.length && semuaRuang.value.every((ruang) => ruang.keadaan === 'Sudah ditutup')
        ? 'Sudah selesai'
        : 'Belum dibuka'
})

// "Minggu, 22 November 2026" dari server jadi ["Minggu", "22 November 2026"].
const hariTanggal = computed(() => (props.latihan?.sesi[0]?.hari ?? 'Hari, -').split(', '))

const akun = computed(() => [
    ['Operator', props.latihan?.operator],
    ['Guru', props.latihan?.guru],
].filter(([, orang]) => orang))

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
    <Utama judul="Simulasi">
        <template v-if="latihan" #status>
            <span class="pil">{{ keadaan }}</span>
        </template>

        <form v-if="! latihan" class="kartu space-y-4" @submit.prevent="simpan">
            <h2 class="judul-kelompok">Buat simulasi</h2>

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

        <div v-else class="bagian">
            <section>
                <h2 class="judul-kelompok">Ringkasan</h2>
                <dl class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_1fr_2fr]">
                    <div class="kartu p-4">
                        <dt class="text-sm text-slate-600">Siswa</dt>
                        <dd class="mt-1 text-xl font-semibold">{{ latihan.jumlah_siswa }}</dd>
                    </div>
                    <div class="kartu p-4">
                        <dt class="text-sm text-slate-600">Ruang</dt>
                        <dd class="mt-1 text-xl font-semibold">{{ latihan.sesi[0]?.ruang.length ?? 0 }}</dd>
                    </div>
                    <div class="kartu p-4">
                        <dt class="text-sm text-slate-600">Durasi</dt>
                        <dd class="mt-1 text-xl font-semibold">{{ latihan.durasi }} menit</dd>
                    </div>
                    <!-- Nama hari di label supaya tanggalnya muat sebaris
                         dan keempat kotak sama tinggi. -->
                    <div class="kartu col-span-2 p-4 sm:col-span-1">
                        <dt class="text-sm text-slate-600">{{ hariTanggal[0] }}</dt>
                        <dd class="mt-1 text-xl font-semibold">{{ hariTanggal[1] }}</dd>
                    </div>
                </dl>
            </section>

            <section>
                <h2 class="judul-kelompok">Akun latihan</h2>
                <ul class="daftar mt-3">
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 grow">
                            <p class="text-sm text-slate-600">Alamat masuk</p>
                            <p class="text-base font-medium break-all">{{ latihan.alamat }}</p>
                        </div>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0" @click="salin('alamat', latihan.alamat)">
                            {{ tersalin === 'alamat' ? 'Tersalin' : 'Salin' }}
                        </button>
                    </li>

                    <li v-for="[judul, orang] in akun" :key="judul" class="px-4 py-3">
                        <p class="text-sm text-slate-600">{{ judul }}</p>
                        <div class="mt-1 flex flex-wrap gap-x-6 gap-y-1 text-base">
                            <p><span class="text-slate-600">Username</span> <span class="font-mono font-medium">{{ orang.username }}</span></p>
                            <p v-if="orang.kata_sandi"><span class="text-slate-600">Kata sandi</span> <span class="font-mono font-medium">{{ orang.kata_sandi }}</span></p>
                            <p v-else class="text-slate-600">Kata sandi sudah diganti sendiri</p>
                        </div>
                    </li>

                    <li class="px-4 py-3">
                        <p class="text-sm text-slate-600">Siswa</p>
                        <p class="mt-1 text-base">{{ latihan.jumlah_siswa }} orang</p>
                        <div class="mt-2 flex flex-wrap gap-2">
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
                    </li>
                </ul>
            </section>

            <section>
                <h2 class="judul-kelompok">Link pengawas</h2>

                <ul v-if="latihan.link_bersama" class="daftar mt-3">
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                        <div class="min-w-0 grow">
                            <p class="text-base font-medium">Bersama</p>
                            <p class="font-mono text-sm break-all text-slate-600 select-all">{{ latihan.link_bersama }}</p>
                        </div>
                        <button type="button" class="tombol tombol-utama tombol-kecil shrink-0" @click="salin('bersama', latihan.link_bersama)">
                            {{ tersalin === 'bersama' ? 'Tersalin' : 'Salin link' }}
                        </button>
                    </li>
                </ul>

                <div v-for="sesi in latihan.sesi" :key="sesi.nomor + sesi.jam" class="mt-5">
                    <h3 class="text-base font-semibold">
                        Sesi {{ sesi.nomor }}
                        <span class="font-normal text-slate-600">· {{ sesi.jam }}</span>
                    </h3>
                    <ul class="daftar mt-2">
                        <li v-for="ruang in sesi.ruang" :key="ruang.id" class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
                            <div class="min-w-0 grow">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-medium">{{ ruang.nama }}</p>
                                    <Lencana :warna="WARNA[ruang.keadaan] ?? 'netral'">{{ ruang.keadaan }}</Lencana>
                                </div>
                                <p v-if="ruang.link" class="mt-1 font-mono text-sm break-all text-slate-600 select-all">{{ ruang.link }}</p>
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
            </section>

            <section>
                <h2 class="judul-kelompok">Atur ulang</h2>
                <form class="kartu mt-3 flex flex-wrap items-end gap-3" @submit.prevent="ulangi">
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

                <button type="button" class="tombol tombol-bahaya tombol-kecil mt-4" @click="hapus">Hapus simulasi</button>
            </section>
        </div>
    </Utama>
</template>
