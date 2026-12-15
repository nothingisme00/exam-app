<script setup>
import { Link, router } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import IsianCari from '../../Komponen/IsianCari.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    daftar: { type: Object, required: true },
    saringan: { type: Object, required: true },
    pilihanAksi: { type: Array, required: true },
})

const aksi = ref(props.saringan.aksi ?? '')
const sekolah = ref(props.saringan.sekolah ?? '')

function aturUlang() {
    aksi.value = ''
    sekolah.value = ''
}

watch([aksi, sekolah], () => {
    router.get(
        '/superadmin/jejak',
        { aksi: aksi.value, sekolah: sekolah.value },
        { preserveState: true, replace: true },
    )
})

// Kata kunci teknis diganti kalimat, supaya jejaknya terbaca tanpa perlu
// tahu nama kolom.
const sebutan = {
    sekolah_dibuat: 'Sekolah dibuat',
    sekolah_diubah: 'Keterangan sekolah diubah',
    sekolah_diarsipkan: 'Sekolah diarsipkan',
    sekolah_dipulihkan: 'Sekolah dipulihkan',
    operator_dibuat: 'Akun operator dibuat',
    operator_dimatikan: 'Akun operator dimatikan',
    operator_dinyalakan: 'Akun operator dinyalakan',
    sandi_operator_diganti: 'Kata sandi operator diganti',
    dua_langkah_dinyalakan: 'Kode dari HP dinyalakan',
    kode_cadangan_dibuat: 'Kode cadangan dibuat',
    kode_cadangan_dipakai: 'Kode cadangan dipakai',
    paket_sekolah_diubah: 'Paket sekolah diubah',
    langganan_ditambah: 'Langganan diperpanjang',
    langganan_dibatalkan: 'Periode langganan dibatalkan',
    paket_dibuat: 'Paket dibuat',
    paket_diubah: 'Paket diubah',
    paket_dimatikan: 'Paket dimatikan',
    paket_dihapus: 'Paket dihapus',
    pengaturan_diubah: 'Pengaturan diubah',
    data_diunduh: 'Data sekolah diunduh',
}

function terbaca(kunci) {
    return sebutan[kunci] ?? kunci
}
</script>

<template>
    <Utama judul="Jejak" keterangan="Tidak bisa dihapus" lebar="max-w-4xl">
        <KotakDaftar judul="Catatan" :jumlah="daftar.total" satuan="tindakan" :aktif="aksi !== '' || sekolah !== ''" @atur-ulang="aturUlang">
            <template #saringan>
                <div class="grid gap-x-4 gap-y-3 @xl:grid-cols-2">
                    <IsianCari id="cari-sekolah" v-model="sekolah" label="Nama sekolah" />
                    <div class="min-w-0">
                        <label for="saring-aksi" class="label-kecil">Jenis tindakan</label>
                        <select id="saring-aksi" v-model="aksi" class="isian mt-2">
                            <option value="">Semua</option>
                            <option v-for="satu in pilihanAksi" :key="satu" :value="satu">
                                {{ terbaca(satu) }}
                            </option>
                        </select>
                    </div>
                </div>
            </template>

            <p v-if="daftar.data.length === 0" class="px-4 py-8 text-center text-base text-slate-600 sm:px-5">
                Belum ada yang tercatat.
            </p>

            <DaftarGerak v-else tag="ul" class="divide-y divide-slate-100">
                <li v-for="satu in daftar.data" :key="satu.id" class="px-4 py-3 sm:px-5">
                    <p class="text-base font-semibold">{{ terbaca(satu.aksi) }}</p>
                    <p class="mt-0.5 text-base text-slate-700">{{ satu.keterangan }}</p>
                    <p class="meta mt-1">
                        <span v-for="isi in [satu.waktu, satu.pelaku, satu.sekolah].filter(Boolean)" :key="isi">{{ isi }}</span>
                    </p>
                </li>
            </DaftarGerak>

            <!-- Halamannya dari server, karena catatannya tumbuh terus. -->
            <nav v-if="daftar.links.length > 3" class="flex flex-wrap items-center gap-1 border-t border-slate-200 px-4 py-3 sm:px-5" aria-label="Halaman catatan">
                <template v-for="tautan in daftar.links" :key="tautan.label">
                    <Link
                        v-if="tautan.url"
                        :href="tautan.url"
                        class="tombol-halaman text-sm tabular-nums"
                        :class="[
                            tautan.active ? 'bg-merek-700 font-semibold text-white' : 'text-slate-700 hover:bg-slate-100',
                            /^\d+$/.test(tautan.label) ? '' : 'w-auto px-3',
                        ]"
                        :aria-current="tautan.active ? 'page' : undefined"
                        v-html="tautan.label"
                    />
                </template>
            </nav>
        </KotakDaftar>
    </Utama>
</template>
