<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Isian from '../../Komponen/Isian.vue'
import Tamu from '../../Layouts/Tamu.vue'

// Link pengawas bersama, seperti lembar jaga di meja piket. Pembukanya
// mengetik nama, memilih jenjang, lalu memilih sendiri ruang yang
// diawasinya, di satu layar.
const props = defineProps({
    keadaan: { type: String, required: true },
    alamat: { type: String, required: true },
    // Terisi kalau HP ini sudah pernah memilih ruang hari ini.
    nama: { type: String, default: null },
    ruang: { type: Array, required: true },
    jenjang: { type: Array, required: true },
    hariIni: { type: String, required: true },
})

// Pilihan untuk ruang yang belum berisi siswa berkelas. Tingkat kelas
// selalu 7 sampai 13, jadi nol tidak bertabrakan.
const RUANG_LAIN = 0

const halaman = usePage()

const isian = useForm({ nama: '', sesi_id: null })

// Ruang yang sudah dipegang selalu tampil tanpa memilih jenjang.
const milikSaya = computed(() => props.ruang.filter((satu) => satu.keadaan === 'milik_saya'))
const ruangLain = computed(() => props.ruang.filter((satu) => satu.keadaan !== 'milik_saya'))

// Jenjang dipilih dulu supaya pengawas tidak salah ketuk ruang jenjang lain,
// keputusan pemilik produk 26 November 2026.
const pilihanJenjang = computed(() => {
    const pilihan = props.jenjang.filter((satu) => ruangLain.value.some((r) => r.tingkat.includes(satu.tingkat)))

    if (ruangLain.value.some((r) => r.tingkat.length === 0)) {
        pilihan.push({ tingkat: RUANG_LAIN, nama: 'Ruang lain' })
    }

    return pilihan
})

const jenjang = ref(null)

watch(pilihanJenjang, (pilihan) => {
    if (! pilihan.some((satu) => satu.tingkat === jenjang.value)) {
        jenjang.value = pilihan.length === 1 ? pilihan[0].tingkat : null
    }
}, { immediate: true })

const ruangTampil = computed(() => {
    if (jenjang.value === null) {
        return []
    }

    return ruangLain.value.filter((satu) => jenjang.value === RUANG_LAIN
        ? satu.tingkat.length === 0
        : satu.tingkat.includes(jenjang.value))
})

// Ruang yang tersaring keluar, atau keburu diambil orang lain, tidak boleh
// ikut terkirim tanpa terlihat terpilih.
watch(ruangTampil, (daftar) => {
    if (! daftar.some((satu) => satu.id === isian.sesi_id && satu.keadaan === 'kosong')) {
        isian.sesi_id = null
    }
})

// Hal pertama yang masih kurang, ditulis di samping tombol supaya pengawas
// tahu kenapa tombolnya mati.
const kurang = computed(() => {
    if (! props.nama && isian.nama.trim() === '') {
        return 'Tulis nama Anda'
    }

    if (jenjang.value === null) {
        return 'Pilih jenjang'
    }

    return isian.sesi_id === null ? 'Pilih ruang' : null
})

const adaKosong = computed(() => props.ruang.some((satu) => satu.keadaan === 'kosong'))

function awasi() {
    isian.post(props.alamat, { preserveScroll: true, onSuccess: () => isian.reset('sesi_id') })
}

// Tanpa konfirmasi, karena ruangnya tinggal dipilih lagi. Kartu konfirmasi
// juga hanya dipasang di tata letak staf, bukan di layar tamu ini.
function ganti(satu) {
    router.post(props.alamat + '/lepas', { sesi_id: satu.id }, { preserveScroll: true })
}
</script>

<template>
    <Tamu ikon="pantau">
        <template #judul>
            <h1 class="text-2xl font-bold tracking-tight">Pengawas ruang</h1>
            <p v-if="keadaan === 'pilih'" class="mt-1 text-base text-white/90">{{ hariIni }}</p>
        </template>

        <div v-if="keadaan === 'mati'" class="kartu">
            <p class="text-base">Link ini sudah tidak berlaku. Mintalah link baru ke operator.</p>
        </div>

        <!-- Operator mematikan mode pengawas, 27 November 2026. -->
        <div v-else-if="keadaan === 'tanpa_pengawas'" class="kartu">
            <p class="text-base">Ujian di sekolah ini berjalan tanpa pengawas. Link ini tidak dipakai.</p>
        </div>

        <form v-else class="space-y-4" @submit.prevent="awasi">
            <p
                v-if="halaman.props.berhasil"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-base text-emerald-900"
            >
                {{ halaman.props.berhasil }}
            </p>

            <p
                v-if="halaman.props.pesan"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
            >
                {{ halaman.props.pesan }}
            </p>

            <div class="kartu">
                <p v-if="nama" class="text-base">
                    Pengawas <span class="font-semibold">{{ nama }}</span>
                </p>

                <Isian v-else v-slot="{ id }" v-model="isian.nama" label="Nama Anda" :kesalahan="isian.errors.nama">
                    <input
                        :id="id"
                        v-model="isian.nama"
                        type="text"
                        autocomplete="name"
                        maxlength="100"
                        class="isian mt-2"
                    >
                </Isian>
            </div>

            <div v-if="ruang.length === 0" class="kartu">
                <p class="text-base">Tidak ada ruang ujian hari ini.</p>
            </div>

            <template v-else>
                <section v-if="milikSaya.length">
                    <h2 class="mb-2 text-base font-semibold">Ruang Anda</h2>

                    <ul class="space-y-2">
                        <li
                            v-for="satu in milikSaya"
                            :key="satu.id"
                            class="rounded-xl border-2 border-merek-200 bg-merek-50 px-4 py-3"
                        >
                            <p class="text-base font-semibold">{{ satu.ruangan }}</p>
                            <p class="text-base text-slate-600">
                                {{ satu.mulai }} - {{ satu.selesai }}
                            </p>
                            <p v-if="satu.mapel.length" class="text-base text-slate-600">{{ satu.mapel.join(', ') }}</p>
                            <!-- Dua jam berbeda: papan pantau 30 menit dan token
                                 10 menit sebelum mulai. Dulu hanya jam pertama
                                 yang tertulis, 1 Desember 2026. -->
                            <p v-if="! satu.bisa_dibuka" class="mt-1 text-base text-merek-800">
                                <span class="whitespace-nowrap">Daftar hadir mulai {{ satu.bisa_dibuka_mulai }}&nbsp;·</span> <span class="whitespace-nowrap">Token mulai {{ satu.token_mulai }}</span>
                            </p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <Link
                                    v-if="satu.bisa_dibuka"
                                    :href="'/pengawas/sesi/' + satu.id"
                                    class="tombol tombol-utama tombol-kecil"
                                >
                                    Buka ruang ini
                                </Link>
                                <button
                                    v-if="satu.bisa_dilepas"
                                    type="button"
                                    class="tombol tombol-sekunder tombol-kecil"
                                    @click="ganti(satu)"
                                >
                                    Ganti ruang
                                </button>
                            </div>
                        </li>
                    </ul>
                </section>

                <div v-if="pilihanJenjang.length" class="kartu">
                    <Isian v-slot="{ id }" label="Jenjang yang Anda awasi">
                        <select :id="id" v-model="jenjang" class="isian mt-2">
                            <option :value="null" disabled>Pilih jenjang</option>
                            <option v-for="satu in pilihanJenjang" :key="satu.tingkat" :value="satu.tingkat">
                                {{ satu.nama }}
                            </option>
                        </select>
                    </Isian>
                </div>

                <fieldset v-if="ruangTampil.length">
                    <legend class="mb-2 text-base font-semibold">Ruang yang Anda awasi</legend>

                    <ul class="space-y-2">
                        <li v-for="satu in ruangTampil" :key="satu.id">
                            <!-- Seluruh kartu adalah label isian pilihnya, supaya
                                 bisa diketuk di mana saja. -->
                            <label
                                v-if="satu.keadaan === 'kosong'"
                                class="block cursor-pointer rounded-xl border-2 px-4 py-3"
                                :class="isian.sesi_id === satu.id ? 'border-merek-700 bg-merek-50' : 'border-slate-200 bg-white'"
                            >
                                <input v-model="isian.sesi_id" type="radio" name="ruang" :value="satu.id" class="sr-only">
                                <span class="block text-base font-semibold">{{ satu.ruangan }}</span>
                                <span class="block text-base text-slate-600">
                                    {{ satu.mulai }} - {{ satu.selesai }}
                                </span>
                                <span v-if="satu.mapel.length" class="block text-base text-slate-600">{{ satu.mapel.join(', ') }}</span>
                            </label>

                            <div v-else class="rounded-xl border-2 border-slate-200 bg-slate-100 px-4 py-3 text-slate-500">
                                <p class="text-base font-semibold">{{ satu.ruangan }}</p>
                                <p class="text-base">
                                    {{ satu.mulai }} - {{ satu.selesai }}
                                </p>
                                <p class="text-base">Diawasi {{ satu.pengawas }}</p>
                            </div>
                        </li>
                    </ul>
                </fieldset>

                <p v-if="isian.errors.sesi_id" class="text-base text-red-700">{{ isian.errors.sesi_id }}</p>
            </template>

            <div v-if="adaKosong">
                <button type="submit" class="tombol tombol-utama w-full" :disabled="kurang !== null || isian.processing">
                    Awasi ruang ini
                </button>
                <p v-if="kurang" class="mt-2 text-center text-sm text-slate-600">{{ kurang }}</p>
            </div>
        </form>
    </Tamu>
</template>
