<script setup>
import { Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kalender from '../../Komponen/Kalender.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    pekerjaan: { type: Array, default: () => [] },
    tanggal: { type: Array, default: () => [] },
    pesanOperator: { type: String, default: '' },
})

// Guru tidak punya tahapan berurutan seperti operator, karena paketnya bisa
// beberapa mapel yang keadaannya berbeda beda. Yang dia butuhkan
// daftar pekerjaan, sesuai PRD bagian 11.5.
//
// Yang paling atas mendapat tombol utama dan kotaknya disorot, sama seperti
// tahap yang sedang berjalan di layar operator.
const SEBUTAN = {
    dikembalikan: { kata: 'Perlu diperbaiki', warna: 'merah' },
    koreksi: { kata: 'Menunggu koreksi', warna: 'biru' },
    setoran: { kata: 'Batas pengumpulan', warna: 'kuning' },
    buat_paket: { kata: 'Batas pengumpulan', warna: 'kuning' },
}

const nama = computed(() => usePage().props.pengguna.nama)
const jumlah = computed(() => props.pekerjaan.length)
</script>

<template>
    <Utama :judul="'Halo, ' + nama">
        <template #status>
            <span class="pil">
                {{ jumlah === 0 ? 'Tidak ada tagihan' : jumlah + ' perlu dikerjakan' }}
            </span>
        </template>

        <!-- Pesan dari operator sekolah, misalnya tenggat atau rapat. Warnanya
             mengikuti warna sekolah, beda dengan pengumuman pengelola
             aplikasi yang selalu biru. -->
        <p
            v-if="pesanOperator"
            class="mb-6 rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base whitespace-pre-line text-merek-900"
        >
            {{ pesanOperator }}
        </p>

        <Kosong v-if="jumlah === 0" judul="Tidak ada yang perlu dikerjakan" beres>
            <template #aksi>
                <Link href="/guru/paket/baru" class="tombol tombol-utama">
                    <Ikon nama="tambah" kelas="h-5 w-5" />
                    Buat paket soal
                </Link>
            </template>
        </Kosong>

        <ul v-else class="space-y-4">
            <li
                v-for="(satu, urut) in pekerjaan"
                :key="urut"
                class="rounded-2xl border p-4 sm:p-5"
                :class="urut === 0
                    ? 'border-merek-200 bg-merek-50'
                    : 'border-slate-200/80 bg-white'"
            >
                <div class="sm:flex sm:items-start sm:gap-4">
                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <h2 class="text-base font-semibold">{{ satu.judul }}</h2>
                            <Lencana :warna="SEBUTAN[satu.jenis].warna">{{ SEBUTAN[satu.jenis].kata }}</Lencana>
                        </div>

                        <p v-if="satu.jenis === 'setoran' || satu.jenis === 'buat_paket'" class="mt-1 text-base text-slate-600">
                            <template v-if="satu.jenis === 'setoran'">Baru {{ satu.terkumpul }} dari {{ satu.diminta }} soal</template>
                            <template v-else>Belum ada paket · {{ satu.diminta }} soal</template>
                            <template v-if="satu.tenggat">
                                · batas {{ satu.tenggat }}
                                <template v-if="satu.sisa_hari >= 0"> · sisa {{ satu.sisa_hari }} hari</template>
                                <template v-else> · sudah lewat {{ -satu.sisa_hari }} hari</template>
                            </template>
                        </p>

                        <p v-else-if="satu.jenis === 'koreksi'" class="mt-1 text-base text-slate-600">
                            {{ satu.paket }}
                        </p>

                        <p v-else class="mt-1 text-base whitespace-pre-line text-red-800">
                            {{ satu.catatan }}
                        </p>
                    </div>

                    <Link
                        :href="satu.alamat"
                        class="tombol tombol-kecil mt-3 sm:mt-0 sm:shrink-0"
                        :class="urut === 0 ? 'tombol-utama' : 'tombol-sekunder'"
                    >
                        {{ satu.tombol }}
                    </Link>
                </div>
            </li>
        </ul>

        <template #samping>
            <Kalender :tanggal="tanggal" />
        </template>
    </Utama>
</template>
