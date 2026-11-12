import { usePage } from '@inertiajs/vue3'

// Sebutan UTS dan UAS milik sekolah, misalnya PTS dan PAS, diatur operator.
// Yang tersimpan di database dan dikirim ke server tetap UTS dan UAS, jadi
// hanya tulisannya di layar yang diganti lewat sini. UH selalu tertulis
// Ulangan harian. Jenis lama seperti TKA tampil apa adanya.
export function sebutUjian(jenis) {
    return usePage().props.sebutan[jenis] ?? jenis
}
