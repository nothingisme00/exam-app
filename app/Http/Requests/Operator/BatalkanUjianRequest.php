<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\SesiUjianController;
use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Membatalkan satu ujian pada satu jam di semua ruangnya sekaligus, dari
// daftar Jadwal ujian. Paketnya tidak wajib terkunci, karena paket yang sudah
// dikembalikan atau dihapus isinya tetap meninggalkan jadwal.
class BatalkanUjianRequest extends Isian
{
    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        $this->tahun = SesiUjianController::tahunAktif($this);

        return true;
    }

    public function rules(): array
    {
        return [
            'paket_id' => [
                'required',
                Rule::exists('paket_ujian', 'id')
                    ->where('sekolah_id', $this->user()->sekolah_id)
                    ->whereNot('jenis_ujian', PaketUjian::ULANGAN),
            ],
            'jadwal_mulai' => ['required', 'date'],
        ];
    }

    public function attributes(): array
    {
        return ['paket_id' => 'paket ujian', 'jadwal_mulai' => 'jam mulai'];
    }
}
