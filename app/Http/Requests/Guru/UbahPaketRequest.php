<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;
use Illuminate\Validation\Rule;

// Nama, mapel, dan kelas tujuan paket draf.
class UbahPaketRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $this->hentikan($this->tolakKalauBukanDraf($this, $this->route('paket')));

        return true;
    }

    public function rules(): array
    {
        $paket = $this->route('paket');

        return [
            ...PaketBaruRequest::aturanKelas($paket->tahun_ajaran_id),
            // Boleh tidak dikirim, untuk halaman paket yang masih terbuka dari
            // sebelum mapel bisa diubah.
            'mapel_id' => ['sometimes', 'required', 'integer', Rule::exists('mapel', 'id')->where('sekolah_id', $paket->sekolah_id)],
        ];
    }

    public function messages(): array
    {
        return [...PaketBaruRequest::PESAN_KELAS, 'mapel_id.required' => 'Pilih mata pelajarannya.'];
    }
}
