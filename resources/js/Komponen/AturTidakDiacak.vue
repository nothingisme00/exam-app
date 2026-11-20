<script setup>
// Kartu tempat guru menentukan soal yang tidak diacak, dibuka dari daftar
// soal. Bentuknya tabel atas permintaan pemilik produk 3 Oktober 2026: kiri
// urutan soal sekarang, kanan nomor tampil yang diinginkan. Nomor yang diisi
// berarti soal itu tidak diacak, kolom kosong berarti soal itu diacak.
//
// Yang diubah hanya salinan sementara. Batal membuang semuanya, Simpan
// menyerahkan susunan baru ke daftar soal, yang menyimpannya lewat alamat
// susun seperti tombol naik dan turun.
import { computed, reactive } from 'vue'
import KartuPopup from './KartuPopup.vue'
import { hitungSelaluIkut } from '../soal/kirimPaket.js'
import { datar } from '../soal/rumus.js'
import { ditahan, susunBlok, susunTetap } from '../soal/urutan.js'

const props = defineProps({
    soal: { type: Array, required: true },
    cerita: { type: Array, default: () => [] },
    // Jumlah soal yang dikerjakan siswa, kosong berarti semua soal.
    dikerjakan: { type: Number, default: null },
})

const emit = defineEmits(['simpan', 'tutup'])

// Satu cerita jadi satu baris, karena cerita selalu ditahan dan dipindah
// utuh. Kuncinya id soal pertama, sama dengan susunTetap.
const blok = susunBlok(props.soal)
const kunci = (satu) => satu.soal[0].id

// Isian tiap baris. Soal yang sekarang sudah tidak diacak terisi nomornya.
const nomor = reactive(Object.fromEntries(blok.map((satu) => [kunci(satu), ditahan(satu) ? satu.mulai + 1 : ''])))

// Kosong, nol, minus, atau bukan angka berarti diacak. Jadi menghapus angka
// untuk mengetik ulang tidak melempar soalnya ke nomor lain.
function angka(isi) {
    const hasil = Math.trunc(Number(isi))

    return hasil >= 1 ? hasil : null
}

const terisi = (satu) => angka(nomor[kunci(satu)]) !== null

// Papan ketik laptop tetap bisa mengetik huruf, jadi selain angka dibuang.
function saring(satu, peristiwa) {
    const bersih = peristiwa.target.value.replace(/\D/g, '')

    peristiwa.target.value = bersih
    nomor[kunci(satu)] = bersih
}

const tujuan = computed(() => Object.fromEntries(Object.entries(nomor)
    .map(([id, isi]) => [id, angka(isi)])
    .filter(([, hasil]) => hasil !== null)))

const hasil = computed(() => susunTetap(props.soal, tujuan.value))
const jadi = (satu) => hasil.value.findIndex((butir) => butir.id === kunci(satu)) + 1
const bergeser = (satu) => terisi(satu) && jadi(satu) !== tujuan.value[kunci(satu)]

const namaCerita = (id) => props.cerita.find((satu) => satu.id === id)?.nama ?? 'Cerita'
const adaPengacak = props.dikerjakan !== null && props.dikerjakan < props.soal.length

// Soal yang tidak diacak selalu dikerjakan semua siswa. Kalau melebihi jumlah
// dikerjakan, pengacak tidak bisa jalan dan Kirim ditolak, jadi Simpan ikut
// mati. Pernah terjadi 20 November 2026: guru menahan 30 soal supaya urutan
// jenisnya tetap, padahal siswa mengerjakan 25.
const ikut = computed(() => hitungSelaluIkut(hasil.value))
// Kalau esai dan soal cerita saja sudah melebihi, mengosongkan nomor tidak
// menolong, jadi yang ditahan hanya sebanyak soal tidak diacak yang ada.
const lebih = computed(() => (adaPengacak ? Math.min(ikut.value.jumlah - props.dikerjakan, ikut.value.tidakDiacak) : 0))
const batas = computed(() => Math.max(0, props.dikerjakan - ikut.value.esai - ikut.value.cerita))
</script>

<template>
    <KartuPopup lebar="max-w-xl" @tutup="emit('tutup')">
        <template #judul>
            <!-- Fokus awal di judul, bukan di isian pertama. Kalau isian yang
                 mendapat fokus, papan ketik HP langsung naik menutupi tabel. -->
            <h2 tabindex="-1" autofocus class="text-lg font-semibold focus:outline-none">Soal yang tidak diacak</h2>
            <p class="mt-1 text-base text-slate-600">Isi nomor untuk soal yang tidak diacak.</p>
            <p v-if="adaPengacak" class="mt-1 text-sm text-amber-800">
                Paket ini punya soal pengacak, jadi soal di tengah bisa maju beberapa nomor untuk sebagian siswa.
            </p>
        </template>

        <table class="mt-3 w-full border-collapse text-left text-base">
            <!-- Judul kolom menempel saat daftarnya digulir. -->
            <thead class="sticky top-0 z-10 bg-white">
                <tr class="border-b border-slate-200 text-sm text-slate-600">
                    <th class="w-10 py-2 pr-2 font-semibold">No.</th>
                    <th class="py-2 pr-2 font-semibold">Soal</th>
                    <th class="w-24 py-2 text-center font-semibold">Tampil di nomor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr v-for="satu in blok" :key="kunci(satu)" :class="{ 'bg-amber-50': terisi(satu) }">
                    <td class="py-2 pr-2 pl-1 align-top">
                        <span
                            class="mt-2 flex h-7 min-w-7 items-center justify-center rounded-md border px-1 text-sm font-semibold tabular-nums"
                            :class="terisi(satu) ? 'border-amber-500 bg-amber-100 text-amber-900' : 'border-slate-300 bg-white text-slate-600'"
                        >
                            {{ satu.mulai + 1 }}
                        </span>
                    </td>
                    <td class="py-2 pr-2 align-top">
                        <span v-if="satu.cerita" class="block pt-2 font-semibold">
                            {{ namaCerita(satu.cerita) }} · {{ satu.soal.length }} soal
                        </span>
                        <span class="line-clamp-2" :class="{ 'pt-2': ! satu.cerita }">{{ datar(satu.soal[0].teks) }}</span>
                    </td>
                    <td class="py-2 text-center align-top">
                        <!-- Teks berpapan ketik angka, bukan type="number", supaya
                             panah naik turun bawaan browser tidak menutupi
                             tulisan Diacak di kotak yang sempit. -->
                        <input
                            :value="nomor[kunci(satu)]"
                            type="text"
                            inputmode="numeric"
                            maxlength="3"
                            autocomplete="off"
                            placeholder="Diacak"
                            :aria-label="'Tampil di nomor, untuk soal nomor ' + (satu.mulai + 1)"
                            class="isian min-h-11 w-20 px-2 py-1 text-center placeholder:text-slate-400"
                            @input="saring(satu, $event)"
                        >
                        <p v-if="bergeser(satu)" class="mt-1 text-sm text-amber-800">Jadi nomor {{ jadi(satu) }}</p>
                    </td>
                </tr>
            </tbody>
        </table>

        <template #tombol>
            <button type="button" class="tombol tombol-sekunder" @click="emit('tutup')">Batal</button>
            <button type="button" class="tombol tombol-utama" :disabled="lebih > 0" @click="emit('simpan', hasil)">Simpan</button>
            <!-- Terakhir di sini supaya di HP tampil paling atas, karena
                 tombolnya bertumpuk terbalik. Di layar lebar pindah ke kiri. -->
            <p v-if="lebih > 0" role="status" class="text-sm text-amber-800 sm:order-first sm:mr-auto sm:self-center">
                Paling banyak {{ batas }} soal tidak diacak. Kosongkan {{ lebih }} lagi.
            </p>
        </template>
    </KartuPopup>
</template>
