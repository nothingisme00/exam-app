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
    // Diberi HP sendiri dari balasan 401 dan 419, misalnya kata sandi siswa
    // diganti operator di tengah ujian.
    perlu_masuk: 'Anda perlu masuk lagi. Jawaban yang sudah diisi tetap tersimpan di perangkat ini.',
}

export const PESAN_TERTUNDA = 'Jawaban Anda tersimpan di perangkat dan sedang dikirim.'

// Layar sesudah 00:00 selagi HP masih mencoba mengumpulkan.
export const PESAN_WAKTU_HABIS = PESAN_TERTUNDA + ' Jangan tutup halaman ini.'

// Waktu habis yang ditolak server, padahal tidak ada jawaban yang tertinggal.
// Tidak ada yang perlu dikerjakan pengawas.
export const PESAN_SEMUA_TERSIMPAN = 'Semua jawaban Anda sudah tersimpan.'

// Layar masuk lagi. Kata sandi baru hanya diketahui operator.
export const PESAN_SANDI_BERUBAH = 'Kalau kata sandinya tidak cocok, panggil pengawas.'

// Tombol Kumpulkan baru hidup di menit terakhir, keputusan pemilik produk 19
// November 2026.
export function pesanKumpulkanNanti(menit) {
    return 'Bisa dikumpulkan saat sisa waktu ' + menit + ' menit.'
}

// Beranda, untuk ujian yang berhenti dengan jawaban tertinggal di HP. Memulai
// ujian lain di perangkat yang sama membuangnya.
export function pesanTertinggalDiBeranda(jumlah) {
    return 'Ada ' + jumlah + ' jawaban ujian sebelumnya yang belum terkirim di perangkat ini. Panggil pengawas sebelum memulai ujian lain.'
}

// Layar soal terkunci sesudah keluar halaman, sampai pengawas mengizinkan.
// HP membuka sendiri, jadi siswa cukup menunggu.
export const PESAN_TERKUNCI = 'Anda keluar dari halaman ujian, jadi soal dikunci sebentar.'

// Pengawas sudah mengizinkan, tapi HP tidak bisa masuk sendiri karena token
// ruangnya tidak diingat atau sudah berganti.
export const PESAN_PERLU_TOKEN = 'Pengawas sudah mengizinkan. Ketik token ruang dari papan tulis untuk melanjutkan.'

export const LANGKAH_TERKUNCI = [
    'Angkat tangan dan panggil pengawas.',
    'Pengawas menekan Izinkan lanjut di HP-nya.',
    'Soal muncul lagi sendiri. Tidak perlu mengetik apa pun.',
]

// Jawaban yang masih di HP waktu ujiannya berhenti. Terkirim lewat token
// sesudah pengawas menekan Buka kembali, jadi siswa harus memanggilnya.
export function pesanTertinggal(jumlah) {
    return 'Ada ' + jumlah + ' jawaban yang belum terkirim. Panggil pengawas.'
}

export function terjemahkan(kode) {
    return PESAN_KODE[kode] ?? 'Sambungan ke server belum tersambung. Jawaban Anda tetap aman di perangkat.'
}

export function bentukWaktu(detik) {
    if (detik === null || detik === undefined) {
        return '--:--'
    }

    const menit = Math.floor(detik / 60)
    const sisa = detik % 60

    return String(menit).padStart(2, '0') + ':' + String(sisa).padStart(2, '0')
}
