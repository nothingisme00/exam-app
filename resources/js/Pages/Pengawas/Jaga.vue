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
    // Satu per ruang. Memilihnya berarti mengawasi semua jam ruang itu hari
    // ini, keputusan pemilik produk 2 Desember 2026.
    ruang: { type: Array, required: true },
    // Ruang yang sudah dipegang HP ini, selalu tampil tanpa memilih jenjang.
    milik: { type: Array, default: () => [] },
    jenjang: { type: Array, required: true },
    hariIni: { type: String, required: true },
})

// Pilihan untuk ruang yang belum berisi siswa berkelas. Tingkat kelas
// selalu 7 sampai 13, jadi nol tidak bertabrakan.
const RUANG_LAIN = 0

const halaman = usePage()

const isian = useForm({ nama: '', sesi_id: null })

// Jenjang dipilih dulu supaya pengawas tidak salah ketuk ruang jenjang lain,
// keputusan pemilik produk 26 November 2026.
const pilihanJenjang = computed(() => {
    const pilihan = props.jenjang.filter((satu) => props.ruang.some((r) => r.tingkat.includes(satu.tingkat)))

    if (props.ruang.some((r) => r.tingkat.length === 0)) {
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

    return props.ruang.filter((satu) => jenjang.value === RUANG_LAIN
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

const terpilih = computed(() => ruangTampil.value.find((satu) => satu.id === isian.sesi_id) ?? null)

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

            <div v-if="ruang.length === 0 && milik.length === 0" class="kartu">
                <p class="text-base">Tidak ada ruang ujian hari ini.</p>
            </div>

            <template v-else>
                <section v-if="milik.length">
                    <h2 class="mb-2 text-base font-semibold">Ruang Anda</h2>

                    <ul class="space-y-2">
                        <li
                            v-for="satu in milik"
                            :key="satu.id"
                            class="rounded-xl border-2 border-merek-200 bg-merek-50 px-4 py-3"
                        >
                            <p class="text-base font-semibold">{{ satu.ruangan }}</p>
                            <p class="text-base text-slate-600">
                                <span class="whitespace-nowrap">{{ satu.mulai }} - {{ satu.selesai }}</span><template v-if="satu.jam.length > 1"> · <span class="whitespace-nowrap">{{ satu.jam.length }} jam</span></template>
                            </p>
                            <!-- Dua jam berbeda: papan pantau 30 menit dan token
                                 10 menit sebelum mulai. Dulu hanya jam pertama
                                 yang tertulis, 1 Desember 2026. -->
                            <p v-if="satu.buka === null" class="mt-1 text-base text-merek-800">
                                <span class="whitespace-nowrap">Daftar hadir mulai {{ satu.bisa_dibuka_mulai }}&nbsp;·</span> <span class="whitespace-nowrap">Token mulai {{ satu.token_mulai }}</span>
                            </p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <Link
                                    v-if="satu.buka !== null"
                                    :href="'/pengawas/sesi/' + satu.buka"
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

                <!-- Satu pilihan per ruang, tanpa nama mapel, keputusan pemilik
                     produk 2 Desember 2026. Ruang yang sudah diawasi orang lain
                     tetap terlihat tetapi tidak bisa dipilih. -->
                <div v-if="ruangTampil.length" class="kartu">
                    <Isian v-slot="{ id }" label="Ruang yang Anda awasi" :kesalahan="isian.errors.sesi_id">
                        <select :id="id" v-model="isian.sesi_id" class="isian mt-2">
                            <option :value="null" disabled>Pilih ruang</option>
                            <option
                                v-for="satu in ruangTampil"
                                :key="satu.id"
                                :value="satu.id"
                                :disabled="satu.keadaan !== 'kosong'"
                            >
                                {{ satu.ruangan }} · {{ satu.keadaan === 'kosong' ? satu.mulai + ' - ' + satu.selesai : 'diawasi ' + satu.pengawas }}
                            </option>
                        </select>
                    </Isian>

                    <p v-if="terpilih && terpilih.jam.length > 1" class="mt-2 text-base text-slate-600">
                        Jam ujian {{ terpilih.jam.join(', ') }}
                    </p>
                </div>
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
