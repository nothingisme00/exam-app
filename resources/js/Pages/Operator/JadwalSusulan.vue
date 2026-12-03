<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { cocokCari } from '../../hadir.js'

// Satu formulir susulan, keputusan pemilik produk 3 Desember 2026. Dulu ruang
// kosong dibuat dulu, lalu siswanya ditempatkan satu per satu di rinci
// jadwal. Sekarang pilih ujian, siswa yang tidak datang sudah tercentang,
// tulis ruang dan jam, lalu simpan. Kirimannya lewat Jadwalkan ujian, jadi
// penjaga jam, ruang, dan siswa yang sudah ikut tetap di satu tempat.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Paket terkunci yang masih punya calon susulan, paling banyak yang
    // tidak datang paling atas. Tiap siswa { id, nama, kelas, tidak_datang }.
    paket: { type: Array, required: true },
    paketAwal: { type: Number, default: null },
    ruangan: { type: Array, required: true },
})

const isian = useForm({
    paket_id: props.paketAwal ?? props.paket[0]?.id ?? null,
    ruangan: 'Ruang Susulan',
    jadwal_mulai: '',
    siswa_id: [],
})

const dipilih = computed(() => props.paket.find((satu) => satu.id === isian.paket_id) ?? null)
const cari = ref('')

function pilihPaket(id) {
    isian.paket_id = id
    isian.siswa_id = (dipilih.value?.siswa ?? []).filter((satu) => satu.tidak_datang).map((satu) => satu.id)
    cari.value = ''
    isian.clearErrors()
}

pilihPaket(isian.paket_id)

// Paket dikelompokkan per jenjang di kotak pilihan.
const kelompok = computed(() => {
    const peta = new Map()

    for (const satu of [...props.paket].sort((a, b) => (a.tingkat_angka ?? 99) - (b.tingkat_angka ?? 99))) {
        const nama = satu.tingkat ?? 'Lainnya'

        peta.set(nama, [...(peta.get(nama) ?? []), satu])
    }

    return [...peta].map(([nama, paket]) => ({ nama, paket }))
})

const terpilih = computed(() => new Set(isian.siswa_id))
const tampil = computed(() => (dipilih.value?.siswa ?? []).filter((satu) => cocokCari(satu, cari.value)))
const tidakDatang = computed(() => tampil.value.filter((satu) => satu.tidak_datang))
const belumPernah = computed(() => tampil.value.filter((satu) => ! satu.tidak_datang))

function alih(id, nyala) {
    isian.siswa_id = nyala ? [...isian.siswa_id, id] : isian.siswa_id.filter((satu) => satu !== id)
}

function pilihSemua(nyala) {
    isian.siswa_id = nyala ? (dipilih.value?.siswa ?? []).map((satu) => satu.id) : []
}

const dua = (angka) => String(angka).padStart(2, '0')

// Jam selesai dari durasi paket, sama dengan Jadwalkan ujian.
const selesai = computed(() => {
    const waktu = new Date(isian.jadwal_mulai)

    if (! isian.jadwal_mulai || Number.isNaN(waktu.getTime()) || ! dipilih.value?.durasi_menit) {
        return null
    }

    waktu.setMinutes(waktu.getMinutes() + dipilih.value.durasi_menit)

    return dua(waktu.getHours()) + ':' + dua(waktu.getMinutes())
})

const siap = computed(() => dipilih.value && isian.siswa_id.length > 0 && isian.ruangan.trim() !== '' && isian.jadwal_mulai !== '')

const galat = computed(() => [...new Set(Object.entries(isian.errors)
    .filter(([kunci]) => kunci === 'paket_id' || kunci === 'sesi' || kunci.startsWith('sesi.'))
    .map(([, pesan]) => pesan))])

function simpan() {
    isian
        .transform((data) => ({
            paket_id: data.paket_id,
            susulan: true,
            sesi: [{ ruangan: data.ruangan.trim(), jadwal_mulai: data.jadwal_mulai, siswa_id: data.siswa_id }],
        }))
        .post('/operator/sesi/jadwalkan', {
            preserveScroll: true,
            // Halaman yang sama dimuat lagi dengan calon yang sudah berkurang.
            onSuccess: () => {
                isian.paket_id = props.paket.some((satu) => satu.id === isian.paket_id) ? isian.paket_id : props.paket[0]?.id ?? null
                pilihPaket(isian.paket_id)
                isian.jadwal_mulai = ''
            },
        })
}

// Ruang kosong yang siswanya dipilih nanti di rinci jadwal, untuk ruang
// campuran. Jalur lama ini tetap ada, hanya pindah ke bawah halaman susulan.
const ruangKosong = ref(false)
const kosong = useForm({ ruangan: '', jadwal_mulai: '', jadwal_selesai: '' })
</script>

<template>
    <Utama judul="Jadwal susulan" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Kembali ke jadwal</Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <template v-else>
            <Kosong v-if="paket.length === 0" judul="Tidak ada siswa yang perlu susulan" ikon="siswa" beres />

            <form v-else class="space-y-6" @submit.prevent="simpan">
                <section class="kartu space-y-3">
                    <div class="flex items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">1</span>
                        <h2 class="text-lg font-semibold">Ujian</h2>
                    </div>

                    <label for="paket-susulan" class="sr-only">Ujian</label>
                    <select id="paket-susulan" class="isian" :value="isian.paket_id" @change="pilihPaket(Number($event.target.value))">
                        <optgroup v-for="satu in kelompok" :key="satu.nama" :label="satu.nama">
                            <option v-for="butir in satu.paket" :key="butir.id" :value="butir.id">
                                {{ butir.nama }}{{ butir.tidak_datang ? ' · ' + butir.tidak_datang + ' tidak datang' : '' }}
                            </option>
                        </optgroup>
                    </select>
                </section>

                <section v-if="dipilih" class="kartu space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">2</span>
                        <h2 class="grow text-lg font-semibold">Siswa</h2>
                        <span class="text-base text-slate-600 tabular-nums">{{ isian.siswa_id.length }} dipilih</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <label for="cari-susulan" class="sr-only">Cari nama siswa</label>
                        <input id="cari-susulan" v-model="cari" type="search" class="isian grow basis-48" placeholder="Cari nama siswa">
                        <template v-if="! cari.trim()">
                            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(true)">Centang semua</button>
                            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(false)">Kosongkan</button>
                        </template>
                    </div>

                    <div v-if="tidakDatang.length" class="grid gap-2">
                        <h3 class="text-base font-semibold">Tidak datang</h3>
                        <Centang
                            v-for="satu in tidakDatang"
                            :key="satu.id"
                            :model-value="terpilih.has(satu.id)"
                            @update:model-value="alih(satu.id, $event)"
                        >
                            <span class="flex flex-wrap justify-between gap-x-3">
                                <span>{{ satu.nama }}</span>
                                <span class="text-slate-600">{{ satu.kelas }}</span>
                            </span>
                        </Centang>
                    </div>

                    <div v-if="belumPernah.length" class="grid gap-2">
                        <h3 class="text-base font-semibold">Belum pernah dijadwalkan</h3>
                        <Centang
                            v-for="satu in belumPernah"
                            :key="satu.id"
                            :model-value="terpilih.has(satu.id)"
                            @update:model-value="alih(satu.id, $event)"
                        >
                            <span class="flex flex-wrap justify-between gap-x-3">
                                <span>{{ satu.nama }}</span>
                                <span class="text-slate-600">{{ satu.kelas }}</span>
                            </span>
                        </Centang>
                    </div>

                    <p v-if="! tampil.length" class="text-base text-slate-600">Tidak ada siswa yang cocok.</p>
                </section>

                <section v-if="dipilih" class="kartu space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">3</span>
                        <h2 class="text-lg font-semibold">Ruang dan jam</h2>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <Isian v-slot="{ id }" v-model="isian.ruangan" label="Ruangan">
                            <input :id="id" v-model="isian.ruangan" type="text" maxlength="50" list="daftar-ruang-susulan" class="isian mt-2">
                            <datalist id="daftar-ruang-susulan">
                                <option v-for="nama in ruangan" :key="nama" :value="nama" />
                            </datalist>
                        </Isian>

                        <Isian v-slot="{ id }" v-model="isian.jadwal_mulai" label="Mulai">
                            <input :id="id" v-model="isian.jadwal_mulai" type="datetime-local" class="isian mt-2">
                        </Isian>
                    </div>

                    <p v-if="selesai" class="text-base text-slate-600">Selesai {{ selesai }} · {{ dipilih.durasi_menit }} menit</p>
                </section>

                <div v-if="dipilih" class="space-y-2">
                    <p v-for="pesan in galat" :key="pesan" class="text-base text-red-700">{{ pesan }}</p>
                    <button type="submit" class="tombol tombol-utama w-full sm:w-auto" :disabled="! siap || isian.processing">
                        <Ikon nama="sesi" kelas="h-5 w-5" />
                        Jadwalkan susulan
                    </button>
                </div>
            </form>

            <section class="mt-8 border-t border-slate-200 pt-4">
                <button
                    type="button"
                    class="tombol tombol-sekunder tombol-kecil"
                    :aria-expanded="ruangKosong"
                    @click="ruangKosong = ! ruangKosong"
                >
                    Ruang kosong saja
                </button>

                <form v-if="ruangKosong" class="kartu mt-3 space-y-4" @submit.prevent="kosong.post('/operator/sesi')">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <Isian v-model="kosong.ruangan" label="Ruangan" :kesalahan="kosong.errors.ruangan" />

                        <Isian v-slot="{ id }" v-model="kosong.jadwal_mulai" label="Mulai" :kesalahan="kosong.errors.jadwal_mulai">
                            <input :id="id" v-model="kosong.jadwal_mulai" type="datetime-local" class="isian mt-2">
                        </Isian>

                        <Isian v-slot="{ id }" v-model="kosong.jadwal_selesai" label="Selesai" :kesalahan="kosong.errors.jadwal_selesai">
                            <input :id="id" v-model="kosong.jadwal_selesai" type="datetime-local" class="isian mt-2">
                        </Isian>
                    </div>

                    <button type="submit" class="tombol tombol-utama" :disabled="kosong.processing">Buat lalu pilih siswa</button>
                </form>
            </section>
        </template>
    </Utama>
</template>
