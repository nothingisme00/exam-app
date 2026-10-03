import { defineConfig } from 'vitest/config'

// Hanya mesin ujian yang diuji di sini. Sisanya sudah dijaga tes Laravel.
// Mesin ujian tidak bisa diuji dari sana karena seluruhnya berjalan di
// perangkat siswa, dan justru itu bagian yang paling menentukan.
export default defineConfig({
    test: {
        environment: 'node',
        include: ['tests/js/**/*.test.js'],
        setupFiles: ['tests/js/persiapan.js'],
    },
})
