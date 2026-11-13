<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'

// Jalur pendek menjadwalkan ujian: pilih paket, tulis kapan dan di ruang mana,
// lalu siswanya sudah tercentang dari kelas tujuan pilihan gurunya. Jam
// selesai dihitung dari durasi paket, jadi tidak ditanyakan.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    paket: { type: Array, required: true },
    ruangan: { type: Array, required: true },
})

const isian = useForm({
    paket_id: null,
    ruangan: '',
    jadwal_mulai: '',
    siswa_id: [],
})

const dipilih = computed(() => props.paket.find((satu) => satu.id === isian.paket_id) ?? null)

const siswaPaket = computed(() => (dipilih.value?.kelas ?? []).flatMap((kelas) => kelas.siswa.map((siswa) => ({
    ...siswa,
    kelas: kelas.nama,
    sudah: dipilih.value.sudah_dijadwalkan.includes(siswa.id),
}))))

// Yang sudah dijadwalkan untuk paket ini tidak dicentang lagi, supaya kelas
// yang dibagi dua ruang tidak tergandakan.
function pilihPaket(id) {
    isian.paket_id = id
    isian.clearErrors()
    isian.siswa_id = siswaPaket.value.filter((satu) => ! satu.sudah).map((satu) => satu.id)
}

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

const waktu = computed(() => {
    if (! isian.jadwal_mulai || ! dipilih.value) {
        return null
    }

    const mulai = new Date(isian.jadwal_mulai)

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
})

const siap = computed(() => dipilih.value && isian.ruangan && waktu.value && isian.siswa_id.length > 0)

function simpan() {
    isian.post('/operator/sesi/jadwalkan')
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

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian
                        v-slot="{ id, salah }"
                        v-model="isian.jadwal_mulai"
                        label="Tanggal dan jam mulai"
                        :kesalahan="isian.errors.jadwal_mulai"
                    >
                        <input
                            :id="id"
                            v-model="isian.jadwal_mulai"
                            type="datetime-local"
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                    </Isian>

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
                            class="isian mt-2"
                            :class="{ 'isian-salah': salah }"
                        >
                        <datalist id="daftar-ruangan">
                            <option v-for="nama in ruangan" :key="nama" :value="nama" />
                        </datalist>
                    </Isian>
                </div>

                <p class="text-base text-slate-600">
                    <template v-if="waktu">
                        Selesai jam {{ waktu.selesai }}, dari durasi paket {{ dipilih.durasi_menit }} menit.
                    </template>
                    <template v-else>
                        Jam selesainya dihitung sendiri dari durasi paket, yaitu {{ dipilih.durasi_menit }} menit.
                    </template>
                </p>
            </section>

            <section v-if="dipilih" class="kartu">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">3. Siapa yang ikut</h2>

                    <div class="flex flex-wrap gap-x-4">
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(true)">Centang semua</button>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(false)">Kosongkan</button>
                    </div>
                </div>

                <p v-if="isian.errors.siswa_id" class="mt-1 text-base text-red-700">{{ isian.errors.siswa_id }}</p>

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
                            <span class="text-base text-slate-600">{{ satu.kelas }}</span>
                            <span v-if="satu.sudah" class="pil bg-amber-50 text-amber-900">Sudah dijadwalkan</span>
                        </label>
                    </li>
                </ul>
            </section>
        </form>

        <template v-if="tahunAjaran && paket.length" #kaki>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-base text-slate-600">
                    <template v-if="siap">
                        {{ isian.siswa_id.length }} siswa di {{ isian.ruangan }},
                        {{ waktu.tanggal }} {{ waktu.mulai }} sampai {{ waktu.selesai }}
                    </template>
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
