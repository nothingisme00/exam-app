<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { sebutUjian } from '../../sebutan.js'

const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    periode: { type: Object, default: null },
    jenisUjian: { type: Array, required: true },
    tagihan: { type: Array, required: true },
    ringkasan: { type: Object, required: true },
})

const terbuka = ref(props.periode === null)

const isian = useForm({
    jenis_ujian: props.periode?.jenis_ujian ?? 'UAS',
    tenggat: props.periode?.tenggat ?? '',
})

const LENCANA = {
    belum: { warna: 'merah', kata: 'Belum setor' },
    sebagian: { warna: 'kuning', kata: 'Sebagian' },
    sudah: { warna: 'hijau', kata: 'Sudah setor' },
}

const WARNA_BATANG = { belum: 'bg-red-500', sebagian: 'bg-amber-500', sudah: 'bg-merek-700' }

// Minimal nol berarti belum ada target, jadi batangnya dianggap penuh.
function persen(jumlah, target) {
    return target > 0 ? Math.min(100, Math.round((jumlah / target) * 100)) : 100
}

function simpan() {
    isian.post('/operator/setoran', { onSuccess: () => (terbuka.value = false) })
}
</script>

<template>
    <Utama
        judul="Setoran soal"
        :keterangan="periode ? sebutUjian(periode.jenis_ujian) + ' · tenggat ' + periode.tenggat_terbaca : ''"
        lebar="max-w-4xl"
    >
        <template v-if="tahunAjaran" #aksi>
            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="terbuka = ! terbuka">
                {{ periode ? 'Ubah tenggat' : 'Tetapkan tenggat' }}
            </button>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Atur tahun ajaran dulu" ikon="tahun">
            <template #aksi>
                <Link href="/operator/tahun-ajaran" class="tombol tombol-sekunder">Tahun ajaran</Link>
            </template>
        </Kosong>

        <template v-else>
            <div v-if="periode" class="kartu mb-4">
                <p class="text-2xl font-semibold">
                    {{ ringkasan.sudah }} dari {{ ringkasan.semua }} paket lengkap
                </p>
                <div
                    v-if="ringkasan.semua"
                    class="mt-3 h-3 overflow-hidden rounded-full bg-slate-100"
                    role="progressbar"
                    :aria-valuenow="ringkasan.sudah"
                    aria-valuemin="0"
                    :aria-valuemax="ringkasan.semua"
                >
                    <div
                        class="h-full rounded-full bg-merek-700 transition-[width] duration-500"
                        :style="{ width: persen(ringkasan.sudah, ringkasan.semua) + '%' }"
                    />
                </div>
                <p class="mt-1 text-base" :class="periode.sisa_hari < 0 ? 'text-red-700' : 'text-slate-600'">
                    <template v-if="periode.sisa_hari > 0">Sisa {{ periode.sisa_hari }} hari</template>
                    <template v-else-if="periode.sisa_hari === 0">Tenggat hari ini</template>
                    <template v-else>Lewat {{ -periode.sisa_hari }} hari</template>
                </p>
            </div>

            <form v-if="terbuka" class="kartu mb-4 space-y-4" @submit.prevent="simpan">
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

                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan tenggat
                </button>
            </form>

            <Kosong v-if="tagihan.length === 0" judul="Belum ada paket bertarget" ikon="setoran">
                Target soal diisi di halaman periksa paket.
            </Kosong>

            <ul v-else class="daftar">
                <li v-for="(satu, nomor) in tagihan" :key="nomor" class="p-4 sm:flex sm:items-center sm:gap-4">
                    <div class="min-w-0 grow">
                        <p class="text-base font-semibold">{{ satu.guru }}</p>
                        <p class="mt-1 text-base text-slate-600">{{ satu.mapel }} · {{ satu.paket }}</p>
                        <div class="mt-2 flex items-center gap-3">
                            <div
                                class="h-2 grow overflow-hidden rounded-full bg-slate-100"
                                role="progressbar"
                                :aria-label="satu.guru + ', ' + satu.mapel"
                                :aria-valuenow="satu.jumlah_soal"
                                aria-valuemin="0"
                                :aria-valuemax="satu.minimal"
                            >
                                <div
                                    class="h-full rounded-full transition-[width] duration-500"
                                    :class="WARNA_BATANG[satu.status]"
                                    :style="{ width: persen(satu.jumlah_soal, satu.minimal) + '%' }"
                                />
                            </div>
                            <span class="shrink-0 text-base tabular-nums text-slate-700">
                                {{ satu.jumlah_soal }}/{{ satu.minimal }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-2 sm:mt-0 sm:shrink-0">
                        <Lencana :warna="LENCANA[satu.status].warna">{{ LENCANA[satu.status].kata }}</Lencana>
                    </div>
                </li>
            </ul>
        </template>
    </Utama>
</template>
