import { watch } from 'vue'

// Mode gelap untuk layar staf, keputusan pemilik produk 27 November 2026.
// Bawaannya terang, dan pilihannya diingat per perangkat.
//
// Disimpan di kuki, bukan localStorage, supaya app.blade.php bisa menulis
// data-tema di halaman pertama dan halaman staf tidak berkedip putih dulu.
// Kukinya dikecualikan dari enkripsi di bootstrap/app.php karena ditulis di
// sini.
//
// Siswa dan pengawas dari link tidak pernah gelap, walaupun perangkatnya
// pernah dipakai staf yang memilih gelap. Layar soal siswa dijaga terang.

const KUKI = 'tema'

export const PERAN_STAF = ['operator', 'guru', 'superadmin']

export function bacaTema(dokumen = document) {
    return dokumen.cookie.split('; ').includes(KUKI + '=gelap')
}

export function simpanTema(gelap, dokumen = document) {
    const aman = dokumen.location?.protocol === 'https:' ? '; Secure' : ''

    dokumen.cookie = gelap
        ? `${KUKI}=gelap; path=/; max-age=31536000; SameSite=Lax${aman}`
        : `${KUKI}=; path=/; max-age=0; SameSite=Lax${aman}`
}

export function pasangTema(peran, gelap, dokumen = document) {
    if (gelap && PERAN_STAF.includes(peran)) {
        dokumen.documentElement.dataset.tema = 'gelap'
    } else {
        delete dokumen.documentElement.dataset.tema
    }
}

// Masuk dan keluar tidak memuat ulang halaman, jadi peran diawasi. Tanpa ini
// keluar dari akun operator yang gelap membawa tema gelap ke layar masuk.
export function ikutiTema(bacaPengguna, dokumen = document) {
    watch(bacaPengguna, (pengguna) => pasangTema(pengguna?.peran, bacaTema(dokumen), dokumen), { immediate: true })
}
