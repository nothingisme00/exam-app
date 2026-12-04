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
    // Satu per ruang, berisi jam ruang itu yang bisa dipilih.
    ruang: { type: Array, required: true },
    // Jam yang sudah dipegang HP ini, selalu tampil tanpa memilih jenjang.
    milik: { type: Array, default: () => [] },
    jenjang: { type: Array, required: true },
    // Terisi sesudah Tutup sesi: ruang yang baru ditutup dan ruang ruang di
    // jam mulai berikutnya.
    sesudah: { type: Object, default: null },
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

// Ruang dipilih lewat namanya, lalu mapelnya, karena pengawas berganti tiap
// jam dan yang diingatnya mapel, bukan jam. Keputusan 2 Desember 2026.
const ruangDipilih = ref(null)

const jamTampil = computed(() => ruangTampil.value.find((satu) => satu.ruangan === ruangDipilih.value)?.jam ?? [])

// Kelas yang dibagi ke beberapa ruang bernomor, misalnya X LAYKES A (2),
// sama dengan absen pengawas. 4 Desember 2026.
function sebutKelas(kelas) {
    return kelas.nama + (kelas.bagian ? ' (' + kelas.bagian + ')' : '')
}

// Kelas yang duduk di satu jam ruang itu, misalnya X LAYKES A (2), X LAYKES B.
function susunanKelas(jam) {
    return jam.kelas.length ? jam.kelas.map(sebutKelas).join(', ') : 'Belum ada siswa'
}

// Dropdown kedua sesudah ruang: kelas di dalamnya, supaya pengawas bagian
// kedua X LAYKES A yakin ruangnya X LAYKES B. Satu pilihan per susunan kelas
// yang berbeda di jam jam ruang itu, biasanya hanya satu dan langsung
// terpilih. Keputusan pemilik produk 4 Desember 2026.
const pilihanKelas = computed(() => {
    const kelompok = new Map()

    jamTampil.value.forEach((jam) => {
        const label = susunanKelas(jam)
        const ada = kelompok.get(label) ?? { label, kosong: false, pengawas: [] }
        ada.kosong ||= jam.keadaan === 'kosong'
        if (jam.pengawas && ! ada.pengawas.includes(jam.pengawas)) {
            ada.pengawas.push(jam.pengawas)
        }
        kelompok.set(label, ada)
    })

    return [...kelompok.values()]
})

const kelasDipilih = ref(null)

const jamKelas = computed(() => jamTampil.value.filter((jam) => susunanKelas(jam) === kelasDipilih.value))

// Nama mapel jadi tulisan pilihan. Jam ditambahkan hanya kalau dua pilihan di
// ruang yang sama bermapel sama, misalnya satu paket dibagi dua jam.
function tulisanMapel(satu) {
    return satu.mapel.length ? satu.mapel.join(', ') : 'Belum ada siswa'
}

const labelJam = computed(() => {
    const hitung = {}
    jamKelas.value.forEach((satu) => {
        hitung[tulisanMapel(satu)] = (hitung[tulisanMapel(satu)] ?? 0) + 1
    })

    return Object.fromEntries(jamKelas.value.map((satu) => [
        satu.id,
        tulisanMapel(satu) + (hitung[tulisanMapel(satu)] > 1 ? ' · ' + satu.mulai : ''),
    ]))
})

const jamTerpilih = computed(() => jamKelas.value.find((satu) => satu.id === isian.sesi_id) ?? null)

// Ruang yang tersaring keluar, atau keburu habis jamnya, dilepas.
watch(ruangTampil, (daftar) => {
    if (! daftar.some((satu) => satu.ruangan === ruangDipilih.value && satu.keadaan === 'kosong')) {
        ruangDipilih.value = null
    }
})

// Kelas yang tidak ada lagi di ruang terpilih dilepas. Satu susunan kelas
// yang masih bisa diawasi langsung terpilih.
watch(pilihanKelas, (daftar) => {
    const kosong = daftar.filter((satu) => satu.kosong)

    if (! kosong.some((satu) => satu.label === kelasDipilih.value)) {
        kelasDipilih.value = kosong.length === 1 ? kosong[0].label : null
    }
}, { immediate: true })

// Jam yang keburu diambil orang lain tidak boleh ikut terkirim tanpa
// terlihat terpilih. Kelas dengan satu jam kosong langsung terpilih.
watch(jamKelas, (daftar) => {
    const kosong = daftar.filter((satu) => satu.keadaan === 'kosong')

    if (! kosong.some((satu) => satu.id === isian.sesi_id)) {
        isian.sesi_id = kosong.length === 1 ? kosong[0].id : null
    }
}, { immediate: true })

// Hal pertama yang masih kurang, ditulis di samping tombol supaya pengawas
// tahu kenapa tombolnya mati.
const kurang = computed(() => {
    if (! props.nama && isian.nama.trim() === '') {
        return 'Tulis nama Anda'
    }

    if (jenjang.value === null) {
        return 'Pilih jenjang'
    }

    if (ruangDipilih.value === null) {
        return 'Pilih ruang'
    }

    if (kelasDipilih.value === null) {
        return 'Pilih kelas'
    }

    return isian.sesi_id === null ? 'Pilih mapel' : null
})

const adaKosong = computed(() => props.ruang.some((satu) => satu.keadaan === 'kosong'))

// Kartu sesudah Tutup sesi, ditutup lewat Saya tidak jaga lagi.
const tampilSesudah = ref(props.sesudah !== null)

const lanjut = useForm({ sesi_id: null })

watch(() => props.sesudah, (baru) => {
    tampilSesudah.value = baru !== null
    const kosong = baru?.berikutnya?.ruang.filter((satu) => satu.keadaan === 'kosong') ?? []
    lanjut.sesi_id = kosong.length === 1 ? kosong[0].id : null
}, { immediate: true })

function jagaBerikutnya() {
    lanjut.post(props.alamat, { preserveScroll: true })
}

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

        <!-- Sesudah Tutup sesi: langsung pilih ruang jam berikutnya, tanpa
             jenjang, ruang, dan mapel dari awal. 2 Desember 2026. -->
        <form v-else-if="tampilSesudah" class="space-y-4" @submit.prevent="jagaBerikutnya">
            <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-base text-emerald-900">
                {{ sesudah.ruangan }} sudah ditutup.
            </p>

            <div v-if="sesudah.berikutnya === null" class="kartu">
                <p class="text-base">Tidak ada ujian lagi hari ini. Terima kasih.</p>
            </div>

            <div v-else-if="sesudah.berikutnya.milik" class="rounded-xl border-2 border-merek-200 bg-merek-50 px-4 py-3">
                <p class="text-base text-slate-600">Ruang Anda berikutnya, pukul {{ sesudah.berikutnya.mulai }}</p>
                <p class="mt-1 text-base font-semibold">{{ sesudah.berikutnya.milik.ruangan }}</p>
                <p v-if="sesudah.berikutnya.milik.kelas.length" class="text-base">{{ sesudah.berikutnya.milik.kelas.map(sebutKelas).join(', ') }}</p>
                <p class="text-base text-slate-600">{{ sesudah.berikutnya.milik.mapel.join(', ') }}</p>
                <p v-if="! sesudah.berikutnya.milik.bisa_dibuka" class="mt-1 text-base text-merek-800">
                    Daftar hadir mulai {{ sesudah.berikutnya.milik.bisa_dibuka_mulai }}
                </p>
                <Link
                    v-else
                    :href="'/pengawas/sesi/' + sesudah.berikutnya.milik.id"
                    class="tombol tombol-utama tombol-kecil mt-3"
                >
                    Buka ruang ini
                </Link>
            </div>

            <fieldset v-else class="kartu">
                <legend class="sr-only">Ruang pukul {{ sesudah.berikutnya.mulai }}</legend>
                <p class="text-base font-semibold">Jam berikutnya {{ sesudah.berikutnya.mulai }}</p>
                <p class="text-base text-slate-600">Pilih ruang yang Anda jaga.</p>

                <ul class="mt-3 space-y-2">
                    <li v-for="satu in sesudah.berikutnya.ruang" :key="satu.id">
                        <label
                            class="flex min-h-14 items-start gap-3 rounded-xl border-2 px-4 py-3"
                            :class="satu.keadaan !== 'kosong'
                                ? 'border-slate-200 bg-slate-50 text-slate-500'
                                : lanjut.sesi_id === satu.id ? 'border-merek-700 bg-merek-50' : 'cursor-pointer border-slate-200'"
                        >
                            <input
                                v-model="lanjut.sesi_id"
                                type="radio"
                                name="ruang-berikutnya"
                                :value="satu.id"
                                :disabled="satu.keadaan !== 'kosong'"
                                class="mt-1 size-5 shrink-0 accent-merek-700"
                            >
                            <span class="min-w-0">
                                <span class="block text-base font-semibold wrap-break-word">{{ satu.ruangan }}</span>
                                <span class="block text-base text-slate-600 wrap-break-word">
                                    {{ [satu.kelas.map(sebutKelas).join(', '), satu.mapel.join(', ')].filter(Boolean).join(' · ') }}
                                </span>
                                <span v-if="satu.keadaan !== 'kosong'" class="block text-base">Diawasi {{ satu.pengawas }}</span>
                            </span>
                        </label>
                    </li>
                </ul>

                <p v-if="lanjut.errors.sesi_id" class="mt-2 text-base text-red-700">{{ lanjut.errors.sesi_id }}</p>

                <button
                    type="submit"
                    class="tombol tombol-utama mt-4 w-full"
                    :disabled="lanjut.sesi_id === null || lanjut.processing"
                >
                    Jaga ruang ini
                </button>
            </fieldset>

            <button type="button" class="tombol tombol-sekunder w-full" @click="tampilSesudah = false">
                {{ sesudah.berikutnya === null || sesudah.berikutnya.milik ? 'Lihat semua ruang' : 'Saya tidak jaga lagi' }}
            </button>
        </form>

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
                            <p v-if="satu.kelas.length" class="text-base wrap-break-word">{{ satu.kelas.map(sebutKelas).join(', ') }}</p>
                            <p v-if="satu.mapel.length" class="text-base wrap-break-word">{{ satu.mapel.join(', ') }}</p>
                            <p class="text-base text-slate-600">
                                {{ satu.mulai }} - {{ satu.selesai }}
                            </p>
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

                <!-- Satu pilihan per ruang, lalu mapelnya, karena pengawas
                     berganti tiap jam dan mengingat mapel, bukan jam.
                     Keputusan pemilik produk 2 Desember 2026. Yang sudah
                     diawasi orang lain tetap terlihat tetapi tidak bisa
                     dipilih. -->
                <div v-if="ruangTampil.length" class="kartu space-y-4">
                    <Isian v-slot="{ id }" label="Ruang yang Anda awasi">
                        <select :id="id" v-model="ruangDipilih" class="isian mt-2">
                            <option :value="null" disabled>Pilih ruang</option>
                            <option
                                v-for="satu in ruangTampil"
                                :key="satu.ruangan"
                                :value="satu.ruangan"
                                :disabled="satu.keadaan !== 'kosong'"
                            >
                                {{ satu.keadaan === 'kosong' ? satu.ruangan : satu.ruangan + ' · diawasi ' + satu.pengawas }}
                            </option>
                        </select>
                    </Isian>

                    <!-- Kelas di dalam ruang, bernomor kalau kelasnya dibagi,
                         4 Desember 2026. -->
                    <Isian v-if="ruangDipilih !== null" v-slot="{ id }" label="Kelas di ruang ini">
                        <select :id="id" v-model="kelasDipilih" class="isian mt-2">
                            <option :value="null" disabled>Pilih kelas</option>
                            <option
                                v-for="satu in pilihanKelas"
                                :key="satu.label"
                                :value="satu.label"
                                :disabled="! satu.kosong"
                            >
                                {{ satu.kosong ? satu.label : satu.label + ' · diawasi ' + satu.pengawas.join(', ') }}
                            </option>
                        </select>
                    </Isian>

                    <Isian v-if="kelasDipilih !== null" v-slot="{ id }" label="Mapel" :kesalahan="isian.errors.sesi_id">
                        <select :id="id" v-model="isian.sesi_id" class="isian mt-2">
                            <option :value="null" disabled>Pilih mapel</option>
                            <option
                                v-for="satu in jamKelas"
                                :key="satu.id"
                                :value="satu.id"
                                :disabled="satu.keadaan !== 'kosong'"
                            >
                                {{ labelJam[satu.id] }}{{ satu.keadaan === 'kosong' ? '' : ' · diawasi ' + satu.pengawas }}
                            </option>
                        </select>
                    </Isian>

                    <p v-if="jamTerpilih" class="text-base text-slate-600">
                        Pukul {{ jamTerpilih.mulai }} - {{ jamTerpilih.selesai }}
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
