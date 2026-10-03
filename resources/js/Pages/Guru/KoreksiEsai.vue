<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    paket: { type: Object, required: true },
    soal: { type: Object, required: true },
    daftarEsai: { type: Array, required: true },
    jawaban: { type: Array, required: true },
})

const nomor = ref(props.jawaban.findIndex((satu) => satu.skor === null))
const skor = ref('')
const menyimpan = ref(false)

const sekarang = computed(() => props.jawaban[nomor.value] ?? null)
const sudahDinilai = computed(() => props.jawaban.filter((satu) => satu.skor !== null).length)
const selesai = computed(() => nomor.value === -1 || nomor.value >= props.jawaban.length)

const rataRata = computed(() => {
    const dinilai = props.jawaban.filter((satu) => satu.skor !== null)

    return dinilai.length
        ? (dinilai.reduce((jumlah, satu) => jumlah + satu.skor, 0) / dinilai.length).toFixed(2)
        : '0'
})

const tombolSkor = computed(() => {
    const batas = Math.min(props.soal.bobot, 10)

    return Array.from({ length: batas + 1 }, (satu, urut) => urut)
})

function pindah(arah) {
    const tujuan = nomor.value + arah

    if (tujuan >= 0 && tujuan < props.jawaban.length) {
        nomor.value = tujuan
        skor.value = props.jawaban[tujuan].skor ?? ''
    }
}

function beriSkor(nilai) {
    if (menyimpan.value || ! sekarang.value) {
        return
    }

    menyimpan.value = true

    router.post('/guru/hasil/' + props.paket.id + '/koreksi/' + props.soal.id, {
        jawaban_id: sekarang.value.id,
        skor: nilai,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            const berikutnya = props.jawaban.findIndex((satu) => satu.skor === null)

            nomor.value = berikutnya
            skor.value = ''
        },
        onFinish: () => (menyimpan.value = false),
    })
}

// Menekan angka di papan ketik langsung memberi skor dan pindah ke jawaban
// berikutnya. Guru mengoreksi dua ratus jawaban berturut turut.
function tanganiTombol(peristiwa) {
    if (peristiwa.target.tagName === 'INPUT' || selesai.value) {
        return
    }

    const angka = Number(peristiwa.key)

    if (Number.isInteger(angka) && angka <= props.soal.bobot) {
        beriSkor(angka)
    }
}

onMounted(() => window.addEventListener('keydown', tanganiTombol))
onUnmounted(() => window.removeEventListener('keydown', tanganiTombol))
</script>

<template>
    <Utama :judul="'Koreksi esai'" :keterangan="paket.nama" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/guru/hasil" class="tombol tombol-sekunder tombol-kecil">Kembali ke hasil</Link>
        </template>

        <div class="kartu">
            <p class="whitespace-pre-line text-base">{{ soal.teks }}</p>
            <p class="mt-2 text-base text-slate-600">Skor maksimal {{ soal.bobot }}</p>

            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                <div
                    class="h-full bg-emerald-600"
                    :style="{ width: (jawaban.length ? (sudahDinilai / jawaban.length) * 100 : 0) + '%' }"
                ></div>
            </div>
            <p class="mt-1 text-base text-slate-600">
                {{ sudahDinilai }} dari {{ jawaban.length }} jawaban sudah dinilai
            </p>
        </div>

        <Kosong v-if="jawaban.length === 0" class="mt-4" judul="Belum ada jawaban" ikon="paket">
            Koreksi bisa dimulai setelah siswa mengumpulkan.
        </Kosong>

        <Kosong v-else-if="selesai" class="mt-4" judul="Semua jawaban soal ini sudah dinilai" beres>
            Rata rata skornya {{ rataRata }} dari {{ soal.bobot }}.

            <template #aksi>
                <Link
                    v-for="lain in daftarEsai.filter((satu) => satu.id !== soal.id && satu.belum > 0)"
                    :key="lain.id"
                    :href="'/guru/hasil/' + paket.id + '/koreksi/' + lain.id"
                    class="tombol tombol-utama tombol-kecil"
                >
                    Lanjut ke soal berikutnya
                </Link>
                <Link href="/guru/hasil" class="tombol tombol-sekunder tombol-kecil">Kembali ke hasil</Link>
            </template>
        </Kosong>

        <template v-else>
            <div class="kartu mt-4">
                <p class="text-base font-semibold">{{ sekarang.sebutan }}</p>

                <div class="mt-2 rounded-xl bg-slate-50 p-4">
                    <p v-if="sekarang.teks" class="whitespace-pre-line text-base leading-relaxed">
                        {{ sekarang.teks }}
                    </p>
                    <p v-else class="text-base text-slate-600">
                        Tidak ada jawaban. Beri skor nol supaya nilainya bisa dihitung.
                    </p>
                </div>
            </div>

            <div class="kartu mt-4">
                <p class="text-base font-medium">Beri skor</p>
                <p class="mt-1 text-base text-slate-600">
                    <span class="sm:hidden">Ketuk skornya, jawaban berikutnya langsung muncul.</span>
                    <span class="hidden sm:inline">Menekan angka di papan ketik langsung memberi skor dan pindah ke jawaban berikutnya.</span>
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        v-for="angka in tombolSkor"
                        :key="angka"
                        type="button"
                        class="h-14 w-14 rounded-full border border-slate-300 bg-white text-lg font-semibold"
                        :disabled="menyimpan"
                        @click="beriSkor(angka)"
                    >
                        {{ angka }}
                    </button>
                </div>

                <div class="mt-4 flex flex-wrap items-end gap-2">
                    <label class="block">
                        <span class="block text-base font-medium">Skor lain</span>
                        <input
                            v-model="skor"
                            type="number"
                            min="0"
                            :max="soal.bobot"
                            step="0.5"
                            class="isian mt-1 w-28"
                        >
                    </label>
                    <button
                        type="button"
                        class="tombol tombol-utama"
                        :disabled="skor === '' || menyimpan"
                        @click="beriSkor(Number(skor))"
                    >
                        Simpan dan lanjut
                    </button>
                </div>

                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :disabled="nomor === 0"
                        @click="pindah(-1)"
                    >
                        Jawaban sebelumnya
                    </button>
                    <button
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :disabled="nomor >= jawaban.length - 1"
                        @click="pindah(1)"
                    >
                        Lewati dulu
                    </button>
                </div>
            </div>
        </template>

        <div v-if="daftarEsai.length > 1" class="kartu mt-4">
            <p class="text-base font-medium">Soal esai di paket ini</p>
            <ul class="mt-2 space-y-2">
                <li v-for="satu in daftarEsai" :key="satu.id">
                    <Link
                        :href="'/guru/hasil/' + paket.id + '/koreksi/' + satu.id"
                        class="block rounded-lg border px-3 py-2 text-base"
                        :class="satu.id === soal.id ? 'border-merek-700 bg-merek-50' : 'border-slate-200'"
                    >
                        <span class="line-clamp-1">{{ satu.teks }}</span>
                        <span class="text-base text-slate-600">
                            {{ satu.belum === 0 ? 'Sudah selesai' : satu.belum + ' menunggu' }}
                        </span>
                    </Link>
                </li>
            </ul>
        </div>
    </Utama>
</template>
