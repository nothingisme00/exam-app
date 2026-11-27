<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { salinTeks } from '../../salin.js'
import { tanya } from '../../tanya.js'

// Gladi bersih operator, guru, pengawas, dan siswa di sekolah latihan
// tersendiri, keputusan pemilik produk 18 November 2026. Isinya dibuat
// SimulasiSekolah. Menu sendiri di Data induk sejak 22 November 2026, dulu
// satu kartu di tengah halaman Pengaturan. Satu halaman empat bagian,
// pilihan pemilik produk: Ringkasan, Akun latihan, Link pengawas, Atur ulang.
// Sejak 22 November 2026 siswanya disalin dari kelas asli yang dicentang,
// dengan akun khusus latihan. Satu kelas satu ruang.
const props = defineProps({
    latihan: { type: Object, default: null },
    pilihanKelas: { type: Array, default: () => [] },
    paling: { type: Number, required: true },
})

// Dirangkai dari angka, bukan toISOString, karena UTC menggeser jam di WIB.
function sekarang() {
    const d = new Date()
    const dua = (n) => String(n).padStart(2, '0')

    return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate()) + 'T' + dua(d.getHours()) + ':' + dua(d.getMinutes())
}

const buat = useForm({ kelas_ids: [], durasi_menit: '15', jadwal_mulai: sekarang() })

const jumlahSiswa = computed(() => props.pilihanKelas
    .filter((kelas) => buat.kelas_ids.includes(kelas.id))
    .reduce((jumlah, kelas) => jumlah + kelas.jumlah_siswa, 0))
const kelewatan = computed(() => jumlahSiswa.value > props.paling)
const semuaDipilih = computed(() => buat.kelas_ids.length === props.pilihanKelas.length)

// Server menolak di kelas_ids atau kelas_ids.0 dan seterusnya.
const galatKelas = computed(() => Object.entries(buat.errors)
    .filter(([kunci]) => kunci.startsWith('kelas_ids'))
    .map(([, pesan]) => pesan))

function pilihKelas(id, nyala) {
    buat.kelas_ids = nyala ? [...buat.kelas_ids, id] : buat.kelas_ids.filter((lain) => lain !== id)
}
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

// Link per ruang tidak ditulis di layar sejak 22 November 2026, jadi salin
// wajib jalan juga di alamat http biasa, tempat browser menolak clipboard.
async function salin(kunci, isi) {
    if (await salinTeks(isi)) {
        tersalin.value = kunci
        setTimeout(() => (tersalin.value = ''), 2000)
    }
}

// Satu baris per ruang, satu tombol Salin per sesi, keputusan pemilik
// produk 22 November 2026. Disusun dari latihan.sesi, digabung lewat nama
// ruang. Ruang yang tidak dipakai di satu sesi tetap punya tempat kosong.
const barisRuang = computed(() => {
    const peta = new Map()

    for (const [urut, sesi] of (props.latihan?.sesi ?? []).entries()) {
        for (const ruang of sesi.ruang) {
            if (! peta.has(ruang.nama)) {
                peta.set(ruang.nama, { nama: ruang.nama, sesi: [] })
            }
            peta.get(ruang.nama).sesi[urut] = ruang
        }
    }

    return [...peta.values()]
})

// Daftar rapi untuk ditempel ke grup WA pengawas.
const semuaLink = computed(() => {
    const baris = ['Link pengawas simulasi']

    if (props.latihan?.link_bersama) {
        baris.push('Bersama (pilih ruang sendiri): ' + props.latihan.link_bersama)
    }

    for (const sesi of props.latihan?.sesi ?? []) {
        baris.push('', 'Sesi ' + sesi.nomor + ' · ' + sesi.jam)
        for (const ruang of sesi.ruang.filter((satu) => satu.link)) {
            baris.push(ruang.nama + ': ' + ruang.link)
        }
    }

    return baris.join('\n')
})

const kelasKartu = ref(props.latihan?.kelas[0]?.id ?? null)
watch(() => props.latihan?.kelas, (kelas) => {
    if (kelas?.length && ! kelas.some((satu) => satu.id === kelasKartu.value)) {
        kelasKartu.value = kelas[0].id
    }
})
</script>

<template>
    <Utama judul="Simulasi">
        <template v-if="latihan" #status>
            <span class="pil">{{ keadaan }}</span>
        </template>

        <Kosong v-if="! latihan && ! pilihanKelas.length" judul="Belum ada siswa" ikon="siswa">
            <template #aksi>
                <Link href="/operator/siswa" class="tombol tombol-utama">Buka Siswa</Link>
            </template>
        </Kosong>

        <form v-else-if="! latihan" class="kartu space-y-5" @submit.prevent="simpan">
            <h2 class="judul-kelompok">Buat simulasi</h2>

            <div role="group" aria-labelledby="judul-kelas-simulasi">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p id="judul-kelas-simulasi" class="text-base font-medium">Kelas</p>
                    <button
                        v-if="pilihanKelas.length > 1"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        @click="buat.kelas_ids = semuaDipilih ? [] : pilihanKelas.map((kelas) => kelas.id)"
                    >
                        {{ semuaDipilih ? 'Hapus semua centang' : 'Centang semua' }}
                    </button>
                </div>

                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <Centang
                        v-for="kelas in pilihanKelas"
                        :key="kelas.id"
                        class="w-full"
                        :model-value="buat.kelas_ids.includes(kelas.id)"
                        @update:model-value="pilihKelas(kelas.id, $event)"
                    >
                        <span class="flex items-center justify-between gap-3">
                            <span class="min-w-0 font-medium wrap-break-word">{{ kelas.nama }}</span>
                            <span class="shrink-0 text-sm font-normal text-slate-600 tabular-nums">{{ kelas.jumlah_siswa }} siswa</span>
                        </span>
                    </Centang>
                </div>

                <p class="mt-3 text-base tabular-nums" :class="{ 'text-red-700': kelewatan }">
                    <span class="font-semibold">{{ jumlahSiswa }} siswa</span>
                    <span :class="kelewatan ? '' : 'text-slate-600'"> di {{ buat.kelas_ids.length }} ruang</span>
                    <span v-if="kelewatan"> · paling banyak {{ paling }}</span>
                </p>
                <p v-for="pesan in galatKelas" :key="pesan" class="mt-1 text-base text-red-700">{{ pesan }}</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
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

            <button
                type="submit"
                class="tombol tombol-utama"
                :disabled="buat.processing || ! buat.kelas_ids.length || kelewatan"
            >
                {{ buat.processing ? 'Menyiapkan akun latihan' : 'Buat simulasi' }}
            </button>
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
                         dan keempat kotak sama tinggi. Di HP dua kali dua,
                         dengan tanggal lebih kecil. -->
                    <div class="kartu p-4">
                        <dt class="text-sm text-slate-600">{{ hariTanggal[0] }}</dt>
                        <dd class="mt-1 text-base font-semibold sm:text-xl">{{ hariTanggal[1] }}</dd>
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

                    <!-- Satu kotak pilihan kelas dan Cetak semua kartu, bukan
                         satu tombol per kelas, keputusan pemilik produk 22
                         November 2026. 19 kelas dulu jadi 19 tombol. -->
                    <li class="px-4 py-3">
                        <p class="text-sm text-slate-600">Siswa</p>
                        <p class="mt-1 text-base">{{ latihan.jumlah_siswa }} orang di {{ latihan.kelas.length }} kelas</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <template v-if="latihan.kelas.length > 1">
                                <label for="kelas-kartu" class="sr-only">Kelas</label>
                                <select id="kelas-kartu" v-model="kelasKartu" class="isian w-auto min-w-44">
                                    <option v-for="kelas in latihan.kelas" :key="kelas.id" :value="kelas.id">{{ kelas.nama }}</option>
                                </select>
                            </template>
                            <a
                                :href="'/operator/simulasi/kartu?kelas=' + kelasKartu"
                                target="_blank"
                                class="tombol tombol-sekunder tombol-kecil"
                            >
                                {{ latihan.kelas.length > 1 ? 'Cetak' : 'Cetak kartu siswa' }}
                            </a>
                            <a
                                v-if="latihan.kelas.length > 1"
                                href="/operator/simulasi/kartu?kelas=semua"
                                target="_blank"
                                class="tombol tombol-sekunder tombol-kecil"
                            >
                                Cetak semua kartu
                            </a>
                        </div>
                    </li>
                </ul>
            </section>

            <!-- Mode pengawas sekolah ini mati, jadi simulasinya ikut tanpa
                 pengawas dan linknya tidak berlaku, 27 November 2026. -->
            <section v-if="! latihan.pakai_pengawas">
                <h2 class="judul-kelompok">Pengawas</h2>
                <p class="kartu mt-3 p-4 text-base text-slate-600">
                    Tanpa pengawas, sama dengan sekolah ini. Ruang terbuka sendiri 10 menit sebelum mulai, dan tokennya ada di Pengawasan milik operator latihan.
                </p>
            </section>

            <section v-else>
                <h2 class="judul-kelompok">Link pengawas</h2>

                <!-- Yang biasanya dibagikan ke semua pengawas. Salin semua
                     link menyalin daftar rapi untuk grup WA. -->
                <div class="kartu mt-3 space-y-3 p-4">
                    <div v-if="latihan.link_bersama" class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <div class="min-w-0 grow">
                            <p class="text-base font-medium">Bersama</p>
                            <p class="font-mono text-sm break-all text-slate-600 select-all">{{ latihan.link_bersama }}</p>
                        </div>
                        <button type="button" class="tombol tombol-utama tombol-kecil shrink-0" @click="salin('bersama', latihan.link_bersama)">
                            {{ tersalin === 'bersama' ? 'Tersalin' : 'Salin link' }}
                        </button>
                    </div>
                    <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="salin('semua', semuaLink)">
                        {{ tersalin === 'semua' ? 'Tersalin' : 'Salin semua link' }}
                    </button>
                </div>

                <!-- Satu baris per ruang dengan satu tombol per sesi, alamat
                     tidak ditulis, keputusan pemilik produk 22 November 2026.
                     Dulu 19 ruang dua sesi jadi 38 baris beralamat lengkap. -->
                <ul class="daftar mt-4" :style="{ '--kolom': latihan.sesi.length }">
                    <li
                        class="hidden px-4 py-2 text-sm text-slate-600 sm:grid sm:grid-cols-[minmax(0,1fr)_repeat(var(--kolom),8.5rem)] sm:items-center sm:gap-3"
                        aria-hidden="true"
                    >
                        <span>Ruang</span>
                        <span v-for="sesi in latihan.sesi" :key="sesi.nomor + sesi.jam">Sesi {{ sesi.nomor }} · {{ sesi.jam.split(' ')[0] }}</span>
                    </li>
                    <li
                        v-for="baris in barisRuang"
                        :key="baris.nama"
                        class="grid grid-cols-2 items-center gap-x-3 gap-y-2 px-4 py-3 sm:grid-cols-[minmax(0,1fr)_repeat(var(--kolom),8.5rem)]"
                    >
                        <div class="col-span-2 flex min-w-0 flex-wrap items-center gap-2 sm:col-span-1">
                            <p class="text-base font-medium">{{ baris.nama }}</p>
                            <template v-for="(ruang, urut) in baris.sesi" :key="urut">
                                <Lencana v-if="ruang && WARNA[ruang.keadaan]" :warna="WARNA[ruang.keadaan]">
                                    Sesi {{ latihan.sesi[urut].nomor }} {{ ruang.keadaan.toLowerCase() }}
                                </Lencana>
                            </template>
                        </div>
                        <template v-for="(sesi, urut) in latihan.sesi" :key="sesi.nomor + sesi.jam">
                            <button
                                v-if="baris.sesi[urut]?.link"
                                type="button"
                                class="tombol tombol-sekunder tombol-kecil"
                                :aria-label="'Salin link ' + baris.nama + ' sesi ' + sesi.nomor"
                                @click="salin('ruang-' + baris.sesi[urut].id, baris.sesi[urut].link)"
                            >
                                <template v-if="tersalin === 'ruang-' + baris.sesi[urut].id">Tersalin</template>
                                <template v-else><span class="sm:hidden">Sesi {{ sesi.nomor }}</span><span class="max-sm:hidden">Salin</span></template>
                            </button>
                            <span v-else class="text-center text-sm text-slate-500">-</span>
                        </template>
                    </li>
                </ul>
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
