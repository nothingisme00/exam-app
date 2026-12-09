<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Controllers\Superadmin\SekolahController;
use App\Http\Requests\Isian;
use App\Models\Sekolah;
use Illuminate\Validation\Rule;

// Keterangan sekolah di rincian sekolah superadmin.
class UbahSekolahRequest extends Isian
{
    // Alamat masuk sekolah, misalnya gim untuk namadomain.id/gim. Selalu
    // disimpan huruf kecil supaya pencarian di routes/web.php cocok.
    protected function prepareForValidation(): void
    {
        $this->merge(['kode' => $this->filled('kode') ? strtolower($this->input('kode')) : null]);
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'aktif' => ['required', 'boolean'],
            // Tanggal berlaku sengaja tidak di sini, hanya lewat riwayat di
            // PerpanjangLangganan. Formulir ini bisa terbuka lama, dan dulu
            // menyimpannya menimpa perpanjangan Tripay yang masuk sesudahnya.
            'catatan_langganan' => ['nullable', 'string'],
            // Boleh kosong di sini supaya sekolah lama tanpa alamat tetap bisa
            // disimpan. Sekolah baru wajib, lihat SekolahBaruRequest.
            'kode' => ['nullable', ...self::aturanKode($this->route('sekolah'))],
        ];
    }

    // Dipakai juga SekolahBaruRequest, supaya kode sekolah baru dan lama
    // diperiksa dengan aturan yang sama.
    public static function aturanKode(?Sekolah $abaikan): array
    {
        return [
            // Pola yang sama dengan batasan rute di routes/web.php. Kode di
            // luar pola itu tersimpan tetapi tidak pernah bisa dibuka.
            'regex:/^[a-z0-9-]{2,30}$/',
            // Awalan alamat sekolah latihan, SimulasiSekolah::kode.
            'not_regex:/^latihan-/',
            Rule::notIn(SekolahController::awalAlamatAplikasi()),
            Rule::unique('sekolah', 'kode')->ignore($abaikan),
        ];
    }

    public static function pesanKode(): array
    {
        return [
            'kode.regex' => 'Kode berisi 2 sampai 30 huruf, angka, atau tanda hubung, tanpa spasi.',
            'kode.not_in' => 'Kode ini sudah dipakai alamat aplikasi. Pilih kode lain.',
            'kode.not_regex' => 'Awalan latihan- dipakai simulasi. Pilih kode lain.',
            'kode.unique' => 'Kode ini sudah dipakai sekolah lain. Pilih kode lain.',
        ];
    }

    public function messages(): array
    {
        return self::pesanKode();
    }

    public function attributes(): array
    {
        return ['nama' => 'nama sekolah'];
    }
}
