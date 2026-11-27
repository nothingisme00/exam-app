<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;

// Unggah template soal, sampai tiga berkas. 10 MB per berkas sejak 12
// Oktober 2026, karena gambar boleh ditempel langsung di Excel. Hanya xlsx,
// karena pembaca xls membuka gambar sebelum batas sisinya diperiksa.
class UnggahSoalRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $this->hentikan($this->tolakKalauBukanDraf($this, $this->route('paket')));

        return true;
    }

    public function rules(): array
    {
        return [
            'berkas' => ['required', 'array', 'max:3'],
            'berkas.*' => ['file', 'mimes:xlsx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'berkas.required' => 'Pilih dulu berkas templatenya.',
            'berkas.max' => 'Paling banyak 3 berkas sekali unggah.',
            'berkas.*.file' => 'Pilih dulu berkas templatenya.',
            'berkas.*.mimes' => 'Ada berkas yang bukan Excel. Pakai berkas berakhiran xlsx.',
            'berkas.*.max' => 'Ada berkas yang lebih dari 10 MB. Kecilkan gambar di dalamnya atau bagi soalnya ke dua berkas.',
            'berkas.*.uploaded' => 'Ada berkas yang terlalu besar untuk dikirim. Kecilkan gambar di dalamnya atau bagi soalnya ke dua berkas.',
        ];
    }

    public function attributes(): array
    {
        return ['berkas' => 'berkas template'];
    }
}
