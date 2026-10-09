import 'fake-indexeddb/auto'

// kirim.js membaca token CSRF dari kuki. Di Node tidak ada dokumen, jadi
// disediakan yang paling sederhana supaya modulnya bisa diuji apa adanya.
// Berkas tes yang memakai happy-dom sudah membawa dokumennya sendiri.
globalThis.document ??= { cookie: 'XSRF-TOKEN=uji' }
