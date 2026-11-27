<?php

namespace App\Http\Requests;

// Menyalakan kode dari HP superadmin. Sesi lama yang masih memegang rahasia
// calon tidak boleh menimpa kode yang sudah dinyalakan di perangkat lain.
class NyalakanKodeRequest extends Isian
{
    public function authorize(): bool
    {
        if ($this->user()->dua_langkah_rahasia !== null) {
            $this->hentikan(redirect('/superadmin'));
        }

        return true;
    }

    public function rules(): array
    {
        return ['kode' => ['required', 'digits:6']];
    }

    public function attributes(): array
    {
        return ['kode' => 'kode'];
    }
}
