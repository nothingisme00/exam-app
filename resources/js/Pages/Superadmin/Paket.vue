<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'
import DaftarGerak from '../../Komponen/DaftarGerak.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import KotakDaftar from '../../Komponen/KotakDaftar.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'

defineProps({
    daftar: { type: Array, required: true },
})

const terbuka = ref(false)
const sunting = ref(null)

const isian = useForm({
    nama: '',
    harga: 0,
    lama_bulan: 6,
    batas_siswa: null,
    batas_guru: null,
    keterangan: '',
    aktif: true,
})

function rupiah(angka) {
    return 'Rp ' + Number(angka ?? 0).toLocaleString('id-ID')
}

function buka(satu = null) {
    sunting.value = satu
    terbuka.value = true

    isian.clearErrors()
    isian.nama = satu?.nama ?? ''
    isian.harga = satu?.harga ?? 0
    isian.lama_bulan = satu?.lama_bulan ?? 6
    isian.batas_siswa = satu?.batas_siswa ?? null
    isian.batas_guru = satu?.batas_guru ?? null
    isian.keterangan = satu?.keterangan ?? ''
    isian.aktif = satu?.aktif ?? true
}

function tutup() {
    terbuka.value = false
    sunting.value = null
    isian.clearErrors()
}

function simpan() {
    const sesudah = { onSuccess: tutup, preserveScroll: true }

    sunting.value
        ? isian.put('/superadmin/paket/' + sunting.value.id, sesudah)
        : isian.post('/superadmin/paket', sesudah)
}

// Paket yang sudah pernah dipakai tidak dihapus server, hanya berhenti
// ditawarkan, jadi tulisan tombol dan konfirmasinya ikut jujur.
async function hapus(satu) {
    const pesan = satu.bisa_dihapus
        ? 'Hapus paket ' + satu.nama + '?'
        : 'Berhenti tawarkan ' + satu.nama + '? Sekolah yang sudah memakainya tetap bisa membayar.'

    if (await tanya(pesan, { tombol: satu.bisa_dihapus ? 'Hapus' : 'Berhenti tawarkan', bahaya: satu.bisa_dihapus })) {
        router.delete('/superadmin/paket/' + satu.id, { preserveScroll: true })
    }
}
</script>

<template>
    <Utama judul="Paket langganan" lebar="max-w-4xl">
        <template #aksi>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="buka()">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah paket
            </button>
        </template>

        <form v-if="terbuka" class="kartu mb-6 space-y-4" @submit.prevent="simpan">
            <h2 class="text-lg font-semibold">{{ sunting ? 'Ubah paket' : 'Paket baru' }}</h2>

            <Isian v-slot="{ id }" label="Nama paket" :kesalahan="isian.errors.nama">
                <input :id="id" v-model="isian.nama" type="text" placeholder="Semester" class="isian mt-2">
            </Isian>

            <div class="grid gap-4 sm:grid-cols-2">
                <Isian v-slot="{ id }" label="Harga" :kesalahan="isian.errors.harga">
                    <input :id="id" v-model.number="isian.harga" type="number" min="0" class="isian mt-2">
                    <p class="mt-1 text-sm text-slate-600 tabular-nums">{{ rupiah(isian.harga) }}</p>
                </Isian>

                <Isian v-slot="{ id }" label="Lama bulan" :kesalahan="isian.errors.lama_bulan">
                    <input :id="id" v-model.number="isian.lama_bulan" type="number" min="1" class="isian mt-2">
                </Isian>

                <Isian v-slot="{ id }" label="Batas siswa" :kesalahan="isian.errors.batas_siswa">
                    <input :id="id" v-model.number="isian.batas_siswa" type="number" min="1" placeholder="Tanpa batas" class="isian mt-2">
                </Isian>

                <Isian v-slot="{ id }" label="Batas guru" :kesalahan="isian.errors.batas_guru">
                    <input :id="id" v-model.number="isian.batas_guru" type="number" min="1" placeholder="Tanpa batas" class="isian mt-2">
                </Isian>
            </div>

            <Isian v-slot="{ id }" label="Keterangan" :kesalahan="isian.errors.keterangan">
                <textarea :id="id" v-model="isian.keterangan" rows="2" placeholder="Tidak wajib" class="isian mt-2" />
            </Isian>

            <label class="flex min-h-12 items-center gap-3">
                <input v-model="isian.aktif" type="checkbox" role="switch" class="sakelar">
                <span class="text-base">Ditawarkan ke sekolah baru</span>
            </label>

            <div class="flex gap-3">
                <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                    Simpan
                </button>
                <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
            </div>
        </form>

        <Kosong v-if="daftar.length === 0" judul="Belum ada paket" ikon="langganan" />

        <KotakDaftar v-else judul="Daftar paket" :jumlah="daftar.length" satuan="paket">
            <DaftarGerak tag="ul" class="divide-y divide-slate-100">
                <li v-for="satu in daftar" :key="satu.id" class="px-4 py-4 sm:px-5">
                    <div class="sm:flex sm:items-start sm:gap-4">
                        <div class="min-w-0 grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ satu.nama }}</p>
                                <Lencana v-if="! satu.aktif" warna="netral">Tidak ditawarkan</Lencana>
                            </div>

                            <p class="mt-1 text-base text-slate-700 tabular-nums">
                                {{ rupiah(satu.harga) }} / {{ satu.lama_bulan }} bulan
                            </p>

                            <p class="mt-1 text-sm text-slate-600">
                                {{ satu.batas_siswa ? 'Sampai ' + satu.batas_siswa + ' siswa' : 'Tanpa batas siswa' }}
                                <template v-if="satu.batas_guru"> · sampai {{ satu.batas_guru }} guru</template>
                                · {{ satu.jumlah_sekolah }} sekolah
                            </p>

                            <p v-if="satu.keterangan" class="mt-1 text-sm text-slate-600">
                                {{ satu.keterangan }}
                            </p>
                        </div>

                        <div class="mt-3 flex gap-2 sm:mt-0 sm:shrink-0">
                            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="buka(satu)">
                                Ubah
                            </button>
                            <button
                                v-if="satu.bisa_dihapus || satu.aktif"
                                type="button"
                                class="tombol tombol-kecil"
                                :class="satu.bisa_dihapus ? 'tombol-bahaya' : 'tombol-sekunder'"
                                @click="hapus(satu)"
                            >
                                {{ satu.bisa_dihapus ? 'Hapus' : 'Berhenti tawarkan' }}
                            </button>
                        </div>
                    </div>
                </li>
            </DaftarGerak>
        </KotakDaftar>
    </Utama>
</template>
