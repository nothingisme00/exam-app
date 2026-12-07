// Kode penolakan dari server dipetakan jadi kalimat di sini, bukan di server.
// Kalimat untuk siswa harus menenangkan sedangkan kodenya harus tepat.
//
// Kata gagal dan kata error tidak boleh muncul di layar siswa selama ujian.
// Satu siswa yang melihat kata gagal membuat satu ruangan ikut panik dalam
// waktu kurang dari satu menit.
export const PESAN_KODE = {
    token_salah: 'Tokennya belum cocok. Periksa lagi tulisan di papan tulis lalu coba sekali lagi.',
    sesi_belum_dibuka: 'Ruangan ini belum dibuka pengawas. Tunggu aba aba lalu coba lagi.',
    di_luar_jadwal: 'Belum waktunya ujian ini dimulai. Tunggu aba aba pengawas.',
    bukan_peserta: 'Nama Anda belum terdaftar di ruangan ini. Panggil pengawas.',
    belum_hadir: 'Nama Anda belum ditandai hadir. Panggil pengawas.',
    sesi_pindah: 'Ujian ini sedang terbuka di perangkat lain. Panggil pengawas untuk melanjutkan di sini.',
    sudah_dikumpulkan: 'Ujian ini sudah dikumpulkan.',
    waktu_habis: 'Waktu ujian sudah habis.',
    terlalu_sering: 'Tunggu satu menit, lalu ketik tokennya sekali lagi dengan teliti.',
    // Ujian kedua di jadwal susulan yang sama, sebelum ujian pertamanya
    // dikumpulkan. Tidak menyebut pengawas, jadi berlaku untuk keduanya.
    ujian_sebelumnya: 'Kumpulkan dulu ujian sebelumnya, lalu mulai ujian ini.',
    // Diberi HP sendiri dari balasan 401 dan 419, misalnya kata sandi siswa
    // diganti operator di tengah ujian.
    perlu_masuk: 'Anda perlu masuk lagi. Jawaban yang sudah diisi tetap tersimpan di perangkat ini.',
}

// Sekolah yang mematikan mode pengawas, keputusan pemilik produk 27 November
// 2026. Tidak ada pengawas di ruangan, jadi siswa lapor ke guru di ruangan,
// dan yang menekan Izinkan lanjut adalah operator. Kalimat yang menyebut
// pengawas tidak boleh muncul di ruang seperti itu. Yang tidak ada di sini
// memakai PESAN_KODE.
export const PESAN_KODE_TANPA_PENGAWAS = {
    token_salah: 'Tokennya belum cocok. Periksa lagi enam angkanya lalu coba sekali lagi.',
    sesi_belum_dibuka: 'Ruangan ini belum dibuka. Tunggu sebentar lalu coba lagi.',
    di_luar_jadwal: 'Belum waktunya ujian ini dimulai. Tunggu jam mulainya.',
    bukan_peserta: 'Nama Anda belum terdaftar di ruangan ini. Lapor ke guru di ruangan.',
    belum_hadir: 'Nama Anda belum ditandai hadir. Lapor ke guru di ruangan.',
    sesi_pindah: 'Ujian ini sedang terbuka di perangkat lain. Lapor ke guru di ruangan untuk melanjutkan di sini.',
}

// Kalimat yang ditulis langsung di halaman siswa, misalnya judul layar
// terkunci, mengikuti sebutan yang sama.
export function mintaTolong(pakaiPengawas = true) {
    return pakaiPengawas ? 'Panggil pengawas' : 'Lapor ke guru di ruangan'
}

export const PESAN_TERTUNDA = 'Jawaban Anda tersimpan di perangkat dan sedang dikirim.'

// Layar sesudah 00:00 selagi HP masih mencoba mengumpulkan.
export const PESAN_WAKTU_HABIS = PESAN_TERTUNDA + ' Jangan tutup halaman ini.'

// Waktu habis yang ditolak server, padahal tidak ada jawaban yang tertinggal.
// Tidak ada yang perlu dikerjakan pengawas.
export const PESAN_SEMUA_TERSIMPAN = 'Semua jawaban Anda sudah tersimpan.'

// Layar masuk lagi. Kata sandi baru hanya diketahui operator.
export const PESAN_SANDI_BERUBAH = 'Kalau kata sandinya tidak cocok, panggil pengawas.'

export function pesanSandiBerubah(pakaiPengawas = true) {
    return pakaiPengawas ? PESAN_SANDI_BERUBAH : 'Kalau kata sandinya tidak cocok, lapor ke guru di ruangan.'
}

// Tombol Kumpulkan baru hidup di menit terakhir, keputusan pemilik produk 19
// November 2026.
export function pesanKumpulkanNanti(menit) {
    return 'Bisa dikumpulkan saat sisa waktu ' + menit + ' menit.'
}

// Beranda, untuk ujian yang berhenti dengan jawaban tertinggal di HP. Memulai
// ujian lain di perangkat yang sama membuangnya.
export function pesanTertinggalDiBeranda(jumlah, pakaiPengawas = true) {
    return 'Ada ' + jumlah + ' jawaban ujian sebelumnya yang belum terkirim di perangkat ini. '
        + mintaTolong(pakaiPengawas) + ' sebelum memulai ujian lain.'
}

// Layar soal terkunci sesudah keluar halaman, sampai pengawas mengizinkan.
// HP membuka sendiri, jadi siswa cukup menunggu. Sejak 30 November 2026
// jendela melayang dan layar notifikasi ikut mengunci, jadi kalimatnya tidak
// hanya menyebut keluar.
export const PESAN_TERKUNCI = 'Anda membuka aplikasi lain atau keluar dari halaman ujian, jadi soal dikunci sebentar.'

// Kartu Mulai mengerjakan. Dulu kartu itu tidak memberi tahu sama sekali bahwa
// keluar halaman mengunci soal. Tidak menyebut pengawas, jadi satu kalimat
// untuk kedua mode.
export const PESAN_SEBELUM_MULAI = 'Membuka aplikasi lain, jendela melayang, atau layar notifikasi akan mengunci soal.'

// Sama, untuk iPhone. Layar notifikasi dan pusat kontrol tidak mengunci di
// sana, 2 Desember 2026. Perangkat lain tetap memakai kalimat di atas walaupun
// layar penuh dilonggarkan 3 Desember 2026.
export const PESAN_SEBELUM_MULAI_TANPA_LAYAR_PENUH = 'Membuka aplikasi lain, pindah tab, atau mengunci layar akan mengunci soal.'

// Kartu Mulai mengerjakan, kalau HP tidak bisa menahan layar tetap menyala,
// misalnya mode hemat baterai, alamat http, atau peramban yang sangat lama.
// Layar yang mati sendiri terhitung keluar halaman. 30 November 2026.
export const PESAN_LAYAR_BISA_MATI = 'Layar HP ini bisa mati sendiri dan mengunci soal. '
    + 'Matikan mode hemat baterai, atau atur waktu layar mati paling lama di pengaturan HP.'

// Pengawas sudah mengizinkan, tapi HP tidak bisa masuk sendiri karena token
// ruangnya tidak diingat atau sudah berganti.
export const PESAN_PERLU_TOKEN = 'Pengawas sudah mengizinkan. Ketik token ruang dari papan tulis untuk melanjutkan.'

export function pesanPerluToken(pakaiPengawas = true) {
    return pakaiPengawas ? PESAN_PERLU_TOKEN : 'Operator sudah mengizinkan. Ketik token ruang untuk melanjutkan.'
}

export const LANGKAH_TERKUNCI = [
    'Angkat tangan dan panggil pengawas.',
    'Pengawas menekan Izinkan lanjut di HP-nya.',
    'Soal muncul lagi sendiri. Tidak perlu mengetik apa pun.',
]

export function langkahTerkunci(pakaiPengawas = true) {
    return pakaiPengawas ? LANGKAH_TERKUNCI : [
        'Angkat tangan dan lapor ke guru di ruangan.',
        'Operator menekan Izinkan lanjut.',
        'Soal muncul lagi sendiri. Tidak perlu mengetik apa pun.',
    ]
}

// Jawaban yang masih di HP waktu ujiannya berhenti. Terkirim lewat token
// sesudah pengawas menekan Buka kembali, jadi siswa harus memanggilnya.
export function pesanTertinggal(jumlah, pakaiPengawas = true) {
    return 'Ada ' + jumlah + ' jawaban yang belum terkirim. ' + mintaTolong(pakaiPengawas) + '.'
}

export function terjemahkan(kode, pakaiPengawas = true) {
    return (pakaiPengawas ? null : PESAN_KODE_TANPA_PENGAWAS[kode])
        ?? PESAN_KODE[kode]
        ?? 'Sambungan ke server belum tersambung. Jawaban Anda tetap aman di perangkat.'
}

export function bentukWaktu(detik) {
    if (detik === null || detik === undefined) {
        return '--:--'
    }

    const menit = Math.floor(detik / 60)
    const sisa = detik % 60

    return String(menit).padStart(2, '0') + ':' + String(sisa).padStart(2, '0')
}
