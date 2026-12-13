<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { onMounted, onUnmounted, reactive, ref } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Lencana from '../../Komponen/Lencana.vue'
import TeksRumus from '../../Komponen/TeksRumus.vue'
import Utama from '../../Layouts/Utama.vue'
import { pertanyaan, tanya } from '../../tanya.js'

const props = defineProps({
    paket: { type: Object, required: true },
    peserta: { type: Object, required: true },
    urutan: { type: Object, required: true },
    belumBisaDinilai: { type: String, default: null },
    soal: { type: Array, required: true },
})

const HURUF = ['A', 'B', 'C', 'D', 'E']

const halaman = usePage()
const skorBaru = reactive(Object.fromEntries(props.soal.map((satu) => [satu.id, satu.skor ?? ''])))
const terakhir = ref(null)
const menyimpan = ref(false)

function keadaan(satu) {
    if (satu.jenis === 'esai') {
        return satu.skor === null
            ? { kata: 'Belum dinilai', warna: 'kuning' }
            : { kata: 'Skor ' + satu.skor + ' dari ' + satu.bobot, warna: 'biru' }
    }

    if (! satu.pilihan.some((pilih) => pilih.dipilih)) {
        return { kata: 'Kosong', warna: 'netral' }
    }

    if (satu.skor === null) {
        return { kata: 'Belum dinilai', warna: 'netral' }
    }

    if (satu.skor >= satu.bobot) {
        return { kata: 'Benar', warna: 'hijau' }
    }

    return satu.skor > 0 ? { kata: 'Sebagian', warna: 'kuning' } : { kata: 'Salah', warna: 'merah' }
}

// Rincian nilai sebagian PG kompleks, permintaan pemilik produk 13 Desember
// 2026, supaya guru tahu dari mana skornya. Rumusnya di
// PenilaiOtomatis::skorProporsional.
function rincianPgk(satu) {
    if (satu.jenis !== 'pgk' || satu.skor === null || ! satu.pilihan.some((pilih) => pilih.dipilih)) {
        return null
    }

    const kunci = satu.pilihan.filter((pilih) => pilih.benar).length
    const benar = satu.pilihan.filter((pilih) => pilih.dipilih && pilih.benar).length
    const salah = satu.pilihan.filter((pilih) => pilih.dipilih && ! pilih.benar).length
    const angka = (nilai) => String(Number(nilai)).replace('.', ',')

    return `Memilih ${benar} dari ${kunci} kunci · ${salah} pilihan salah · Skor ${angka(satu.skor)} dari ${angka(satu.bobot)}`
}

// Alamat yang sama dengan layar Koreksi esai, supaya batas skor, hitung ulang
// nilai, dan catatan nilai yang sudah dirilis tetap satu pintu.
function simpan(satu) {
    terakhir.value = satu.id

    router.post('/guru/hasil/' + props.paket.id + '/koreksi/' + satu.id, {
        jawaban_id: satu.jawaban_id,
        skor: skorBaru[satu.id],
    }, {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (menyimpan.value = true),
        onFinish: () => (menyimpan.value = false),
    })
}

const salah = (satu) => (terakhir.value === satu.id ? halaman.props.errors.skor : null)

// Pindah ke siswa sebelum atau sesudahnya, permintaan pemilik produk 19
// November 2026. Skor yang sudah diketik tapi belum disimpan ditanyakan
// dulu, karena halaman siswa berikutnya mengosongkannya.
const belumDisimpan = () => props.soal.some((satu) => skorBaru[satu.id] !== '' && Number(skorBaru[satu.id]) !== satu.skor)

async function pindahSiswa(id) {
    if (! id || (belumDisimpan() && ! await tanya('Skor yang belum disimpan dibuang?', { tombol: 'Buang' }))) {
        return
    }

    router.visit('/guru/hasil/' + props.paket.id + '/peserta/' + id)
}

// Panah kiri dan kanan di papan ketik, kecuali selagi mengetik skor atau
// kartu tanya terbuka.
function tanganiTombol(peristiwa) {
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(peristiwa.target.tagName) || pertanyaan.value
        || peristiwa.altKey || peristiwa.ctrlKey || peristiwa.metaKey || peristiwa.shiftKey) {
        return
    }

    if (peristiwa.key === 'ArrowLeft') {
        pindahSiswa(props.urutan.sebelum)
    } else if (peristiwa.key === 'ArrowRight') {
        pindahSiswa(props.urutan.sesudah)
    }
}

onMounted(() => window.addEventListener('keydown', tanganiTombol))
onUnmounted(() => window.removeEventListener('keydown', tanganiTombol))
</script>

<template>
    <Utama atas-judul="Hasil ujian" :judul="peserta.nama" :keterangan="paket.nama + ' · ' + peserta.nomor" lebar="max-w-3xl">
        <template #status>
            <span class="pil">
                <template v-if="peserta.nilai !== null">Nilai {{ peserta.nilai }}</template>
                <template v-else-if="peserta.status === 'dikumpulkan'">Nilai menunggu esai</template>
                <template v-else>Belum mengumpulkan</template>
            </span>
        </template>

        <template #aksi>
            <Link :href="'/guru/hasil/' + paket.id + '/rekap'" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke rekap
            </Link>
        </template>

        <p v-if="peserta.dikumpulkan_oleh" class="mb-3 text-sm text-slate-600">
            Dikumpulkan oleh {{ peserta.dikumpulkan_oleh }}
        </p>

        <ul class="space-y-3">
            <li v-for="(satu, urut) in soal" :key="satu.id" class="kartu">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold">Nomor {{ urut + 1 }}</h2>
                    <Lencana :warna="keadaan(satu).warna">{{ keadaan(satu).kata }}</Lencana>
                </div>
                <p v-if="rincianPgk(satu)" class="mt-1 text-sm text-slate-600 tabular-nums">{{ rincianPgk(satu) }}</p>

                <p class="mt-2 whitespace-pre-line text-base"><TeksRumus :teks="satu.teks" /></p>
                <img
                    v-if="satu.gambar"
                    :src="satu.gambar"
                    alt="Gambar soal"
                    loading="lazy"
                    class="mt-3 max-h-64 rounded-lg border border-slate-200"
                >

                <ul v-if="satu.jenis !== 'esai'" class="mt-3 space-y-2">
                    <li
                        v-for="(pilih, nomor) in satu.pilihan"
                        :key="nomor"
                        class="flex items-start gap-3 rounded-lg border px-3 py-2"
                        :class="! pilih.dipilih
                            ? 'border-slate-200'
                            : pilih.benar ? 'border-emerald-300 bg-emerald-50' : 'border-red-300 bg-red-50'"
                    >
                        <span class="w-5 shrink-0 text-base font-semibold">{{ HURUF[nomor] }}</span>
                        <!-- Di HP lencananya turun ke bawah teks. Kalau di kanan,
                             dua lencana menjepit teks pilihan jadi satu kata per baris. -->
                        <div class="min-w-0 grow sm:flex sm:items-start sm:gap-3">
                            <div class="grow">
                                <p v-if="pilih.teks" class="whitespace-pre-line text-base"><TeksRumus :teks="pilih.teks" /></p>
                                <img v-if="pilih.gambar" :src="pilih.gambar" :alt="'Gambar pilihan ' + HURUF[nomor]" loading="lazy" class="max-h-40 rounded-lg border border-slate-200" :class="{ 'mt-2': pilih.teks }">
                            </div>
                            <p v-if="pilih.dipilih || pilih.benar" class="mt-1 flex flex-wrap gap-1 sm:mt-0 sm:shrink-0">
                                <!-- Pilihan diacak per siswa, jadi huruf di HP siswa
                                     bisa berbeda dengan huruf di kiri baris ini. -->
                                <Lencana v-if="pilih.dipilih" warna="biru">
                                    Jawaban siswa<template v-if="pilih.huruf_siswa"> · {{ pilih.huruf_siswa }} di HP</template>
                                </Lencana>
                                <Lencana v-if="pilih.benar" warna="hijau">Kunci</Lencana>
                            </p>
                        </div>
                    </li>
                </ul>

                <template v-else>
                    <div class="mt-3 rounded-xl bg-slate-50 p-4">
                        <p v-if="satu.teks_jawaban" class="whitespace-pre-line text-base leading-relaxed">
                            {{ satu.teks_jawaban }}
                        </p>
                        <p v-else class="text-base text-slate-600">Tidak ada jawaban.</p>
                    </div>

                    <!-- Esai baru dinilai sesudah semua ruangnya ditutup,
                         keputusan pemilik produk 11 Oktober 2026. -->
                    <p v-if="belumBisaDinilai" class="mt-3 text-base text-slate-600">{{ belumBisaDinilai }}</p>
                    <form v-else-if="satu.jawaban_id" class="mt-3 flex flex-wrap items-end gap-2" @submit.prevent="simpan(satu)">
                        <label class="block">
                            <span class="block text-base font-medium">Skor dari {{ satu.bobot }}</span>
                            <input
                                v-model="skorBaru[satu.id]"
                                type="number"
                                min="0"
                                :max="satu.bobot"
                                step="0.5"
                                class="isian mt-1 w-28"
                                :class="{ 'isian-salah': salah(satu) }"
                            >
                        </label>
                        <button
                            type="submit"
                            class="tombol tombol-sekunder tombol-kecil"
                            :disabled="skorBaru[satu.id] === '' || menyimpan"
                        >
                            Simpan skor
                        </button>
                    </form>
                    <p v-if="salah(satu)" class="mt-1 text-base text-red-700">{{ salah(satu) }}</p>
                    <p v-if="satu.jawaban_id && peserta.dirilis && ! belumBisaDinilai" class="mt-2 text-base text-slate-600">
                        Nilai sudah dirilis. Perubahan skor tercatat permanen.
                    </p>
                </template>
            </li>
        </ul>

        <template v-if="urutan.jumlah > 1" #kaki>
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil shrink-0"
                    aria-label="Siswa sebelumnya"
                    :disabled="! urutan.sebelum"
                    @click="pindahSiswa(urutan.sebelum)"
                >
                    <Ikon nama="kembali" kelas="h-5 w-5 shrink-0" />
                    <span class="sr-only sm:not-sr-only">Sebelumnya</span>
                </button>

                <p class="min-w-0 grow text-center text-sm font-semibold tabular-nums">
                    <template v-if="urutan.ke">Siswa {{ urutan.ke }} dari {{ urutan.jumlah }}</template>
                </p>

                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil shrink-0"
                    aria-label="Siswa berikutnya"
                    :disabled="! urutan.sesudah"
                    @click="pindahSiswa(urutan.sesudah)"
                >
                    <span class="sr-only sm:not-sr-only">Berikutnya</span>
                    <Ikon nama="panah" kelas="h-5 w-5 shrink-0" />
                </button>
            </div>
        </template>
    </Utama>
</template>
