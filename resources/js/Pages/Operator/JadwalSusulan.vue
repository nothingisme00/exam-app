<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import Centang from '../../Komponen/Centang.vue'
import Ikon from '../../Komponen/Ikon.vue'
import Isian from '../../Komponen/Isian.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { cocokCari } from '../../hadir.js'
import { lamaSusulan, rekapSusulan, siswaSusulan, tambahMenit } from '../../jadwal.js'
import { salinTeks } from '../../salin.js'
import { sebutUjian } from '../../sebutan.js'

// Jadwal susulan per jenjang, keputusan pemilik produk 7 Desember 2026:
// ketuk Kelas X, maka semua siswa Kelas X yang tidak datang beserta semua
// ujiannya terpilih. Semuanya satu jadwal dengan satu token, dan siswa yang
// bolong beberapa ujian mengerjakannya satu per satu menurut nomor pilnya,
// langsung lanjut tanpa menunggu, sampai jam selesai yang diisi operator.
// Disimpan simpanSusulan, urutannya dijaga UjianBeruntun.
const props = defineProps({
    tahunAjaran: { type: Object, default: null },
    // Paket terkunci yang masih punya calon susulan, paling banyak yang
    // tidak datang paling atas. Tiap siswa { id, nama, kelas, tidak_datang }.
    paket: { type: Array, required: true },
    paketAwal: { type: Number, default: null },
    ruangan: { type: Array, required: true },
})

const BARIS_TANPA_CARI = 8

const isian = useForm({ ruangan: 'Ruang Susulan', jadwal_mulai: '', jadwal_selesai: '' })
const cariSiswa = ref('')

const semuaSiswa = computed(() => siswaSusulan(props.paket))

const jenjang = computed(() => {
    const peta = new Map()

    for (const satu of semuaSiswa.value) {
        if (! peta.has(satu.tingkat)) {
            peta.set(satu.tingkat, { kunci: satu.tingkat, nama: satu.jenjang, jumlah: 0 })
        }

        peta.get(satu.tingkat).jumlah += satu.tidakDatang ? 1 : 0
    }

    return [...peta.values()].sort((a, b) => (a.kunci ?? Infinity) - (b.kunci ?? Infinity))
})

// Boleh lebih dari satu jenjang di satu ruang. Mulanya jenjang paket yang
// dibuka dari tombol Jadwal susulan, atau jenjang pertama.
const awal = props.paket.find((satu) => satu.id === props.paketAwal)
const dipilih = ref(jenjang.value.length ? [awal ? (awal.tingkat_angka ?? null) : jenjang.value[0].kunci] : [])

const rekapJenjang = computed(() => jenjang.value.filter((satu) => satu.jumlah))

// Kunci jenjang ditulis sebagai teks, karena Lainnya berkunci null.
const tersalin = ref('')
const gagalSalin = ref(false)

async function salinRekap(satu) {
    const isi = rekapSusulan(props.paket, satu.kunci, sebutUjian)

    if (! isi) {
        return
    }

    const berhasil = await salinTeks(isi)

    gagalSalin.value = ! berhasil

    if (berhasil) {
        tersalin.value = String(satu.kunci)
        setTimeout(() => {
            if (tersalin.value === String(satu.kunci)) {
                tersalin.value = ''
            }
        }, 2000)
    }
}

function alihJenjang(kunci) {
    dipilih.value = dipilih.value.includes(kunci)
        ? dipilih.value.filter((satu) => satu !== kunci)
        : [...dipilih.value, kunci]
}

// Hanya yang diubah operator, berkunci siswa|paket. Bawaannya ujian yang
// tidak didatangi siswa itu menyala.
const pilihan = ref({})
const kunci = (siswa, ujian) => siswa.id + '|' + ujian.paket_id
const nyala = (siswa, ujian) => pilihan.value[kunci(siswa, ujian)] ?? ujian.tidak_datang
const ikut = (siswa) => siswa.ujian.some((ujian) => nyala(siswa, ujian))

function alihUjian(siswa, ujian) {
    pilihan.value = { ...pilihan.value, [kunci(siswa, ujian)]: ! nyala(siswa, ujian) }
}

// Mencentang siswa memasang ujian yang tidak didatanginya, atau semua
// ujiannya kalau ia belum pernah dijadwalkan.
function alihSiswa(siswa, hidup) {
    const baru = { ...pilihan.value }

    for (const ujian of siswa.ujian) {
        baru[kunci(siswa, ujian)] = hidup && (ujian.tidak_datang || ! siswa.tidakDatang)
    }

    pilihan.value = baru
}

// Nomor urut ujian siswa itu, dihitung dari ujian yang menyala saja.
function nomorUjian(siswa, ujian) {
    return siswa.ujian.filter((satu) => nyala(siswa, satu)).indexOf(ujian) + 1
}

const siswaJenjang = computed(() => semuaSiswa.value.filter((satu) => dipilih.value.includes(satu.tingkat)))
const tampil = computed(() => siswaJenjang.value.filter((satu) => cocokCari(satu, cariSiswa.value)))
const tidakDatang = computed(() => tampil.value.filter((satu) => satu.tidakDatang))
const belumPernah = computed(() => tampil.value.filter((satu) => ! satu.tidakDatang))

// Belum pernah dijadwalkan dikelompokkan per kelas supaya tidak memanjang,
// permintaan pemilik produk 8 Desember 2026. Urutannya sudah kelas lalu nama
// dari siswaSusulan, jadi cukup dipotong berurutan.
const kelasBelumPernah = computed(() => belumPernah.value.reduce((hasil, siswa) => {
    const akhir = hasil.at(-1)

    if (akhir?.nama === siswa.kelas) {
        akhir.siswa.push(siswa)
    } else {
        hasil.push({ nama: siswa.kelas, siswa: [siswa] })
    }

    return hasil
}, []))

const kelasBuka = ref(new Set())
const kelasTerbuka = (kelas) => cariSiswa.value.trim() !== '' || kelasBuka.value.has(kelas.nama)

function bukaTutupKelas(kelas) {
    const baru = new Set(kelasBuka.value)

    baru.has(kelas.nama) ? baru.delete(kelas.nama) : baru.add(kelas.nama)
    kelasBuka.value = baru
}

const jumlahIkut = (kelas) => kelas.siswa.filter(ikut).length

// Kotak centang ditulis ulang dari keadaan sesudah diubah, pola centangKelas
// di Jadwalkan ujian.
function centangKelas(kelas, kejadian) {
    kelas.siswa.forEach((siswa) => alihSiswa(siswa, kejadian.target.checked))
    kejadian.target.checked = jumlahIkut(kelas) === kelas.siswa.length
    kejadian.target.indeterminate = jumlahIkut(kelas) > 0 && jumlahIkut(kelas) < kelas.siswa.length
}

// Ujian dan siswanya menurut urutan server, yang juga urutan pengerjaan.
const ujianDari = (daftar) => props.paket
    .map((paket) => ({
        paket_id: paket.id,
        siswa_id: daftar
            .filter((siswa) => siswa.ujian.some((satu) => satu.paket_id === paket.id && nyala(siswa, satu)))
            .map((siswa) => siswa.id),
    }))
    .filter((satu) => satu.siswa_id.length)

const ujian = computed(() => ujianDari(siswaJenjang.value))

const jumlahSiswa = computed(() => siswaJenjang.value.filter(ikut).length)

// Satu ruang untuk semua, atau satu ruang per jenjang dengan token dan
// pengawas sendiri, keputusan pemilik produk 7 Desember 2026. Pilihannya
// hanya muncul kalau siswa yang dicentang dari lebih dari satu jenjang.
const perJenjang = ref(false)
const namaRuang = ref({})

const jenjangTerisi = computed(() => jenjang.value.filter((satu) =>
    siswaJenjang.value.some((siswa) => siswa.tingkat === satu.kunci && ikut(siswa))))

const pisah = computed(() => perJenjang.value && jenjangTerisi.value.length > 1)

function namaUntuk(satu) {
    return namaRuang.value[String(satu.kunci)]
        ?? isian.ruangan.trim() + ' ' + (satu.kunci === null ? satu.nama : satu.nama.replace('Kelas ', ''))
}

function ubahNamaRuang(satu, nilai) {
    namaRuang.value = { ...namaRuang.value, [String(satu.kunci)]: nilai }
}

const ruangKirim = computed(() => pisah.value
    ? jenjangTerisi.value
        .map((satu) => ({
            ruangan: namaUntuk(satu).trim(),
            ujian: ujianDari(siswaJenjang.value.filter((siswa) => siswa.tingkat === satu.kunci)),
        }))
        .filter((satu) => satu.ujian.length)
    : [{ ruangan: isian.ruangan.trim(), ujian: ujian.value }])

const durasiPaket = computed(() => Object.fromEntries(props.paket.map((satu) => [satu.id, satu.durasi_menit ?? 0])))

// Satu jadwal, satu token. Siswa yang bolong beberapa ujian mengerjakannya
// satu per satu dan langsung lanjut, keputusan pemilik produk 7 Desember 2026.
const lama = computed(() => lamaSusulan(siswaJenjang.value.filter(ikut).map((siswa) => ({
    nama: siswa.nama,
    durasi: siswa.ujian.filter((satu) => nyala(siswa, satu)).map((satu) => durasiPaket.value[satu.paket_id]),
}))))

const jam = (teks) => teks ? teks.slice(11, 16) : '--:--'
const selisihMenit = (dari, sampai) => Math.round((new Date(sampai) - new Date(dari)) / 60000)

function tulisLama(menit) {
    const jamnya = Math.floor(menit / 60)
    const sisa = menit % 60

    return [jamnya ? jamnya + ' jam' : '', sisa ? sisa + ' menit' : ''].filter(Boolean).join(' ')
}

// Jam selesai terisi sendiri dari siswa yang paling lama, lalu ikut bergeser
// saat jam mulai diubah, pola Simulasi. Sesudah operator mengubahnya, jaraknya
// dari jam mulai yang dipertahankan.
const jarak = ref(null)

watch(() => [isian.jadwal_mulai, lama.value.terlama?.menit], () => {
    const menit = jarak.value ?? lama.value.terlama?.menit

    if (isian.jadwal_mulai && menit) {
        isian.jadwal_selesai = tambahMenit(isian.jadwal_mulai, menit)
    }
})

function ubahSelesai(nilai) {
    isian.jadwal_selesai = nilai
    jarak.value = isian.jadwal_mulai && nilai ? selisihMenit(isian.jadwal_mulai, nilai) : null
}

// Hal pertama yang masih kurang, ditulis di samping tombol supaya operator
// tahu kenapa tombolnya mati. Jam selesai kembar dengan simpanSusulan.
const alasanMati = computed(() => {
    if (jumlahSiswa.value === 0) {
        return 'Pilih jenjang dan siswanya dulu'
    }

    const nama = ruangKirim.value.map((satu) => satu.ruangan.toLowerCase())

    if (nama.includes('')) {
        return 'Tulis nama ruangnya'
    }

    if (new Set(nama).size !== nama.length) {
        return 'Nama ruang tiap jenjang harus berbeda'
    }

    if (isian.jadwal_mulai === '') {
        return 'Isi jam mulainya'
    }

    if (isian.jadwal_selesai === '' || isian.jadwal_selesai <= isian.jadwal_mulai) {
        return 'Jam selesai harus sesudah jam mulai'
    }

    const terakhir = lama.value.mulaiTerakhir

    if (terakhir && tambahMenit(isian.jadwal_mulai, terakhir.menit) > isian.jadwal_selesai) {
        return terakhir.nama + ' baru bisa mulai ujian terakhirnya pukul ' + jam(tambahMenit(isian.jadwal_mulai, terakhir.menit))
    }

    return null
})

const galat = computed(() => [...new Set(Object.entries(isian.errors)
    .filter(([kunci]) => ['ujian', 'ruang'].some((awal) => kunci === awal || kunci.startsWith(awal + '.')))
    .map(([, pesan]) => pesan))])

function simpan() {
    if (alasanMati.value) {
        return
    }

    isian
        .transform((data) => ({ jadwal_mulai: data.jadwal_mulai, jadwal_selesai: data.jadwal_selesai, ruang: ruangKirim.value }))
        .post('/operator/sesi/susulan', {
            preserveScroll: true,
            // Halaman yang sama dimuat lagi dengan calon yang sudah berkurang.
            onSuccess: () => {
                pilihan.value = {}
                namaRuang.value = {}
                perJenjang.value = false
                jarak.value = null
                isian.jadwal_mulai = ''
                isian.jadwal_selesai = ''
                cariSiswa.value = ''
            },
        })
}

// Ruang kosong yang siswanya dipilih nanti di rinci jadwal, untuk ruang
// campuran. Jalur lama ini tetap ada, hanya pindah ke bawah halaman susulan.
const ruangKosong = ref(false)
const kosong = useForm({ ruangan: '', jadwal_mulai: '', jadwal_selesai: '' })
</script>

<template>
    <Utama atas-judul="Manajemen ujian · Jadwal ujian" judul="Jadwal susulan" lebar="max-w-3xl">
        <template #aksi>
            <Link href="/operator/sesi" class="tombol tombol-sekunder tombol-kecil">
                <Ikon nama="kembali" kelas="h-5 w-5" />
                Kembali ke jadwal
            </Link>
        </template>

        <Kosong v-if="! tahunAjaran" judul="Belum ada tahun ajaran yang dipakai" ikon="tahun">
            <template #aksi>
                <Link href="/operator/pengaturan" class="tombol tombol-utama">Buka tahun ajaran</Link>
            </template>
        </Kosong>

        <template v-else>
            <Kosong v-if="semuaSiswa.length === 0" judul="Tidak ada siswa yang perlu susulan" ikon="siswa" beres />

            <form v-else class="space-y-6" @submit.prevent="simpan">
                <section class="kartu space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">1</span>
                        <h2 class="text-lg font-semibold">Jenjang</h2>
                    </div>

                    <!-- Pola tombol jenjang Jadwalkan ujian, angkanya siswa yang
                         tidak datang. Boleh lebih dari satu. -->
                    <div role="group" aria-label="Jenjang" class="flex flex-wrap gap-2">
                        <button
                            v-for="satu in jenjang"
                            :key="satu.kunci ?? 'lainnya'"
                            type="button"
                            class="tombol grow basis-0 px-2 sm:grow-0 sm:basis-auto sm:px-5"
                            :class="dipilih.includes(satu.kunci) ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="dipilih.includes(satu.kunci)"
                            @click="alihJenjang(satu.kunci)"
                        >
                            <span v-if="satu.kunci === null">{{ satu.nama }}</span>
                            <span v-else><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                            <span v-if="satu.jumlah" class="text-sm font-normal opacity-80">{{ satu.jumlah }}</span>
                        </button>
                    </div>

                    <!-- Rekap siswa yang belum ujian untuk grup WhatsApp guru,
                         satu tombol per jenjang, keputusan pemilik produk 7
                         Desember 2026. Tidak bergantung pada jenjang yang dipilih. -->
                    <div v-if="rekapJenjang.length" class="space-y-2 border-t border-slate-200 pt-4">
                        <p class="text-sm font-medium text-slate-700">Salin rekap untuk WhatsApp</p>
                        <!-- Tombol sama lebar, supaya tidak terlipat tidak rata.
                             Di HP cukup X, XI, XII seperti tombol jenjang. -->
                        <div
                            class="grid gap-2"
                            :class="{
                                1: 'grid-cols-1 sm:max-w-48',
                                2: 'grid-cols-2 sm:max-w-96',
                                3: 'grid-cols-3',
                            }[rekapJenjang.length] ?? 'grid-cols-2 sm:grid-cols-4'"
                        >
                            <button
                                v-for="satu in rekapJenjang"
                                :key="'salin-' + (satu.kunci ?? 'lainnya')"
                                type="button"
                                class="tombol tombol-sekunder tombol-kecil justify-center px-2"
                                :aria-label="'Salin rekap ' + satu.nama"
                                @click="salinRekap(satu)"
                            >
                                <Ikon :nama="tersalin === String(satu.kunci) ? 'centang' : 'salin'" kelas="h-4 w-4 shrink-0" />
                                <span v-if="tersalin === String(satu.kunci)" class="truncate">Tersalin</span>
                                <span v-else-if="satu.kunci === null" class="truncate">{{ satu.nama }}</span>
                                <span v-else class="truncate"><span class="sr-only sm:not-sr-only">Kelas </span>{{ satu.nama.replace('Kelas ', '') }}</span>
                            </button>
                        </div>
                        <p v-if="gagalSalin" class="text-sm text-amber-800">Tidak bisa menyalin di browser ini.</p>
                    </div>
                </section>

                <section v-if="siswaJenjang.length" class="kartu space-y-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">2</span>
                        <h2 class="grow text-lg font-semibold">Siswa</h2>
                        <span class="text-base text-slate-600 tabular-nums">{{ jumlahSiswa }} siswa · {{ ujian.length }} ujian</span>
                    </div>

                    <template v-if="siswaJenjang.length > BARIS_TANPA_CARI">
                        <label for="cari-susulan" class="sr-only">Cari nama siswa</label>
                        <input id="cari-susulan" v-model="cariSiswa" type="search" class="isian" placeholder="Cari nama siswa">
                    </template>

                    <!-- Satu baris per siswa. Pil ujian bernomor urut
                         pengerjaannya, dan bisa diketuk untuk dilepas. -->
                    <ul v-if="tidakDatang.length" class="grid gap-3">
                        <li v-for="siswa in tidakDatang" :key="siswa.id" class="grid gap-2">
                            <Centang :model-value="ikut(siswa)" @update:model-value="alihSiswa(siswa, $event)">
                                <span class="flex flex-wrap justify-between gap-x-3">
                                    <span class="font-semibold">{{ siswa.nama }}</span>
                                    <span class="text-slate-600">{{ siswa.kelas }}</span>
                                </span>
                            </Centang>

                            <div class="flex flex-wrap gap-2 pl-4 sm:pl-11">
                                <button
                                    v-for="satu in siswa.ujian"
                                    :key="satu.paket_id"
                                    type="button"
                                    class="flex min-h-11 items-center gap-1.5 rounded-full border px-3 text-sm sm:min-h-9"
                                    :class="nyala(siswa, satu)
                                        ? 'border-merek-200 bg-merek-50 text-merek-800'
                                        : 'border-dashed border-slate-300 text-slate-500 hover:bg-slate-50'"
                                    :aria-pressed="nyala(siswa, satu)"
                                    :aria-label="(nyala(siswa, satu) ? 'Lepas ' : 'Pasang ') + satu.judul + ' untuk ' + siswa.nama"
                                    @click="alihUjian(siswa, satu)"
                                >
                                    <span v-if="nyala(siswa, satu)" class="font-semibold tabular-nums">{{ nomorUjian(siswa, satu) }}</span>
                                    <Ikon v-else nama="tambah" kelas="h-3.5 w-3.5" />
                                    {{ satu.judul }}
                                </button>
                            </div>
                        </li>
                    </ul>

                    <details
                        v-if="belumPernah.length"
                        class="group rounded-xl border border-slate-200"
                        :open="cariSiswa.trim() !== '' || belumPernah.some(ikut)"
                    >
                        <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 px-4 text-base text-slate-700">
                            <Ikon nama="panah" kelas="h-4 w-4 transition-[rotate] group-open:rotate-90" />
                            Belum pernah dijadwalkan
                            <span class="text-sm text-slate-500">{{ belumPernah.length }} siswa · {{ kelasBelumPernah.length }} kelas</span>
                        </summary>

                        <!-- Satu baris per kelas, siswanya muncul kalau dibuka.
                             Kotak centang kelas di luar tombol buka tutup, pola
                             langkah Peserta di Jadwalkan ujian. -->
                        <ul class="daftar mx-3 mb-3">
                            <li v-for="(kelas, urut) in kelasBelumPernah" :key="kelas.nama">
                                <div class="flex items-stretch">
                                    <label class="flex min-h-12 min-w-0 cursor-pointer items-center gap-3 py-2 pr-2 pl-4">
                                        <input
                                            type="checkbox"
                                            class="h-5 w-5 shrink-0 accent-merek-700"
                                            :checked="jumlahIkut(kelas) === kelas.siswa.length"
                                            :indeterminate="jumlahIkut(kelas) > 0 && jumlahIkut(kelas) < kelas.siswa.length"
                                            @change="centangKelas(kelas, $event)"
                                        >
                                        <span class="truncate text-base font-semibold">{{ kelas.nama }}</span>
                                    </label>
                                    <button
                                        type="button"
                                        class="flex min-h-12 grow items-center justify-end gap-3 py-2 pr-4 pl-2 text-base text-slate-600 hover:bg-slate-50"
                                        :aria-expanded="kelasTerbuka(kelas)"
                                        :aria-controls="'susulan-kelas-' + urut"
                                        @click="bukaTutupKelas(kelas)"
                                    >
                                        <span class="sr-only">Siswa {{ kelas.nama }},</span>
                                        <span class="tabular-nums">{{ jumlahIkut(kelas) }}/{{ kelas.siswa.length }}</span>
                                        <Ikon
                                            nama="panah"
                                            :kelas="'h-5 w-5 shrink-0 text-slate-500 transition-transform motion-reduce:transition-none' + (kelasTerbuka(kelas) ? ' rotate-90' : '')"
                                        />
                                    </button>
                                </div>

                                <ul
                                    v-show="kelasTerbuka(kelas)"
                                    :id="'susulan-kelas-' + urut"
                                    class="grid gap-3 border-t border-slate-100 p-3"
                                >
                                    <li v-for="siswa in kelas.siswa" :key="siswa.id" class="grid gap-2">
                                        <Centang :model-value="ikut(siswa)" @update:model-value="alihSiswa(siswa, $event)">
                                            <span class="font-semibold">{{ siswa.nama }}</span>
                                        </Centang>

                                        <div class="flex flex-wrap gap-2 pl-4 sm:pl-11">
                                            <button
                                                v-for="satu in siswa.ujian"
                                                :key="satu.paket_id"
                                                type="button"
                                                class="flex min-h-11 items-center gap-1.5 rounded-full border px-3 text-sm sm:min-h-9"
                                                :class="nyala(siswa, satu)
                                                    ? 'border-merek-200 bg-merek-50 text-merek-800'
                                                    : 'border-dashed border-slate-300 text-slate-500 hover:bg-slate-50'"
                                                :aria-pressed="nyala(siswa, satu)"
                                                :aria-label="(nyala(siswa, satu) ? 'Lepas ' : 'Pasang ') + satu.judul + ' untuk ' + siswa.nama"
                                                @click="alihUjian(siswa, satu)"
                                            >
                                                <span v-if="nyala(siswa, satu)" class="font-semibold tabular-nums">{{ nomorUjian(siswa, satu) }}</span>
                                                <Ikon v-else nama="tambah" kelas="h-3.5 w-3.5" />
                                                {{ satu.judul }}
                                            </button>
                                        </div>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </details>

                    <p v-if="tampil.length === 0" class="text-base text-slate-600">Tidak ada siswa yang cocok.</p>
                </section>

                <section v-if="jumlahSiswa" class="kartu space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-merek-700 text-sm font-semibold text-white" aria-hidden="true">3</span>
                        <h2 class="text-lg font-semibold">Ruang dan jam</h2>
                    </div>

                    <!-- Siswa dari beberapa jenjang: satu ruang dengan satu token dan
                         satu pengawas, atau satu ruang per jenjang dengan token dan
                         pengawas sendiri. Keputusan pemilik produk 7 Desember 2026. -->
                    <div v-if="jenjangTerisi.length > 1" role="group" aria-label="Ruang" class="grid grid-cols-2 gap-2 sm:max-w-md">
                        <button
                            v-for="[nilai, tulisan] in [[false, 'Satu ruang'], [true, 'Per jenjang']]"
                            :key="tulisan"
                            type="button"
                            class="tombol px-2"
                            :class="perJenjang === nilai ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="perJenjang === nilai"
                            @click="perJenjang = nilai"
                        >
                            {{ tulisan }}
                        </button>
                    </div>

                    <datalist id="daftar-ruang-susulan">
                        <option v-for="nama in ruangan" :key="nama" :value="nama" />
                    </datalist>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <template v-if="pisah">
                            <label v-for="satu in jenjangTerisi" :key="'ruang-' + (satu.kunci ?? 'lainnya')" class="block">
                                <span class="block text-base font-medium">Ruang {{ satu.nama }}</span>
                                <input
                                    :value="namaUntuk(satu)"
                                    type="text"
                                    maxlength="50"
                                    list="daftar-ruang-susulan"
                                    class="isian mt-2"
                                    @input="ubahNamaRuang(satu, $event.target.value)"
                                >
                            </label>
                        </template>

                        <Isian v-else v-slot="{ id }" v-model="isian.ruangan" label="Ruangan" class="sm:col-span-2">
                            <input :id="id" v-model="isian.ruangan" type="text" maxlength="50" list="daftar-ruang-susulan" class="isian mt-2">
                        </Isian>

                        <Isian v-slot="{ id }" v-model="isian.jadwal_mulai" label="Mulai" :kesalahan="isian.errors.jadwal_mulai">
                            <input :id="id" v-model="isian.jadwal_mulai" type="datetime-local" class="isian mt-2">
                        </Isian>

                        <!-- Siswa boleh mulai ujian berikutnya sampai jam ini, dan
                             tetap mendapat waktu penuh. Terisi sendiri dari siswa
                             yang paling lama. -->
                        <Isian v-slot="{ id }" v-model="isian.jadwal_selesai" label="Selesai" :kesalahan="isian.errors.jadwal_selesai">
                            <input :id="id" :value="isian.jadwal_selesai" type="datetime-local" class="isian mt-2" @input="ubahSelesai($event.target.value)">
                        </Isian>
                    </div>

                    <p v-if="lama.terlama && lama.terlama.jumlah > 1" class="text-base text-slate-600">
                        Paling lama {{ lama.terlama.nama }}: {{ lama.terlama.jumlah }} ujian, {{ tulisLama(lama.terlama.menit) }}.
                    </p>
                </section>

                <div v-if="siswaJenjang.length" class="space-y-2">
                    <p v-for="pesan in galat" :key="pesan" class="text-base text-red-700">{{ pesan }}</p>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                        <button type="submit" class="tombol tombol-utama w-full sm:w-auto sm:shrink-0" :disabled="Boolean(alasanMati) || isian.processing">
                            <Ikon nama="sesi" kelas="h-5 w-5" />
                            Jadwalkan susulan
                        </button>
                        <p v-if="alasanMati" class="text-base text-slate-600">{{ alasanMati }}</p>
                    </div>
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
