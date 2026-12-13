<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Ikon from './Ikon.vue'
import Isian from './Isian.vue'
import { kecilkanGambar } from '../gambar.js'
import { tanya } from '../tanya.js'

// Satu bagian di halaman Pengaturan, bukan halaman sendiri, sejak 4 Oktober
// 2026. Alamat simpannya tidak berubah.
const props = defineProps({
    nilai: { type: Object, required: true },
    bawaan: { type: Object, required: true },
    pilihanWarna: { type: Object, required: true },
    alamatMasuk: { type: String, required: true },
    alamatSekolah: { type: String, default: null },
    logoKedua: { type: String, default: null },
    pilihanNomorKepala: { type: Array, required: true },
    ttdKepala: { type: String, default: null },
    hariIni: { type: String, required: true },
})

const halaman = usePage()
const namaSekolah = computed(() => halaman.props.merek.nama)
const logo = computed(() => halaman.props.merek.logo)

// Logo kedua hanya tercetak di kiri kartu ujian, sejak 18 November 2026.
const daftarLogo = computed(() => [
    { judul: 'Logo', alamat: '/operator/tampilan/logo', gambar: logo.value },
    { judul: 'Logo kedua', keterangan: 'Tercetak di kartu ujian dan daftar hadir', alamat: '/operator/tampilan/logo-kedua', gambar: props.logoKedua },
])
const tahun = new Date().getFullYear()

// Isian yang dikosongkan kembali ke bawaan, jadi kalimat bawaan hanya jadi
// placeholder. Kalau dijadikan isi awal, menyimpan halaman ini membekukannya
// sebagai kalimat sekolah.
const milikSekolah = (kunci) => (props.nilai[kunci] === props.bawaan[kunci] ? '' : props.nilai[kunci])

const isian = useForm({
    warna: props.nilai.warna,
    nama_aplikasi: milikSekolah('nama_aplikasi'),
    sebutan_uts: milikSekolah('sebutan_uts'),
    sebutan_uas: milikSekolah('sebutan_uas'),
    nama_lengkap_uts: milikSekolah('nama_lengkap_uts'),
    nama_lengkap_uas: milikSekolah('nama_lengkap_uas'),
    sebutan_nomor_kepala: props.nilai.sebutan_nomor_kepala,
    pesan_masuk: milikSekolah('pesan_masuk'),
    tata_tertib: milikSekolah('tata_tertib'),
    pesan_selesai: milikSekolah('pesan_selesai'),
    pesan_guru: milikSekolah('pesan_guru'),
    kepala_sekolah: props.nilai.kepala_sekolah ?? '',
    nip_kepala_sekolah: props.nilai.nip_kepala_sekolah ?? '',
    kota: props.nilai.kota ?? '',
    alamat: props.alamatSekolah ?? '',
})

// Bawaannya nama aplikasi dari Pengaturan superadmin, bukan nama sekolah.
const aplikasiTampil = computed(() => isian.nama_aplikasi || props.bawaan.nama_aplikasi)

function simpan() {
    isian.put('/operator/tampilan', { preserveScroll: true })
}

// Logo dikirim begitu dipilih. Foto dari HP bisa melewati batas unggah PHP,
// jadi dikecilkan dulu di browser seperti gambar soal.
const logoBaru = useForm({ logo: null })
const sedangDiunggah = ref(null)

async function unggahLogo(peristiwa, butir) {
    const asli = peristiwa.target.files[0]
    peristiwa.target.value = ''

    if (! asli) {
        return
    }

    sedangDiunggah.value = butir.alamat
    logoBaru.logo = await kecilkanGambar(asli)
    logoBaru.post(butir.alamat, { forceFormData: true, preserveScroll: true })
}

async function hapusLogo(butir) {
    if (await tanya(`Hapus ${butir.judul.toLowerCase()}?`, { tombol: 'Hapus', bahaya: true })) {
        router.delete(butir.alamat, { preserveScroll: true })
    }
}

// Tanda tangan juga dikecilkan di browser dulu, lalu latarnya dibuang server.
const ttdBaru = useForm({ ttd: null })

async function unggahTandaTangan(peristiwa) {
    const asli = peristiwa.target.files[0]
    peristiwa.target.value = ''

    if (! asli) {
        return
    }

    ttdBaru.ttd = await kecilkanGambar(asli)
    ttdBaru.post('/operator/tampilan/tanda-tangan', { forceFormData: true, preserveScroll: true })
}

async function hapusTandaTangan() {
    if (await tanya('Hapus tanda tangan kepala sekolah?', { tombol: 'Hapus', bahaya: true })) {
        router.delete('/operator/tampilan/tanda-tangan', { preserveScroll: true })
    }
}
</script>

<template>
    <section>
        <h2 class="text-lg font-bold">Tampilan sekolah</h2>

        <form class="mt-4 space-y-6" @submit.prevent="simpan">
            <section class="kartu space-y-4">
                <h3 class="text-lg font-semibold">Identitas sekolah</h3>

                <div v-for="butir in daftarLogo" :key="butir.alamat">
                    <p class="text-base font-medium">{{ butir.judul }}</p>
                    <p v-if="butir.keterangan" class="text-sm text-slate-600">{{ butir.keterangan }}</p>

                    <div class="mt-2 flex items-center gap-4">
                        <div class="tiruan flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 p-2">
                            <img v-if="butir.gambar" :src="butir.gambar" :alt="butir.judul" class="max-h-full max-w-full object-contain">
                            <span v-else class="text-sm text-slate-500">Belum ada</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                            <label class="tombol tombol-sekunder tombol-kecil cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-merek-700">
                                {{ logoBaru.processing && sedangDiunggah === butir.alamat ? 'Mengunggah' : (butir.gambar ? 'Ganti' : 'Unggah') }}
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="sr-only"
                                    :disabled="logoBaru.processing"
                                    @change="unggahLogo($event, butir)"
                                >
                            </label>

                            <button v-if="butir.gambar" type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusLogo(butir)">
                                Hapus
                            </button>
                        </div>
                    </div>

                    <p v-if="logoBaru.errors.logo && sedangDiunggah === butir.alamat" class="mt-1 text-base text-red-700">{{ logoBaru.errors.logo }}</p>
                </div>

                <!-- Kodenya ditetapkan pengelola aplikasi, bukan operator,
                     karena ikut tercetak di tabel akun guru yang sudah dibagikan. -->
                <div>
                    <p class="text-base font-medium">Alamat masuk</p>
                    <p class="mt-1 text-base break-all text-slate-700">{{ alamatMasuk }}</p>
                </div>

                <Isian v-slot="{ id }" label="Nama aplikasi" :kesalahan="isian.errors.nama_aplikasi">
                    <input
                        :id="id"
                        v-model="isian.nama_aplikasi"
                        type="text"
                        maxlength="40"
                        class="isian mt-2"
                        :placeholder="bawaan.nama_aplikasi"
                    >
                </Isian>

                <fieldset>
                    <legend class="text-base font-medium">Warna</legend>

                    <!-- Tiap pil membawa data-warna sendiri, jadi warnanya
                         tampil apa adanya walaupun halaman ini masih memakai
                         warna yang tersimpan. -->
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="(nama, kunci) in pilihanWarna"
                            :key="kunci"
                            type="button"
                            :data-warna="kunci"
                            class="tombol tombol-kecil"
                            :class="isian.warna === kunci ? 'tombol-utama' : 'tombol-sekunder'"
                            :aria-pressed="isian.warna === kunci"
                            @click="isian.warna = kunci"
                        >
                            <span class="h-4 w-4 rounded-full border border-white bg-merek-700" aria-hidden="true" />
                            {{ nama }}
                        </button>
                    </div>

                    <p v-if="isian.errors.warna" class="mt-1 text-base text-red-700">{{ isian.errors.warna }}</p>
                </fieldset>

                <!-- Tanda tangan rapor wali kelas, PRD bagian 7.11. -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian v-model="isian.kepala_sekolah" label="Kepala sekolah" placeholder="Nama lengkap dan gelar" :kesalahan="isian.errors.kepala_sekolah" />
                    <!-- Kepala sekolah swasta sering tidak punya NIP, jadi
                         sebutan nomornya dipilih. Tercetak di kartu dan rapor. -->
                    <Isian v-slot="{ id }" label="Nomor induk kepala sekolah" :kesalahan="isian.errors.nip_kepala_sekolah || isian.errors.sebutan_nomor_kepala">
                        <div class="mt-2 flex gap-2">
                            <select v-model="isian.sebutan_nomor_kepala" class="isian w-28 shrink-0" aria-label="Jenis nomor induk">
                                <option v-for="sebutan in pilihanNomorKepala" :key="sebutan" :value="sebutan">{{ sebutan }}</option>
                            </select>
                            <input :id="id" v-model="isian.nip_kepala_sekolah" type="text" maxlength="30" class="isian min-w-0 flex-1" placeholder="Tidak wajib">
                        </div>
                    </Isian>
                    <Isian v-model="isian.kota" label="Kota" placeholder="Bekasi" :kesalahan="isian.errors.kota" />
                    <!-- Tercetak di kop daftar hadir sejak 28 November 2026.
                         Kotak tiga baris dengan batas yang sama dengan isian
                         superadmin, karena kolomnya satu. Isian satu baris dulu
                         membuang ganti baris tanpa spasi. Audit 29 November 2026. -->
                    <Isian v-slot="{ id }" label="Alamat sekolah" class="sm:col-span-2" :kesalahan="isian.errors.alamat">
                        <textarea :id="id" v-model="isian.alamat" rows="3" maxlength="255" class="isian mt-2" placeholder="Jl. Raya Galang No. 1, Bekasi" />
                    </Isian>
                </div>

                <!-- Tanda tangan digital kepala sekolah di kartu ujian dan
                     rapor. Pratinjaunya tiruan blok tanda tangan kartu di atas
                     latar kotak kotak, supaya latar yang sudah dibuang terlihat. -->
                <div>
                    <p class="text-base font-medium">Tanda tangan kepala sekolah</p>
                    <p class="text-sm text-slate-600">Foto di kertas putih. Latarnya dibuang otomatis.</p>

                    <div class="mt-2 flex flex-wrap items-center gap-4">
                        <div
                            class="tiruan w-56 shrink-0 rounded-xl border border-slate-200 px-3 py-2 text-center text-xs text-slate-900"
                            style="background: repeating-conic-gradient(#e2e8f0 0 25%, #fff 0 50%) 0 0 / 12px 12px"
                            aria-hidden="true"
                        >
                            <p>{{ isian.kota ? isian.kota + ', ' : '' }}{{ hariIni }}</p>
                            <p>Kepala Sekolah,</p>
                            <div class="relative h-8">
                                <img v-if="ttdKepala" :src="ttdKepala" alt="" class="absolute -bottom-2 left-1/2 max-h-10 max-w-48 -translate-x-1/2 object-contain">
                            </div>
                            <p class="font-bold underline">{{ isian.kepala_sekolah || '(.................................)' }}</p>
                            <p v-if="isian.nip_kepala_sekolah">{{ isian.sebutan_nomor_kepala }} {{ isian.nip_kepala_sekolah }}</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                            <label class="tombol tombol-sekunder tombol-kecil cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-merek-700">
                                {{ ttdBaru.processing ? 'Mengunggah' : (ttdKepala ? 'Ganti' : 'Unggah') }}
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    class="sr-only"
                                    :disabled="ttdBaru.processing"
                                    @change="unggahTandaTangan"
                                >
                            </label>

                            <button v-if="ttdKepala" type="button" class="tombol tombol-bahaya tombol-kecil" @click="hapusTandaTangan">
                                Hapus
                            </button>
                        </div>
                    </div>

                    <p v-if="ttdBaru.errors.ttd" class="mt-1 text-base text-red-700">{{ ttdBaru.errors.ttd }}</p>
                </div>
            </section>

            <!-- Ikut berubah saat operator mengetik dan memilih warna, sebelum
                 disimpan. Hanya gambaran, jadi disembunyikan dari pembaca
                 layar. Dulu di kolom kanan halaman, dan sejak tampilan sekolah
                 jadi satu bagian di Pengaturan ia duduk di bawah Identitas sekolah
                 dengan lebar dipatok supaya tidak melar selebar halaman. -->
            <section class="kartu max-w-sm" :data-warna="isian.warna">
                <h3 class="judul-kelompok">Pratinjau layar masuk</h3>

                <!-- Tiruan kecil Layouts/Tamu.vue dan Pages/Masuk.vue. Kalau
                     layar masuk berubah, tiruan ini ikut disesuaikan. -->
                <div class="tiruan mt-4 overflow-hidden rounded-xl bg-latar" aria-hidden="true">
                    <div class="relative overflow-hidden rounded-b-[20px] bg-merek-900 px-4 pt-4 pb-14 text-white">
                        <span class="tamu-lingkaran -top-16 -right-12 size-36" />
                        <span class="tamu-lingkaran tamu-lingkaran-merek -top-10 -right-5 size-20" />

                        <div class="relative flex items-center gap-2.5">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-lg" :class="logo ? 'bg-white p-1' : 'tamu-ubin'">
                                <img v-if="logo" :src="logo" alt="" class="h-full w-full object-contain">
                                <Ikon v-else nama="sekolah" kelas="h-5 w-5" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm leading-snug font-bold">{{ namaSekolah }}</p>
                                <p v-if="aplikasiTampil !== namaSekolah" class="text-xs text-merek-200">{{ aplikasiTampil }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="-mt-10 px-3 pb-3">
                        <div class="panel-tamu relative space-y-3 rounded-2xl bg-white p-4">
                            <p class="text-lg leading-tight font-extrabold tracking-tight text-slate-900">Selamat datang kembali</p>
                            <span class="isian block h-10 min-h-0" />
                            <span class="isian block h-10 min-h-0" />
                            <span class="tombol tombol-utama w-full">Masuk</span>
                        </div>
                        <p class="mt-3 text-center text-sm text-slate-500">&copy; {{ tahun }} {{ namaSekolah }}</p>
                    </div>
                </div>
            </section>

            <section class="kartu space-y-4">
                <h3 class="text-lg font-semibold">Sebutan ujian</h3>

                <div class="grid gap-4 sm:grid-cols-2">
                    <Isian v-slot="{ id }" label="Pengganti UTS" :kesalahan="isian.errors.sebutan_uts">
                        <input :id="id" v-model="isian.sebutan_uts" type="text" maxlength="30" class="isian mt-2" :placeholder="bawaan.sebutan_uts">
                    </Isian>

                    <!-- Nama lengkap tercetak di judul kartu ujian. -->
                    <Isian v-slot="{ id }" label="Nama lengkap UTS" :kesalahan="isian.errors.nama_lengkap_uts">
                        <input :id="id" v-model="isian.nama_lengkap_uts" type="text" maxlength="40" class="isian mt-2" :placeholder="bawaan.nama_lengkap_uts">
                    </Isian>

                    <Isian v-slot="{ id }" label="Pengganti UAS" :kesalahan="isian.errors.sebutan_uas">
                        <input :id="id" v-model="isian.sebutan_uas" type="text" maxlength="30" class="isian mt-2" :placeholder="bawaan.sebutan_uas">
                    </Isian>

                    <Isian v-slot="{ id }" label="Nama lengkap UAS" :kesalahan="isian.errors.nama_lengkap_uas">
                        <input :id="id" v-model="isian.nama_lengkap_uas" type="text" maxlength="40" class="isian mt-2" :placeholder="bawaan.nama_lengkap_uas">
                    </Isian>
                </div>
            </section>

            <!-- Keempatnya dibaca siswa, jadi kata gagal dan error ditolak
                 server. Tidak ada satupun yang sampai ke layar pengerjaan. -->
            <section class="kartu space-y-4">
                <h3 class="text-lg font-semibold">Pesan untuk siswa</h3>

                <Isian
                    v-slot="{ id }"
                    label="Di layar masuk"
                    keterangan="Tersimpan, tetapi sekarang tidak ditampilkan di layar masuk."
                    :kesalahan="isian.errors.pesan_masuk"
                >
                    <textarea
                        :id="id"
                        v-model="isian.pesan_masuk"
                        rows="3"
                        maxlength="300"
                        class="isian mt-2"
                        :placeholder="bawaan.pesan_masuk"
                    />
                </Isian>

                <Isian v-slot="{ id }" label="Tata tertib sebelum mulai" :kesalahan="isian.errors.tata_tertib">
                    <textarea
                        :id="id"
                        v-model="isian.tata_tertib"
                        rows="3"
                        maxlength="400"
                        class="isian mt-2"
                        placeholder="Misalnya: HP dalam mode senyap, tas di depan kelas."
                    />
                </Isian>

                <Isian v-slot="{ id }" label="Sesudah mengumpulkan" :kesalahan="isian.errors.pesan_selesai">
                    <textarea
                        :id="id"
                        v-model="isian.pesan_selesai"
                        rows="2"
                        maxlength="300"
                        class="isian mt-2"
                        :placeholder="bawaan.pesan_selesai"
                    />
                </Isian>
            </section>

            <section class="kartu space-y-4">
                <h3 class="text-lg font-semibold">Pesan untuk guru</h3>

                <Isian v-slot="{ id }" label="Pesan di beranda guru" :kesalahan="isian.errors.pesan_guru">
                    <textarea
                        :id="id"
                        v-model="isian.pesan_guru"
                        rows="3"
                        maxlength="500"
                        class="isian mt-2"
                        placeholder="Misalnya: soal UAS dikumpulkan paling lambat 5 Desember."
                    />
                </Isian>
            </section>

            <button type="submit" class="tombol tombol-utama" :disabled="isian.processing">
                Simpan tampilan
            </button>
        </form>

        <!-- Biasanya dipakai sekali, sebelum sekolah berhenti berlangganan.
             Berupa tautan biasa karena balasannya berkas, bukan halaman. -->
        <p class="mt-8 text-base text-slate-600">
            <a href="/operator/unduh-data" class="tombol tombol-sekunder tombol-kecil">Unduh seluruh data sekolah</a>
            berisi siswa, guru, soal, paket, dan nilai dalam satu berkas Excel.
        </p>
    </section>
</template>
