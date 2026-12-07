<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { cocokCari } from '../../hadir.js'
import { siswaSusulan, susunGiliran } from '../../jadwal.js'

// Jadwal susulan per jenjang, keputusan pemilik produk 7 Desember 2026:
// ketuk Kelas X, maka semua siswa Kelas X yang tidak datang beserta semua
// ujiannya terpilih. Siswa yang bolong beberapa ujian mengerjakannya
// berurutan per giliran di ruang yang sama, lewat susunGiliran. Tiap giliran
// satu jadwal dengan token sendiri, disimpan simpanSusulan.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Paket terkunci yang masih punya calon susulan, paling banyak yang
    // tidak datang paling atas. Tiap siswa { id, nama, kelas, tidak_datang }.
    paket: { type: Array, required: true },
    paketAwal: { type: Number, default: null },
    ruangan: { type: Array, required: true },
})

const BARIS_TANPA_CARI = 8

const isian = useForm({ ruangan: 'Ruang Susulan', jadwal_mulai: '' })
// Jam giliran 2 dan seterusnya yang diubah operator, berkunci nomor giliran.
const jamDiubah = ref({})
const cariSiswa = ref('')

const semuaSiswa = computed(() => siswaSusulan(props.paket))

const jenjang = computed(() => {
    const peta = new Map()

    for (const satu of semuaSiswa.value) {
        if (! peta.has(satu.tingkat)) {
            peta.set(satu.tingkat, { kunci: satu.tingkat, nama: satu.jenjang, jumlah: 0 })
        }

        peta.get(satu.tingkat).jumlah += satu.tidakDatang ? 1 : 0
    }

    return [...peta.values()].sort((a, b) => (a.kunci ?? Infinity) - (b.kunci ?? Infinity))
})

// Boleh lebih dari satu jenjang di satu ruang. Mulanya jenjang paket yang
// dibuka dari tombol Jadwal susulan, atau jenjang pertama.
const awal = props.paket.find((satu) => satu.id === props.paketAwal)
const dipilih = ref(jenjang.value.length ? [awal ? (awal.tingkat_angka ?? null) : jenjang.value[0].kunci] : [])

function alihJenjang(kunci) {
    dipilih.value = dipilih.value.includes(kunci)
        ? dipilih.value.filter((satu) => satu !== kunci)
        : [...dipilih.value, kunci]
}

// Hanya yang diubah operator, berkunci siswa|paket. Bawaannya ujian yang
// tidak didatangi siswa itu menyala.
const pilihan = ref({})
const kunci = (siswa, ujian) => siswa.id + '|' + ujian.paket_id
const nyala = (siswa, ujian) => pilihan.value[kunci(siswa, ujian)] ?? ujian.tidak_datang
const ikut = (siswa) => siswa.ujian.some((ujian) => nyala(siswa, ujian))

function alihUjian(siswa, ujian) {
    pilihan.value = { ...pilihan.value, [kunci(siswa, ujian)]: ! nyala(siswa, ujian) }
}

// Mencentang siswa memasang ujian yang tidak didatanginya, atau semua
// ujiannya kalau ia belum pernah dijadwalkan.
function alihSiswa(siswa, hidup) {
    const baru = { ...pilihan.value }

    for (const ujian of siswa.ujian) {
        baru[kunci(siswa, ujian)] = hidup && (ujian.tidak_datang || ! siswa.tidakDatang)
    }

    pilihan.value = baru
}

// Nomor urut ujian siswa itu, dihitung dari ujian yang menyala saja.
function nomorUjian(siswa, ujian) {
    return siswa.ujian.filter((satu) => nyala(siswa, satu)).indexOf(ujian) + 1
}

const siswaJenjang = computed(() => semuaSiswa.value.filter((satu) => dipilih.value.includes(satu.tingkat)))
const tampil = computed(() => siswaJenjang.value.filter((satu) => cocokCari(satu, cariSiswa.value)))
const tidakDatang = computed(() => tampil.value.filter((satu) => satu.tidakDatang))
const belumPernah = computed(() => tampil.value.filter((satu) => ! satu.tidakDatang))

const ujian = computed(() => props.paket
    .map((paket) => ({
        paket_id: paket.id,
        siswa_id: siswaJenjang.value
            .filter((siswa) => siswa.ujian.some((satu) => satu.paket_id === paket.id && nyala(siswa, satu)))
            .map((siswa) => siswa.id),
    }))
    .filter((satu) => satu.siswa_id.length))

const jumlahSiswa = computed(() => siswaJenjang.value.filter(ikut).length)

const durasiPaket = computed(() => Object.fromEntries(props.paket.map((satu) => [satu.id, satu.durasi_menit ?? 0])))
const giliran = computed(() => susunGiliran(ujian.value, durasiPaket.value, isian.jadwal_mulai, jamDiubah.value))
const jam = (teks) => teks ? teks.slice(11, 16) : '--:--'
const siswaGiliran = (satu) => new Set(satu.ujian.flatMap((butir) => butir.siswa_id)).size

// Jam mulai yang diganti menyusun ulang semua giliran, jadi jam giliran yang
// pernah diubah dibuang. Dulu jam lama tertinggal dan giliran 2 mulai
// sebelum giliran 1.
watch(() => isian.jadwal_mulai, () => {
    jamDiubah.value = {}
})

watch(() => giliran.value.length, (jumlah) => {
    jamDiubah.value = Object.fromEntries(Object.entries(jamDiubah.value).filter(([nomor]) => Number(nomor) < jumlah))
})

// Mengubah jam satu giliran membuang jam yang diubah sesudahnya, supaya
// giliran berikutnya ikut bergeser.
function ubahJam(nomor, nilai) {
    jamDiubah.value = {
        ...Object.fromEntries(Object.entries(jamDiubah.value).filter(([satu]) => Number(satu) < nomor)),
        [nomor]: nilai,
    }
}

// Hal pertama yang masih kurang, ditulis di samping tombol supaya operator
// tahu kenapa tombolnya mati.
const alasanMati = computed(() => {
    if (jumlahSiswa.value === 0) {
        return 'Pilih jenjang dan siswanya dulu'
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
                pilihan.value = {}
                isian.jadwal_mulai = ''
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
            <Kosong v-if="semuaSiswa.length === 0" judul="Tidak ada siswa yang perlu susulan" ikon="siswa" beres />

            <form v-else class="space-y-6" @submit.prevent="simpan">
                <section class="kartu space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">1</span>
                        <h2 class="text-lg font-semibold">Jenjang</h2>
                    </div>

                    <!-- Pola tombol jenjang Jadwalkan ujian, angkanya siswa yang
                         tidak datang. Boleh lebih dari satu. -->
                    <div role="group" aria-label="Jenjang" class="flex flex-wrap gap-2">
                        <button
                            v-for="satu in jenjang"
                            :key="satu.kunci ?? 'lainnya'"
                            type="button"
                            class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                            :class="dipilih.includes(satu.kunci) ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="dipilih.includes(satu.kunci)"
                            @click="alihJenjang(satu.kunci)"
                        >
                            <span v-if="satu.kunci === null">{{ satu.nama }}</span>
                            <span v-else><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                            <span v-if="satu.jumlah" class="text-sm font-normal opacity-80">{{ satu.jumlah }}</span>
                        </button>
                    </div>
                </section>

                <section v-if="siswaJenjang.length" class="kartu space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">2</span>
                        <h2 class="grow text-lg font-semibold">Siswa</h2>
                        <span class="text-base text-slate-600 tabular-nums">{{ jumlahSiswa }} siswa · {{ ujian.length }} ujian</span>
                    </div>

                    <template v-if="siswaJenjang.length > BARIS_TANPA_CARI">
                        <label for="cari-susulan" class="sr-only">Cari nama siswa</label>
                        <input id="cari-susulan" v-model="cariSiswa" type="search" class="isian" placeholder="Cari nama siswa">
                    </template>

                    <!-- Satu baris per siswa. Pil ujian bernomor urut
                         pengerjaannya, dan bisa diketuk untuk dilepas. -->
                    <template v-for="[daftar, lipat] in [[tidakDatang, false], [belumPernah, true]]" :key="String(lipat)">
                        <component
                            :is="lipat ? 'details' : 'div'"
                            v-if="daftar.length"
                            :class="lipat ? 'group rounded-xl border border-slate-200' : ''"
                            :open="lipat ? cariSiswa.trim() !== '' || daftar.some(ikut) : undefined"
                        >
                            <summary v-if="lipat" class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-4 text-base text-slate-700">
                                <Ikon nama="panah" kelas="h-4 w-4 transition-[rotate] group-open:rotate-90" />
                                Belum pernah dijadwalkan
                                <span class="text-sm text-slate-500">{{ daftar.length }} siswa</span>
                            </summary>

                            <ul class="grid gap-3" :class="lipat ? 'px-3 pb-3' : ''">
                                <li v-for="siswa in daftar" :key="siswa.id" class="grid gap-2">
                                    <Centang :model-value="ikut(siswa)" @update:model-value="alihSiswa(siswa, $event)">
                                        <span class="flex flex-wrap justify-between gap-x-3">
                                            <span class="font-semibold">{{ siswa.nama }}</span>
                                            <span class="text-slate-600">{{ siswa.kelas }}</span>
                                        </span>
                                    </Centang>

                                    <div class="flex flex-wrap gap-2 pl-4 sm:pl-11">
                                        <button
                                            v-for="satu in siswa.ujian"
                                            :key="satu.paket_id"
                                            type="button"
                                            class="flex min-h-11 items-center gap-1.5 rounded-full border px-3 text-sm sm:min-h-9"
                                            :class="nyala(siswa, satu)
                                                ? 'border-merek-200 bg-merek-50 text-merek-800'
                                                : 'border-dashed border-slate-300 text-slate-500 hover:bg-slate-50'"
                                            :aria-pressed="nyala(siswa, satu)"
                                            :aria-label="(nyala(siswa, satu) ? 'Lepas ' : 'Pasang ') + satu.judul + ' untuk ' + siswa.nama"
                                            @click="alihUjian(siswa, satu)"
                                        >
                                            <span v-if="nyala(siswa, satu)" class="font-semibold tabular-nums">{{ nomorUjian(siswa, satu) }}</span>
                                            <Ikon v-else nama="tambah" kelas="h-3.5 w-3.5" />
                                            {{ satu.judul }}
                                        </button>
                                    </div>
                                </li>
                            </ul>
                        </component>
                    </template>

                    <p v-if="tampil.length === 0" class="text-base text-slate-600">Tidak ada siswa yang cocok.</p>
                </section>

                <section v-if="jumlahSiswa" class="kartu space-y-4">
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

                    <!-- Siswa yang bolong beberapa ujian mengerjakannya
                         berurutan. Tiap giliran satu jadwal dan satu token. -->
                    <ol class="daftar" aria-label="Giliran">
                        <li
                            v-for="(satu, nomor) in giliran"
                            :key="nomor"
                            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3"
                        >
                            <span class="min-w-0">
                                <span class="block text-base">
                                    <span class="font-semibold">Giliran {{ nomor + 1 }}</span>
                                    <span class="text-slate-600 tabular-nums"> · {{ jam(satu.mulai) }} - {{ jam(satu.selesai) }}</span>
                                </span>
                                <span class="block text-sm text-slate-600">{{ siswaGiliran(satu) }} siswa · {{ satu.ujian.length }} ujian</span>
                            </span>
                            <input
                                v-if="nomor > 0"
                                type="datetime-local"
                                class="isian w-full sm:w-56"
                                :aria-label="'Mulai giliran ' + (nomor + 1)"
                                :value="satu.mulai"
                                @input="ubahJam(nomor, $event.target.value)"
                            >
                        </li>
                    </ol>

                    <p v-if="giliran.length && giliran.at(-1).selesai" class="text-base text-slate-600">
                        Selesai semua {{ jam(giliran.at(-1).selesai) }}
                    </p>
                </section>

                <div v-if="siswaJenjang.length" class="space-y-2">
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
