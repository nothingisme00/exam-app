<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Isian from '../../Komponen/Isian.vue'
import Utama from '../../Layouts/Utama.vue'
import { saring, urutkan } from '../../setoran.js'
import { sebutUjian } from '../../sebutan.js'

// Papan pantau pengumpulan soal. Empat angka di atas, lalu tabel yang bisa
// diurutkan dan disaring. Tiap angka di atas ikut menyaring tabelnya saat
// diklik, supaya tidak ada angka yang cuma dipandang.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    periode: { type: Array, required: true },
    jenisUjian: { type: Array, required: true },
    tagihan: { type: Array, required: true },
    ringkasan: { type: Object, required: true },
})

const terbuka = ref(props.periode.length === 0)

const isian = useForm({
    jenis_ujian: props.periode[0]?.jenis_ujian ?? 'UAS',
    tenggat: props.periode[0]?.tenggat ?? '',
})

const status = ref('semua')
const jenis = ref('semua')
const cari = ref('')

const kolom = ref('status')
const naik = ref(true)

const LENCANA = {
    belum: { warna: 'merah', kata: 'Belum setor' },
    sebagian: { warna: 'kuning', kata: 'Sebagian' },
    sudah: { warna: 'hijau', kata: 'Sudah setor' },
}

const KOLOM = [
    { kunci: 'guru', nama: 'Guru' },
    { kunci: 'mapel', nama: 'Mapel' },
    { kunci: 'paket', nama: 'Paket' },
    { kunci: 'jenis_ujian', nama: 'Jenis' },
    { kunci: 'tingkat', nama: 'Jenjang' },
    { kunci: 'jumlah_soal', nama: 'Soal', angka: true },
    { kunci: 'minimal', nama: 'Target', angka: true },
    { kunci: 'kurang', nama: 'Kurang', angka: true },
    { kunci: 'status', nama: 'Keadaan' },
]

const baris = computed(() => urutkan(
    saring(props.tagihan, { status: status.value, jenis: jenis.value, cari: cari.value }),
    kolom.value,
    naik.value,
))

const persenSoal = computed(() => (props.ringkasan.soal_target > 0
    ? Math.round((props.ringkasan.soal_terkumpul / props.ringkasan.soal_target) * 100)
    : 0))

function urutLewat(kunci) {
    naik.value = kolom.value === kunci ? ! naik.value : true
    kolom.value = kunci
}

function arahKolom(kunci) {
    if (kolom.value !== kunci) {
        return 'none'
    }

    return naik.value ? 'ascending' : 'descending'
}

// Angka di atas memindahkan penyaring, jadi klik pada angka membawa operator
// ke daftar orang yang harus ditagih.
function saringKe(keadaan, ujian = 'semua') {
    status.value = keadaan
    jenis.value = ujian
    cari.value = ''
}

function kataTenggat(satu) {
    if (satu.sisa_hari > 0) {
        return 'sisa ' + satu.sisa_hari + ' hari'
    }

    return satu.sisa_hari === 0 ? 'tenggat hari ini' : 'lewat ' + -satu.sisa_hari + ' hari'
}

function ubahTenggat(satu) {
    isian.jenis_ujian = satu.jenis_ujian
    isian.tenggat = satu.tenggat
    isian.clearErrors()
    terbuka.value = true
}

function simpan() {
    isian.post('/operator/setoran', { onSuccess: () => (terbuka.value = false) })
}
</script>

<template>
    <Utama judul="Setoran soal" keterangan="Siapa sudah menulis soal dan siapa belum." lebar="max-w-5xl">
        <template v-if="tahunAjaran" #aksi>
            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="terbuka = ! terbuka">
                {{ periode.length ? 'Ubah tenggat' : 'Tetapkan tenggat' }}
            </button>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Atur tahun ajaran dulu" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-sekunder">Tahun ajaran</Link>
            </template>
        </Kosong>

        <div v-else class="bagian">
            <form v-if="terbuka" class="kartu space-y-4" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">Tenggat pengumpulan soal</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian v-slot="{ id }" v-model="isian.jenis_ujian" label="Jenis ujian" :kesalahan="isian.errors.jenis_ujian">
                        <select :id="id" v-model="isian.jenis_ujian" class="isian mt-2">
                            <option v-for="satu in jenisUjian" :key="satu" :value="satu">{{ sebutUjian(satu) }}</option>
                        </select>
                    </Isian>

                    <Isian v-slot="{ id }" v-model="isian.tenggat" label="Tenggat" :kesalahan="isian.errors.tenggat">
                        <input :id="id" v-model="isian.tenggat" type="date" class="isian mt-2">
                    </Isian>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                        Simpan tenggat
                    </button>
                    <button v-if="periode.length" type="button" class="tombol tombol-sekunder" @click="terbuka = false">
                        Batal
                    </button>
                </div>

                <p class="text-base text-slate-600">
                    Satu tenggat per jenis ujian, berlaku untuk semua guru.
                </p>
            </form>

            <!-- Empat angka. Semuanya bisa diklik untuk menyaring tabel di
                 bawahnya, jadi tidak ada angka yang berhenti jadi hiasan. -->
            <div class="kartu grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <p class="label-kecil">Tenggat</p>
                    <template v-if="periode.length">
                        <button
                            v-for="satu in periode"
                            :key="satu.jenis_ujian"
                            type="button"
                            class="mt-1 block text-left text-base"
                            :class="satu.sisa_hari < 0 ? 'text-red-700' : 'text-slate-700'"
                            @click="ubahTenggat(satu)"
                        >
                            <span class="font-semibold">{{ sebutUjian(satu.jenis_ujian) }}</span>
                            {{ satu.tenggat_terbaca }} · {{ kataTenggat(satu) }}
                        </button>
                    </template>
                    <p v-else class="mt-1 text-base text-slate-600">Belum ditetapkan</p>
                </div>

                <div>
                    <p class="label-kecil">Guru belum selesai</p>
                    <button type="button" class="mt-1 block text-left" @click="saringKe('belum')">
                        <span class="angka-besar">{{ ringkasan.guru_belum }}</span>
                        <span class="text-base text-slate-600"> guru</span>
                    </button>
                </div>

                <div>
                    <p class="label-kecil">Soal terkumpul</p>
                    <button type="button" class="mt-1 block w-full text-left" @click="saringKe('semua')">
                        <span class="angka-besar">{{ ringkasan.soal_terkumpul }}</span>
                        <span class="text-base text-slate-600"> dari {{ ringkasan.soal_target }} soal</span>
                    </button>
                    <div
                        class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100"
                        role="progressbar"
                        :aria-valuenow="ringkasan.soal_terkumpul"
                        aria-valuemin="0"
                        :aria-valuemax="ringkasan.soal_target"
                    >
                        <div
                            class="h-full rounded-full bg-merek-700 transition-[width] duration-500"
                            :style="{ width: persenSoal + '%' }"
                        />
                    </div>
                </div>

                <div>
                    <p class="label-kecil">Paket lengkap</p>
                    <button
                        v-for="satu in ringkasan.per_jenis"
                        :key="satu.jenis_ujian"
                        type="button"
                        class="mt-1 block text-left text-base"
                        @click="saringKe('semua', satu.jenis_ujian)"
                    >
                        <span class="font-semibold tabular-nums text-merek-800">{{ satu.sudah }} dari {{ satu.semua }}</span>
                        {{ sebutUjian(satu.jenis_ujian) }}
                    </button>
                    <p v-if="ringkasan.per_jenis.length === 0" class="mt-1 text-base text-slate-600">Belum ada</p>
                </div>
            </div>

            <Kosong v-if="tagihan.length === 0" judul="Belum ada paket bertarget" ikon="setoran">
                Target soal diisi di halaman periksa paket.
            </Kosong>

            <section v-else>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="satu in [['semua', 'Semua'], ['belum', 'Belum setor'], ['sebagian', 'Sebagian'], ['sudah', 'Sudah setor']]"
                        :key="satu[0]"
                        type="button"
                        class="tombol tombol-kecil tombol-pil"
                        :class="status === satu[0] ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="status === satu[0]"
                        @click="status = satu[0]"
                    >
                        {{ satu[1] }}
                    </button>

                    <span class="hidden h-6 w-px bg-slate-200 sm:block" aria-hidden="true" />

                    <button
                        v-for="satu in ['semua', ...jenisUjian]"
                        :key="satu"
                        type="button"
                        class="tombol tombol-kecil tombol-pil"
                        :class="jenis === satu ? 'tombol-utama' : 'tombol-sekunder'"
                        :aria-pressed="jenis === satu"
                        @click="jenis = satu"
                    >
                        {{ satu === 'semua' ? 'Semua ujian' : sebutUjian(satu) }}
                    </button>

                    <input
                        v-model="cari"
                        type="search"
                        class="isian sm:ml-auto sm:w-64"
                        placeholder="Cari guru, mapel, atau paket"
                        aria-label="Cari guru, mapel, atau paket"
                    >
                </div>

                <p class="mt-3 text-base text-slate-600">{{ baris.length }} dari {{ tagihan.length }} paket</p>

                <div class="wadah-tabel mt-2">
                    <table class="tabel-hp w-full border-collapse text-left text-base">
                        <thead>
                            <tr class="kepala-tabel">
                                <th
                                    v-for="satu in KOLOM"
                                    :key="satu.kunci"
                                    :class="satu.angka ? 'text-right' : ''"
                                    :aria-sort="arahKolom(satu.kunci)"
                                >
                                    <button type="button" class="tautan font-semibold" @click="urutLewat(satu.kunci)">
                                        {{ satu.nama }}
                                        <span v-if="kolom === satu.kunci" aria-hidden="true">{{ naik ? '↑' : '↓' }}</span>
                                    </button>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="satu in baris" :key="satu.id" class="[&>td]:px-3 [&>td]:py-2 [&>td:first-child]:pl-5">
                                <td data-label="Guru" class="font-semibold max-sm:order-first">{{ satu.guru }}</td>
                                <td data-label="Mapel">{{ satu.mapel }}</td>
                                <td data-label="Paket" class="text-slate-600">{{ satu.paket }}</td>
                                <td data-label="Jenis">{{ sebutUjian(satu.jenis_ujian) }}</td>
                                <td data-label="Jenjang">{{ satu.tingkat ?? '-' }}</td>
                                <td data-label="Soal" class="text-right tabular-nums sm:text-right">{{ satu.jumlah_soal }}</td>
                                <td data-label="Target" class="text-right tabular-nums">{{ satu.minimal }}</td>
                                <td data-label="Kurang" class="text-right tabular-nums" :class="satu.kurang > 0 ? 'text-red-700' : 'text-slate-400'">
                                    {{ satu.kurang }}
                                </td>
                                <td data-label="Keadaan">
                                    <Lencana :warna="LENCANA[satu.status].warna">{{ LENCANA[satu.status].kata }}</Lencana>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p v-if="baris.length === 0" class="mt-4 text-base text-slate-600">
                    Tidak ada paket yang cocok dengan penyaring itu.
                </p>
            </section>
        </div>
    </Utama>
</template>
