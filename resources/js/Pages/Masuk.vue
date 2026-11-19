<script setup>
import { onMounted, ref } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { KATA_SANDI, USERNAME } from '../batasAkun.js'
import Ikon from '../Komponen/Ikon.vue'
import Isian from '../Komponen/Isian.vue'
import Tamu from '../Layouts/Tamu.vue'
import { buangSemuaDraf } from '../soal/draf.js'
import { buangSoalKalauLewat } from '../ujian/penyimpanan.js'

// Daftar sekolah hanya dikirim server kalau memang ada lebih dari satu dan
// orangnya tidak datang lewat alamat sekolahnya sendiri, misalnya /gim.
// Selama masih satu sekolah, layar ini tidak bertambah satu langkahpun,
// karena menambah langkah di layar masuk siswa pada pagi hari ujian jauh
// lebih mahal daripada kelihatannya.
const props = defineProps({
    sekolah: { type: Array, default: () => [] },
    sekolahId: { type: Number, default: null },
    // Pesan operator dari halaman Tampilan sekolah. Sejak 3 Oktober 2026
    // tidak digambar di layar ini, atas permintaan pemilik produk yang
    // menggantinya dengan nama aplikasi di bawah. Isiannya sengaja tetap ada
    // di halaman Tampilan sekolah, jadi propnya dibiarkan sampai ada
    // keputusan memakainya lagi atau membuangnya sekalian.
    petunjuk: { type: String, required: true },
})

// Logo, nama, dan warna sekolah dipilih server lewat alamat masuknya.
// Tanpa alamat itu yang tampil nama aplikasi.
const merek = usePage().props.merek

const lihatSandi = ref(false)

// Tahun dari jam perangkat. Ini hanya tulisan di kaki halaman, bukan waktu
// ujian, jadi tidak perlu dikoreksi ke jam server seperti hitung mundur.
const tahun = new Date().getFullYear()

const isian = useForm({
    identitas: '',
    kata_sandi: '',
    sekolah_id: props.sekolahId ?? (props.sekolah.length > 0 ? props.sekolah[0].id : null),
})

// PC lab yang mati di tengah ujian tidak pernah membersihkan soal di
// perangkatnya. Halaman masuk membuangnya begitu waktu ujiannya lewat, supaya
// tidak terbaca siswa sesi berikutnya. Jawaban yang belum terkirim tetap ada.
//
// Draf soal guru (beserta kuncinya) dan antrean nilai juga dibuang di sini,
// karena sesi yang berakhir tanpa tombol Keluar meninggalkannya untuk orang
// berikutnya di komputer yang sama.
onMounted(() => {
    buangSemuaDraf()
    buangSoalKalauLewat().catch(() => {})
})

function kirim() {
    isian.post('/masuk', {
        onFinish: () => isian.reset('kata_sandi'),
    })
}
</script>

<template>
    <Tamu>
        <template #judul>
            <h1 class="text-2xl font-bold tracking-tight">{{ merek.aplikasi }}</h1>
            <p v-if="merek.aplikasi !== merek.nama" class="mt-1 text-base font-medium text-white/90">{{ merek.nama }}</p>
            <p class="mt-1 text-base text-white/90">Masuk memakai akun sekolah Anda</p>
        </template>

        <div class="kartu">
            <p
                v-if="isian.errors.identitas"
                class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-base text-red-800"
            >
                {{ isian.errors.identitas }}
            </p>

            <form class="space-y-4" @submit.prevent="kirim">
                <Isian v-if="sekolah.length > 0" v-slot="{ id }" label="Sekolah">
                    <select :id="id" v-model="isian.sekolah_id" class="isian mt-2">
                        <option v-for="satu in sekolah" :key="satu.id" :value="satu.id">
                            {{ satu.nama }}
                        </option>
                    </select>
                </Isian>

                <Isian v-slot="{ id }" v-model="isian.identitas" label="Username">
                    <input
                        :id="id"
                        v-model="isian.identitas"
                        type="text"
                        :maxlength="USERNAME.max"
                        autocomplete="username"
                        autocapitalize="off"
                        autocorrect="off"
                        spellcheck="false"
                        class="isian mt-2"
                    >
                </Isian>

                <!-- Kata sandi bisa dilihat, karena siswa menyalinnya dari
                     kartu ujian dan guru dari tabel akun. Keduanya huruf dan
                     angka acak yang gampang salah ketik di papan ketik HP,
                     dan salah masuk pada pagi ujian berarti memanggil
                     pengawas. Koreksi otomatis papan ketik dimatikan di kedua
                     isian, supaya username dan kata sandi yang ditampilkan
                     tidak diganti kata yang mirip. -->
                <Isian
                    v-slot="{ id }"
                    v-model="isian.kata_sandi"
                    label="Kata sandi"
                    :kesalahan="isian.errors.kata_sandi"
                >
                    <div class="relative mt-2">
                        <input
                            :id="id"
                            v-model="isian.kata_sandi"
                            :type="lihatSandi ? 'text' : 'password'"
                            :maxlength="KATA_SANDI.max"
                            autocomplete="current-password"
                            autocapitalize="off"
                            autocorrect="off"
                            spellcheck="false"
                            class="isian tanpa-mata-bawaan pr-14"
                        >

                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex w-14 items-center justify-center rounded-r-xl text-slate-500 hover:text-merek-700"
                            :aria-label="lihatSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            @click="lihatSandi = ! lihatSandi"
                        >
                            <!-- Ikonnya menggambarkan keadaan sekarang, bukan
                                 tindakan tombolnya. Mata dicoret berarti kata
                                 sandi sedang tersembunyi. Tulisan aria-label
                                 yang menyebut tindakannya. -->
                            <Ikon :nama="lihatSandi ? 'pantau' : 'sembunyi'" kelas="h-5 w-5" />
                        </button>
                    </div>
                </Isian>

                <button
                    type="submit"
                    class="tombol tombol-utama w-full"
                    :disabled="isian.processing"
                >
                    Masuk
                </button>
            </form>
        </div>

        <p class="mt-5 text-center text-base text-slate-500">{{ merek.aplikasi }} &middot; {{ tahun }}</p>
    </Tamu>
</template>
