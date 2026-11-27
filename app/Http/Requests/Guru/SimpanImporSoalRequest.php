<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;
use Illuminate\Validation\Rule;

// Langkah ketiga impor soal. Isi tiap soal diperiksa ulang lewat
// ValidasiSoalImpor di controller, karena layar periksa bisa mengirim apa saja.
class SimpanImporSoalRequest extends Isian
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
            // Tiga berkas, masing masing paling banyak 100 blok template.
            'soal' => ['required', 'array', 'min:1', 'max:300'],
            'soal.*.jenis' => ['required', Rule::in(['pg', 'pgk', 'kategori', 'esai'])],
        ];
    }

    public function messages(): array
    {
        return ['soal.required' => 'Tidak ada soal yang bisa disimpan.'];
    }
}
