<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

// Guru menjadwalkan ulangan hariannya sendiri, keputusan pemilik produk 30
// Oktober 2026. Satu jadwal untuk satu kelas, dan jadwal pertama mengunci
// paketnya. Halaman ini sengaja tanpa soal, karena paketnya disegel sampai
// jam ulangan.
const props = defineProps({
    paket: { type: Object, required: true },
    belumBisa: { type: String, default: null },
    bolehLihatSoal: { type: Boolean, required: true },
    kelas: { type: Array, required: true },
    sudah: { type: Array, required: true },
    jadwal: { type: Array, required: true },
})

const KEADAAN = {
    terjadwal: { warna: 'netral', kata: 'Terjadwal' },
    berjalan: { warna: 'hijau', kata: 'Sedang berjalan' },
    // Jeda sejam sesudah jam selesai sebelum ruang ditutup sendiri.
    waktu_habis: { warna: 'kuning', kata: 'Waktu habis' },
    ditutup: { warna: 'biru', kata: 'Ditutup' },
}

const alamat = '/guru/paket/' + props.paket.id
const draf = computed(() => props.paket.status === 'draf')

const isian = useForm({
    kelas_id: props.kelas[0]?.id ?? null,
    jadwal_mulai: '',
    durasi_menit: '',
    siswa_id: [],
})

const kelasDipilih = computed(() => props.kelas.find((satu) => satu.id === isian.kelas_id) ?? null)
const siswaKelas = computed(() => (kelasDipilih.value?.siswa ?? []).map((satu) => ({ ...satu, sudah: props.sudah.includes(satu.id) })))

// Yang sudah dijadwalkan atau sudah mengerjakan tidak dicentang, jadi jadwal
// kedua untuk kelas yang sama otomatis berisi siswa susulan saja.
function centangYangBelum() {
    isian.siswa_id = siswaKelas.value.filter((satu) => ! satu.sudah).map((satu) => satu.id)
}

watch(() => [isian.kelas_id, props.sudah], centangYangBelum, { immediate: true })

function alih(id) {
    isian.siswa_id = isian.siswa_id.includes(id)
        ? isian.siswa_id.filter((satu) => satu !== id)
        : [...isian.siswa_id, id]
}

const durasi = computed(() => (draf.value ? Number(isian.durasi_menit) : props.paket.durasi_menit))

const waktu = computed(() => {
    const mulai = new Date(isian.jadwal_mulai)

    if (! isian.jadwal_mulai || Number.isNaN(mulai.getTime()) || ! durasi.value) {
        return null
    }

    const jam = (tanggal) => tanggal.toTimeString().slice(0, 5)

    return {
        tanggal: mulai.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' }),
        mulai: jam(mulai),
        selesai: jam(new Date(mulai.getTime() + durasi.value * 60000)),
    }
})

const kurang = computed(() => {
    if (props.belumBisa) {
        return props.belumBisa
    }

    if (! waktu.value) {
        return draf.value ? 'Isi tanggal, jam, dan durasinya' : 'Isi tanggal dan jamnya'
    }

    if (isian.siswa_id.length === 0) {
        return 'Centang siswa yang ikut'
    }

    return null
})

function simpan() {
    isian.transform((data) => ({ ...data, durasi_menit: draf.value ? data.durasi_menit : null }))
        .post(alamat + '/jadwal', {
            preserveScroll: true,
            onSuccess: () => isian.reset('jadwal_mulai'),
        })
}

function bukaToken(satu) {
    return satu.hari_ini && satu.status === 'terjadwal'
}

async function batal(satu) {
    const sisa = props.jadwal.length === 1 ? ' Soalnya bisa diperbaiki lagi.' : ''

    if (await tanya('Batalkan ulangan ' + satu.kelas + ', ' + satu.hari + '?' + sisa, { tombol: 'Batalkan jadwal', bahaya: true })) {
        router.delete(alamat + '/jadwal/' + satu.id, { preserveScroll: true })
    }
}

const tampilkanNilai = ref(props.paket.tampilkan_nilai)

function ubahNilai() {
    router.put(alamat + '/tampilkan-nilai', { tampilkan_nilai: tampilkanNilai.value }, { preserveScroll: true })
}
</script>

<template>
    <Utama
        atas-judul="Paket ujian"
        :judul="paket.nama"
        :keterangan="[paket.mapel, paket.jenjang, 'Ulangan harian'].filter(Boolean).join(' · ')"
        lebar="max-w-4xl"
    >
        <template v-if="draf || bolehLihatSoal" #aksi>
            <Link :href="alamat" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                {{ draf ? 'Kembali ke soal' : 'Lihat soal' }}
            </Link>
        </template>

        <div class="space-y-6">
            <section v-if="jadwal.length" class="space-y-3">
                <h2 class="text-lg font-semibold">Jadwal</h2>

                <ul class="daftar">
                    <li v-for="satu in jadwal" :key="satu.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ satu.kelas }}</p>
                                <Lencana :warna="KEADAAN[satu.waktu_habis ? 'waktu_habis' : satu.status].warna">{{ KEADAAN[satu.waktu_habis ? 'waktu_habis' : satu.status].kata }}</Lencana>
                            </div>
                            <p class="mt-1 text-base text-slate-600">{{ satu.hari }} · {{ satu.jam }}</p>
                            <p class="text-base text-slate-600">
                                {{ satu.status === 'terjadwal' ? satu.jumlah_siswa + ' siswa' : satu.terkumpul + ' dari ' + satu.jumlah_siswa + ' siswa mengumpulkan' }}
                            </p>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                            <!-- Ulangan hari ini yang belum dibuka langsung
                                 menyebut tujuannya, 1 Desember 2026. -->
                            <Link
                                :href="'/pengawas/sesi/' + satu.id"
                                class="tombol tombol-kecil"
                                :class="bukaToken(satu) ? 'tombol-utama' : 'tombol-sekunder'"
                            >
                                {{ bukaToken(satu) ? 'Buka token' : 'Papan pantau' }}
                            </Link>
                            <button
                                v-if="satu.bisa_dibatalkan"
                                type="button"
                                class="tombol tombol-bahaya tombol-kecil"
                                @click="batal(satu)"
                            >
                                Batalkan
                            </button>
                        </div>
                    </li>
                </ul>

                <p v-if="! draf && ! bolehLihatSoal" class="text-base text-slate-600">Soal disegel sampai jam ulangan.</p>
            </section>

            <Kosong v-if="kelas.length === 0" judul="Paket ini belum punya kelas tujuan" ikon="kelas" />

            <!-- Tombolnya di celah kaki, jadi formulirnya diberi id. -->
            <form v-else id="formulir-jadwal" class="kartu space-y-4" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">{{ jadwal.length ? 'Jadwal lain atau susulan' : 'Jadwalkan' }}</h2>

                <p v-if="belumBisa" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-base text-amber-900">{{ belumBisa }}</p>

                <div v-if="kelas.length > 1" role="radiogroup" aria-label="Kelas" class="flex flex-wrap gap-2">
                    <button
                        v-for="satu in kelas"
                        :key="satu.id"
                        type="button"
                        role="radio"
                        :aria-checked="isian.kelas_id === satu.id"
                        class="tombol tombol-kecil"
                        :class="isian.kelas_id === satu.id ? 'tombol-utama' : 'tombol-sekunder'"
                        @click="isian.kelas_id = satu.id"
                    >
                        {{ satu.nama }}
                    </button>
                </div>
                <p v-if="isian.errors.kelas_id" class="text-base text-red-700">{{ isian.errors.kelas_id }}</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian v-slot="{ id, salah }" label="Tanggal dan jam mulai" :kesalahan="isian.errors.jadwal_mulai">
                        <input
                            :id="id"
                            v-model="isian.jadwal_mulai"
                            type="datetime-local"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>

                    <Isian v-if="draf" v-slot="{ id, salah }" label="Durasi (menit)" :kesalahan="isian.errors.durasi_menit">
                        <input
                            :id="id"
                            v-model="isian.durasi_menit"
                            type="text"
                            inputmode="numeric"
                            maxlength="3"
                            placeholder="60"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                            @input="isian.durasi_menit = isian.durasi_menit.replace(/\D/g, '')"
                        >
                    </Isian>

                    <div v-else>
                        <p class="text-base font-medium">Durasi</p>
                        <p class="mt-2 text-base">{{ paket.durasi_menit }} menit</p>
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-base font-medium">
                            Siswa {{ kelasDipilih?.nama }}
                            <span class="font-normal text-slate-600">({{ isian.siswa_id.length }} dicentang)</span>
                        </p>
                        <div class="flex gap-2">
                            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="centangYangBelum">Centang semua</button>
                            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="isian.siswa_id = []">Kosongkan</button>
                        </div>
                    </div>

                    <p v-if="isian.errors.siswa_id" class="mt-1 text-base text-red-700">{{ isian.errors.siswa_id }}</p>

                    <p v-if="siswaKelas.length === 0" class="mt-2 text-base text-slate-600">Kelas ini belum punya siswa.</p>

                    <ul v-else class="mt-2 space-y-1">
                        <li v-for="satu in siswaKelas" :key="satu.id">
                            <label class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2" :class="{ 'opacity-60': satu.sudah }">
                                <input
                                    type="checkbox"
                                    class="h-5 w-5 shrink-0"
                                    :checked="isian.siswa_id.includes(satu.id)"
                                    :disabled="satu.sudah"
                                    @change="alih(satu.id)"
                                >
                                <span class="grow text-base">{{ satu.nama }}</span>
                                <span v-if="satu.sudah" class="pil bg-slate-100 text-slate-700">Sudah</span>
                            </label>
                        </li>
                    </ul>
                </div>
            </form>

            <section class="kartu">
                <label class="flex min-h-11 cursor-pointer items-center gap-3">
                    <input v-model="tampilkanNilai" type="checkbox" role="switch" class="sakelar" @change="ubahNilai">
                    <span class="text-base">Siswa boleh melihat nilai</span>
                </label>
            </section>
        </div>

        <template v-if="kelas.length" #kaki>
            <div class="flex items-center justify-between gap-3">
                <p class="min-w-0 text-base text-slate-600">
                    <template v-if="kurang">{{ kurang }}</template>
                    <template v-else>
                        {{ isian.siswa_id.length }} siswa, {{ waktu.tanggal }} {{ waktu.mulai }} - {{ waktu.selesai }}
                    </template>
                </p>

                <button
                    type="submit"
                    form="formulir-jadwal"
                    class="tombol tombol-utama shrink-0"
                    :disabled="kurang !== null || isian.processing"
                >
                    Jadwalkan
                </button>
            </div>
        </template>
    </Utama>
</template>
