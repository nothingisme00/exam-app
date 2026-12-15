import { computed, ref, watch } from 'vue'

// Nomor halaman bersama semua daftar panjang, mengikuti Paket soal sejak 15
// Desember 2026. Dipakai bersama Komponen/KakiHalaman.vue.

// Halaman yang lewat ujung jatuh ke halaman terakhir, supaya daftar yang
// memendek karena disaring tidak tampil kosong.
export function potong(daftar, halaman, per) {
    const terakhir = Math.max(1, Math.ceil(daftar.length / per))
    const awal = (Math.min(halaman, terakhir) - 1) * per

    return daftar.slice(awal, awal + per)
}

// sumber berupa ref atau computed berisi daftar yang sudah disaring dan
// diurutkan. Begitu isinya berganti, kembali ke halaman 1.
export function pakaiHalaman(sumber, perAwal = 20) {
    const halaman = ref(1)
    const per = ref(perAwal)
    const jumlahHalaman = computed(() => Math.max(1, Math.ceil(sumber.value.length / per.value)))
    const awal = computed(() => (Math.min(halaman.value, jumlahHalaman.value) - 1) * per.value)
    const tampil = computed(() => potong(sumber.value, halaman.value, per.value))

    watch([sumber, per], () => { halaman.value = 1 })

    return { halaman, per, awal, tampil, jumlahHalaman }
}
