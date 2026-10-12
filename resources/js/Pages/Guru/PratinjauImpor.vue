<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tempelTeks } from '../../soal/tempel.js'

const props = defineProps({
    paket: { type: Object, required: true },
    jenis: { type: String, required: true },
    namaBerkas: { type: String, required: true },
    soal: { type: Array, required: true },
    kesalahan: { type: Array, required: true },
})

const HURUF = ['A', 'B', 'C', 'D', 'E']

// Jenisnya dibaca server dari berkas, jadi disebut di bilah atas supaya guru
// tahu berkas mana yang terbaca.
const JENIS = { pg: 'pilihan ganda', pgk: 'PG kompleks', esai: 'esai' }

const ganda = props.jenis === 'pgk'
const berpilihan = props.jenis === 'pg' || ganda
const esai = props.jenis === 'esai'

const daftar = ref(props.soal.map((satu) => ({ ...satu, pilihan: [...satu.pilihan] })))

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
    return ganda ? (satu.kunci ?? []).includes(nomor) : satu.kunci === nomor
}

function tandaiKunci(satu, nomor) {
    satu.pesan_kunci = null

    if (! ganda) {
        satu.kunci = nomor

        return
    }

    const sudah = satu.kunci ?? []

    satu.kunci = sudah.includes(nomor)
        ? sudah.filter((satu) => satu !== nomor)
        : [...sudah, nomor].sort((a, b) => a - b)
}
const dibuka = ref(new Set(props.soal.filter((satu) => satu.kesalahan.length).map((satu) => satu.baris)))
const menyimpan = ref(false)

// Aturannya sama dengan yang diperiksa server saat menyimpan. Diulang di sini
// supaya kesalahan yang baru diperbaiki guru langsung hilang dari daftar.
//
// Bobot PG dan PGK dihitung saat paket dikunci, jadi hanya skor esai yang
// diperiksa. Kunci yang terbaca salah dari Excel dikosongkan server, dan
// pesannya dari server dipakai sampai guru menandai kunci sendiri, supaya
// kunci F tidak terbaca "KUNCI masih kosong". Pesan berkas, misalnya SAMA
// tanpa cerita sebelumnya atau dua gambar di satu soal, hanya bisa dibetulkan
// di Excel, jadi tetap tampil dan menahan Simpan.
function periksa(satu) {
    const pesan = []
    const teks = (satu.teks ?? '').trim()
    const skor = Number(satu.bobot)

    if (teks === '') pesan.push('SOAL masih kosong')
    pesan.push(...(satu.pesan_berkas ?? []))
    if (esai && (! Number.isInteger(skor) || skor < 1 || skor > 100)) {
        pesan.push('skor maksimalnya harus angka 1 sampai 100')
    }

    if (berpilihan) {
        const pilihan = satu.pilihan.map((teks) => (teks ?? '').trim())
        const kunci = ganda ? (satu.kunci ?? []) : (satu.kunci === null || satu.kunci === undefined ? [] : [satu.kunci])

        if (pilihan.filter((teks) => teks !== '').length < 2) {
            pesan.push('pilihan jawabannya kurang dari dua')
        }

        if (kunci.length === 0) {
            pesan.push(satu.pesan_kunci ?? 'KUNCI masih kosong, tandai mana jawaban yang benar')
        }

        for (const nomor of kunci) {
            if (pilihan[nomor] === '') {
                pesan.push('kunci jawabannya ' + HURUF[nomor] + ' tetapi pilihan ' + HURUF[nomor] + ' kosong')
            }
        }
    }

    if (satu.nama_gambar && ! satu.gambar) {
        pesan.push('gambar ' + satu.nama_gambar + ' belum diunggah bersama berkasnya')
    }

    return pesan
}

const kesalahanSekarang = computed(() =>
    daftar.value.flatMap((satu) => periksa(satu).map((pesan) => ({ baris: satu.baris, pesan }))))

const siap = computed(() => daftar.value.length > 0 && kesalahanSekarang.value.length === 0)

function bermasalah(satu) {
    return periksa(satu).length > 0
}

function buka(baris) {
    dibuka.value.has(baris) ? dibuka.value.delete(baris) : dibuka.value.add(baris)
    dibuka.value = new Set(dibuka.value)
}

function lompat(baris) {
    dibuka.value = new Set(dibuka.value).add(baris)
    document.getElementById('soal-' + baris)?.scrollIntoView({ block: 'center' })
}

function buang(baris) {
    daftar.value = daftar.value.filter((satu) => satu.baris !== baris)
}

function simpan() {
    menyimpan.value = true

    router.post('/guru/paket/' + props.paket.id + '/impor', {
        jenis: props.jenis,
        soal: daftar.value.map((satu) => ({
            teks: satu.teks,
            pilihan: satu.pilihan,
            kunci: satu.kunci,
            bobot: esai ? Number(satu.bobot) : null,
            gambar: satu.gambar,
            cerita: satu.cerita,
            gambar_cerita: satu.gambar_cerita,
        })),
    }, { onFinish: () => (menyimpan.value = false) })
}
</script>

<template>
    <Utama judul="Periksa soal" :keterangan="namaBerkas + ' · ' + daftar.length + ' soal ' + JENIS[jenis]" lebar="max-w-4xl">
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
                        @click="lompat(satu.baris)"
                    >
                        Baris {{ satu.baris }} · {{ satu.pesan }}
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
            <template v-for="(satu, nomor) in daftar" :key="satu.baris">
            <li v-if="awalCerita(nomor)" class="rounded-xl border border-merek-200 bg-merek-50 p-4">
                <p class="text-base font-semibold text-merek-800">{{ namaCerita(satu) }}</p>
                <p class="mt-1 line-clamp-3 whitespace-pre-line text-base">{{ satu.cerita }}</p>
                <img
                    v-if="satu.gambar_cerita_alamat"
                    :src="satu.gambar_cerita_alamat"
                    alt=""
                    class="mt-2 max-h-40 rounded-lg border border-slate-200"
                >

            </li>
            <li
                :id="'soal-' + satu.baris"
                class="rounded-xl border bg-white p-4 sm:p-6"
                :class="[bermasalah(satu) ? 'border-red-300' : 'border-slate-200', { 'ml-6': satu.cerita?.trim() }]"
            >
                <div class="flex items-start gap-3">
                    <span class="text-base font-semibold text-slate-600">{{ nomor + 1 }}.</span>

                    <div class="min-w-0 grow">
                        <!-- Alt+Enter di sel Excel jadi baris baru. -->
                        <p v-if="! dibuka.has(satu.baris)" class="text-base whitespace-pre-line">{{ satu.teks }}</p>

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

                        <ul v-if="berpilihan" class="mt-3 space-y-2">
                            <li v-for="(huruf, urut) in HURUF" :key="huruf" class="flex items-center gap-2">
                                <template v-if="dibuka.has(satu.baris)">
                                    <label
                                        class="flex min-h-11 shrink-0 cursor-pointer items-center gap-2 rounded-lg border px-3"
                                        :class="kunciTerpilih(satu, urut)
                                            ? 'border-emerald-600 bg-emerald-50 text-emerald-800'
                                            : 'border-slate-300'"
                                    >
                                        <input
                                            :type="ganda ? 'checkbox' : 'radio'"
                                            :name="'kunci-' + satu.baris"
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
                                </template>

                                <template v-else-if="satu.pilihan[urut]">
                                    <span
                                        class="w-7 shrink-0 text-base font-semibold"
                                        :class="kunciTerpilih(satu, urut) ? 'text-emerald-700' : 'text-slate-600'"
                                    >{{ huruf }}</span>
                                    <span class="text-base">{{ satu.pilihan[urut] }}</span>
                                    <span
                                        v-if="kunciTerpilih(satu, urut)"
                                        class="text-base font-semibold text-emerald-700"
                                    >kunci</span>
                                </template>
                            </li>
                        </ul>

                        <!-- Hanya esai. Bobot PG dihitung saat paket dikunci. -->
                        <template v-if="esai">
                            <label v-if="dibuka.has(satu.baris)" class="mt-3 block sm:w-40">
                                <span class="block text-base font-medium">Skor maksimal</span>
                                <input v-model="satu.bobot" type="number" min="1" max="100" class="isian mt-1">
                            </label>

                            <div v-else class="mt-3 flex flex-wrap gap-2">
                                <Lencana warna="netral">Skor maksimal {{ satu.bobot }}</Lencana>
                            </div>
                        </template>

                        <ul v-if="bermasalah(satu)" class="mt-3 space-y-1">
                            <li v-for="pesan in periksa(satu)" :key="pesan" class="text-base text-red-700">
                                {{ pesan }}
                            </li>
                        </ul>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <button
                                type="button"
                                class="tombol tombol-sekunder tombol-kecil"
                                @click="buka(satu.baris)"
                            >
                                {{ dibuka.has(satu.baris) ? 'Selesai' : 'Perbaiki' }}
                            </button>
                            <button
                                type="button"
                                class="tombol tombol-bahaya tombol-kecil"
                                @click="buang(satu.baris)"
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
                <p class="grow text-base text-slate-600">
                    {{ siap ? daftar.length + ' soal siap' : kesalahanSekarang.length + ' hal perlu diperbaiki' }}
                </p>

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
