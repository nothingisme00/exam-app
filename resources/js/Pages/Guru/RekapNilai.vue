<script setup>
import { Link, router } from '@inertiajs/vue3'
import { ref } from 'vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'
import { tulisKeluar } from '../../ujian/kunci.js'

const props = defineProps({
    paket: { type: Object, required: true },
    rekap: { type: Array, required: true },
    ringkasan: { type: Object, required: true },
    butir: { type: Array, required: true },
    perBab: { type: Array, required: true },
    pesertaCukup: { type: Boolean, required: true },
    pesertaMinimal: { type: Number, required: true },
    jumlahPerluDiperiksa: { type: Number, required: true },
    esaiBelumDikoreksi: { type: Number, required: true },
    jawabanDibuang: { type: Boolean, default: false },
})

const HURUF = ['A', 'B', 'C', 'D', 'E']

const tab = ref('nilai')
const perbaikan = ref(null)
const kunciBaru = ref([])

function bukaPerbaikan(satu) {
    perbaikan.value = perbaikan.value === satu.soal_id ? null : satu.soal_id
    kunciBaru.value = satu.sebaran
        .map((pilih, urut) => (pilih.benar ? urut : null))
        .filter((urut) => urut !== null)
}

function simpanKunci(satu) {
    router.post('/guru/hasil/' + props.paket.id + '/perbaiki-kunci', {
        soal_id: satu.soal_id,
        pilihan_id: kunciBaru.value.map((urut) => satu.sebaran[urut].id),
    }, { preserveScroll: true, onSuccess: () => (perbaikan.value = null) })
}
</script>

<template>
    <Utama
        :judul="paket.nama"
        :keterangan="paket.mapel + ' · ' + sebutUjian(paket.jenis_ujian)"
        lebar="max-w-5xl"
    >
        <template #aksi>
            <Link href="/guru/hasil" class="tombol tombol-sekunder tombol-kecil">Kembali ke hasil</Link>
        </template>

        <div class="flex gap-2">
            <button
                v-for="satu in [{ nilai: 'nilai', kata: 'Rekap nilai' }, { nilai: 'butir', kata: 'Analisis butir soal' }]"
                :key="satu.nilai"
                type="button"
                class="tombol tombol-kecil tombol-pil"
                :class="tab === satu.nilai ? 'tombol-utama' : 'tombol-sekunder'"
                @click="tab = satu.nilai"
            >
                {{ satu.kata }}
            </button>
        </div>

        <template v-if="tab === 'nilai'">
            <div class="kartu mt-4 sm:flex sm:items-center sm:gap-4">
                <div class="grow">
                    <p class="text-2xl font-semibold">
                        Rata rata {{ ringkasan.rata_rata ?? 'belum ada' }}
                    </p>
                    <p class="mt-1 text-base text-slate-600">
                        {{ ringkasan.sudah_dinilai }} dari {{ ringkasan.peserta }} peserta sudah punya nilai
                        <template v-if="esaiBelumDikoreksi > 0">
                            · {{ esaiBelumDikoreksi }} jawaban esai menunggu koreksi
                        </template>
                    </p>
                </div>

                <a
                    :href="'/guru/hasil/' + paket.id + '/unduh'"
                    class="tombol tombol-sekunder tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                >
                    Unduh rekap Excel
                </a>
            </div>

            <p class="mt-2 text-base text-slate-600">
                Berkas impor e-Rapor belum bisa dibuat karena templatenya belum ada.
                Mintalah berkas itu ke bagian kurikulum.
            </p>

            <!-- Paket yang belum punya peserta tidak menggambar daftar kosong,
                 yang tampil sebagai garis abu yang berdiri sendiri. -->
            <ul v-if="rekap.length" class="daftar mt-4">
                <li v-for="satu in rekap" :key="satu.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-base font-semibold">{{ satu.nama }}</p>
                            <!-- Nilainya dihitung sama, hanya diberi tanda,
                                 keputusan pemilik produk 5 Oktober 2026. -->
                            <Lencana v-if="satu.dari_rumah" warna="netral">Dari rumah</Lencana>
                            <Lencana v-if="satu.jumlah_keluar" warna="netral">
                                {{ tulisKeluar(satu.jumlah_keluar, satu.detik_keluar ?? 0) }}
                            </Lencana>
                            <Lencana v-if="satu.buka_kode" warna="netral">
                                Dibuka dengan kode {{ satu.buka_kode }} kali
                            </Lencana>
                            <Lencana v-if="satu.pernah_dibuka_kembali" warna="kuning">
                                Pernah dibuka kembali
                            </Lencana>
                            <Lencana v-if="satu.dikumpulkan_oleh" warna="netral">
                                Dikumpulkan oleh {{ satu.dikumpulkan_oleh }}
                            </Lencana>
                            <Lencana v-if="satu.status !== 'dikumpulkan'" warna="netral">
                                Belum mengumpulkan
                            </Lencana>
                        </div>
                        <p class="mt-1 text-base text-slate-600">
                            {{ satu.nomor_induk ?? satu.identitas }}
                            <template v-if="! jawabanDibuang"> · {{ satu.jumlah_benar }} soal benar</template>
                            <template v-if="satu.lama_menit !== null"> · {{ satu.lama_menit }} menit</template>
                        </p>
                    </div>

                    <p class="mt-2 text-2xl font-semibold tabular-nums sm:mt-0 sm:shrink-0">
                        {{ satu.nilai ?? '-' }}
                    </p>
                </li>
            </ul>

            <div v-if="perBab.length && ! jawabanDibuang" class="kartu mt-4">
                <h2 class="text-lg font-semibold">Rekap per bab</h2>
                <ul class="mt-3 divide-y divide-slate-200">
                    <li v-for="satu in perBab" :key="satu.bab" class="flex items-center gap-4 py-2">
                        <span class="grow text-base">{{ satu.bab }}</span>
                        <span class="text-base text-slate-600">{{ satu.jumlah_soal }} soal</span>
                        <span class="w-20 text-right text-base font-semibold tabular-nums">
                            {{ satu.rata_benar_persen }}%
                        </span>
                    </li>
                </ul>
            </div>
        </template>

        <template v-else-if="jawabanDibuang">
            <p class="kartu mt-4 text-base text-slate-600">
                Jawaban mentah ujian ini sudah dibuang, jadi analisis butir soalnya tidak
                bisa dihitung lagi. Nilai dan rekapnya tetap ada.
            </p>
        </template>

        <template v-else>
            <div
                v-if="jumlahPerluDiperiksa > 0"
                class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4"
            >
                <p class="text-base font-semibold text-red-800">
                    {{ jumlahPerluDiperiksa }} soal perlu Anda periksa sebelum nilai dirilis
                </p>
                <p class="mt-1 text-base text-red-800">
                    Daya bedanya negatif atau hampir tidak ada yang benar, yang biasanya
                    berarti kunci jawabannya salah ketik.
                </p>
            </div>

            <p
                v-if="! pesertaCukup"
                class="mt-4 rounded-xl border border-slate-300 bg-slate-100 px-4 py-3 text-base"
            >
                Peserta belum cukup untuk menghitung daya beda. Perlu paling sedikit
                {{ pesertaMinimal }} peserta.
            </p>

            <ul class="mt-4 space-y-3">
                <li
                    v-for="(satu, urut) in butir"
                    :key="satu.soal_id"
                    class="rounded-xl border bg-white p-4 sm:p-6"
                    :class="satu.perlu_diperiksa ? 'border-red-300' : 'border-slate-200'"
                >
                    <div class="flex items-start gap-3">
                        <span class="text-base font-semibold text-slate-600">{{ urut + 1 }}.</span>
                        <p class="line-clamp-2 grow text-base">{{ satu.teks }}</p>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <p class="text-base">
                                <span class="text-lg font-semibold tabular-nums">{{ satu.kesukaran }}</span>
                                · {{ satu.label_kesukaran }}
                            </p>
                            <p class="mt-1 text-base text-slate-600">{{ satu.saran_kesukaran }}</p>
                        </div>

                        <div v-if="satu.daya_beda !== null" class="rounded-lg bg-slate-50 p-3">
                            <p class="text-base">
                                <span
                                    class="text-lg font-semibold tabular-nums"
                                    :class="satu.daya_beda < 0 ? 'text-red-700' : ''"
                                >{{ satu.daya_beda }}</span>
                                · {{ satu.label_daya_beda }}
                            </p>
                            <p class="mt-1 text-base text-slate-600">{{ satu.saran_daya_beda }}</p>
                        </div>
                    </div>

                    <ul v-if="satu.sebaran.length" class="mt-3 space-y-2">
                        <li v-for="(pilih, nomor) in satu.sebaran" :key="nomor" class="flex items-center gap-3">
                            <span
                                class="w-6 shrink-0 text-base font-semibold"
                                :class="pilih.benar ? 'text-emerald-700' : 'text-slate-600'"
                            >{{ HURUF[nomor] }}</span>

                            <span class="h-3 grow overflow-hidden rounded-full bg-slate-100">
                                <span
                                    class="block h-full"
                                    :class="pilih.benar ? 'bg-emerald-600' : 'bg-slate-400'"
                                    :style="{ width: pilih.persen + '%' }"
                                ></span>
                            </span>

                            <span class="w-14 shrink-0 text-right text-base tabular-nums">
                                {{ pilih.persen }}%
                            </span>

                            <span v-if="pilih.tidak_berfungsi" class="shrink-0 text-base text-slate-600">
                                pengecoh tidak berfungsi
                            </span>
                        </li>
                    </ul>

                    <div v-if="satu.jenis !== 'esai'" class="mt-3">
                        <button
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            @click="bukaPerbaikan(satu)"
                        >
                            Perbaiki kunci
                        </button>
                    </div>

                    <div v-if="perbaikan === satu.soal_id" class="mt-3 rounded-xl border border-slate-200 p-4">
                        <p class="text-base font-medium">Tandai jawaban yang benar</p>
                        <p class="mt-1 text-base text-slate-600">
                            Nilai seluruh peserta dihitung ulang, dan perubahannya tercatat permanen.
                        </p>

                        <ul class="mt-3 space-y-2">
                            <li v-for="(pilih, nomor) in satu.sebaran" :key="nomor">
                                <label class="flex items-center gap-3">
                                    <input
                                        v-model="kunciBaru"
                                        type="checkbox"
                                        :value="nomor"
                                        class="h-5 w-5"
                                    >
                                    <span class="text-base">{{ HURUF[nomor] }}. {{ pilih.teks }}</span>
                                </label>
                            </li>
                        </ul>

                        <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                            <button
                                type="button"
                                class="tombol tombol-utama"
                                :disabled="kunciBaru.length === 0"
                                @click="simpanKunci(satu)"
                            >
                                Simpan kunci dan hitung ulang
                            </button>
                            <button type="button" class="tombol tombol-sekunder" @click="perbaikan = null">
                                Batal
                            </button>
                        </div>
                    </div>
                </li>
            </ul>
        </template>
    </Utama>
</template>
