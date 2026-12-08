<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import TeksRumus from '../../Komponen/TeksRumus.vue'
import Utama from '../../Layouts/Utama.vue'
import { pilihanKembar } from '../../soal/lembar.js'
import { pesanTarget } from '../../soal/nomor.js'
import { datar } from '../../soal/rumus.js'
import { tempelTeks } from '../../soal/tempel.js'

const props = defineProps({
    paket: { type: Object, required: true },
    namaBerkas: { type: String, required: true },
    soal: { type: Array, required: true },
    kesalahan: { type: Array, required: true },
})

const HURUF = ['A', 'B', 'C', 'D', 'E']

// Jenisnya dibaca server dari berkas, jadi disebut supaya guru tahu berkas
// mana yang terbaca. Sejak 12 Oktober 2026 satu unggahan boleh berisi sampai
// tiga berkas berlainan jenis, jadi jenis dibaca per soal.
const JENIS = { pg: 'pilihan ganda', pgk: 'PG kompleks', kategori: 'PG kategori', esai: 'esai' }

const ganda = (satu) => satu.jenis === 'pgk'
const kategori = (satu) => satu.jenis === 'kategori'
const berpilihan = (satu) => satu.jenis !== 'esai' && ! kategori(satu)

// PG kategori selalu Benar dan Salah. Pilihannya ditulis server sendiri,
// jadi yang bisa dibetulkan di sini hanya kuncinya.
const PILIHAN_KATEGORI = ['Benar', 'Salah']

// Nomor baris dari dua berkas bisa sama, jadi tiap soal dikenali lewat
// urutannya saat tiba, ke.
const daftar = ref(props.soal.map((satu, ke) => ({ ...satu, ke, pilihan: [...satu.pilihan] })))

// Nama berkas hanya terisi kalau berkasnya lebih dari satu.
const awalBerkas = (nomor) => daftar.value[nomor].berkas && daftar.value[nomor].berkas !== daftar.value[nomor - 1]?.berkas
const jenisSemua = computed(() => [...new Set(daftar.value.map((satu) => satu.jenis))])

// Soal yang CERITA-nya sama persis jadi satu kelompok saat disimpan. Cerita
// yang ditulis SAMA di Excel sudah diganti server dengan cerita sebelumnya.
// Dinomori menurut kemunculan pertama, sama seperti Cerita 1, Cerita 2 di
// daftar soal paket.
const nomorCerita = computed(() => [...new Set(daftar.value.map((satu) => satu.cerita?.trim()).filter(Boolean))])
const namaCerita = (satu) => 'Cerita ' + (nomorCerita.value.indexOf(satu.cerita.trim()) + 1)
const awalCerita = (nomor) => {
    const satu = daftar.value[nomor]

    return satu.cerita?.trim() && satu.cerita.trim() !== daftar.value[nomor - 1]?.cerita?.trim()
}

function kunciTerpilih(satu, nomor) {
    return ganda(satu) ? (satu.kunci ?? []).includes(nomor) : satu.kunci === nomor
}

function tandaiKunci(satu, nomor) {
    satu.pesan_kunci = null

    if (! ganda(satu)) {
        satu.kunci = nomor

        return
    }

    const sudah = satu.kunci ?? []

    satu.kunci = sudah.includes(nomor)
        ? sudah.filter((satu) => satu !== nomor)
        : [...sudah, nomor].sort((a, b) => a - b)
}
const dibuka = ref(new Set(daftar.value.filter((satu) => satu.kesalahan.length).map((satu) => satu.ke)))
const menyimpan = ref(false)

// Aturannya sama dengan yang diperiksa server saat menyimpan. Diulang di sini
// supaya kesalahan yang baru diperbaiki guru langsung hilang dari daftar.
//
// Bobot tidak diperiksa: bobot PG dan PGK dihitung saat paket dikunci, dan
// tiap esai bernilai 10 sejak 12 Oktober 2026. Kunci yang terbaca salah dari
// Excel dikosongkan server, dan pesannya dari server dipakai sampai guru
// menandai kunci sendiri, supaya kunci F tidak terbaca "KUNCI masih kosong".
// Pesan berkas, misalnya SAMA tanpa cerita sebelumnya, dua gambar di satu
// soal, atau nama gambar yang tidak ditempel, hanya bisa dibetulkan di Excel,
// jadi tetap tampil dan menahan Simpan.
function periksa(satu) {
    const pesan = []
    const teks = (satu.teks ?? '').trim()

    if (teks === '') pesan.push('SOAL masih kosong')
    pesan.push(...(satu.pesan_berkas ?? []))

    if (kategori(satu) && satu.kunci !== 0 && satu.kunci !== 1) {
        pesan.push(satu.pesan_kunci ?? 'KUNCI masih kosong, isi Benar atau Salah')
    }

    if (berpilihan(satu)) {
        const pilihan = satu.pilihan.map((teks) => (teks ?? '').trim())
        // Pilihan terisi kalau bertulisan atau bergambar.
        const terisi = pilihan.map((teks, nomor) => teks !== '' || Boolean(satu.gambar_pilihan?.[nomor]))
        const kunci = ganda(satu) ? (satu.kunci ?? []) : (satu.kunci === null || satu.kunci === undefined ? [] : [satu.kunci])

        if (terisi.filter(Boolean).length < 2) {
            pesan.push('pilihan jawabannya kurang dari dua')
        }

        const kembar = pilihanKembar(pilihan)

        if (kembar) {
            pesan.push('pilihan ' + HURUF[kembar[0]] + ' dan ' + HURUF[kembar[1]] + ' isinya sama')
        }

        if (kunci.length === 0) {
            pesan.push(satu.pesan_kunci ?? 'KUNCI masih kosong, tandai mana jawaban yang benar')
        }

        for (const nomor of kunci) {
            if (! terisi[nomor]) {
                pesan.push('kunci jawabannya ' + HURUF[nomor] + ' tetapi pilihan ' + HURUF[nomor] + ' kosong')
            }
        }
    }

    return pesan
}

const kesalahanSekarang = computed(() =>
    daftar.value.flatMap((satu) => periksa(satu).map((pesan) => ({ ke: satu.ke, baris: satu.baris, berkas: satu.berkas, pesan }))))

// Soal yang melebihi target operator menahan Simpan sampai guru membuang
// sisanya, keputusan pemilik produk 21 November 2026. Dihitung sebelum soal
// kembar dilewati server, jadi bisa lebih ketat untuk berkas yang diunggah
// ulang. Tombol Buang ada di tiap soal.
const lewat = computed(() => pesanTarget(props.paket.jumlah_soal, props.paket.jumlah_soal + daftar.value.length, props.paket.target))

const siap = computed(() => daftar.value.length > 0 && kesalahanSekarang.value.length === 0 && ! lewat.value)

function bermasalah(satu) {
    return periksa(satu).length > 0
}

function buka(ke) {
    dibuka.value.has(ke) ? dibuka.value.delete(ke) : dibuka.value.add(ke)
    dibuka.value = new Set(dibuka.value)
}

function lompat(ke) {
    dibuka.value = new Set(dibuka.value).add(ke)
    document.getElementById('soal-' + ke)?.scrollIntoView({ block: 'center' })
}

function buang(ke) {
    daftar.value = daftar.value.filter((satu) => satu.ke !== ke)
}

function simpan() {
    menyimpan.value = true

    router.post('/guru/paket/' + props.paket.id + '/impor', {
        soal: daftar.value.map((satu) => ({
            jenis: satu.jenis,
            teks: satu.teks,
            pilihan: satu.pilihan,
            kunci: satu.kunci,
            gambar: satu.gambar,
            gambar_pilihan: satu.gambar_pilihan ?? [],
            cerita: satu.cerita,
            gambar_cerita: satu.gambar_cerita,
        })),
    }, { onFinish: () => (menyimpan.value = false) })
}
</script>

<template>
    <Utama
        atas-judul="Paket ujian"
        judul="Periksa soal"
        :keterangan="namaBerkas + ' · ' + daftar.length + ' soal' + (jenisSemua.length === 1 ? ' ' + JENIS[jenisSemua[0]] : '')"
        lebar="max-w-4xl"
    >
        <Link :href="'/guru/paket/' + paket.id" class="tombol tombol-sekunder tombol-kecil mb-2">Batal</Link>

        <div
            v-if="kesalahanSekarang.length"
            class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4"
        >
            <p class="text-base font-semibold text-amber-900">
                {{ kesalahanSekarang.length }} hal perlu diperbaiki
            </p>
            <!-- Tombol, bukan tulisan bergaris bawah, sejak 5 Oktober 2026.
                 Mengetuknya melompat ke baris yang salah. -->
            <ul class="mt-2 space-y-2">
                <li v-for="(satu, nomor) in kesalahanSekarang" :key="nomor">
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil w-full justify-start text-left"
                        @click="lompat(satu.ke)"
                    >
                        {{ satu.berkas ? satu.berkas + ' baris' : 'Baris' }} {{ satu.baris }} · {{ satu.pesan }}
                    </button>
                </li>
            </ul>
        </div>

        <p
            v-else-if="daftar.length"
            class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-base text-emerald-900"
        >
            Semua soal terbaca.
        </p>

        <Kosong v-if="daftar.length === 0" judul="Tidak ada soal yang terbaca">
            Tulis soalnya di kolom ISI template, satu blok satu soal.
        </Kosong>

        <!-- Rumus yang ditempel dari Word saat memperbaiki soal ikut
             diterjemahkan, sama dengan halaman tulis soal. -->
        <ul class="space-y-3" @paste="tempelTeks">
            <template v-for="(satu, nomor) in daftar" :key="satu.ke">
            <li v-if="awalBerkas(nomor)" class="pt-2">
                <h2 class="judul-kelompok">{{ satu.berkas }} · {{ JENIS[satu.jenis] }}</h2>
            </li>
            <li v-if="awalCerita(nomor)" class="rounded-xl border border-merek-200 bg-merek-50 p-4">
                <p class="text-base font-semibold text-merek-800">{{ namaCerita(satu) }}</p>
                <p class="mt-1 line-clamp-3 whitespace-pre-line text-base">{{ datar(satu.cerita) }}</p>
                <img
                    v-if="satu.gambar_cerita_alamat"
                    :src="satu.gambar_cerita_alamat"
                    alt=""
                    class="mt-2 max-h-40 rounded-lg border border-slate-200"
                >

            </li>
            <li
                :id="'soal-' + satu.ke"
                class="rounded-xl border bg-white p-4 sm:p-6"
                :class="[bermasalah(satu) ? 'border-red-300' : 'border-slate-200', { 'ml-6': satu.cerita?.trim() }]"
            >
                <div class="flex items-start gap-3">
                    <span class="text-base font-semibold text-slate-600">{{ nomor + 1 }}.</span>

                    <div class="min-w-0 grow">
                        <!-- Alt+Enter di sel Excel jadi baris baru. -->
                        <p v-if="! dibuka.has(satu.ke)" class="text-base whitespace-pre-line"><TeksRumus :teks="satu.teks" /></p>

                        <textarea
                            v-else
                            v-model="satu.teks"
                            rows="3"
                            class="isian"
                            aria-label="Pertanyaan"
                        ></textarea>

                        <img
                            v-if="satu.gambar_alamat"
                            :src="satu.gambar_alamat"
                            alt=""
                            class="mt-2 max-h-40 rounded-lg border border-slate-200"
                        >

                        <ul v-if="berpilihan(satu)" class="mt-3 space-y-2">
                            <li v-for="(huruf, urut) in HURUF" :key="huruf" class="flex items-center gap-2">
                                <template v-if="dibuka.has(satu.ke)">
                                    <label
                                        class="flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-lg border px-3"
                                        :class="kunciTerpilih(satu, urut)
                                            ? 'border-emerald-600 bg-emerald-50 text-emerald-800'
                                            : 'border-slate-300'"
                                    >
                                        <input
                                            :type="ganda(satu) ? 'checkbox' : 'radio'"
                                            :name="'kunci-' + satu.ke"
                                            class="h-5 w-5"
                                            :checked="kunciTerpilih(satu, urut)"
                                            @change="tandaiKunci(satu, urut)"
                                        >
                                        <span class="text-base font-semibold">{{ huruf }}</span>
                                    </label>
                                    <input
                                        v-model="satu.pilihan[urut]"
                                        type="text"
                                        class="isian"
                                        :aria-label="'Pilihan ' + huruf"
                                    >
                                    <img v-if="satu.gambar_pilihan_alamat?.[urut]" :src="satu.gambar_pilihan_alamat[urut]" :alt="'Gambar pilihan ' + huruf" class="h-11 w-auto shrink-0 rounded-lg border border-slate-200">
                                </template>

                                <template v-else-if="satu.pilihan[urut] || satu.gambar_pilihan_alamat?.[urut]">
                                    <span
                                        class="w-7 shrink-0 text-base font-semibold"
                                        :class="kunciTerpilih(satu, urut) ? 'text-emerald-700' : 'text-slate-600'"
                                    >{{ huruf }}</span>
                                    <span v-if="satu.pilihan[urut]" class="text-base"><TeksRumus :teks="satu.pilihan[urut]" /></span>
                                    <img v-if="satu.gambar_pilihan_alamat?.[urut]" :src="satu.gambar_pilihan_alamat[urut]" :alt="'Gambar pilihan ' + huruf" class="max-h-24 rounded-lg border border-slate-200">
                                    <span
                                        v-if="kunciTerpilih(satu, urut)"
                                        class="text-base font-semibold text-emerald-700"
                                    >kunci</span>
                                </template>
                            </li>
                        </ul>

                        <div v-if="kategori(satu)" class="mt-3">
                            <div v-if="dibuka.has(satu.ke)" class="grid grid-cols-2 gap-2 sm:flex" role="group" aria-label="Kunci">
                                <button
                                    v-for="(nama, nomor) in PILIHAN_KATEGORI"
                                    :key="nama"
                                    type="button"
                                    class="tombol sm:min-w-32"
                                    :class="satu.kunci === nomor ? 'tombol-utama' : 'tombol-sekunder'"
                                    :aria-pressed="satu.kunci === nomor"
                                    @click="tandaiKunci(satu, nomor)"
                                >
                                    {{ nama }}
                                </button>
                            </div>
                            <p v-else-if="PILIHAN_KATEGORI[satu.kunci]" class="text-base font-semibold text-emerald-700">
                                Kunci: {{ PILIHAN_KATEGORI[satu.kunci] }}
                            </p>
                        </div>

                        <!-- Tanpa skor maksimal esai sejak 12 Oktober 2026.
                             Skornya diberi guru sesudah ujian. -->
                        <ul v-if="bermasalah(satu)" class="mt-3 space-y-1">
                            <li v-for="pesan in periksa(satu)" :key="pesan" class="text-base text-red-700">
                                {{ pesan }}
                            </li>
                        </ul>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <button
                                type="button"
                                class="tombol tombol-sekunder tombol-kecil"
                                @click="buka(satu.ke)"
                            >
                                {{ dibuka.has(satu.ke) ? 'Selesai' : 'Perbaiki' }}
                            </button>
                            <button
                                type="button"
                                class="tombol tombol-bahaya tombol-kecil"
                                @click="buang(satu.ke)"
                            >
                                Buang
                            </button>
                        </div>
                    </div>
                </div>
            </li>
            </template>
        </ul>

        <template #kaki>
            <div class="flex flex-wrap items-center gap-3">
                <p v-if="kesalahanSekarang.length" class="grow text-base text-slate-600">{{ kesalahanSekarang.length }} hal perlu diperbaiki</p>
                <p v-else-if="lewat" class="grow text-base text-amber-800">{{ lewat }}</p>
                <p v-else class="grow text-base text-slate-600">{{ daftar.length }} soal siap</p>

                <button
                    type="button"
                    class="tombol tombol-utama"
                    :disabled="! siap || menyimpan"
                    @click="simpan"
                >
                    Simpan {{ daftar.length }} soal
                </button>
            </div>
        </template>
    </Utama>
</template>
