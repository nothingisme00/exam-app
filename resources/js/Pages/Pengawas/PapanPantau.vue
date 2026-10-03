<script setup>
import { Link, router } from '@inertiajs/vue3'
import { computed, onMounted, onUnmounted, ref } from 'vue'
import BarisPeserta, { KEADAAN } from '../../Komponen/BarisPeserta.vue'
import Kosong from '../../Komponen/Kosong.vue'
import Utama from '../../Layouts/Utama.vue'
import { tanya } from '../../tanya.js'
import { ambil } from '../../ujian/kirim.js'

const props = defineProps({
    sesi: { type: Object, required: true },
    alasanBukaKembali: { type: Array, required: true },
    batasTambahanMenit: { type: Number, required: true },
})

const JEDA_SEGAR_DETIK = 30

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

let denyut = null

async function segarkan() {
    const hasil = await ambil('/api/pengawas/sesi/' + props.sesi.id + '/pantau')

    memuat.value = false

    // Pengawas dari link ditolak begitu linknya diganti operator atau jam
    // tugasnya lewat. Itu bukan soal jaringan, jadi kalimatnya dibedakan.
    if (! hasil.berhasil) {
        catatanGagal.value = hasil.status === 403
            ? 'Akses Anda ke ruang ini sudah berakhir. Mintalah link baru ke operator.'
            : 'Papan pantau belum bisa disegarkan. Periksa jaringan lalu tunggu sebentar.'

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
    const isi = 'Tutup sesi ini? Token langsung tidak berlaku dan siswa tidak bisa masuk lagi. '
        + 'Siswa yang waktunya sudah habis ikut dikumpulkan.'

    if (await tanya(isi, { tombol: 'Tutup sesi', bahaya: true })) {
        router.post('/pengawas/sesi/' + props.sesi.id + '/tutup')
    }
}

onMounted(() => {
    segarkan()
    denyut = setInterval(segarkan, JEDA_SEGAR_DETIK * 1000)
})

onUnmounted(() => clearInterval(denyut))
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
            <Link href="/pengawas" class="tombol tombol-sekunder tombol-kecil">Kembali</Link>
        </template>

        <div v-if="token" class="kartu text-center">
            <p class="text-base text-slate-600">Tulis token ini di papan tulis</p>
            <p class="mt-1 font-mono text-6xl font-bold tracking-widest tabular-nums">{{ token }}</p>
            <p class="mt-2 text-base text-slate-600">
                Token berlaku untuk seluruh ruangan dan tidak tercetak di kartu siswa.
            </p>
        </div>

        <div v-else-if="perluDaftarHadir" class="kartu">
            <h2 class="text-lg font-semibold">Daftar hadir</h2>
            <p class="mt-1 text-base text-slate-600">
                Hapus centang siswa yang tidak ada di ruangan. Token terbit sesudah ini.
            </p>

            <p v-if="memuat" class="mt-4 text-base text-slate-600">Sedang mengambil daftar peserta.</p>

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
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div
                    v-for="(kabar, nama) in KEADAAN"
                    :key="nama"
                    class="rounded-xl border border-slate-200 bg-white p-4 text-center"
                >
                    <p class="text-2xl font-semibold tabular-nums">{{ ringkasan[nama] }}</p>
                    <p class="text-base text-slate-600">{{ kabar.kata }}</p>
                </div>
            </div>

            <p v-if="memuat" class="mt-4 text-base text-slate-600">Sedang mengambil keadaan ruangan.</p>

            <ul v-else class="daftar mt-4">
                <BarisPeserta
                    v-for="orang in peserta"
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
