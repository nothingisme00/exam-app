<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    paket: { type: Object, required: true },
    asal: { type: Array, required: true },
    // Soal guru ini di paket yang sudah dikunci dan ujiannya belum mulai.
    // Hanya angkanya, isinya tetap disegel.
    tersegel: { type: Number, default: 0 },
})

const JENIS = { pg: 'PG', pgk: 'PG kompleks', esai: 'Esai' }

// Jenjang yang punya soal saja yang ditawarkan. Bawaannya jenjang paket ini,
// karena guru paling sering mengambil dari UAS jenjang yang sama tahun lalu.
const pilihanJenjang = computed(() => {
    const ada = new Map(props.asal.filter((satu) => satu.tingkat).map((satu) => [satu.tingkat, satu.jenjang]))

    return [...ada].sort(([a], [b]) => a - b).map(([nilai, nama]) => ({ nilai, nama }))
})

const jenjang = ref(pilihanJenjang.value.some((satu) => satu.nilai === props.paket.tingkat) ? props.paket.tingkat : null)
const tampil = computed(() => props.asal.filter((satu) => jenjang.value === null || satu.tingkat === jenjang.value))

const isian = useForm({ soal: [] })

const semuaTerpilih = (asal) => asal.soal.every((soal) => isian.soal.includes(soal.id))

function pilihSemua(asal) {
    const id = asal.soal.map((soal) => soal.id)

    isian.soal = semuaTerpilih(asal)
        ? isian.soal.filter((satu) => ! id.includes(satu))
        : [...new Set([...isian.soal, ...id])]
}

function ambil() {
    if (isian.soal.length && ! isian.processing) {
        isian.post('/guru/paket/' + props.paket.id + '/bank')
    }
}
</script>

<template>
    <Utama judul="Ambil dari bank" :keterangan="paket.nama" lebar="max-w-4xl">
        <Link :href="'/guru/paket/' + paket.id" class="tombol tombol-sekunder tombol-kecil mb-2">Kembali ke soal</Link>

        <!-- Dulu bank kosong selalu menulis belum ada soal, padahal soalnya
             ada dan hanya disegel, dan guru mengira soalnya hilang. Kalimatnya
             sengaja sependek ini atas permintaan pemilik produk. -->
        <Kosong v-if="! asal.length && tersegel" :judul="tersegel + ' soal masih disegel'" ikon="paket">
            Bisa diambil setelah ujiannya dimulai.
        </Kosong>

        <Kosong v-else-if="! asal.length" judul="Belum ada soal Anda di paket lain" ikon="paket" />

        <template v-else>
            <p v-if="tersegel" class="mb-3 text-base text-slate-600">{{ tersegel }} soal lain disegel sampai ujiannya dimulai.</p>

            <div class="flex flex-wrap gap-2" role="group" aria-label="Jenjang">
                <button
                    v-for="satu in [{ nilai: null, nama: 'Semua' }, ...pilihanJenjang]"
                    :key="satu.nilai ?? 'semua'"
                    type="button"
                    class="tombol tombol-kecil tombol-pil"
                    :class="jenjang === satu.nilai ? 'tombol-utama' : 'tombol-sekunder'"
                    :aria-pressed="jenjang === satu.nilai"
                    @click="jenjang = satu.nilai"
                >
                    {{ satu.nama }}
                </button>
            </div>

            <p v-if="isian.errors.soal" class="mt-3 text-base text-red-700">{{ isian.errors.soal }}</p>

            <Kosong v-if="! tampil.length" class="mt-4" judul="Tidak ada soal di jenjang ini" ikon="paket" />

            <div class="mt-4 space-y-3">
                <details v-for="(satu, urut) in tampil" :key="satu.id" class="kartu" :open="urut === 0">
                    <summary class="cursor-pointer list-none">
                        <p class="text-base font-semibold">{{ satu.nama }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ [satu.jenjang, satu.tahun, satu.soal.length + ' soal'].filter(Boolean).join(' · ') }}
                        </p>
                    </summary>

                    <label class="mt-4 flex min-h-11 cursor-pointer items-center gap-3 border-b border-slate-200 pb-3">
                        <input
                            type="checkbox"
                            class="h-5 w-5 accent-merek-700"
                            :checked="semuaTerpilih(satu)"
                            @change="pilihSemua(satu)"
                        >
                        <span class="text-base font-medium">Pilih semua</span>
                    </label>

                    <ul>
                        <li v-for="soal in satu.soal" :key="soal.id">
                            <label class="flex cursor-pointer items-start gap-3 py-3">
                                <input
                                    v-model="isian.soal"
                                    type="checkbox"
                                    :value="soal.id"
                                    class="mt-0.5 h-5 w-5 shrink-0 accent-merek-700"
                                >
                                <span class="min-w-0">
                                    <span class="line-clamp-2 text-base">{{ soal.teks }}</span>
                                    <span class="mt-1 flex flex-wrap gap-1.5">
                                        <Lencana>{{ JENIS[soal.jenis] }}</Lencana>
                                        <Lencana v-if="soal.cerita" warna="biru">Cerita</Lencana>
                                        <Lencana v-if="soal.gambar">Gambar</Lencana>
                                        <Lencana v-if="soal.sudah_ada" warna="kuning">Sudah ada</Lencana>
                                    </span>
                                </span>
                            </label>
                        </li>
                    </ul>
                </details>
            </div>
        </template>

        <template v-if="asal.length" #kaki>
            <div class="flex items-center justify-between gap-4">
                <p class="text-base font-semibold">{{ isian.soal.length }} soal dipilih</p>
                <button
                    type="button"
                    class="tombol tombol-utama"
                    :disabled="! isian.soal.length || isian.processing"
                    @click="ambil"
                >
                    Ambil {{ isian.soal.length || '' }} soal
                </button>
            </div>
        </template>
    </Utama>
</template>
