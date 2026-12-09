<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Requests\Isian;
use App\Support\BatasAkun;

// Sekolah baru beserta operator pertamanya.
class SekolahBaruRequest extends Isian
{
    protected function prepareForValidation(): void
    {
        $this->merge(['kode' => $this->filled('kode') ? strtolower($this->input('kode')) : null]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20'],
            // Wajib sejak 9 Desember 2026, keputusan pemilik produk. Tanpa
            // alamat sendiri siswa jatuh ke /masuk yang berisi pilihan semua
            // sekolah, dan sekolah pertama menurut abjad terpilih otomatis.
            'kode' => ['required', ...UbahSekolahRequest::aturanKode(null)],
            'alamat' => ['nullable', 'string', 'max:255'],
            // Wajib sejak 13 Oktober 2026, keputusan pemilik produk. Kosong
            // dulu berarti tanpa batas, jadi sekolah baru tidak pernah perlu membayar.
            'berlangganan_sampai' => ['required', 'date', 'after_or_equal:today'],
            'paket_id' => ['nullable', 'integer', 'exists:paket_langganan,id'],
            'operator_nama' => ['required', 'string', 'max:150'],
            'operator_identitas' => ['required', ...BatasAkun::username()],
            'operator_kata_sandi' => ['required', ...BatasAkun::kataSandi()],
        ];
    }

    public function messages(): array
    {
        return [
            ...BatasAkun::pesan('operator_identitas', 'operator_kata_sandi'),
            ...UbahSekolahRequest::pesanKode(),
            'kode.required' => 'Alamat masuk wajib diisi.',
            // Pesan bawaannya menulis "sebelum today".
            'berlangganan_sampai.after_or_equal' => 'Berlaku sampai tidak boleh sebelum hari ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama sekolah',
            'operator_nama' => 'nama operator',
            'operator_identitas' => 'nama pengguna operator',
            'operator_kata_sandi' => 'kata sandi operator',
            'berlangganan_sampai' => 'berlaku sampai',
            'paket_id' => 'paket',
        ];
    }
}
