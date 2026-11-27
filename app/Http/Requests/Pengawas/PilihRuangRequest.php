<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Controllers\Pengawas\JagaController;
use App\Http\Requests\Isian;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Support\LinkPengawas;

// Pengawas memilih ruang lewat link bersama. HP yang sudah pernah memilih
// ruang hari ini tidak ditanya nama lagi.
class PilihRuangRequest extends Isian
{
    public string $alamat;

    public Sekolah $sekolah;

    public ?Pengguna $saya;

    public function authorize(): bool
    {
        $kunci = $this->route('kunci');
        $this->alamat = LinkPengawas::bersama($kunci);
        $sekolah = JagaController::sekolah($kunci);

        // Link yang mati, atau sekolah yang mematikan mode pengawas,
        // ditampilkan oleh halamannya sendiri.
        if ($sekolah === null || ! $sekolah->pakaiPengawas()) {
            $this->hentikan(redirect($this->alamat));
        }

        // Operator yang mencoba linknya sendiri tidak boleh mengambil ruang.
        if (JagaController::operatorSekolah($this, $sekolah)) {
            $this->hentikan(redirect('/pengawas'));
        }

        $this->sekolah = $sekolah;
        $this->saya = JagaController::akunPerangkat($this, $sekolah);

        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => [$this->saya === null ? 'required' : 'nullable', 'string', 'max:100'],
            'sesi_id' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Tulis nama Anda dulu.',
            'sesi_id.required' => 'Pilih ruangnya dulu.',
        ];
    }
}
