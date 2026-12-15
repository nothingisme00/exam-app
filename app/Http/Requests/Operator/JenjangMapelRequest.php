<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Controller;
use App\Http\Requests\Isian;

// Tombol X, XI, XII di daftar mata pelajaran. Hanya jenjangnya, supaya mapel
// yang jurusannya sudah tidak ada di data siswa tetap bisa diatur. Aturannya
// dipakai juga formulir mapel.
class JenjangMapelRequest extends Isian
{
    public const PESAN = ['tingkat.min' => 'Pilih minimal satu jenjang.'];

    public function authorize(): bool
    {
        Controller::pastikanMilikSekolah($this, $this->route('mapel'));

        return true;
    }

    public function rules(): array
    {
        return self::aturan();
    }

    public function messages(): array
    {
        return self::PESAN;
    }

    // Kosong berarti semua jenjang. Larik tanpa isi ditolak, karena akan
    // terbaca semua jenjang, kebalikan dari maksudnya.
    public static function aturan(): array
    {
        return ['tingkat' => ['nullable', 'array', 'min:1'], 'tingkat.*' => ['integer', 'between:7,13']];
    }
}
