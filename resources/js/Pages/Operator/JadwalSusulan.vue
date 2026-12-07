<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { cocokCari } from '../../hadir.js'
import { letakSiswa, susunGiliran, susunSusulan } from '../../jadwal.js'

// Satu formulir susulan, keputusan pemilik produk 3 Desember 2026. Sejak 6
// Desember 2026 satu ruang susulan bisa berisi beberapa ujian lintas jenjang
// dan mapel: centang ujiannya, siswa yang tidak datang sudah tercentang, tulis
// ruang dan jam, lalu simpan. Sejak 7 Desember 2026 siswa yang bolong beberapa
// ujian mengerjakannya berurutan per giliran di ruang yang sama, lewat
// susunGiliran. Tiap giliran satu jadwal dengan token sendiri.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Paket terkunci yang masih punya calon susulan, paling banyak yang
    // tidak datang paling atas. Tiap siswa { id, nama, kelas, tidak_datang }.
    paket: { type: Array, required: true },
    paketAwal: { type: Number, default: null },
    ruangan: { type: Array, required: true },
})

// Kembar dengan SesiUjianController::SUSULAN_PALING_BANYAK.
const UJIAN_PALING_BANYAK = 20
const PAKET_TANPA_CARI = 6

// Urutan ujian di isian adalah urutan dicentang, jadi langkah Siswa dan urutan
// giliran tiap siswa ikut urutan itu.
const isian = useForm({ ruangan: 'Ruang Susulan', jadwal_mulai: '', ujian: [] })
// Jam giliran 2 dan seterusnya yang diubah operator, berkunci nomor giliran.
const jamDiubah = ref({})

const kelompok = computed(() => susunSusulan(props.paket))
const semuaPaket = computed(() => new Map(kelompok.value.flatMap((satu) => [...satu.tidakDatang, ...satu.belumPernah])
    .map((satu) => [satu.id, satu])))

// Satu jenjang sekali tampil seperti Jadwalkan ujian, ditambah Semua karena
// satu ruang susulan bisa lintas jenjang. Pilihan tetap teringat saat pindah
// jenjang. Mulanya jenjang pertama yang ada siswa tidak datang.
const jenjang = ref((kelompok.value.find((satu) => satu.jumlahTidakDatang > 0) ?? kelompok.value[0])?.kunci ?? null)
const SEMUA = 'semua'
const cariUjian = ref('')
const cariSiswa = ref('')

const kelompokTampil = computed(() => {
    const kata = cariUjian.value.trim().toLowerCase()

    if (kata !== '') {
        const cocok = (satu) => (satu.nama + ' ' + satu.judul).toLowerCase().includes(kata)

        return kelompok.value
            .map((satu) => ({ ...satu, tidakDatang: satu.tidakDatang.filter(cocok), belumPernah: satu.belumPernah.filter(cocok) }))
            .filter((satu) => satu.tidakDatang.length || satu.belumPernah.length)
    }

    return jenjang.value === SEMUA || kelompok.value.length === 1
        ? kelompok.value
        : kelompok.value.filter((satu) => satu.kunci === jenjang.value)
})

const terpilihUjian = computed(() => new Set(isian.ujian.map((satu) => satu.paket_id)))
const jenjangTerpilih = computed(() => new Set(isian.ujian.map((satu) => semuaPaket.value.get(satu.paket_id)?.tingkat_angka ?? null)))
const letak = computed(() => letakSiswa(isian.ujian))

function pilihanDi(paketId) {
    return isian.ujian.find((satu) => satu.paket_id === paketId)
}

function centangUjian(paket, nyala) {
    isian.clearErrors()

    if (! nyala) {
        isian.ujian = isian.ujian.filter((satu) => satu.paket_id !== paket.id)

        return
    }

    if (terpilihUjian.value.has(paket.id) || isian.ujian.length >= UJIAN_PALING_BANYAK) {
        return
    }

    isian.ujian = [...isian.ujian, { paket_id: paket.id, siswa_id: paket.siswa.filter((satu) => satu.tidak_datang).map((satu) => satu.id) }]
}

function alihSiswa(paketId, siswaId, nyala) {
    const pilihan = pilihanDi(paketId)

    pilihan.siswa_id = nyala ? [...pilihan.siswa_id, siswaId] : pilihan.siswa_id.filter((satu) => satu !== siswaId)
}

function pilihSemua(paketId, nyala) {
    const pilihan = pilihanDi(paketId)
    const semua = semuaPaket.value.get(paketId).siswa.map((satu) => satu.id)

    pilihan.siswa_id = nyala ? [...new Set([...pilihan.siswa_id, ...semua])] : []
}

if (props.paketAwal && semuaPaket.value.has(props.paketAwal)) {
    const awal = semuaPaket.value.get(props.paketAwal)

    jenjang.value = awal.tingkat_angka ?? null
    centangUjian(awal, true)
}

// Langkah Siswa, satu kelompok per ujian yang dicentang.
const kelompokSiswa = computed(() => isian.ujian.map((pilihan) => {
    const paket = semuaPaket.value.get(pilihan.paket_id)
    const tampil = paket.siswa.filter((satu) => cocokCari(satu, cariSiswa.value))

    return {
        paket,
        pilihan: new Set(pilihan.siswa_id),
        jumlah: pilihan.siswa_id.length,
        tidakDatang: tampil.filter((satu) => satu.tidak_datang),
        belumPernah: tampil.filter((satu) => ! satu.tidak_datang),
    }
}))

const judulUjian = (paketId) => semuaPaket.value.get(paketId)?.judul

// "Giliran 2, sesudah Matematika" untuk siswa yang dicentang di beberapa ujian.
function giliranSiswa(siswaId, paketId) {
    const daftar = letak.value.get(siswaId) ?? []
    const nomor = daftar.indexOf(paketId)

    if (daftar.length < 2) {
        return ''
    }

    return 'Giliran ' + (nomor + 1) + (nomor === 0
        ? ', lalu ' + judulUjian(daftar[1])
        : ', sesudah ' + judulUjian(daftar[nomor - 1]))
}

const jumlahSiswa = computed(() => isian.ujian.reduce((jumlah, satu) => jumlah + satu.siswa_id.length, 0))

const durasiPaket = computed(() => Object.fromEntries(props.paket.map((satu) => [satu.id, satu.durasi_menit ?? 0])))
const giliran = computed(() => susunGiliran(isian.ujian, durasiPaket.value, isian.jadwal_mulai, jamDiubah.value))
const jam = (teks) => teks ? teks.slice(11, 16) : '--:--'

// Mengubah jam satu giliran membuang jam yang diubah sesudahnya, supaya
// giliran berikutnya ikut bergeser.
function ubahJam(nomor, nilai) {
    jamDiubah.value = {
        ...Object.fromEntries(Object.entries(jamDiubah.value).filter(([kunci]) => Number(kunci) < nomor)),
        [nomor]: nilai,
    }
}

// Satu giliran: ruang berisi beberapa ujian selesai ikut ujian terlama, sama
// dengan server.
const durasi = computed(() => (giliran.value[0]?.ujian ?? []).map((satu) => durasiPaket.value[satu.paket_id]))
const terlama = computed(() => Math.max(0, ...durasi.value))
const selesai = computed(() => giliran.value.length === 1 && giliran.value[0].selesai ? jam(giliran.value[0].selesai) : null)

// Hal pertama yang masih kurang, ditulis di samping tombol supaya operator
// tahu kenapa tombolnya mati.
const alasanMati = computed(() => {
    if (isian.ujian.length === 0) {
        return 'Centang dulu ujiannya'
    }

    const kosong = isian.ujian.find((satu) => satu.siswa_id.length === 0)

    if (kosong) {
        return 'Centang siswa ' + semuaPaket.value.get(kosong.paket_id).judul + ' atau lepas ujiannya'
    }

    if (isian.ruangan.trim() === '') {
        return 'Tulis nama ruangnya'
    }

    if (isian.jadwal_mulai === '') {
        return 'Isi jam mulainya'
    }

    const nomor = giliran.value.findIndex((satu, ke) => ke > 0 && (! satu.mulai || satu.mulai < giliran.value[ke - 1].selesai))

    return nomor > 0 ? 'Giliran ' + (nomor + 1) + ' mulai sebelum giliran ' + nomor + ' selesai' : null
})

const galat = computed(() => [...new Set(Object.entries(isian.errors)
    .filter(([kunci]) => kunci === 'giliran' || kunci.startsWith('giliran.'))
    .map(([, pesan]) => pesan))])

function simpan() {
    if (alasanMati.value) {
        return
    }

    isian
        .transform((data) => ({
            ruangan: data.ruangan.trim(),
            giliran: giliran.value.map((satu) => ({ jadwal_mulai: satu.mulai, ujian: satu.ujian })),
        }))
        .post('/operator/sesi/susulan', {
            preserveScroll: true,
            // Halaman yang sama dimuat lagi dengan calon yang sudah berkurang.
            onSuccess: () => {
                isian.ujian = []
                isian.jadwal_mulai = ''
                jamDiubah.value = {}
                cariSiswa.value = ''
            },
        })
}

// Ruang kosong yang siswanya dipilih nanti di rinci jadwal, untuk ruang
// campuran. Jalur lama ini tetap ada, hanya pindah ke bawah halaman susulan.
const ruangKosong = ref(false)
const kosong = useForm({ ruangan: '', jadwal_mulai: '', jadwal_selesai: '' })
</script>

<template>
    <Utama judul="Jadwal susulan" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Kembali ke jadwal</Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <template v-else>
            <Kosong v-if="paket.length === 0" judul="Tidak ada siswa yang perlu susulan" ikon="siswa" beres />

            <form v-else class="space-y-6" @submit.prevent="simpan">
                <section class="kartu space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">1</span>
                        <h2 class="grow text-lg font-semibold">Ujian</h2>
                        <span class="text-base text-slate-600 tabular-nums">{{ isian.ujian.length }} dipilih</span>
                    </div>

                    <!-- Ujian yang sudah dicentang, juga yang ada di jenjang lain. -->
                    <ol v-if="isian.ujian.length" class="flex flex-wrap gap-2" aria-label="Ujian yang dipilih">
                        <li
                            v-for="(satu, urut) in isian.ujian"
                            :key="satu.paket_id"
                            class="flex items-center gap-1 rounded-full border border-merek-200 bg-merek-50 py-1 pr-1 pl-3 text-sm text-merek-800"
                        >
                            <span v-if="isian.ujian.length > 1" class="font-semibold tabular-nums">{{ urut + 1 }}.</span>
                            <span>{{ semuaPaket.get(satu.paket_id).judul }}</span>
                            <span v-if="semuaPaket.get(satu.paket_id).tingkat" class="text-merek-700">· {{ semuaPaket.get(satu.paket_id).tingkat.replace('Kelas ', '') }}</span>
                            <button
                                type="button"
                                class="flex size-7 items-center justify-center rounded-full hover:bg-merek-100"
                                :aria-label="'Lepas ' + semuaPaket.get(satu.paket_id).nama"
                                @click="centangUjian(semuaPaket.get(satu.paket_id), false)"
                            >
                                <Ikon nama="tutup" kelas="h-4 w-4" />
                            </button>
                        </li>
                    </ol>
                    <p v-if="giliran.length > 1" class="text-base text-slate-600">Siswa yang ikut beberapa ujian mengerjakannya berurutan sesuai nomor ini.</p>

                    <!-- Pola tombol jenjang Jadwalkan ujian. Titik menandai
                         jenjang yang ujiannya sudah dicentang. -->
                    <div
                        v-if="kelompok.length > 1 && cariUjian.trim() === ''"
                        role="group"
                        aria-label="Jenjang"
                        class="flex flex-wrap gap-2"
                    >
                        <button
                            type="button"
                            class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                            :class="jenjang === SEMUA ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="jenjang === SEMUA"
                            @click="jenjang = SEMUA"
                        >
                            Semua
                        </button>
                        <button
                            v-for="satu in kelompok"
                            :key="satu.kunci ?? 'lainnya'"
                            type="button"
                            class="tombol relative grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                            :class="jenjang === satu.kunci ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="jenjang === satu.kunci"
                            @click="jenjang = satu.kunci"
                        >
                            <span v-if="satu.kunci === null">{{ satu.nama }}</span>
                            <span v-else><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                            <span v-if="satu.jumlahTidakDatang" class="text-sm font-normal opacity-80">{{ satu.jumlahTidakDatang }}</span>
                            <span
                                v-if="jenjangTerpilih.has(satu.kunci)"
                                class="absolute -top-1 -right-1 size-3 rounded-full border-2 border-white bg-merek-700"
                            />
                            <span v-if="jenjangTerpilih.has(satu.kunci)" class="sr-only">, ada yang dipilih</span>
                        </button>
                    </div>

                    <input
                        v-if="paket.length > PAKET_TANPA_CARI"
                        v-model="cariUjian"
                        type="search"
                        class="isian"
                        placeholder="Cari mapel"
                        aria-label="Cari mapel"
                    >

                    <div v-for="satu in kelompokTampil" :key="satu.kunci ?? 'lainnya'" class="grid gap-2">
                        <h3 v-if="kelompokTampil.length > 1" class="pt-1 text-base font-semibold">{{ satu.nama }}</h3>

                        <Centang
                            v-for="butir in satu.tidakDatang"
                            :key="butir.id"
                            :model-value="terpilihUjian.has(butir.id)"
                            @update:model-value="centangUjian(butir, $event)"
                        >
                            <span class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <span class="font-semibold">{{ butir.judul }}</span>
                                <span class="flex items-center gap-3 text-sm whitespace-nowrap">
                                    <span class="text-slate-600">{{ butir.durasi_menit }} menit</span>
                                    <span class="font-medium text-amber-800">{{ butir.tidak_datang }} tidak datang</span>
                                </span>
                            </span>
                        </Centang>

                        <!-- Biasanya ujian yang belum digelar, jadi dipisah dan
                             dilipat, keputusan pemilik produk 6 Desember 2026. -->
                        <details
                            v-if="satu.belumPernah.length"
                            class="group rounded-xl border border-slate-200"
                            :open="cariUjian.trim() !== '' || satu.belumPernah.some((butir) => terpilihUjian.has(butir.id))"
                        >
                            <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-4 text-base text-slate-700">
                                <Ikon nama="panah" kelas="h-4 w-4 transition-[rotate] group-open:rotate-90" />
                                Belum pernah dijadwalkan
                                <span class="text-sm text-slate-500">{{ satu.belumPernah.length }} ujian</span>
                            </summary>

                            <div class="grid gap-2 px-3 pb-3">
                                <Centang
                                    v-for="butir in satu.belumPernah"
                                    :key="butir.id"
                                    :model-value="terpilihUjian.has(butir.id)"
                                    @update:model-value="centangUjian(butir, $event)"
                                >
                                    <span class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                        <span class="font-semibold">{{ butir.judul }}</span>
                                        <span class="text-sm whitespace-nowrap text-slate-600">{{ butir.durasi_menit }} menit · {{ butir.siswa.length }} siswa</span>
                                    </span>
                                </Centang>
                            </div>
                        </details>
                    </div>

                    <p v-if="kelompokTampil.length === 0" class="text-base text-slate-600">Tidak ada ujian yang cocok.</p>
                    <p v-if="isian.ujian.length >= UJIAN_PALING_BANYAK" class="text-base text-amber-800">Paling banyak {{ UJIAN_PALING_BANYAK }} ujian dalam satu ruang.</p>
                </section>

                <section v-if="isian.ujian.length" class="kartu space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">2</span>
                        <h2 class="grow text-lg font-semibold">Siswa</h2>
                        <span class="text-base text-slate-600 tabular-nums">{{ jumlahSiswa }} dipilih</span>
                    </div>

                    <label for="cari-susulan" class="sr-only">Cari nama siswa</label>
                    <input id="cari-susulan" v-model="cariSiswa" type="search" class="isian" placeholder="Cari nama siswa">

                    <div class="divide-y divide-slate-200">
                        <div
                            v-for="satu in kelompokSiswa"
                            :key="satu.paket.id"
                            class="space-y-3 py-4 first:pt-0 last:pb-0"
                        >
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <h3 class="min-w-0 grow text-base font-semibold">
                                    {{ satu.paket.judul }}
                                    <span v-if="satu.paket.tingkat" class="font-normal text-slate-600">· {{ satu.paket.tingkat }}</span>
                                </h3>
                                <span class="text-sm text-slate-600 tabular-nums">{{ satu.jumlah }} dari {{ satu.paket.siswa.length }} dipilih</span>
                                <span v-if="! cariSiswa.trim()" class="flex gap-2">
                                    <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(satu.paket.id, true)">Centang semua</button>
                                    <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(satu.paket.id, false)">Kosongkan</button>
                                </span>
                            </div>

                            <template v-for="[judul, daftar] in [['Tidak datang', satu.tidakDatang], ['Belum pernah dijadwalkan', satu.belumPernah]]" :key="judul">
                                <div v-if="daftar.length" class="grid gap-2">
                                    <h4 class="text-sm font-medium text-slate-600">{{ judul }}</h4>
                                    <Centang
                                        v-for="orang in daftar"
                                        :key="orang.id"
                                        :model-value="satu.pilihan.has(orang.id)"
                                        @update:model-value="alihSiswa(satu.paket.id, orang.id, $event)"
                                    >
                                        <span class="flex flex-wrap justify-between gap-x-3">
                                            <span>{{ orang.nama }}</span>
                                            <span class="text-slate-600">{{ orang.kelas }}</span>
                                        </span>
                                        <span v-if="satu.pilihan.has(orang.id) && giliranSiswa(orang.id, satu.paket.id)" class="block text-sm text-merek-700">
                                            {{ giliranSiswa(orang.id, satu.paket.id) }}
                                        </span>
                                    </Centang>
                                </div>
                            </template>

                            <p v-if="! satu.tidakDatang.length && ! satu.belumPernah.length" class="text-base text-slate-600">Tidak ada siswa yang cocok.</p>
                        </div>
                    </div>
                </section>

                <section v-if="isian.ujian.length" class="kartu space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">3</span>
                        <h2 class="text-lg font-semibold">Ruang dan jam</h2>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Isian v-slot="{ id }" v-model="isian.ruangan" label="Ruangan" :kesalahan="isian.errors.ruangan">
                            <input :id="id" v-model="isian.ruangan" type="text" maxlength="50" list="daftar-ruang-susulan" class="isian mt-2">
                            <datalist id="daftar-ruang-susulan">
                                <option v-for="nama in ruangan" :key="nama" :value="nama" />
                            </datalist>
                        </Isian>

                        <Isian v-slot="{ id }" v-model="isian.jadwal_mulai" label="Mulai" :kesalahan="isian.errors.jadwal_mulai">
                            <input :id="id" v-model="isian.jadwal_mulai" type="datetime-local" class="isian mt-2">
                        </Isian>
                    </div>

                    <p v-if="selesai" class="text-base text-slate-600">
                        Selesai {{ selesai }} ·
                        <template v-if="new Set(durasi).size > 1">ujian terlama {{ terlama }} menit</template>
                        <template v-else>{{ terlama }} menit</template>
                    </p>

                    <!-- Siswa yang ikut beberapa ujian, keputusan pemilik produk
                         7 Desember 2026. Tiap giliran satu jadwal dan satu token. -->
                    <ol v-if="giliran.length > 1" class="daftar" aria-label="Giliran">
                        <li v-for="(satu, nomor) in giliran" :key="nomor" class="space-y-2 p-4">
                            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <h3 class="text-base font-semibold">Giliran {{ nomor + 1 }}</h3>
                                <span class="text-base text-slate-600 tabular-nums">{{ jam(satu.mulai) }} - {{ jam(satu.selesai) }}</span>
                            </div>
                            <p class="text-sm text-slate-600">
                                {{ satu.ujian.map((butir) => judulUjian(butir.paket_id) + ' ' + butir.siswa_id.length + ' siswa').join(', ') }}
                            </p>
                            <label v-if="nomor > 0" class="block max-w-xs">
                                <span class="text-sm font-medium text-slate-700">Mulai giliran {{ nomor + 1 }}</span>
                                <input
                                    type="datetime-local"
                                    class="isian mt-1"
                                    :value="satu.mulai"
                                    @input="ubahJam(nomor, $event.target.value)"
                                >
                            </label>
                        </li>
                    </ol>
                </section>

                <div v-if="isian.ujian.length" class="space-y-2">
                    <p v-for="pesan in galat" :key="pesan" class="text-base text-red-700">{{ pesan }}</p>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <button type="submit" class="tombol tombol-utama w-full sm:w-auto sm:shrink-0" :disabled="Boolean(alasanMati) || isian.processing">
                            <Ikon nama="sesi" kelas="h-5 w-5" />
                            Jadwalkan susulan
                        </button>
                        <p v-if="alasanMati" class="text-base text-slate-600">{{ alasanMati }}</p>
                    </div>
                </div>
            </form>

            <section class="mt-8 border-t border-slate-200 pt-4">
                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    :aria-expanded="ruangKosong"
                    @click="ruangKosong = ! ruangKosong"
                >
                    Ruang kosong saja
                </button>

                <form v-if="ruangKosong" class="kartu mt-3 space-y-4" @submit.prevent="kosong.post('/operator/sesi')">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <Isian v-model="kosong.ruangan" label="Ruangan" :kesalahan="kosong.errors.ruangan" />

                        <Isian v-slot="{ id }" v-model="kosong.jadwal_mulai" label="Mulai" :kesalahan="kosong.errors.jadwal_mulai">
                            <input :id="id" v-model="kosong.jadwal_mulai" type="datetime-local" class="isian mt-2">
                        </Isian>

                        <Isian v-slot="{ id }" v-model="kosong.jadwal_selesai" label="Selesai" :kesalahan="kosong.errors.jadwal_selesai">
                            <input :id="id" v-model="kosong.jadwal_selesai" type="datetime-local" class="isian mt-2">
                        </Isian>
                    </div>

                    <button type="submit" class="tombol tombol-utama" :disabled="kosong.processing">Buat lalu pilih siswa</button>
                </form>
            </section>
        </template>
    </Utama>
</template>
