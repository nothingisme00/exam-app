<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { bagiKelas, jamBerikutnya } from '../../jadwal.js'
import { sebutUjian } from '../../sebutan.js'

// Jalur pendek menjadwalkan ujian: pilih paket, tulis kapan dan di ruang mana,
// lalu siswanya sudah tercentang dari kelas tujuan pilihan gurunya. Jam
// selesai dihitung dari durasi paket, jadi tidak ditanyakan.
//
// Sejak 16 November 2026 siswanya boleh dibagi ke beberapa sesi di ruang yang
// sama, per kelas utuh, keputusan pemilik produk. Jam sesi berikutnya terisi
// sendiri dari jam selesai sesi sebelumnya ditambah jeda.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Terisi sesudah Jadwalkan, untuk mapel berikutnya di ruang yang sama.
    isianAwal: { type: Object, default: () => ({ ruangan: '', mulai: '' }) },
    paket: { type: Array, required: true },
    ruangan: { type: Array, required: true },
})

// Sama dengan SesiUjianController::SESI_PALING_BANYAK.
const SESI_PALING_BANYAK = 4

const isian = useForm({
    paket_id: null,
    ruangan: props.isianAwal.ruangan,
    jam: [props.isianAwal.mulai],
    siswa_id: [],
})

// Nomor sesi (mulai 0) untuk tiap kelas. Dihitung ulang saat paket atau
// jumlah sesinya berganti, dan bisa diubah operator per kelas.
const sesiKelas = ref({})

const dipilih = computed(() => props.paket.find((satu) => satu.id === isian.paket_id) ?? null)

const siswaPaket = computed(() => (dipilih.value?.kelas ?? []).flatMap((kelas) => kelas.siswa.map((siswa) => ({
    ...siswa,
    kelas: kelas.nama,
    kelas_id: kelas.id,
    sudah: dipilih.value.sudah_dijadwalkan.includes(siswa.id),
}))))

// Yang sudah dijadwalkan untuk paket ini tidak dicentang lagi, supaya kelas
// yang dibagi dua ruang tidak tergandakan.
function pilihPaket(id) {
    isian.paket_id = id
    isian.clearErrors()
    isian.siswa_id = siswaPaket.value.filter((satu) => ! satu.sudah).map((satu) => satu.id)
    isian.jam = [isian.jam[0]]
    bagiUlang()
}

const banyakSesi = computed(() => isian.jam.length > 1)

function bagiUlang() {
    sesiKelas.value = bagiKelas(kelasPaket.value.map((kelas) => ({
        id: kelas.id,
        jumlah: kelas.siswa.filter((siswa) => isian.siswa_id.includes(siswa.id)).length,
    })), isian.jam.length)
}

// Mengubah satu jam menggeser semua sesi sesudahnya, supaya urutannya tidak
// pernah bertumpuk tanpa sengaja.
function ubahJam(urut, nilai) {
    isian.jam[urut] = nilai

    for (let berikut = urut + 1; berikut < isian.jam.length; berikut++) {
        isian.jam[berikut] = jamBerikutnya(isian.jam[berikut - 1], dipilih.value.durasi_menit)
    }
}

function tambahSesi() {
    isian.jam.push(jamBerikutnya(isian.jam.at(-1), dipilih.value.durasi_menit))
    bagiUlang()
}

function hapusSesi(urut) {
    isian.jam.splice(urut, 1)
    bagiUlang()
}

const kelompok = computed(() => isian.jam.map((jam, urut) => ({
    jam,
    waktu: waktuDari(jam),
    siswa: siswaPaket.value.filter((satu) => isian.siswa_id.includes(satu.id) && (sesiKelas.value[satu.kelas_id] ?? 0) === urut),
})))

function alih(id) {
    isian.siswa_id = isian.siswa_id.includes(id)
        ? isian.siswa_id.filter((satu) => satu !== id)
        : [...isian.siswa_id, id]
}

function pilihSemua(nyala) {
    isian.siswa_id = nyala ? siswaPaket.value.map((satu) => satu.id) : []
}

// Centang per kelas sejak 13 November 2026, supaya satu kelas bisa dilepas
// atau dicentang sekaligus tanpa mengetuk namanya satu per satu. Siswanya
// sudah tersaring server menurut jurusan atau agama mapelnya.
const kelasPaket = computed(() => (dipilih.value?.kelas ?? []).filter((kelas) => kelas.siswa.length))

function kelasNyala(kelas) {
    return kelas.siswa.some((siswa) => isian.siswa_id.includes(siswa.id))
}

function alihKelas(kelas, nyala) {
    const id = kelas.siswa.map((siswa) => siswa.id)
    const lain = isian.siswa_id.filter((satu) => ! id.includes(satu))
    const sudah = new Set(dipilih.value.sudah_dijadwalkan)

    isian.siswa_id = nyala ? [...lain, ...id.filter((satu) => ! sudah.has(satu))] : lain
}

function waktuDari(isi) {
    if (! isi || ! dipilih.value) {
        return null
    }

    const mulai = new Date(isi)

    if (Number.isNaN(mulai.getTime())) {
        return null
    }

    const selesai = new Date(mulai.getTime() + dipilih.value.durasi_menit * 60000)
    const jam = (tanggal) => tanggal.toTimeString().slice(0, 5)

    return {
        tanggal: mulai.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
        mulai: jam(mulai),
        selesai: jam(selesai),
    }
}

const sesiKosong = computed(() => kelompok.value.findIndex((satu) => satu.siswa.length === 0))

const siap = computed(() => dipilih.value && isian.ruangan && kelompok.value.every((satu) => satu.waktu)
    && isian.siswa_id.length > 0 && sesiKosong.value === -1)

function simpan() {
    isian
        .transform((data) => ({
            paket_id: data.paket_id,
            ruangan: data.ruangan,
            sesi: kelompok.value.map((satu) => ({ jadwal_mulai: satu.jam, siswa_id: satu.siswa.map((siswa) => siswa.id) })),
        }))
        .post('/operator/sesi/jadwalkan', {
            // Server kembali ke halaman yang sama untuk mapel berikutnya, dan
            // useForm mempertahankan isian lama. Jadi formulirnya diisi ulang
            // dari isianAwal yang baru.
            onSuccess: () => {
                isian.paket_id = null
                isian.siswa_id = []
                isian.ruangan = props.isianAwal.ruangan
                isian.jam = [props.isianAwal.mulai]
                sesiKelas.value = {}
                window.scrollTo(0, 0)
            },
        })
}
</script>

<template>
    <Utama judul="Jadwalkan ujian" lebar="max-w-4xl">
        <template #aksi>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Kembali ke jadwal</Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="paket.length === 0" judul="Belum ada paket yang terkunci" ikon="paket">
            <template #aksi>
                <Link href="/operator/paket" class="tombol tombol-utama">Buka paket ujian</Link>
            </template>
        </Kosong>

        <!-- Tombolnya ada di celah kaki yang menempel di bawah layar, jadi
             formulirnya diberi id dan tombolnya menunjuk ke sini. -->
        <form v-else id="formulir-jadwal" class="space-y-6" @submit.prevent="simpan">
            <!-- Selesai lewat tombol Kembali ke jadwal di celah aksi. -->
            <p
                v-if="isianAwal.ruangan && isianAwal.mulai"
                class="rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base"
            >
                Mapel berikutnya di {{ isianAwal.ruangan }}? Pilih paketnya.
            </p>

            <section class="kartu">
                <h2 class="text-lg font-semibold">1. Ujian yang mana</h2>

                <p v-if="isian.errors.paket_id" class="mt-1 text-base text-red-700">{{ isian.errors.paket_id }}</p>

                <ul class="mt-3 space-y-2">
                    <li v-for="satu in paket" :key="satu.id">
                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2"
                            :class="isian.paket_id === satu.id ? 'border-merek-700 bg-merek-50' : 'border-slate-200'"
                        >
                            <input
                                type="radio"
                                name="paket"
                                class="mt-1 h-5 w-5 shrink-0"
                                :checked="isian.paket_id === satu.id"
                                @change="pilihPaket(satu.id)"
                            >
                            <span class="min-w-0">
                                <span class="block text-base font-semibold">{{ satu.nama }}</span>
                                <span class="block text-base text-slate-600">
                                    {{ satu.mapel }} · {{ sebutUjian(satu.jenis_ujian) }}
                                    <template v-if="satu.tingkat"> · {{ satu.tingkat }}</template>
                                    · {{ satu.durasi_menit }} menit
                                </span>
                                <span class="block text-base text-slate-600">
                                    <template v-if="satu.kelas.length">
                                        Kelas tujuan {{ satu.kelas.map((kelas) => kelas.nama).join(', ') }}
                                    </template>
                                    <template v-else>Guru belum memilih kelas tujuan</template>
                                </span>
                            </span>
                        </label>
                    </li>
                </ul>
            </section>

            <section v-if="dipilih" class="kartu space-y-4">
                <h2 class="text-lg font-semibold">2. Kapan dan di ruang mana</h2>

                <Isian
                    v-slot="{ id, salah }"
                    v-model="isian.ruangan"
                    label="Ruangan"
                    :kesalahan="isian.errors.ruangan"
                >
                    <input
                        :id="id"
                        v-model="isian.ruangan"
                        type="text"
                        maxlength="50"
                        list="daftar-ruangan"
                        class="isian mt-2 sm:max-w-sm"
                        :class="{ 'isian-salah': salah }"
                    >
                    <datalist id="daftar-ruangan">
                        <option v-for="nama in ruangan" :key="nama" :value="nama" />
                    </datalist>
                </Isian>

                <div v-for="(satu, urut) in kelompok" :key="urut">
                    <label :for="'jam-' + urut" class="block text-base font-medium">
                        {{ banyakSesi ? 'Sesi ' + (urut + 1) : 'Tanggal dan jam mulai' }}
                    </label>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <input
                            :id="'jam-' + urut"
                            :value="satu.jam"
                            type="datetime-local"
                            class="isian sm:max-w-sm"
                            :class="{ 'isian-salah': isian.errors['sesi.' + urut + '.jadwal_mulai'] }"
                            @input="ubahJam(urut, $event.target.value)"
                        >
                        <span v-if="satu.waktu" class="whitespace-nowrap text-base text-slate-600">sampai {{ satu.waktu.selesai }}</span>
                        <button
                            v-if="urut > 0"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            :aria-label="'Hapus sesi ' + (urut + 1)"
                            :title="'Hapus sesi ' + (urut + 1)"
                            @click="hapusSesi(urut)"
                        >
                            <Ikon nama="tutup" kelas="h-5 w-5" />
                        </button>
                    </div>
                    <p v-if="isian.errors['sesi.' + urut + '.jadwal_mulai']" class="mt-1 text-base text-red-700">
                        {{ isian.errors['sesi.' + urut + '.jadwal_mulai'] }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <button
                        v-if="isian.jam.length < SESI_PALING_BANYAK"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :disabled="! kelompok.at(-1).waktu"
                        @click="tambahSesi"
                    >
                        <Ikon nama="tambah" kelas="h-5 w-5" />
                        Tambah sesi
                    </button>
                    <p class="text-base text-slate-600">Durasi paket {{ dipilih.durasi_menit }} menit</p>
                </div>
            </section>

            <section v-if="dipilih" class="kartu">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">3. Siapa yang ikut</h2>

                    <div class="flex flex-wrap gap-x-4">
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(true)">Centang semua</button>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(false)">Kosongkan</button>
                    </div>
                </div>

                <p v-if="isian.errors.sesi" class="mt-1 text-base text-red-700">{{ isian.errors.sesi }}</p>

                <!-- Kelas utuh, tidak pernah dipotong di antara dua sesi,
                     keputusan pemilik produk 16 November 2026. -->
                <div v-if="banyakSesi && kelasPaket.length" class="mt-3">
                    <p class="label-kecil">Pembagian sesi</p>
                    <ul class="mt-1.5 space-y-2">
                        <li v-for="kelas in kelasPaket" :key="kelas.id" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                            <label :for="'sesi-kelas-' + kelas.id" class="text-base">
                                {{ kelas.nama }}
                                <span class="text-slate-600">· {{ kelas.siswa.filter((siswa) => isian.siswa_id.includes(siswa.id)).length }} siswa</span>
                            </label>
                            <select
                                :id="'sesi-kelas-' + kelas.id"
                                v-model="sesiKelas[kelas.id]"
                                class="isian w-auto min-w-40"
                            >
                                <option v-for="(satu, urut) in kelompok" :key="urut" :value="urut">
                                    Sesi {{ urut + 1 }}<template v-if="satu.waktu"> · {{ satu.waktu.mulai }}</template>
                                </option>
                            </select>
                        </li>
                    </ul>
                    <p class="mt-2 text-base text-slate-600">
                        <template v-for="(satu, urut) in kelompok" :key="urut">
                            <span class="whitespace-nowrap">Sesi {{ urut + 1 }}: {{ satu.siswa.length }} siswa</span><template v-if="urut < kelompok.length - 1"> · </template>
                        </template>
                    </p>
                    <p v-if="sesiKosong !== -1" class="mt-1 text-base text-amber-800">
                        Sesi {{ sesiKosong + 1 }} belum ada siswanya. Pindahkan satu kelas ke sana, atau hapus sesinya.
                    </p>
                </div>

                <div v-if="kelasPaket.length > 1" class="mt-3">
                    <p class="label-kecil">Kelas</p>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        <Centang
                            v-for="kelas in kelasPaket"
                            :key="kelas.id"
                            :model-value="kelasNyala(kelas)"
                            @update:model-value="alihKelas(kelas, $event)"
                        >
                            {{ kelas.nama }}
                            <span class="font-normal text-slate-600">· {{ kelas.siswa.length }}</span>
                        </Centang>
                    </div>
                </div>

                <Kosong v-if="siswaPaket.length === 0" judul="Kelas tujuannya belum ada siswanya" ikon="siswa">
                    Pilih paket lain, atau tempatkan pesertanya sendiri lewat halaman sesi.
                </Kosong>

                <ul v-else class="mt-3 space-y-1">
                    <li v-for="satu in siswaPaket" :key="satu.id">
                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2">
                            <input
                                type="checkbox"
                                class="h-5 w-5 shrink-0"
                                :checked="isian.siswa_id.includes(satu.id)"
                                @change="alih(satu.id)"
                            >
                            <span class="grow text-base">{{ satu.nama }}</span>
                            <span class="text-base text-slate-600">
                                {{ satu.kelas }}<template v-if="banyakSesi"> · Sesi {{ (sesiKelas[satu.kelas_id] ?? 0) + 1 }}</template>
                            </span>
                            <span v-if="satu.sudah" class="pil bg-amber-50 text-amber-900">Sudah dijadwalkan</span>
                        </label>
                    </li>
                </ul>
            </section>
        </form>

        <template v-if="tahunAjaran && paket.length" #kaki>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-base text-slate-600">
                    <template v-if="siap && banyakSesi">
                        {{ isian.siswa_id.length }} siswa di {{ isian.ruangan }} dalam {{ kelompok.length }} sesi,
                        {{ kelompok[0].waktu.tanggal }} {{ kelompok.map((satu) => satu.waktu.mulai).join(', ') }}
                    </template>
                    <template v-else-if="siap">
                        {{ isian.siswa_id.length }} siswa di {{ isian.ruangan }},
                        {{ kelompok[0].waktu.tanggal }} {{ kelompok[0].waktu.mulai }} sampai {{ kelompok[0].waktu.selesai }}
                    </template>
                    <template v-else-if="dipilih && isian.siswa_id.length && sesiKosong !== -1">Sesi {{ sesiKosong + 1 }} belum ada siswanya.</template>
                    <template v-else>Lengkapi paket, waktu, ruangan, dan siswanya.</template>
                </p>

                <button
                    type="submit"
                    form="formulir-jadwal"
                    class="tombol tombol-utama"
                    :disabled="! siap || isian.processing"
                >
                    Jadwalkan
                </button>
            </div>
        </template>
    </Utama>
</template>
