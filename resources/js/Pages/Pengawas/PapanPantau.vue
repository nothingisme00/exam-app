<script setup>
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import BarisPeserta from '../../Komponen/BarisPeserta.vue'
import Kosong from '../../Komponen/Kosong.vue'
import SaringKeadaan from '../../Komponen/SaringKeadaan.vue'
import Utama from '../../Layouts/Utama.vue'
import { segarBerkala } from '../../segar.js'
import { tanya } from '../../tanya.js'
import { ambil } from '../../ujian/kirim.js'

const props = defineProps({
    sesi: { type: Object, required: true },
    alasanBukaKembali: { type: Array, required: true },
    batasTambahanMenit: { type: Number, required: true },
})

const peserta = ref([])
const ringkasan = ref({ terputus: 0, belum_masuk: 0, mengerjakan: 0, selesai: 0 })
const token = ref(props.sesi.token)
const memuat = ref(true)
const catatanGagal = ref('')

// Disimpan sebagai yang tidak hadir, bukan yang hadir, supaya peserta yang
// baru ditambahkan operator di tengah penyegaran ikut tercentang.
const tidakHadir = ref([])
const sedangMembuka = ref(false)

const perluDaftarHadir = computed(() => ! token.value && props.sesi.status === 'terjadwal')
const jumlahHadir = computed(() => peserta.value.filter((satu) => ! tidakHadir.value.includes(satu.id)).length)

const saring = ref('semua')
const tampil = computed(() => (saring.value === 'semua'
    ? peserta.value
    : peserta.value.filter((orang) => orang.keadaan === saring.value)))

// PRD 11.4: pengawas dari link hanya punya satu halaman ini.
const dariLink = usePage().props.pengguna?.peran === 'pengawas'

let hentikan = null

async function segarkan() {
    const hasil = await ambil('/api/pengawas/sesi/' + props.sesi.id + '/pantau')

    memuat.value = false

    // Pengawas dari link ditolak begitu linknya diganti operator atau jam
    // tugasnya lewat. Itu bukan soal jaringan, jadi kalimatnya dibedakan.
    if (! hasil.berhasil) {
        catatanGagal.value = hasil.status === 403
            ? 'Link Anda sudah tidak berlaku. Minta link baru ke operator.'
            : 'Belum tersambung. Periksa jaringan.'

        return
    }

    catatanGagal.value = ''
    peserta.value = hasil.isi.peserta
    ringkasan.value = hasil.isi.ringkasan
    token.value = hasil.isi.sesi.token
}

function alih(id) {
    tidakHadir.value = tidakHadir.value.includes(id)
        ? tidakHadir.value.filter((satu) => satu !== id)
        : [...tidakHadir.value, id]
}

// Token baru terbit sesudah daftar hadir disimpan. Token bisa dipotret lalu
// dikirim ke teman di rumah, jadi yang tidak dicentang ditolak walaupun
// tahu tokennya.
function bukaSesi() {
    router.post('/pengawas/sesi/' + props.sesi.id + '/buka', { tidak_hadir: tidakHadir.value }, {
        preserveScroll: true,
        onStart: () => (sedangMembuka.value = true),
        onFinish: () => (sedangMembuka.value = false),
        onSuccess: (halaman) => {
            token.value = halaman.props.sesi.token
            segarkan()
        },
    })
}

async function tutupSesi() {
    // Siswa yang waktunya habis dan ikut dikumpulkan sudah disebut pesan
    // hijau sesudahnya, jadi tidak diulang di sini.
    if (await tanya('Tutup sesi ini? Siswa tidak bisa masuk lagi.', { tombol: 'Tutup sesi', bahaya: true })) {
        router.post('/pengawas/sesi/' + props.sesi.id + '/tutup')
    }
}

onMounted(() => {
    segarkan()
    hentikan = segarBerkala(segarkan)
})

onUnmounted(() => hentikan?.())
</script>

<template>
    <Utama
        :judul="sesi.nama"
        :keterangan="sesi.ruangan + ' · ' + sesi.mulai + ' sampai ' + sesi.selesai"
        lebar="max-w-4xl"
    >
        <template #aksi>
            <!-- Tautan biasa, karena tujuannya halaman cetak di luar Inertia. -->
            <a
                :href="'/pengawas/sesi/' + sesi.id + '/daftar-hadir'"
                target="_blank"
                class="tombol tombol-sekunder tombol-kecil"
            >
                Cetak daftar hadir
            </a>
            <Link v-if="! dariLink" href="/pengawas" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <div v-if="token" class="kartu text-center">
            <p class="text-base text-slate-600">Tulis token ini di papan tulis</p>
            <p class="mt-1 font-mono text-6xl font-bold tracking-widest tabular-nums">{{ token }}</p>
        </div>

        <div v-else-if="perluDaftarHadir" class="kartu">
            <h2 class="text-lg font-semibold">Daftar hadir</h2>
            <p class="mt-1 text-base text-slate-600">Hapus centang siswa yang tidak datang.</p>

            <p v-if="memuat" class="mt-4 text-base text-slate-600">Memuat daftar siswa.</p>

            <ul v-else class="mt-4 space-y-1">
                <li v-for="orang in peserta" :key="orang.id">
                    <label class="flex items-center gap-3 rounded-lg border border-slate-200 px-3 py-2">
                        <input
                            type="checkbox"
                            class="h-5 w-5"
                            :checked="! tidakHadir.includes(orang.id)"
                            @change="alih(orang.id)"
                        >
                        <span class="grow text-base">{{ orang.nama }}</span>
                        <span class="text-base text-slate-600">{{ orang.identitas }}</span>
                    </label>
                </li>
            </ul>

            <button
                type="button"
                class="tombol tombol-utama mt-4 w-full sm:w-auto"
                :disabled="memuat || sedangMembuka"
                @click="bukaSesi"
            >
                Buka sesi · {{ jumlahHadir }} dari {{ peserta.length }} hadir
            </button>
        </div>

        <Kosong v-else judul="Sesi sudah ditutup" ikon="sesi" />

        <p
            v-if="catatanGagal"
            class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-base text-amber-900"
        >
            {{ catatanGagal }}
        </p>

        <!-- Selama daftar hadir tampil, nama siswa sudah ada di sana. -->
        <template v-if="! perluDaftarHadir">
            <SaringKeadaan v-model="saring" :ringkasan="ringkasan" class="mt-4" />

            <p v-if="memuat" class="mt-4 text-base text-slate-600">Memuat daftar siswa.</p>

            <p v-else-if="peserta.length && ! tampil.length" class="mt-4 text-base text-slate-600">Tidak ada siswa.</p>

            <!-- Daftar kosong tergambar sebagai garis abu yang berdiri sendiri,
                 karena bingkai atas dan bawahnya menempel jadi satu. -->
            <ul v-else-if="tampil.length" class="daftar mt-4">
                <BarisPeserta
                    v-for="orang in tampil"
                    :key="orang.id"
                    :orang="orang"
                    :alasan="alasanBukaKembali"
                    :batas-menit="batasTambahanMenit"
                    @berubah="segarkan"
                />
            </ul>
        </template>

        <div v-if="sesi.status === 'berjalan'" class="mt-4">
            <button type="button" class="tombol tombol-bahaya" @click="tutupSesi">Tutup sesi</button>
        </div>
    </Utama>
</template>
