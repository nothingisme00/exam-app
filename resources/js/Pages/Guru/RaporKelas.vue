<script setup>
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import KartuPopup from '../../Komponen/KartuPopup.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

// Rapor satu kelas untuk wali kelasnya, PRD bagian 7.11. Mapel dibaca dari
// buku nilai yang dikirim guru mapel. Yang diisi wali kelas sendiri adalah
// ketidakhadiran, catatan, ekskul, dan kenaikan tiap siswa.
const props = defineProps({
    kelas: { type: Object, required: true },
    // Satu butir per buku nilai, { id, mapel, guru, tengah, akhir }.
    mapel: { type: Array, required: true },
    belumDipegang: { type: Array, required: true },
    siswa: { type: Array, required: true },
    belumBisaCetak: { type: Object, required: true },
    adaKenaikan: { type: Boolean, required: true },
    kelasTerakhir: { type: Boolean, required: true },
    naikKe: { type: String, default: null },
    predikat: { type: Array, required: true },
    namaEkskul: { type: Array, required: true },
})

const TAB = [
    { nilai: 'tengah', kata: 'Tengah semester' },
    { nilai: 'akhir', kata: 'Akhir semester' },
]
const jenis = ref(props.mapel.some((satu) => satu.akhir) ? 'akhir' : 'tengah')

const terkirim = computed(() => props.mapel.filter((satu) => satu[jenis.value]).length)

const pilihanKenaikan = computed(() => props.kelasTerakhir
    ? [['lulus', 'Lulus'], ['tidak_lulus', 'Tidak lulus']]
    : [['naik', 'Naik ke ' + props.naikKe], ['tidak_naik', 'Tidak naik']])

const KATA_KENAIKAN = { naik: 'Naik', tidak_naik: 'Tidak naik', lulus: 'Lulus', tidak_lulus: 'Tidak lulus' }

function ringkasSiswa(satu) {
    const rapor = satu.rapor[jenis.value]

    if (! rapor && ! satu.ekskul.length) {
        return 'Belum diisi'
    }

    return [
        rapor ? `Sakit ${rapor.sakit} · Izin ${rapor.izin} · Tanpa keterangan ${rapor.alpa}` : null,
        satu.ekskul.length ? satu.ekskul.length + ' ekskul' : null,
        rapor?.kenaikan && jenis.value === 'akhir' ? KATA_KENAIKAN[rapor.kenaikan] : null,
    ].filter(Boolean).join(' · ')
}

async function kembalikan(buku) {
    const kata = jenis.value === 'tengah' ? 'tengah semester' : 'akhir semester'

    if (await tanya(`Kembalikan buku nilai ${buku.mapel} ${kata} ke ${buku.guru ?? 'guru'}? Guru perlu mengirimnya lagi.`, { tombol: 'Kembalikan' })) {
        router.post(`/guru/rapor/${props.kelas.id}/kembalikan/${buku.id}`, { jenis: jenis.value }, { preserveScroll: true, preserveState: true })
    }
}

// Isian satu siswa.
const sunting = ref(null)
const isian = useForm({ jenis: 'akhir', sakit: 0, izin: 0, alpa: 0, catatan: '', kenaikan: null, ekskul: [] })

function buka(satu) {
    const rapor = satu.rapor[jenis.value]

    isian.clearErrors()
    isian.jenis = jenis.value
    isian.sakit = rapor?.sakit ?? 0
    isian.izin = rapor?.izin ?? 0
    isian.alpa = rapor?.alpa ?? 0
    isian.catatan = rapor?.catatan ?? ''
    isian.kenaikan = rapor?.kenaikan ?? null
    isian.ekskul = satu.ekskul.map((butir) => ({ ...butir }))
    sunting.value = satu
}

function simpan() {
    isian.put(`/guru/rapor/${props.kelas.id}/siswa/${sunting.value.id}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (sunting.value = null),
    })
}

function alamatCetak(siswa = null) {
    return `/guru/rapor/${props.kelas.id}/cetak?jenis=${jenis.value}` + (siswa ? '&siswa=' + siswa.id : '')
}
</script>

<template>
    <Utama atas-judul="Nilai" :judul="'Rapor ' + kelas.nama" :keterangan="'Semester ' + kelas.semester + ' · ' + kelas.tahun" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/guru/nilai" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali
            </Link>
        </template>

        <div class="grid w-full grid-cols-2 sm:inline-grid sm:w-auto" role="group" aria-label="Jenis rapor">
            <button
                v-for="satu in TAB"
                :key="satu.nilai"
                type="button"
                class="tombol tombol-kecil rounded-none px-3 first:rounded-l-tombol last:rounded-r-tombol not-first:-ml-px sm:min-w-44"
                :class="jenis === satu.nilai ? 'tombol-utama border border-merek-700' : 'tombol-sekunder'"
                :aria-pressed="jenis === satu.nilai"
                @click="jenis = satu.nilai"
            >
                {{ satu.kata }}
            </button>
        </div>

        <section class="mt-6">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-lg font-semibold">Mapel</h2>
                <p class="text-base text-slate-600 tabular-nums">{{ terkirim }} dari {{ mapel.length }} terkirim</p>
            </div>

            <Kosong v-if="! mapel.length && ! belumDipegang.length" class="mt-3" judul="Belum ada buku nilai" ikon="nilai">
                Guru mapel belum mengambil buku nilai kelas ini.
            </Kosong>

            <ul v-else class="daftar mt-3">
                <li v-for="satu in mapel" :key="satu.id" class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 py-3">
                    <div class="min-w-0 grow">
                        <p class="font-medium">{{ satu.mapel }}</p>
                        <p class="text-base text-slate-600">{{ satu.guru ?? 'Belum dipegang guru' }}</p>
                    </div>
                    <Lencana v-if="satu[jenis]" warna="hijau">Terkirim</Lencana>
                    <Lencana v-else>Belum dikirim</Lencana>
                    <div class="flex gap-2">
                        <Link :href="'/guru/nilai/' + satu.id" class="tombol tombol-sekunder tombol-kecil">Lihat</Link>
                        <button v-if="satu[jenis]" type="button" class="tombol tombol-sekunder tombol-kecil" @click="kembalikan(satu)">
                            Kembalikan
                        </button>
                    </div>
                </li>
                <li v-for="nama in belumDipegang" :key="nama" class="flex items-center justify-between gap-3 px-5 py-3">
                    <p class="font-medium">{{ nama }}</p>
                    <Lencana warna="kuning">Belum dipegang guru</Lencana>
                </li>
            </ul>
        </section>

        <section class="mt-8">
            <h2 class="text-lg font-semibold">Siswa</h2>

            <Kosong v-if="! siswa.length" class="mt-3" judul="Belum ada siswa" ikon="siswa" />

            <ol v-else class="daftar mt-3">
                <li v-for="(satu, urut) in siswa" :key="satu.id">
                    <button type="button" class="flex min-h-14 w-full items-center justify-between gap-3 px-5 py-3 text-left hover:bg-slate-50" @click="buka(satu)">
                        <span class="min-w-0">
                            <span class="block">
                                <span class="tabular-nums text-slate-400">{{ satu.nomor_absen ?? urut + 1 }}.</span>
                                {{ satu.nama }}
                            </span>
                            <span class="block text-sm text-slate-600">{{ ringkasSiswa(satu) }}</span>
                        </span>
                        <Ikon nama="panah" kelas="h-5 w-5 shrink-0 text-slate-400" />
                    </button>
                </li>
            </ol>
        </section>

        <template #kaki>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                <p v-if="belumBisaCetak[jenis]" class="text-sm text-slate-600 sm:mr-auto">{{ belumBisaCetak[jenis] }}</p>
                <button v-if="belumBisaCetak[jenis]" type="button" class="tombol tombol-utama" disabled>
                    <Ikon nama="cetak" kelas="h-5 w-5" />
                    Cetak rapor
                </button>
                <a v-else :href="alamatCetak()" target="_blank" class="tombol tombol-utama">
                    <Ikon nama="cetak" kelas="h-5 w-5" />
                    Cetak rapor
                </a>
            </div>
        </template>

        <KartuPopup v-if="sunting" lembar @tutup="sunting = null">
            <template #judul>
                <h2 class="mb-4 text-lg font-semibold">{{ sunting.nama }}</h2>
            </template>

            <form id="isian-rapor" class="space-y-5" @submit.prevent="simpan">
                <fieldset>
                    <legend class="text-base font-medium">Ketidakhadiran (hari)</legend>
                    <div class="mt-2 grid grid-cols-3 gap-3">
                        <Isian v-model="isian.sakit" label="Sakit" :kesalahan="isian.errors.sakit" />
                        <Isian v-model="isian.izin" label="Izin" :kesalahan="isian.errors.izin" />
                        <Isian v-model="isian.alpa" label="Tanpa ket." :kesalahan="isian.errors.alpa" />
                    </div>
                </fieldset>

                <Isian v-slot="{ id, salah }" v-model="isian.catatan" label="Catatan wali kelas" :kesalahan="isian.errors.catatan">
                    <textarea :id="id" v-model="isian.catatan" rows="3" maxlength="1000" class="isian mt-2" :class="{ 'isian-salah': salah }" />
                </Isian>

                <!-- Ekskul berlaku satu semester dan tampil di kedua rapor. -->
                <fieldset>
                    <legend class="text-base font-medium">Ekstrakurikuler</legend>
                    <div v-for="(butir, urut) in isian.ekskul" :key="urut" class="mt-2 flex gap-2">
                        <input
                            v-model="butir.nama"
                            type="text"
                            maxlength="50"
                            list="nama-ekskul"
                            class="isian min-w-0 grow"
                            placeholder="Pramuka"
                            :aria-label="'Nama ekskul ' + (urut + 1)"
                        >
                        <select v-model="butir.predikat" class="isian w-36 shrink-0" :aria-label="'Predikat ekskul ' + (urut + 1)">
                            <option v-for="satu in predikat" :key="satu" :value="satu">{{ satu }}</option>
                        </select>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil shrink-0 px-3" :aria-label="'Hapus ekskul ' + (urut + 1)" title="Hapus" @click="isian.ekskul.splice(urut, 1)">
                            <Ikon nama="tutup" kelas="h-5 w-5" />
                        </button>
                    </div>
                    <datalist id="nama-ekskul">
                        <option v-for="nama in namaEkskul" :key="nama" :value="nama" />
                    </datalist>
                    <p v-if="Object.keys(isian.errors).some((kunci) => kunci.startsWith('ekskul'))" class="mt-1 text-base text-red-700">
                        Tulis nama ekskulnya.
                    </p>
                    <button
                        v-if="isian.ekskul.length < 10"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil mt-2"
                        @click="isian.ekskul.push({ nama: '', predikat: 'Baik' })"
                    >
                        <Ikon nama="tambah" kelas="h-5 w-5" />
                        Tambah ekskul
                    </button>
                </fieldset>

                <Isian v-if="adaKenaikan && jenis === 'akhir'" v-slot="{ id, salah }" v-model="isian.kenaikan" :label="kelasTerakhir ? 'Kelulusan' : 'Kenaikan kelas'" :kesalahan="isian.errors.kenaikan">
                    <select :id="id" v-model="isian.kenaikan" class="isian mt-2" :class="{ 'isian-salah': salah }">
                        <option :value="null">Belum diputuskan</option>
                        <option v-for="[nilai, kata] in pilihanKenaikan" :key="nilai" :value="nilai">{{ kata }}</option>
                    </select>
                </Isian>
            </form>

            <div v-if="! belumBisaCetak[jenis]" class="mt-4 border-t border-slate-200 pt-2">
                <a :href="alamatCetak(sunting)" target="_blank" class="tombol tombol-sekunder tombol-kecil">
                    <Ikon nama="cetak" kelas="h-5 w-5" />
                    Cetak rapor {{ sunting.nama }}
                </a>
            </div>

            <template #tombol>
                <button type="button" class="tombol tombol-sekunder" @click="sunting = null">Batal</button>
                <button type="submit" form="isian-rapor" class="tombol tombol-utama" :disabled="isian.processing">Simpan</button>
            </template>
        </KartuPopup>
    </Utama>
</template>
