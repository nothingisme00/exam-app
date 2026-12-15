<script setup>
// Tabel satu jenjang: tiap kelas satu baris dan tiap jam mulai satu kolom,
// seperti jadwal ujian yang ditempel di papan sekolah. Di wadah yang sempit
// tiap kelas jadi satu kartu berisi jam yang ada ujiannya saja. Datanya satu
// butir `jenjang` dari susunJadwalHari di resources/js/jadwal.js.
//
// Dipakai daftar Jadwal ujian dan beranda Pengawasan operator sejak 2
// Desember 2026. Isi tiap sel lewat slot `sel`, berisi `isi` dan `kelas`.
const props = defineProps({
    tabel: { type: Object, required: true },
    // Warna titik mapel paralel, atau null.
    titik: { type: Function, required: true },
})

const angka = (nilai) => nilai.toLocaleString('id-ID')
const jamMulai = (sesi) => sesi.jam.split(' - ')[0]

// Satu kolom kelas, lalu satu kolom per jam.
const kolomTabel = () => ({ gridTemplateColumns: 'minmax(8rem, 11rem) repeat(' + props.tabel.sesi.length + ', minmax(0, 1fr))' })
</script>

<template>
    <section class="overflow-hidden rounded-xl border border-slate-200" :aria-label="'Jadwal ' + tabel.nama">
        <!-- Keterangan warna mapel yang diujikan bersamaan. -->
        <ul v-if="tabel.paralel.length" class="flex flex-wrap gap-x-4 gap-y-1 border-b border-slate-200 px-4 py-2 text-sm text-slate-700">
            <li v-for="mapel in tabel.paralel" :key="mapel" class="inline-flex items-center gap-1.5">
                <span class="size-2.5 shrink-0 rounded-full" :class="titik(mapel)" aria-hidden="true" />
                {{ mapel }}
            </li>
        </ul>

        <!-- Mulai 768 piksel: tabel. Kepala kolom jam dua baris, rentang lalu
             lamanya, keputusan pemilik produk 29 November 2026. -->
        <div role="table" :aria-label="'Jadwal ' + tabel.nama" class="hidden @3xl:grid" :style="kolomTabel()">
            <div role="row" class="contents">
                <!-- Kepala seperti .kepala-tabel sejak 15 Desember 2026,
                     mengikuti Paket soal, membatalkan aksen warna sekolah 29
                     November. Jamnya tetap angka biasa supaya terbaca. -->
                <span role="columnheader" class="flex items-center border-b border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold tracking-[.06em] text-slate-600 uppercase">Kelas</span>
                <span
                    v-for="sesi in tabel.sesi"
                    :key="sesi.kunci"
                    role="columnheader"
                    class="border-b border-l border-slate-200 bg-slate-50 px-3 py-2"
                >
                    <span class="block text-base font-semibold whitespace-nowrap text-slate-900 tabular-nums">{{ sesi.jam }}</span>
                    <span class="block text-xs font-semibold tracking-[.06em] text-slate-500 uppercase">{{ sesi.menit }} menit</span>
                </span>
            </div>
            <div v-for="(baris, urut) in tabel.kelas" :key="baris.nama ?? ''" role="row" class="contents">
                <!-- Rata atas, supaya tetap sejajar dengan baris pertama sel
                     yang dibuka. -->
                <span role="rowheader" class="px-3 pt-0.5" :class="urut ? 'border-t border-slate-200' : ''">
                    <span class="flex min-h-11 flex-col justify-center py-1 leading-tight wrap-break-word">
                        <span class="text-base font-semibold" :class="baris.nama ? '' : 'text-slate-600'">{{ baris.nama ?? 'Tanpa kelas' }}</span>
                        <span class="text-sm text-slate-600">{{ angka(baris.siswa) }} siswa</span>
                    </span>
                </span>
                <span
                    v-for="sesi in tabel.sesi"
                    :key="sesi.kunci"
                    role="cell"
                    class="min-w-0 border-l border-slate-200 p-0.5"
                    :class="urut ? 'border-t' : ''"
                >
                    <slot v-if="baris.sel[sesi.mulai]" name="sel" :isi="baris.sel[sesi.mulai]" :kelas="baris.nama" />
                    <span v-else class="flex min-h-11 items-center px-2 text-base text-slate-400">–</span>
                </span>
            </div>
        </div>

        <!-- Di bawah 768 piksel tiap kelas satu kartu berisi jam yang ada
             ujiannya saja. -->
        <ul class="divide-y divide-slate-200 @3xl:hidden">
            <li v-for="baris in tabel.kelas" :key="baris.nama ?? ''" class="px-2 py-2">
                <p class="px-1 leading-tight wrap-break-word">
                    <span class="block text-base font-semibold" :class="baris.nama ? '' : 'text-slate-600'">{{ baris.nama ?? 'Tanpa kelas' }}</span>
                    <span class="block text-sm text-slate-600">{{ angka(baris.siswa) }} siswa</span>
                </p>
                <ul>
                    <template v-for="sesi in tabel.sesi" :key="sesi.kunci">
                        <li v-if="baris.sel[sesi.mulai]" class="flex items-start gap-1">
                            <span class="flex min-h-11 w-13 shrink-0 items-center px-1 text-sm font-semibold tabular-nums">{{ jamMulai(sesi) }}</span>
                            <div class="min-w-0 grow">
                                <slot name="sel" :isi="baris.sel[sesi.mulai]" :kelas="baris.nama" />
                            </div>
                        </li>
                    </template>
                </ul>
            </li>
        </ul>
    </section>
</template>
