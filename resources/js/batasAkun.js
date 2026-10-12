// Batas panjang username dan kata sandi, kembar dengan App\Support\BatasAkun.
// Kalau satu diubah, ubah yang lain.
//
// Di layar hanya maxlength yang dipasang, jadi ketikan berhenti di batas atas.
// minlength sengaja tidak dipakai, karena browser menolaknya lewat kotak
// bawaannya sendiri. Yang terlalu pendek ditolak server dengan pesan Indonesia.
export const USERNAME = { min: 4, max: 12, petunjuk: '4 sampai 12 huruf' }

export const KATA_SANDI = { min: 8, max: 20, petunjuk: '8 sampai 20 huruf' }
