<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SimulasiController;
use App\Http\Requests\Isian;
use App\Models\Sekolah;
use App\Support\SimulasiSekolah;

// Ulangi ujian latihan. Aturan durasi, jam mulai, dan jam selesai dipakai juga
// BuatSimulasiRequest.
class UlangiSimulasiRequest extends Isian
{
    public Sekolah $latihan;

    public function authorize(): bool
    {
        $this->latihan = SimulasiController::latihan($this);

        return true;
    }

    public function rules(): array
    {
        return self::aturanUjian();
    }

    public function messages(): array
    {
        return self::pesanUjian();
    }

    public static function aturanUjian(): array
    {
        return [
            'durasi_menit' => ['required', 'integer', 'between:'.SimulasiSekolah::DURASI_PALING_SEDIKIT.','.SimulasiSekolah::DURASI_PALING_LAMA],
            'jadwal_mulai' => ['required', 'date', 'after_or_equal:today'],
            // Kosong berarti sama dengan durasi, untuk halaman lama yang masih
            // terbuka. Paling cepatnya diperiksa SimulasiController::jadwal.
            'jam_selesai' => ['nullable', 'date_format:H:i'],
        ];
    }

    public static function pesanUjian(): array
    {
        $durasi = 'Durasi '.SimulasiSekolah::DURASI_PALING_SEDIKIT.' sampai '.SimulasiSekolah::DURASI_PALING_LAMA.' menit.';

        return [
            'jadwal_mulai.after_or_equal' => 'Jam mulai paling cepat hari ini.',
            'durasi_menit.required' => 'Tulis durasinya.',
            'durasi_menit.integer' => $durasi,
            'durasi_menit.between' => $durasi,
            'jam_selesai.date_format' => 'Tulis jam selesai seperti 08:00.',
        ];
    }
}
