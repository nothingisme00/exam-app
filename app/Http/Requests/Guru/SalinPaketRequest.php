<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;
use App\Models\TahunAjaran;
use App\Support\SegelPaket;

// Salin paket ke jenjang lain, keputusan pemilik produk 17 November 2026.
// Paket yang disegel tidak bisa disalin, karena menyalin berarti membaca
// isinya, dan percobaannya tercatat.
class SalinPaketRequest extends Isian
{
    use MemilikiPaket;

    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        $paket = $this->route('paket');

        $this->pastikanBolehAtasPaket($this, $paket);

        if (SegelPaket::tersegel($paket)) {
            SegelPaket::catatPercobaan($this, $paket);

            $this->hentikan(back()->with('pesan', 'Paket ini masih disegel sampai ujiannya dimulai.'));
        }

        $tahun = TahunAjaran::aktif($this->user()->sekolah_id);

        if ($tahun === null) {
            $this->hentikan(back()->with('pesan', 'Operator belum mengatur tahun ajaran. Hubungi operator dulu.'));
        }

        $this->tahun = $tahun;

        return true;
    }

    public function rules(): array
    {
        return array_diff_key(PaketBaruRequest::aturanKelas($this->tahun->id), ['nama' => true]);
    }

    public function messages(): array
    {
        return PaketBaruRequest::PESAN_KELAS;
    }
}
