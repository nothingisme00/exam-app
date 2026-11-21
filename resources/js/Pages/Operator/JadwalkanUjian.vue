<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { bagiKelas, jamBerikutnya, susunJadwal, susunRuang } from '../../jadwal.js'
import { sebutUjian } from '../../sebutan.js'

// Jalur pendek menjadwalkan ujian: pilih paket, tulis kapan, lalu siswanya
// sudah tercentang dari kelas tujuan pilihan gurunya. Jam selesai dihitung
// dari durasi paket, jadi tidak ditanyakan.
//
// Ruang ujian berisi kelas sejak 21 November 2026, karena siswa kebanyakan
// ujian di kelasnya sendiri. Mulanya satu ruang per kelas, dan menggabung
// kelas cukup mencentangnya di dropdown ruang lain, tanpa mengetik. Nama ruang
// bisa diganti, misalnya Lab Komputer. Siswanya juga boleh dibagi ke beberapa
// sesi per kelas utuh sejak 16 November 2026. Keduanya keputusan pemilik
// produk.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Terisi sesudah Jadwalkan, untuk mapel berikutnya.
    isianAwal: { type: Object, default: () => ({ mulai: '' }) },
    paket: { type: Array, required: true },
    ruangan: { type: Array, required: true },
})

// Batas tombol Tambah sesi.
const SESI_PALING_BANYAK = 4

const isian = useForm({
    paket_id: null,
    jam: [props.isianAwal.mulai],
    siswa_id: [],
})

// Nomor sesi (mulai 0) untuk tiap kelas. Dihitung ulang saat paket atau
// jumlah sesinya berganti, dan bisa diubah operator per kelas.
const sesiKelas = ref({})

// Kelas duduk di ruang milik kelas mana (rumah), dan nama ruang yang diganti.
// Keduanya diingat untuk mapel berikutnya selama halaman ini terbuka, karena
// komponennya tidak dipasang ulang sesudah Jadwalkan. Muat ulang halaman
// kembali ke satu ruang per kelas.
const rumah = ref({})
const namaRuang = ref({})
const gantiNama = ref(null)
const diingat = { rumah: {}, nama: {} }

const dipilih = computed(() => props.paket.find((satu) => satu.id === isian.paket_id) ?? null)

const siswaPaket = computed(() => (dipilih.value?.kelas ?? []).flatMap((kelas) => kelas.siswa.map((siswa) => ({
    ...siswa,
    kelas: kelas.nama,
    kelas_id: kelas.id,
    sudah: dipilih.value.sudah_dijadwalkan.includes(siswa.id),
}))))

// Yang sudah dijadwalkan untuk paket ini tidak dicentang lagi, supaya kelas
// yang dibagi dua ruang tidak tergandakan.
function pilihPaket(id) {
    isian.paket_id = id
    isian.clearErrors()
    isian.siswa_id = siswaPaket.value.filter((satu) => ! satu.sudah).map((satu) => satu.id)
    isian.jam = [isian.jam[0]]

    // Kelas yang dulu menumpang ruang kelas yang tidak ikut paket ini kembali
    // ke ruangnya sendiri.
    const ada = new Set(kelasPaket.value.map((kelas) => kelas.id))
    rumah.value = Object.fromEntries(kelasPaket.value.map((kelas) => [
        kelas.id,
        ada.has(diingat.rumah[kelas.id]) ? diingat.rumah[kelas.id] : kelas.id,
    ]))
    namaRuang.value = { ...diingat.nama }
    gantiNama.value = null
    bagiUlang()
}

const banyakSesi = computed(() => isian.jam.length > 1)

function bagiUlang() {
    sesiKelas.value = bagiKelas(kelasPaket.value.map((kelas) => ({
        id: kelas.id,
        jumlah: jumlahDipilih(kelas),
    })), isian.jam.length)
}

// Mengubah satu jam menggeser semua sesi sesudahnya, supaya urutannya tidak
// pernah bertumpuk tanpa sengaja.
function ubahJam(urut, nilai) {
    isian.jam[urut] = nilai

    for (let berikut = urut + 1; berikut < isian.jam.length; berikut++) {
        isian.jam[berikut] = jamBerikutnya(isian.jam[berikut - 1], dipilih.value.durasi_menit)
    }
}

function tambahSesi() {
    isian.jam.push(jamBerikutnya(isian.jam.at(-1), dipilih.value.durasi_menit))
    bagiUlang()
}

function hapusSesi(urut) {
    isian.jam.splice(urut, 1)
    bagiUlang()
}

const kelompok = computed(() => isian.jam.map((jam, urut) => ({
    jam,
    waktu: waktuDari(jam),
    siswa: siswaPaket.value.filter((satu) => isian.siswa_id.includes(satu.id) && (sesiKelas.value[satu.kelas_id] ?? 0) === urut),
})))

function alih(id) {
    isian.siswa_id = isian.siswa_id.includes(id)
        ? isian.siswa_id.filter((satu) => satu !== id)
        : [...isian.siswa_id, id]
}

function pilihSemua(nyala) {
    isian.siswa_id = nyala ? siswaPaket.value.map((satu) => satu.id) : []
}

// Centang per kelas sejak 13 November 2026, supaya satu kelas bisa dilepas
// atau dicentang sekaligus tanpa mengetuk namanya satu per satu. Siswanya
// sudah tersaring server menurut jurusan atau agama mapelnya.
const kelasPaket = computed(() => (dipilih.value?.kelas ?? []).filter((kelas) => kelas.siswa.length))

function jumlahDipilih(kelas) {
    return kelas.siswa.filter((siswa) => isian.siswa_id.includes(siswa.id)).length
}

function kelasNyala(kelas) {
    return jumlahDipilih(kelas) > 0
}

function alihKelas(kelas, nyala) {
    const id = kelas.siswa.map((siswa) => siswa.id)
    const lain = isian.siswa_id.filter((satu) => ! id.includes(satu))
    const sudah = new Set(dipilih.value.sudah_dijadwalkan)

    isian.siswa_id = nyala ? [...lain, ...id.filter((satu) => ! sudah.has(satu))] : lain
}

const kelasDiRuang = computed(() => kelasPaket.value.filter(kelasNyala))

const ruang = computed(() => susunRuang({
    kelas: kelasPaket.value.map((kelas) => ({ id: kelas.id, nama: kelas.nama, jumlah: jumlahDipilih(kelas) })),
    rumah: rumah.value,
    nama: namaRuang.value,
}))

const ruangKelas = computed(() => Object.fromEntries(ruang.value.flatMap((satu) => satu.kelas.map((id) => [id, satu.nama]))))

function namaKelas(id) {
    return kelasPaket.value.find((kelas) => kelas.id === id)?.nama ?? ''
}

// Mencentang kelas di satu ruang memindahkannya ke sana. Melepasnya
// mengembalikan kelas itu ke ruangnya sendiri. Pemilik ruang tidak bisa
// dilepas dari ruangnya sendiri, karena tidak ada tempat kembali yang lain.
function pindah(kelas, tujuan, nyala) {
    rumah.value[kelas.id] = nyala ? tujuan.id : kelas.id
}

function ubahNama(tujuan) {
    namaRuang.value[tujuan.id] ??= tujuan.nama
    gantiNama.value = gantiNama.value === tujuan.id ? null : tujuan.id
}

// Satu butir satu ruang pada satu jam, persis yang dikirim ke server.
const jadwal = computed(() => susunJadwal({
    kelas: kelasPaket.value,
    siswaId: isian.siswa_id,
    ruang: ruangKelas.value,
    sesiKelas: sesiKelas.value,
    jam: isian.jam,
}))

const banyakRuang = computed(() => new Set(jadwal.value.map((satu) => satu.ruangan)).size)

// Galat server tentang ruang dan jam berkunci sesi, dan ditulis di bawah
// daftar ruang.
const galat = computed(() => [...new Set(Object.entries(isian.errors)
    .filter(([kunci]) => kunci === 'sesi' || kunci.startsWith('sesi.'))
    .map(([, pesan]) => pesan))])

function waktuDari(isi) {
    if (! isi || ! dipilih.value) {
        return null
    }

    const mulai = new Date(isi)

    if (Number.isNaN(mulai.getTime())) {
        return null
    }

    const selesai = new Date(mulai.getTime() + dipilih.value.durasi_menit * 60000)
    const jam = (tanggal) => tanggal.toTimeString().slice(0, 5)

    return {
        tanggal: mulai.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
        mulai: jam(mulai),
        selesai: jam(selesai),
    }
}

const sesiKosong = computed(() => kelompok.value.findIndex((satu) => satu.siswa.length === 0))

const siap = computed(() => dipilih.value && kelompok.value.every((satu) => satu.waktu)
    && isian.siswa_id.length > 0 && sesiKosong.value === -1)

function simpan() {
    isian
        .transform((data) => ({
            paket_id: data.paket_id,
            sesi: jadwal.value.map((satu) => ({ ruangan: satu.ruangan, jadwal_mulai: satu.jadwal_mulai, siswa_id: satu.siswa_id })),
        }))
        .post('/operator/sesi/jadwalkan', {
            // Server kembali ke halaman yang sama untuk mapel berikutnya, dan
            // useForm mempertahankan isian lama. Jadi formulirnya diisi ulang
            // dari isianAwal yang baru, dan susunan ruangnya diingat.
            onSuccess: () => {
                Object.assign(diingat.rumah, rumah.value)
                Object.assign(diingat.nama, namaRuang.value)

                isian.paket_id = null
                isian.siswa_id = []
                isian.jam = [props.isianAwal.mulai]
                sesiKelas.value = {}
                rumah.value = {}
                namaRuang.value = {}
                gantiNama.value = null
                window.scrollTo(0, 0)
            },
        })
}
</script>

<template>
    <Utama judul="Jadwalkan ujian" lebar="max-w-4xl">
        <template #aksi>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">Kembali ke jadwal</Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <Kosong v-else-if="paket.length === 0" judul="Belum ada paket yang terkunci" ikon="paket">
            <template #aksi>
                <Link href="/operator/paket" class="tombol tombol-utama">Buka paket ujian</Link>
            </template>
        </Kosong>

        <!-- Tombolnya ada di celah kaki yang menempel di bawah layar, jadi
             formulirnya diberi id dan tombolnya menunjuk ke sini. -->
        <form v-else id="formulir-jadwal" class="space-y-6" @submit.prevent="simpan">
            <!-- Selesai lewat tombol Kembali ke jadwal di celah aksi. -->
            <p
                v-if="isianAwal.mulai"
                class="rounded-xl border border-merek-200 bg-merek-50 px-4 py-3 text-base"
            >
                Mapel berikutnya? Pilih paketnya.
            </p>

            <section class="kartu">
                <h2 class="text-lg font-semibold">1. Ujian yang mana</h2>

                <p v-if="isian.errors.paket_id" class="mt-1 text-base text-red-700">{{ isian.errors.paket_id }}</p>

                <ul class="mt-3 space-y-2">
                    <li v-for="satu in paket" :key="satu.id">
                        <label
                            class="flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2"
                            :class="isian.paket_id === satu.id ? 'border-merek-700 bg-merek-50' : 'border-slate-200'"
                        >
                            <input
                                type="radio"
                                name="paket"
                                class="mt-1 h-5 w-5 shrink-0"
                                :checked="isian.paket_id === satu.id"
                                @change="pilihPaket(satu.id)"
                            >
                            <span class="min-w-0">
                                <span class="block text-base font-semibold">{{ satu.nama }}</span>
                                <span class="block text-base text-slate-600">
                                    {{ satu.mapel }} · {{ sebutUjian(satu.jenis_ujian) }}
                                    <template v-if="satu.tingkat"> · {{ satu.tingkat }}</template>
                                    · {{ satu.durasi_menit }} menit
                                </span>
                                <span class="block text-base text-slate-600">
                                    <template v-if="satu.kelas.length">
                                        Kelas tujuan {{ satu.kelas.map((kelas) => kelas.nama).join(', ') }}
                                    </template>
                                    <template v-else>Guru belum memilih kelas tujuan</template>
                                </span>
                            </span>
                        </label>
                    </li>
                </ul>
            </section>

            <section v-if="dipilih" class="kartu space-y-4">
                <h2 class="text-lg font-semibold">2. Kapan dan di ruang mana</h2>

                <div v-for="(satu, urut) in kelompok" :key="urut">
                    <label :for="'jam-' + urut" class="block text-base font-medium">
                        {{ banyakSesi ? 'Sesi ' + (urut + 1) : 'Tanggal dan jam mulai' }}
                    </label>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <input
                            :id="'jam-' + urut"
                            :value="satu.jam"
                            type="datetime-local"
                            class="isian sm:max-w-sm"
                            @input="ubahJam(urut, $event.target.value)"
                        >
                        <span v-if="satu.waktu" class="whitespace-nowrap text-base text-slate-600">sampai {{ satu.waktu.selesai }}</span>
                        <button
                            v-if="urut > 0"
                            type="button"
                            class="tombol tombol-sekunder tombol-kecil"
                            :aria-label="'Hapus sesi ' + (urut + 1)"
                            :title="'Hapus sesi ' + (urut + 1)"
                            @click="hapusSesi(urut)"
                        >
                            <Ikon nama="tutup" kelas="h-5 w-5" />
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                    <button
                        v-if="isian.jam.length < SESI_PALING_BANYAK"
                        type="button"
                        class="tombol tombol-sekunder tombol-kecil"
                        :disabled="! kelompok.at(-1).waktu"
                        @click="tambahSesi"
                    >
                        <Ikon nama="tambah" kelas="h-5 w-5" />
                        Tambah sesi
                    </button>
                    <p class="text-base text-slate-600">Durasi paket {{ dipilih.durasi_menit }} menit</p>
                </div>

                <!-- Kelas utuh, tidak pernah dipotong di antara dua ruang
                     maupun dua sesi. Daftar kelas tiap ruang dibuka lewat
                     <details>, supaya tetap jalan di Chrome lama tanpa skrip
                     penutup. -->
                <div v-if="ruang.length" class="border-t border-slate-200 pt-4">
                    <p class="label-kecil">Ruang ujian · {{ ruang.length }} ruang</p>
                    <ul class="mt-1.5 space-y-3">
                        <li v-for="satu in ruang" :key="satu.id" class="rounded-xl border border-slate-200 p-3">
                            <div class="flex items-center justify-between gap-3">
                                <p class="min-w-0 text-base">
                                    <span class="font-semibold">{{ satu.nama }}</span>
                                    <span class="whitespace-nowrap text-slate-600"> · {{ satu.jumlah }} siswa</span>
                                </p>
                                <button
                                    type="button"
                                    class="tombol tombol-sekunder tombol-kecil shrink-0"
                                    :aria-expanded="gantiNama === satu.id"
                                    @click="ubahNama(satu)"
                                >
                                    {{ gantiNama === satu.id ? 'Selesai' : 'Ganti nama' }}
                                </button>
                            </div>

                            <input
                                v-if="gantiNama === satu.id"
                                v-model="namaRuang[satu.id]"
                                type="text"
                                maxlength="50"
                                list="daftar-ruangan"
                                class="isian mt-2"
                                :placeholder="namaKelas(satu.id)"
                                :aria-label="'Nama ruang ' + namaKelas(satu.id)"
                                @keydown.enter.prevent="gantiNama = null"
                            >

                            <details class="group mt-2">
                                <summary
                                    class="isian flex cursor-pointer list-none items-center justify-between gap-2 [&::-webkit-details-marker]:hidden"
                                    :aria-label="'Kelas di ruang ' + satu.nama"
                                >
                                    <span class="min-w-0 truncate">{{ satu.kelas.map(namaKelas).join(', ') }}</span>
                                    <Ikon
                                        nama="panah"
                                        kelas="h-5 w-5 shrink-0 rotate-90 text-slate-500 transition-transform group-open:-rotate-90 motion-reduce:transition-none"
                                    />
                                </summary>
                                <ul class="mt-1 divide-y divide-slate-100 rounded-xl border border-slate-200">
                                    <li v-for="kelas in kelasDiRuang" :key="kelas.id">
                                        <label
                                            class="flex min-h-11 items-center gap-3 px-3 py-2 text-base"
                                            :class="kelas.id === satu.id && rumah[kelas.id] === satu.id ? 'cursor-default' : 'cursor-pointer'"
                                        >
                                            <input
                                                type="checkbox"
                                                class="h-5 w-5 shrink-0 accent-merek-700"
                                                :checked="rumah[kelas.id] === satu.id"
                                                :disabled="kelas.id === satu.id && rumah[kelas.id] === satu.id"
                                                @change="pindah(kelas, satu, $event.target.checked)"
                                            >
                                            <span class="min-w-0 grow">
                                                {{ kelas.nama }}
                                                <span class="whitespace-nowrap text-slate-600">· {{ jumlahDipilih(kelas) }} siswa</span>
                                                <span v-if="rumah[kelas.id] !== satu.id" class="block text-sm text-slate-600">
                                                    di {{ ruangKelas[kelas.id] }}
                                                </span>
                                            </span>
                                        </label>
                                    </li>
                                </ul>
                            </details>
                        </li>
                    </ul>
                    <datalist id="daftar-ruangan">
                        <option v-for="nama in ruangan" :key="nama" :value="nama" />
                    </datalist>

                    <div v-if="banyakSesi" class="mt-4">
                        <p class="label-kecil">Pembagian sesi</p>
                        <ul class="mt-1.5 space-y-2">
                            <li v-for="kelas in kelasDiRuang" :key="kelas.id" class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                <label :for="'sesi-kelas-' + kelas.id" class="text-base">
                                    {{ kelas.nama }}
                                    <span class="text-slate-600">· {{ jumlahDipilih(kelas) }} siswa</span>
                                </label>
                                <select
                                    :id="'sesi-kelas-' + kelas.id"
                                    v-model="sesiKelas[kelas.id]"
                                    class="isian w-auto min-w-40"
                                >
                                    <option v-for="(satu, urut) in kelompok" :key="urut" :value="urut">
                                        Sesi {{ urut + 1 }}<template v-if="satu.waktu"> · {{ satu.waktu.mulai }}</template>
                                    </option>
                                </select>
                            </li>
                        </ul>
                    </div>

                    <p v-if="banyakSesi" class="mt-3 text-base text-slate-600">
                        <template v-for="(satu, urut) in kelompok" :key="urut">
                            <span class="whitespace-nowrap">Sesi {{ urut + 1 }}: {{ satu.siswa.length }} siswa</span><template v-if="urut < kelompok.length - 1"> · </template>
                        </template>
                    </p>
                    <p v-if="sesiKosong !== -1" class="mt-1 text-base text-amber-800">
                        Sesi {{ sesiKosong + 1 }} belum ada siswanya. Pindahkan satu kelas ke sana, atau hapus sesinya.
                    </p>
                </div>

                <p v-for="pesan in galat" :key="pesan" class="text-base text-red-700">{{ pesan }}</p>
            </section>

            <section v-if="dipilih" class="kartu">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">3. Siapa yang ikut</h2>

                    <div class="flex flex-wrap gap-x-4">
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(true)">Centang semua</button>
                        <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="pilihSemua(false)">Kosongkan</button>
                    </div>
                </div>

                <div v-if="kelasPaket.length > 1" class="mt-3">
                    <p class="label-kecil">Kelas</p>
                    <div class="mt-1.5 flex flex-wrap gap-2">
                        <Centang
                            v-for="kelas in kelasPaket"
                            :key="kelas.id"
                            :model-value="kelasNyala(kelas)"
                            @update:model-value="alihKelas(kelas, $event)"
                        >
                            {{ kelas.nama }}
                            <span class="font-normal text-slate-600">· {{ kelas.siswa.length }}</span>
                        </Centang>
                    </div>
                </div>

                <Kosong v-if="siswaPaket.length === 0" judul="Kelas tujuannya belum ada siswanya" ikon="siswa">
                    Pilih paket lain, atau tempatkan pesertanya sendiri lewat halaman sesi.
                </Kosong>

                <ul v-else class="mt-3 space-y-1">
                    <li v-for="satu in siswaPaket" :key="satu.id">
                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2">
                            <input
                                type="checkbox"
                                class="h-5 w-5 shrink-0"
                                :checked="isian.siswa_id.includes(satu.id)"
                                @change="alih(satu.id)"
                            >
                            <span class="grow text-base">{{ satu.nama }}</span>
                            <span class="text-base text-slate-600">
                                {{ satu.kelas }}<template v-if="banyakSesi"> · Sesi {{ (sesiKelas[satu.kelas_id] ?? 0) + 1 }}</template>
                            </span>
                            <span v-if="satu.sudah" class="pil bg-amber-50 text-amber-900">Sudah dijadwalkan</span>
                        </label>
                    </li>
                </ul>
            </section>
        </form>

        <template v-if="tahunAjaran && paket.length" #kaki>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-base text-slate-600">
                    <template v-if="siap">
                        {{ isian.siswa_id.length }} siswa di {{ banyakRuang > 1 ? banyakRuang + ' ruang' : jadwal[0].ruangan }}<template v-if="banyakSesi"> dalam {{ kelompok.length }} sesi</template>,
                        {{ kelompok[0].waktu.tanggal }}
                        <template v-if="banyakSesi">{{ kelompok.map((satu) => satu.waktu.mulai).join(', ') }}</template>
                        <template v-else>{{ kelompok[0].waktu.mulai }} sampai {{ kelompok[0].waktu.selesai }}</template>
                    </template>
                    <template v-else-if="dipilih && isian.siswa_id.length && sesiKosong !== -1">Sesi {{ sesiKosong + 1 }} belum ada siswanya.</template>
                    <template v-else>Lengkapi paket, waktu, dan siswanya.</template>
                </p>

                <button
                    type="submit"
                    form="formulir-jadwal"
                    class="tombol tombol-utama"
                    :disabled="! siap || isian.processing"
                >
                    Jadwalkan
                </button>
            </div>
        </template>
    </Utama>
</template>
