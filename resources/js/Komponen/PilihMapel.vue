<script setup>
import { computed, ref, useId, watch } from 'vue'
import { diJenjang, kelompokMapel, kelompokkanMapel, ringkasKelompok } from '../mapel.js'
import Isian from './Isian.vue'

// Kotak Mata pelajaran di Paket baru dan kartu Ubah mapel dan kelas di
// halaman paket. Kotak polos kalau operator belum mengisi mapel jurusan atau
// agama.
//
// Sejak 5 Desember 2026 guru memilih kelompoknya dulu lewat Mapel untuk
// (Umum, tiap jurusan, Agama), lalu kotaknya hanya berisi mapel kelompok itu,
// permintaan pemilik produk. Dulu satu daftar panjang berpilah, dan Dasar
// Program Keahlian yang ada di tiap jurusan gampang salah ambil.
//
// Sejak 15 Desember 2026 pilihannya kartu berangka dari gambar pemilik produk,
// Semua jurusan di atas dan Khusus jurusan di bawahnya.
//
// Di hari yang sama mapel yang bukan untuk jenjang terpilih tidak ditawarkan,
// sesuai tanda operator di menu Mata pelajaran, keputusan pemilik produk.
const id = useId()

const props = defineProps({
    // Tiap butir { id, nama, jurusan, agama, tingkat }.
    mapel: { type: Array, required: true },
    // Jenjang terpilih, bentuknya sama dengan PilihSasaran. Jurusan tanpa
    // siswa di jenjang ini memudar, bukan disembunyikan, pilihan pemilik produk.
    jenjang: { type: Object, default: null },
    kesalahan: { type: String, default: '' },
})

const pilihan = defineModel({ type: Number, default: null })

const daftar = computed(() => kelompokkanMapel(props.mapel))

const mapelTerpilih = computed(() => props.mapel.find((satu) => satu.id === pilihan.value) ?? null)
const kelompok = ref(daftar.value && mapelTerpilih.value ? kelompokMapel(mapelTerpilih.value) : null)

// Sebelum jenjang dipilih semua mapel ikut.
const mapelTampil = computed(() => props.mapel.filter((satu) => ! props.jenjang || diJenjang(satu, props.jenjang.tingkat)))
const mapelKelompok = (judul) => mapelTampil.value.filter((satu) => kelompokMapel(satu) === judul)
const isiKelompok = computed(() => mapelKelompok(kelompok.value))

// Sebelum jenjang dipilih yang ditulis jumlah mapelnya, supaya tinggi kartu
// tidak berubah begitu jenjang diketuk. Tiap potongan tidak terlipat sendiri,
// supaya di HP "144 siswa" tidak terputus di tengah.
function keterangan(judul, jumlah, ringkas) {
    if (! jumlah) return ['Tidak ada mapel']
    if (judul === 'Agama') return ['Sesuai', 'agama siswa']
    if (! ringkas) return [jumlah + ' mapel']

    return ringkas.kelas ? [ringkas.kelas + ' kelas ·', ringkas.siswa + ' siswa'] : ['Tidak ada siswa']
}

const bagian = computed(() => {
    const kartu = daftar.value.map(({ judul }) => {
        const ringkas = ringkasKelompok(props.jenjang, judul)
        const jumlah = mapelKelompok(judul).length
        const khusus = judul !== 'Umum' && judul !== 'Agama'

        return { judul, khusus, keterangan: keterangan(judul, jumlah, ringkas), kosong: ! jumlah || (khusus && ringkas?.kelas === 0) }
    })

    return [
        { judul: 'Semua jurusan', kartu: kartu.filter((satu) => ! satu.khusus) },
        { judul: 'Khusus jurusan', kartu: kartu.filter((satu) => satu.khusus) },
    ].filter((satu) => satu.kartu.length)
})

function pilihKelompok(judul) {
    kelompok.value = judul

    const isi = isiKelompok.value

    if (isi.length === 1) {
        pilihan.value = isi[0].id
    } else if (! isi.some((satu) => satu.id === pilihan.value)) {
        pilihan.value = null
    }
}

// Jenjang yang diganti sampai kelompok terpilih tidak punya mapel atau siswa
// lagi mengosongkan pilihannya, dan mapel yang tidak ada di jenjang baru
// dilepas, supaya tidak terkirim tanpa terlihat.
watch(() => props.jenjang, () => {
    if (! kelompok.value) {
        pilihan.value = mapelTampil.value.some((satu) => satu.id === pilihan.value) ? pilihan.value : null
    } else if (bagian.value.some((satu) => satu.kartu.some((kartu) => kartu.judul === kelompok.value && kartu.kosong))) {
        kelompok.value = null
        pilihan.value = null
    } else {
        pilihKelompok(kelompok.value)
    }
})

// Dibaca halaman untuk menyaring kelas sebelum mapelnya dipilih, lewat
// sasaranKelompok.
defineExpose({ kelompok })
</script>

<template>
    <div v-if="daftar" class="space-y-5">
        <div role="group" :aria-labelledby="id + '-kelompok'">
            <p :id="id + '-kelompok'" class="text-base font-medium">Mapel untuk</p>

            <div v-for="satu in bagian" :key="satu.judul" class="mt-3">
                <!-- Judul bagian hanya kalau dua duanya ada. -->
                <p v-if="bagian.length > 1" class="mb-1.5 text-xs font-semibold tracking-[.06em] text-slate-500 uppercase">{{ satu.judul }}</p>

                <div class="grid grid-cols-2 gap-2 sm:grid-cols-[repeat(auto-fit,minmax(8.5rem,1fr))]">
                    <button
                        v-for="kartu in satu.kartu"
                        :key="kartu.judul"
                        type="button"
                        class="pilihan-kartu"
                        :class="{ 'pilihan-nyala': kelompok === kartu.judul }"
                        :aria-pressed="kelompok === kartu.judul"
                        :disabled="kartu.kosong"
                        @click="pilihKelompok(kartu.judul)"
                    >
                        <span class="flex items-start gap-2">
                            <span
                                class="mt-1 size-4 shrink-0 rounded-full bg-white"
                                :class="kelompok === kartu.judul ? 'border-[5px] border-merek-700' : 'border-[1.5px] border-slate-400'"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 font-semibold wrap-anywhere">{{ kartu.judul }}</span>
                        </span>
                        <span class="mt-1 flex flex-wrap gap-x-1 text-sm font-normal text-slate-600 tabular-nums">
                            <span v-for="potong in kartu.keterangan" :key="potong" class="whitespace-nowrap">{{ potong }}</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <Isian v-slot="{ id: idKotak, salah }" label="Mata pelajaran" :kesalahan="kesalahan">
            <select :id="idKotak" v-model="pilihan" class="isian mt-2" :class="{ 'isian-salah': salah }" :disabled="! kelompok">
                <option :value="null" disabled>{{ kelompok ? 'Pilih mapel' : 'Pilih Umum, jurusan, atau Agama dulu' }}</option>
                <option v-for="butir in isiKelompok" :key="butir.id" :value="butir.id">{{ butir.nama }}</option>
            </select>
        </Isian>
    </div>

    <Isian v-else v-slot="{ id: idKotak, salah }" label="Mata pelajaran" :kesalahan="kesalahan">
        <select :id="idKotak" v-model="pilihan" class="isian mt-2" :class="{ 'isian-salah': salah }">
            <option :value="null" disabled>{{ mapelTampil.length ? 'Pilih mapel' : 'Belum ada mapel di ' + jenjang.nama }}</option>
            <option v-for="butir in mapelTampil" :key="butir.id" :value="butir.id">{{ butir.nama }}</option>
        </select>
    </Isian>
</template>
