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
}

export const PESAN_TERTUNDA = 'Jawaban Anda tersimpan di perangkat dan sedang dikirim.'

// Layar sesudah 00:00 selagi HP masih mencoba mengumpulkan.
export const PESAN_WAKTU_HABIS = PESAN_TERTUNDA + ' Jangan tutup halaman ini.'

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
