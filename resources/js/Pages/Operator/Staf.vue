<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { KATA_SANDI, USERNAME } from '../../batasAkun.js'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Lencana from '../../Komponen/Lencana.vue'
import Utama from '../../Layouts/Utama.vue'

const props = defineProps({
    daftar: { type: Array, required: true },
})

const terbuka = ref(false)

const isian = useForm({
    nama: '',
    peran: 'guru',
    identitas: '',
    email: '',
    kata_sandi: '',
})

const adaGuru = computed(() => props.daftar.some((satu) => satu.peran === 'guru'))

function tutup() {
    terbuka.value = false
    isian.reset()
    isian.clearErrors()
}

function simpan() {
    isian.post('/operator/staf', { onSuccess: tutup })
}
</script>

<template>
    <Utama judul="Guru dan operator" lebar="max-w-4xl">
        <template #aksi>
            <button type="button" class="tombol tombol-utama tombol-kecil" @click="terbuka = true">
                <Ikon nama="tambah" kelas="h-5 w-5" />
                Tambah akun
            </button>
        </template>

        <div class="bagian">
            <!-- Username dan kata sandi guru dibuat sistem, jadi hanya akun
                 operator yang mengetik keduanya. -->
            <form v-if="terbuka" class="kartu" @submit.prevent="simpan">
                <h2 class="text-lg font-semibold">Akun baru</h2>

                <div class="mt-5 grid gap-x-5 gap-y-4 sm:grid-cols-2">
                    <Isian v-model="isian.nama" label="Nama lengkap" :kesalahan="isian.errors.nama" />

                    <Isian
                        v-slot="{ id, salah }"
                        v-model="isian.peran"
                        label="Peran"
                        :kesalahan="isian.errors.peran"
                    >
                        <select :id="id" v-model="isian.peran" class="isian mt-2" :class="{ 'isian-salah': salah }">
                            <option value="guru">Guru</option>
                            <option value="operator">Operator sekolah</option>
                        </select>
                    </Isian>

                    <template v-if="isian.peran === 'operator'">
                        <Isian
                            v-slot="{ id, salah }"
                            v-model="isian.identitas"
                            label="Username"
                            :kesalahan="isian.errors.identitas"
                        >
                            <input
                                :id="id"
                                v-model="isian.identitas"
                                type="text"
                                :maxlength="USERNAME.max"
                                autocapitalize="off"
                                :placeholder="USERNAME.petunjuk"
                                class="isian mt-2"
                                :class="{ 'isian-salah': salah }"
                            >
                        </Isian>

                        <Isian
                            v-slot="{ id, salah }"
                            v-model="isian.kata_sandi"
                            label="Kata sandi awal"
                            :kesalahan="isian.errors.kata_sandi"
                        >
                            <input
                                :id="id"
                                v-model="isian.kata_sandi"
                                type="text"
                                :maxlength="KATA_SANDI.max"
                                autocapitalize="off"
                                :placeholder="KATA_SANDI.petunjuk"
                                class="isian mt-2"
                                :class="{ 'isian-salah': salah }"
                            >
                        </Isian>
                    </template>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
                    <button type="button" class="tombol tombol-sekunder" @click="tutup">Batal</button>
                    <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                        Simpan akun
                    </button>
                </div>
            </form>

            <section>
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="judul-kelompok">Daftar akun</h2>

                    <div class="flex flex-wrap items-baseline gap-x-6 gap-y-1">
                        <Link href="/operator/staf/impor" class="tombol tombol-sekunder tombol-kecil">Impor guru dari Excel</Link>
                        <a v-if="adaGuru" href="/operator/staf/akun-guru" target="_blank" rel="noopener" class="tombol tombol-sekunder tombol-kecil">
                            Tabel akun guru
                        </a>
                    </div>
                </div>

                <Kosong v-if="daftar.length === 0" class="mt-3" judul="Belum ada akun guru atau operator" ikon="guru">
                    <template #aksi>
                        <Link href="/operator/staf/impor" class="tombol tombol-utama">Impor guru dari Excel</Link>
                    </template>
                </Kosong>

                <ul v-else class="daftar mt-3">
                    <li v-for="staf in daftar" :key="staf.id" class="p-4 sm:flex sm:items-center sm:gap-4">
                        <div class="grow">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-base font-semibold">{{ staf.nama }}</p>
                                <Lencana :warna="staf.peran === 'guru' ? 'biru' : 'netral'">{{ staf.sebutan }}</Lencana>
                                <Lencana v-if="! staf.aktif" warna="kuning">Tidak aktif</Lencana>
                            </div>
                            <p class="meta mt-1">
                                <span>{{ staf.identitas }}</span>
                                <span v-if="staf.peran === 'guru'">
                                    {{ staf.jumlah_paket ? staf.jumlah_paket + ' paket' : 'belum membuat paket' }}
                                </span>
                            </p>
                        </div>

                        <div class="mt-3 sm:mt-0 sm:shrink-0">
                            <Link :href="`/operator/staf/${staf.id}`" class="tombol tombol-sekunder tombol-kecil">
                                Buka
                            </Link>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </Utama>
</template>
