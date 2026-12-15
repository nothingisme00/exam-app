<script setup>
import { computed } from 'vue'

// Kumpulan ikon, digambar langsung sebagai SVG. Tidak memakai pustaka ikon,
// karena satu berkas tambahan yang harus diunduh di jaringan sekolah yang
// lemah tidak sebanding dengan belasan bentuk sederhana. Ikon menu sekaligus
// menjadi ikon pita judul halamannya, dan beberapa ikon di bawah keluar
// hanya dipakai di isi halaman.
//
// Ikon tidak pernah berdiri sendiri sebagai satu satunya keterangan. Butir
// menu yang hanya menampilkan ikon wajib punya aria-label dan title, dan
// bilahnya selalu bisa dilebarkan supaya tulisannya muncul.
//
// Semua digambar di kotak 24 kali 24 dengan garis, bukan isian, supaya
// tebalnya seragam dan tetap terbaca di layar murah.
const BENTUK = {
    menu: ['M4 7h16', 'M4 12h16', 'M4 17h16'],

    beranda: [
        'M4 4h6v6H4z',
        'M14 4h6v6h-6z',
        'M4 14h6v6H4z',
        'M14 14h6v6h-6z',
    ],

    pantau: [
        'M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z',
        'M12 14.2a2.2 2.2 0 100-4.4 2.2 2.2 0 000 4.4z',
    ],

    paket: [
        'M6 3h9l4 4v14H6z',
        'M15 3v4h4',
        'M9 12h7',
        'M9 16h7',
    ],

    sesi: ['M12 21a9 9 0 100-18 9 9 0 000 18z', 'M12 7.5V12l3 2'],

    // Buku nilai: buku terbuka dengan garis baris.
    nilai: [
        'M3 5.5C5.5 4.5 8.5 4.5 12 6c3.5-1.5 6.5-1.5 9-.5V19c-2.5-1-5.5-1-9 .5-3.5-1.5-6.5-1.5-9-.5z',
        'M12 6v13.5',
        'M6 9.5h3',
        'M15 9.5h3',
        'M6 13h3',
        'M15 13h3',
    ],

    setoran: [
        'M6 4h12v17H6z',
        'M9.5 4V2.8h5V4z',
        'M9 13l2 2 4-4',
    ],

    tahun: [
        'M4 6h16v15H4z',
        'M8 3v4',
        'M16 3v4',
        'M4 11h16',
    ],

    mapel: [
        'M5 4.5A1.5 1.5 0 016.5 3H19v18H6.5A1.5 1.5 0 015 19.5z',
        'M5 17h14',
    ],

    kelas: ['M3 4h18v12H3z', 'M12 16v5', 'M8 21h8'],

    // Kaca pembesar di dalam kotak cari.
    cari: ['M11 18a7 7 0 100-14 7 7 0 000 14z', 'M20 20l-4-4'],

    guru: ['M12 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7z', 'M5 21c0-3.6 3.1-5.5 7-5.5s7 1.9 7 5.5'],

    siswa: [
        'M9 11a3 3 0 100-6 3 3 0 000 6z',
        'M2.5 21c0-3.2 2.8-5 6.5-5s6.5 1.8 6.5 5',
        'M16.5 11.5a2.5 2.5 0 100-5',
        'M17 16.2c2.7.4 4.5 2 4.5 4.8',
    ],

    sekolah: ['M3 21h18', 'M5 21V9.5L12 4l7 5.5V21', 'M10 21v-5.5h4V21'],

    langganan: ['M3 5h18v14H3z', 'M3 10h18', 'M7 15h4'],

    pengaturan: [
        'M3 7h18',
        'M3 17h18',
        'M9 7a2 2 0 104 0 2 2 0 10-4 0',
        'M14 17a2 2 0 104 0 2 2 0 10-4 0',
    ],

    jejak: [
        'M8 6h13',
        'M8 12h13',
        'M8 18h13',
        'M3.5 6h.01',
        'M3.5 12h.01',
        'M3.5 18h.01',
    ],

    hasil: ['M6 20V11', 'M12 20V4', 'M18 20v-6', 'M3 20h18'],

    // Tombol mode gelap di bilah atas staf, sejak 27 November 2026.
    bulan: ['M20 14.5A8 8 0 119.5 4a6.5 6.5 0 0010.5 10.5z'],

    matahari: [
        'M12 16a4 4 0 100-8 4 4 0 000 8z',
        'M12 2v2', 'M12 20v2', 'M4.9 4.9l1.4 1.4', 'M17.7 17.7l1.4 1.4',
        'M2 12h2', 'M20 12h2', 'M4.9 19.1l1.4-1.4', 'M17.7 6.3l1.4-1.4',
    ],

    tampilan: [
        'M12 3a9 9 0 100 18c1 0 1.6-.7 1.6-1.5 0-.5-.2-.8-.4-1.1-.3-.3-.4-.6-.4-1 0-.9.7-1.5 1.5-1.5H16a5 5 0 005-5c0-4.4-4-7.9-9-7.9z',
        'M7.5 12h.01',
        'M9 7.5h.01',
        'M13.5 6.5h.01',
        'M17 9.5h.01',
    ],

    keluar: ['M14 3h5.5v18H14', 'M10 16.5l4.5-4.5L10 7.5', 'M14.5 12H3'],

    tambah: ['M12 5v14', 'M5 12h14'],

    info: ['M12 21a9 9 0 100-18 9 9 0 000 18z', 'M12 11v5', 'M12 8h.01'],

    centang: ['M5 12.5l4.5 4.5L19 7.5'],

    // Layar soal siswa yang terkunci sesudah keluar halaman.
    gembok: ['M5.5 11h13v9.5h-13z', 'M8.5 11V8a3.5 3.5 0 0 1 7 0v3', 'M12 14.5v2.5'],

    lonceng: ['M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 1.5h-15z', 'M10 20.5a2 2 0 0 0 4 0'],

    // Pesan operator ke pengawas.
    pesan: ['M4 4.5h16v11.5H10l-4.5 4v-4H4z', 'M8 9h8', 'M8 12h5'],

    panah: ['M9 5.5l6.5 6.5L9 18.5'],

    kembali: ['M15 5.5L8.5 12l6.5 6.5'],

    // Tombol Masuk di layar masuk, 13 Desember 2026.
    lanjut: ['M5 12h14', 'M13 6l6 6-6 6'],

    tutup: ['M6 6l12 12', 'M18 6L6 18'],

    // Tandai ragu di layar ujian siswa.
    bendera: ['M6 21V4', 'M6 4h11l-2.5 4 2.5 4H6'],

    // Tiga titik untuk tindakan yang jarang dipakai. Lingkaran kecil, bukan
    // titik nol panjang, supaya tetap terlihat di layar HP yang redup.
    lainnya: [
        'M4 12a1 1 0 102 0 1 1 0 10-2 0',
        'M11 12a1 1 0 102 0 1 1 0 10-2 0',
        'M18 12a1 1 0 102 0 1 1 0 10-2 0',
    ],

    perbesar: ['M15 3.5h5.5V9', 'M9 20.5H3.5V15', 'M20.5 3.5L14 10', 'M3.5 20.5L10 14'],

    cetak: ['M6.5 9V3.5h11V9', 'M6.5 17.5h-3V9h17v8.5h-3', 'M6.5 14h11v6.5h-11z'],

    ponsel: ['M7 2.5h10v19H7z', 'M11 18h2'],

    kumpulkan: ['M12 3.5v10.5', 'M7.5 9.5L12 14l4.5-4.5', 'M4 15v5h16v-5'],

    unggah: ['M12 14V3.5', 'M7.5 8L12 3.5 16.5 8', 'M4 15v5h16v-5'],

    unduh: ['M12 3.5v10.5', 'M7.5 9.5L12 14l4.5-4.5', 'M4 15v5h16v-5'],

    ulang: ['M4 12a8 8 0 102.4-5.7L4 8.5', 'M4 4v4.5h4.5'],

    // Menu Simulasi: tombol putar di dalam layar, gladi bersih ujian.
    simulasi: ['M3.5 5h17v14h-17z', 'M10 9.2v5.6l4.6-2.8z'],

    // Menu Cadangan data: kotak arsip.
    cadangan: ['M3.5 4.5h17v4.5h-17z', 'M5 9v10.5h14V9', 'M10 13h4'],

    // Bilah alat kotak soal di layar tulis soal.
    gambar: ['M3.5 5h17v14h-17z', 'M3.5 16l5-5 4 4 2.5-2.5 5 5', 'M15.5 9h.01'],

    rumus: ['M3.5 13l2-1 3 6.5L12 5h8.5', 'M14 12l5 6', 'M19 12l-5 6'],

    // Pegangan seret dan salin di daftar soal.
    // Titiknya lingkaran kecil, karena garis 1,6 piksel terlalu tipis sebagai titik.
    geser: [6, 12, 18].flatMap((y) => [9, 15].map((x) => `M${x - 1} ${y}a1 1 0 1 0 2 0a1 1 0 1 0-2 0`)),

    salin: ['M8.5 8.5h11v11h-11z', 'M15.5 8.5v-4h-11v11h4'],

    // Pensil ganti nama ruang di papan Pembagian ruang.
    ubah: ['M4 20h4L19.5 8.5a2.1 2.1 0 00-3-3L5 17z', 'M14.5 7.5l3 3'],

    peringatan: ['M12 3.5L2.5 20h19z', 'M12 10v4.5', 'M12 17.5h.01'],

    kosong: ['M3.5 13.5h5l1.5 2.5h4l1.5-2.5h5', 'M5.5 5h13l2 8.5V19h-17v-5.5z'],

    kartu: [
        'M3 5h18v14H3z',
        'M7 10h5',
        'M7 14h3',
        'M16.5 12.5a1.8 1.8 0 100-3.6 1.8 1.8 0 000 3.6z',
    ],

    // Mata pantau yang dicoret, artinya sesuatu sedang tersembunyi, misalnya
    // kata sandi di layar masuk. Coretannya garis ketiga, bukan bentuk
    // sendiri, supaya kedua keadaan tombol terlihat jelas satu pasangan.
    sembunyi: [
        'M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z',
        'M12 14.2a2.2 2.2 0 100-4.4 2.2 2.2 0 000 4.4z',
        'M4 20L20 4',
    ],
}

const props = defineProps({
    nama: { type: String, required: true },
    kelas: { type: String, default: 'h-6 w-6' },
})

// Nama yang belum punya gambar tidak boleh membuat halaman berhenti, jadi
// jatuh ke bentuk beranda. Computed, bukan dibaca sekali, karena ada tombol
// yang berganti ikon tanpa dipasang ulang, misalnya lihat dan sembunyikan
// kata sandi di layar masuk.
const jalur = computed(() => BENTUK[props.nama] ?? BENTUK.beranda)
</script>

<template>
    <svg
        :class="kelas"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.6"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path v-for="(satu, urut) in jalur" :key="urut" :d="satu" />
    </svg>
</template>
