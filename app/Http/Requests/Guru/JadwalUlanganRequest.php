<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;
use Illuminate\Validation\Rule;

// Guru menjadwalkan ulangan hariannya sendiri, keputusan pemilik produk 30
// Oktober 2026. Ruang dan siswa yang bentrok diperiksa controller.
class JadwalUlanganRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $this->pastikanUlangan($this, $this->route('paket'));

        return true;
    }

    public function rules(): array
    {
        $paket = $this->route('paket');

        return [
            'kelas_id' => ['required', 'integer', Rule::in($paket->kelas()->pluck('kelas.id')->all())],
            'jadwal_mulai' => ['required', 'date', 'after_or_equal:today'],
            // Durasi milik paket, jadi hanya ditanyakan di jadwal pertama.
            'durasi_menit' => [Rule::requiredIf($paket->status === 'draf'), 'nullable', 'integer', 'between:5,480'],
            'siswa_id' => ['required', 'array', 'min:1'],
            'siswa_id.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'kelas_id.in' => 'Pilih salah satu kelas tujuan paket ini.',
            'jadwal_mulai.after_or_equal' => 'Tanggalnya sudah lewat.',
            'siswa_id.required' => 'Centang dulu siswa yang ikut.',
        ];
    }

    public function attributes(): array
    {
        return [
            'kelas_id' => 'kelas',
            'jadwal_mulai' => 'tanggal dan jam',
            'durasi_menit' => 'durasi',
            'siswa_id' => 'siswa',
        ];
    }
}
