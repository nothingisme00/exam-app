<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { buatAlarm, sirene } from '../../alarm.js'
import { ambilTanda, buatPengamat, hapusTanda, nilaiTanda } from '../../ujian/kunci.js'
import { buatMesin } from '../../ujian/mesin.js'
import { bentukWaktu, terjemahkan } from '../../ujian/pesan.js'

const AMBANG_MERAH_DETIK = 5 * 60

const mesin = buatMesin()

const siap = ref(false)
const kosong = ref(false)
const nomor = ref(0)
const sisa = ref(null)
const papan = ref(false)
const gambarBesar = ref(null)
const konfirmasi = ref(false)
const sedangKumpul = ref(false)
const catatanKumpul = ref('')
const isi = ref({ soal: [], jawaban: new Map(), tertunda: 0, kodeBerhenti: null, terkunci: false })
const kodeBuka = ref('')
const kodeBelumCocok = ref(false)

let detak = null
let sudahOtomatis = false
let menujuSelesai = false
let sireneTertunda = false
let penahanLayar = null

// Kunci layar dan sirene, keputusan pemilik produk 10 Oktober 2026. Siswa
// yang meninggalkan halaman ini terkunci sampai pengawas membukanya, dan
// waktunya tetap berjalan. Server yang menyalakannya, jadi siswa dari rumah
// dan sekolah yang mematikan sakelarnya hanya dihitung keluarnya.
const alarm = buatAlarm(sirene)
const terkunci = computed(() => Boolean(isi.value.terkunci))

const pengamat = buatPengamat({
    pesertaId: () => mesin.keadaan.sesi?.peserta_id,
    boleh: () => siap.value && ! isi.value.kodeBerhenti && ! sedangKumpul.value && ! menujuSelesai && sisa.value !== 0,
    saatKeluar: () => {
        const hasil = mesin.mulaiKeluar()

        // Dibunyikan di penanganan peristiwa itu juga, selagi halamannya
        // belum dibekukan Chrome.
        if (hasil?.berbunyi) {
            alarm.bunyikan()
        }

        return hasil ? { keluar: hasil.keluar, tutupKe: hasil.tutupKe } : {}
    },
    saatKembali: (detik) => {
        mesin.selesaiKeluar(detik).catch(() => {})
    },
})

const soalSekarang = computed(() => isi.value.soal[nomor.value] ?? null)
const jumlah = computed(() => isi.value.soal.length)
const belumTerjawab = computed(() => isi.value.soal.filter((satu) => ! terisi(satu.id)).length)
const waktuMenipis = computed(() => sisa.value !== null && sisa.value <= AMBANG_MERAH_DETIK)

function jawabanDari(soalId) {
    return isi.value.jawaban.get(soalId) ?? { pilihan_ids: [], teks: null, ragu: false }
}

function terisi(soalId) {
    const satu = jawabanDari(soalId)

    return satu.pilihan_ids.length > 0 || Boolean(satu.teks && satu.teks.trim())
}

function warnaPapan(soal) {
    if (jawabanDari(soal.id).ragu) {
        return 'border-amber-500 bg-amber-100 text-amber-900'
    }

    return terisi(soal.id)
        ? 'border-emerald-600 bg-emerald-100 text-emerald-900'
        : 'border-slate-300 bg-white text-slate-700'
}

function dipilih(soalId, pilihanId) {
    return jawabanDari(soalId).pilihan_ids.includes(pilihanId)
}

function pilih(soal, pilihanId) {
    const sekarang = jawabanDari(soal.id).pilihan_ids

    const baru = soal.jenis === 'pgk'
        ? (sekarang.includes(pilihanId)
            ? sekarang.filter((satu) => satu !== pilihanId)
            : [...sekarang, pilihanId])
        : [pilihanId]

    mesin.jawab(soal.id, { pilihan_ids: baru })
}

function tulisEsai(soal, teks) {
    mesin.jawab(soal.id, { teks })
}

function tandaiRagu(soal) {
    mesin.jawab(soal.id, { ragu: ! jawabanDari(soal.id).ragu })
}

// Tidak ada konfirmasi saat pindah soal. Siswa pindah soal ratusan kali.
function keSoal(tujuan) {
    if (tujuan < 0 || tujuan >= jumlah.value) {
        return
    }

    nomor.value = tujuan
    papan.value = false
    history.pushState({ nomor: tujuan }, '')
    window.scrollTo(0, 0)
}

// Tombol kembali browser memindahkan ke soal sebelumnya, bukan keluar ujian.
function tanganiKembali(peristiwa) {
    const tujuan = peristiwa.state?.nomor

    nomor.value = typeof tujuan === 'number' ? tujuan : Math.max(0, nomor.value - 1)
    papan.value = false
}

async function kumpulkan() {
    sedangKumpul.value = true
    catatanKumpul.value = ''

    const hasil = await mesin.kumpulkan()

    sedangKumpul.value = false

    if (! hasil.berhasil) {
        catatanKumpul.value = hasil.kode
            ? terjemahkan(hasil.kode)
            : 'Jawaban Anda sudah aman tersimpan di perangkat dan sedang dikirim. Coba sekali lagi.'

        return
    }

    // Pindah ke layar selesai bukan meninggalkan ujian.
    menujuSelesai = true
    hapusTanda()
    window.location.href = '/siswa/selesai'
}

function detik() {
    sisa.value = mesin.sisaDetik()

    // Waktu habis berarti langsung dikumpulkan, tanpa menunggu siswa menekan
    // apapun. Kalau tidak, jawabannya tidak pernah sampai ke server.
    if (sisa.value === 0 && ! sudahOtomatis && ! isi.value.kodeBerhenti) {
        sudahOtomatis = true
        kumpulkan()
    }
}

// PRD 12: halaman ujian yang ditinggalkan, misalnya pindah ke aplikasi lain,
// dicatat untuk pengawas, dan sejak 10 Oktober 2026 mengunci layar ini.
// Aturan kapan disebut keluar ada di ujian/kunci.js.
function saatTerlihatBerubah() {
    if (document.visibilityState === 'hidden') {
        pengamat.tersembunyi()

        return
    }

    mintaLayarMenyala()

    if (document.hasFocus()) {
        pengamat.kembali()
    }
}

// Fokus yang hilang selagi halaman tetap terlihat: layar terbagi, jendela
// mengambang, tirai notifikasi, atau alt-tab di PC lab.
function saatFokusHilang() {
    if (document.visibilityState === 'visible') {
        pengamat.hilangFokus()
    }
}

function saatFokusKembali() {
    if (document.visibilityState === 'visible') {
        pengamat.kembali()
    }
}

function saatPergi() {
    pengamat.pergi()
}

function saatMuncul(peristiwa) {
    if (peristiwa.persisted) {
        pengamat.muncul()
        periksaTanda()
    }
}

// Kepergian yang baru ketahuan saat halaman dimuat, misalnya Chrome yang
// ditutup paksa lalu dibuka lagi. Sirenenya menunggu ketukan pertama, karena
// halaman yang baru dimuat belum boleh memutar suara.
async function periksaTanda() {
    const hasil = nilaiTanda(ambilTanda(mesin.keadaan.sesi?.peserta_id))

    if (! hasil || isi.value.kodeBerhenti) {
        return
    }

    if (hasil.jenis === 'lanjut') {
        await mesin.pastikanHitungan(hasil)
    } else {
        sireneTertunda = Boolean(mesin.mulaiKeluar()?.berbunyi)
    }

    await mesin.selesaiKeluar(hasil.detik)
}

// Layar penuh menyembunyikan bilah notifikasi. Keluar dari layar penuh tidak
// dihitung keluar, karena tombol kembali Android di layar penuh justru
// keluar dari layar penuh, dan tombol itu wajib tetap memindahkan ke soal
// sebelumnya sesuai PRD 11.3. Diminta lagi di ketukan berikutnya.
function masukLayarPenuh() {
    const akar = document.documentElement

    if (! document.fullscreenEnabled || document.fullscreenElement || ! akar.requestFullscreen) {
        return
    }

    akar.requestFullscreen({ navigationUI: 'hide' }).catch(() => {})
}

// Supaya layar yang mati sendiri tidak terhitung keluar dan mengunci.
async function mintaLayarMenyala() {
    if ((penahanLayar && ! penahanLayar.released) || document.visibilityState !== 'visible' || ! navigator.wakeLock?.request) {
        return
    }

    try {
        penahanLayar = await navigator.wakeLock.request('screen')
    } catch (ditolak) {
        penahanLayar = null
    }
}

// Suara hanya diizinkan browser sesudah halaman disentuh, jadi alarm
// disiapkan di ketukan pertama.
function saatKetuk() {
    if (! alarm.siap) {
        alarm.siapkan().then(() => {
            if (sireneTertunda && terkunci.value) {
                alarm.bunyikan()
            }

            sireneTertunda = false
        })
    }

    masukLayarPenuh()
    mintaLayarMenyala()
}

// Teks soal tidak bisa disalin untuk ditempel ke mesin pencari. Kotak esai
// dibiarkan, supaya siswa tetap bisa menyunting tulisannya sendiri.
function tahanSalin(peristiwa) {
    if (! peristiwa.target.closest?.('textarea')) {
        peristiwa.preventDefault()
    }
}

async function bukaDenganKode() {
    const terbuka = await mesin.bukaDenganKode(kodeBuka.value)

    kodeBelumCocok.value = ! terbuka

    if (terbuka) {
        kodeBuka.value = ''
    }
}

watch(terkunci, (sekarang) => {
    if (sekarang) {
        papan.value = false
        konfirmasi.value = false
        gambarBesar.value = null
        kodeBuka.value = ''

        return
    }

    alarm.hentikan()
    kodeBelumCocok.value = false
})

onMounted(async () => {
    mesin.dengarkan((keadaan) => {
        isi.value = keadaan
    })

    const ada = await mesin.muatDariPerangkat().catch(() => false)

    if (! ada) {
        kosong.value = true

        return
    }

    siap.value = true
    detik()
    detak = setInterval(detik, 1000)
    mesin.nyalakan()

    history.replaceState({ nomor: 0 }, '')
    window.addEventListener('popstate', tanganiKembali)
    document.addEventListener('visibilitychange', saatTerlihatBerubah)
    window.addEventListener('blur', saatFokusHilang)
    window.addEventListener('focus', saatFokusKembali)
    window.addEventListener('pagehide', saatPergi)
    window.addEventListener('pageshow', saatMuncul)

    await periksaTanda().catch(() => {})
    mintaLayarMenyala()
})

onUnmounted(() => {
    clearInterval(detak)
    mesin.matikan()
    alarm.hentikan()
    penahanLayar?.release?.().catch(() => {})
    window.removeEventListener('popstate', tanganiKembali)
    document.removeEventListener('visibilitychange', saatTerlihatBerubah)
    window.removeEventListener('blur', saatFokusHilang)
    window.removeEventListener('focus', saatFokusKembali)
    window.removeEventListener('pagehide', saatPergi)
    window.removeEventListener('pageshow', saatMuncul)
})
</script>

<template>
    <div
        class="teks-ujian min-h-screen bg-white"
        @click="saatKetuk"
        @copy="tahanSalin"
        @cut="tahanSalin"
        @contextmenu="tahanSalin"
    >
        <div v-if="kosong" class="mx-auto max-w-lg px-4 py-16 text-center">
            <h1 class="text-2xl font-semibold">Belum ada ujian di perangkat ini</h1>
            <p class="mt-2 text-base text-slate-600">
                Kembali ke daftar ujian lalu masukkan token dari pengawas.
            </p>
            <a href="/siswa" class="tombol tombol-utama mt-6 inline-flex">Kembali ke daftar ujian</a>
        </div>

        <div v-else-if="isi.kodeBerhenti" class="mx-auto max-w-lg px-4 py-16 text-center">
            <h1 class="text-2xl font-semibold">Pengerjaan dihentikan</h1>
            <p class="mt-2 text-base text-slate-600">{{ terjemahkan(isi.kodeBerhenti) }}</p>
            <a
                v-if="isi.kodeBerhenti === 'sudah_dikumpulkan'"
                href="/siswa"
                class="tombol tombol-utama mt-6 inline-flex"
            >
                Kembali ke daftar ujian
            </a>
            <p v-else class="mt-2 text-base text-slate-600">
                Jawaban Anda tetap tersimpan. Panggil pengawas.
            </p>
        </div>

        <template v-else-if="siap">
            <header class="sticky top-0 z-10 border-b border-slate-200 bg-white">
                <div class="mx-auto flex max-w-2xl items-center gap-3 px-4 py-3">
                    <p class="grow text-base font-semibold">
                        Soal {{ nomor + 1 }} dari {{ jumlah }}
                    </p>

                    <p
                        class="font-mono text-lg font-semibold tabular-nums"
                        :class="waktuMenipis ? 'text-red-700' : 'text-slate-900'"
                    >
                        {{ bentukWaktu(sisa) }}
                    </p>

                    <span class="flex items-center gap-1">
                        <span
                            class="block h-3 w-3 rounded-full"
                            :class="isi.tertunda === 0 ? 'bg-emerald-600' : 'bg-amber-500'"
                            aria-hidden="true"
                        ></span>
                        <span class="text-sm text-slate-600">
                            {{ isi.tertunda === 0 ? 'Tersimpan' : 'Sedang dikirim' }}
                        </span>
                    </span>
                </div>
            </header>

            <!-- Kunci layar 10 Oktober 2026. Soalnya tidak digambar sama sekali
                 selama terkunci, bukan sekadar ditutupi. Bilah atas tetap ada,
                 supaya siswa melihat waktunya terus berjalan. -->
            <main v-if="terkunci" class="mx-auto max-w-lg px-4 pb-16 pt-10">
                <section class="kartu" aria-labelledby="judul-terkunci">
                    <h1 id="judul-terkunci" class="text-2xl font-semibold">Halaman ujian sempat ditinggalkan</h1>
                    <p class="mt-2 text-base text-slate-600">
                        Panggil pengawas untuk membuka. Waktu tetap berjalan, jawaban Anda aman tersimpan.
                    </p>

                    <form class="mt-6" @submit.prevent="bukaDenganKode">
                        <label for="kode-buka" class="block text-base font-medium">Kode dari pengawas</label>
                        <input
                            id="kode-buka"
                            v-model="kodeBuka"
                            class="isian mt-2 text-center text-2xl tracking-[0.2em] tabular-nums"
                            inputmode="numeric"
                            autocomplete="off"
                            maxlength="6"
                        >
                        <p v-if="kodeBelumCocok" class="mt-2 text-base text-amber-900">Kodenya belum cocok.</p>
                        <button type="submit" class="tombol tombol-utama mt-4 w-full">Buka</button>
                    </form>
                </section>
            </main>

            <template v-else>
                <main v-if="soalSekarang" class="mx-auto max-w-2xl px-4 pb-40 pt-6">
                    <!-- Soal cerita. Bacaannya diulang di tiap soal kelompoknya,
                         supaya siswa tidak perlu kembali ke soal sebelumnya. -->
                    <div
                        v-if="soalSekarang.stimulus"
                        class="mb-5 rounded-xl border border-slate-200 bg-slate-50 p-4"
                    >
                        <p class="whitespace-pre-line text-lg leading-relaxed">{{ soalSekarang.stimulus.teks }}</p>
                        <button
                            v-if="soalSekarang.stimulus.gambar"
                            type="button"
                            class="mt-3 block w-full"
                            @click="gambarBesar = soalSekarang.stimulus.gambar"
                        >
                            <img
                                :src="soalSekarang.stimulus.gambar"
                                alt="Gambar bacaan, ketuk untuk memperbesar"
                                class="w-full rounded-xl border border-slate-200"
                            >
                        </button>
                    </div>

                    <p class="whitespace-pre-line text-lg leading-relaxed">{{ soalSekarang.teks }}</p>

                    <button
                        v-if="soalSekarang.gambar"
                        type="button"
                        class="mt-4 block w-full"
                        @click="gambarBesar = soalSekarang.gambar"
                    >
                        <img
                            :src="soalSekarang.gambar"
                            alt="Gambar soal, ketuk untuk memperbesar"
                            class="w-full rounded-xl border border-slate-200"
                        >
                        <span class="mt-1 block text-base text-slate-600">Ketuk gambar untuk memperbesar</span>
                    </button>

                    <div v-if="soalSekarang.jenis === 'esai'" class="mt-6">
                        <label for="esai" class="block text-base font-medium">Jawaban Anda</label>
                        <!-- Sama dengan PenerimaJawaban::BATAS_TEKS. Server memotong
                             di angka yang sama, jadi siswa tidak pernah kehilangan
                             tulisan yang sempat dia ketik di sini. -->
                        <textarea
                            id="esai"
                            rows="8"
                            maxlength="5000"
                            class="isian mt-2 text-lg leading-relaxed"
                            :value="jawabanDari(soalSekarang.id).teks ?? ''"
                            @input="tulisEsai(soalSekarang, $event.target.value)"
                        ></textarea>
                    </div>

                    <ul v-else class="mt-6 space-y-3">
                        <li v-for="pilihan in soalSekarang.pilihan" :key="pilihan.id">
                            <button
                                type="button"
                                class="flex min-h-14 w-full items-center gap-3 rounded-xl border px-4 py-3 text-left text-lg leading-relaxed transition-colors duration-150 motion-reduce:transition-none"
                                :class="dipilih(soalSekarang.id, pilihan.id)
                                    ? 'border-merek-700 bg-merek-50'
                                    : 'border-slate-300 bg-white'"
                                @click="pilih(soalSekarang, pilihan.id)"
                            >
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center border-2"
                                    :class="[
                                        soalSekarang.jenis === 'pgk' ? 'rounded' : 'rounded-full',
                                        dipilih(soalSekarang.id, pilihan.id)
                                            ? 'border-merek-700 bg-merek-700'
                                            : 'border-slate-400',
                                    ]"
                                    aria-hidden="true"
                                >
                                    <span
                                        v-if="dipilih(soalSekarang.id, pilihan.id)"
                                        class="block h-2 w-2 rounded-full bg-white"
                                    ></span>
                                </span>
                                <span>{{ pilihan.teks }}</span>
                            </button>
                        </li>
                    </ul>

                    <p v-if="soalSekarang.jenis === 'pgk'" class="mt-3 text-base text-slate-600">
                        Jawaban benar bisa lebih dari satu.
                    </p>
                </main>

                <nav class="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white">
                    <div class="mx-auto grid max-w-2xl grid-cols-3 gap-2 px-4 py-3">
                        <button
                            type="button"
                            class="tombol tombol-sekunder"
                            :disabled="nomor === 0"
                            @click="keSoal(nomor - 1)"
                        >
                            Sebelumnya
                        </button>

                        <button
                            type="button"
                            class="tombol"
                            :class="jawabanDari(soalSekarang.id).ragu
                                ? 'border border-amber-500 bg-amber-100 text-amber-900'
                                : 'tombol-sekunder'"
                            @click="tandaiRagu(soalSekarang)"
                        >
                            Ragu
                        </button>

                        <button
                            type="button"
                            class="tombol tombol-utama"
                            :disabled="nomor === jumlah - 1"
                            @click="keSoal(nomor + 1)"
                        >
                            Berikutnya
                        </button>
                    </div>

                    <div class="mx-auto max-w-2xl px-4 pb-3">
                        <button type="button" class="tombol tombol-sekunder w-full" @click="papan = true">
                            Nomor soal
                        </button>
                    </div>
                </nav>

                <div v-if="papan" class="fixed inset-0 z-20 flex items-end bg-slate-900/40" @click.self="papan = false">
                    <div class="max-h-[85vh] w-full overflow-y-auto rounded-t-2xl bg-white p-4">
                        <div class="flex items-center gap-3">
                            <h2 class="grow text-lg font-semibold">Nomor soal</h2>
                            <button type="button" class="tombol tombol-sekunder tombol-kecil" @click="papan = false">
                                Tutup
                            </button>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-3 text-base text-slate-600">
                            <span class="flex items-center gap-2">
                                <span class="block h-4 w-4 rounded border border-emerald-600 bg-emerald-100"></span>
                                Terisi
                            </span>
                            <span class="flex items-center gap-2">
                                <span class="block h-4 w-4 rounded border border-slate-300 bg-white"></span>
                                Kosong
                            </span>
                            <span class="flex items-center gap-2">
                                <span class="block h-4 w-4 rounded border border-amber-500 bg-amber-100"></span>
                                Ditandai ragu
                            </span>
                        </div>

                        <ul class="mt-4 grid grid-cols-6 gap-2 sm:grid-cols-8">
                            <li v-for="(satu, urut) in isi.soal" :key="satu.id">
                                <button
                                    type="button"
                                    class="h-12 w-full rounded-lg border text-base font-semibold tabular-nums"
                                    :class="[warnaPapan(satu), urut === nomor ? 'ring-2 ring-merek-700' : '']"
                                    @click="keSoal(urut)"
                                >
                                    {{ urut + 1 }}
                                </button>
                            </li>
                        </ul>

                        <div class="mt-6 border-t border-slate-200 pt-4">
                            <button type="button" class="tombol tombol-utama w-full" @click="konfirmasi = true">
                                Kumpulkan jawaban
                            </button>
                        </div>
                    </div>
                </div>

                <div v-if="konfirmasi" class="fixed inset-0 z-30 flex items-center justify-center bg-slate-900/50 p-4">
                    <div class="w-full max-w-sm rounded-2xl bg-white p-6">
                        <h2 class="text-lg font-semibold">Kumpulkan sekarang</h2>

                        <p class="mt-2 text-base">
                            <template v-if="belumTerjawab > 0">
                                Masih ada {{ belumTerjawab }} soal yang belum Anda jawab.
                            </template>
                            <template v-else>
                                Semua soal sudah Anda jawab.
                            </template>
                        </p>

                        <p class="mt-1 text-base text-slate-600">
                            Sesudah dikumpulkan, jawaban tidak bisa diubah lagi.
                        </p>

                        <p v-if="catatanKumpul" class="mt-3 text-base text-amber-900">{{ catatanKumpul }}</p>

                        <div class="mt-4 space-y-2">
                            <button
                                type="button"
                                class="tombol tombol-utama w-full"
                                :disabled="sedangKumpul"
                                @click="kumpulkan"
                            >
                                {{ sedangKumpul ? 'Sedang mengirim jawaban' : 'Ya, kumpulkan' }}
                            </button>
                            <button
                                type="button"
                                class="tombol tombol-sekunder w-full"
                                :disabled="sedangKumpul"
                                @click="konfirmasi = false"
                            >
                                Periksa lagi
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="gambarBesar"
                    class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/90 p-4"
                    @click="gambarBesar = null"
                >
                    <img :src="gambarBesar" alt="Gambar soal diperbesar" class="max-h-full max-w-full">
                </div>
            </template>
        </template>

        <div v-else class="mx-auto max-w-lg px-4 py-16 text-center">
            <p class="text-base text-slate-600">Sedang menyiapkan soal.</p>
        </div>
    </div>
</template>
