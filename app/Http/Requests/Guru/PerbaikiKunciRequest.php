<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\HasilController;
use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;

// Kunci yang salah ketik ditemukan lewat daya beda negatif. Memperbaikinya
// berarti menghitung ulang nilai seluruh peserta.
class PerbaikiKunciRequest extends Isian
{
    use MemilikiPaket;

    public function authorize(): bool
    {
        $paket = $this->route('paket');

        $this->pastikanBolehAtasPaket($this, $paket);

        // Draf diubah lewat layar paket. Diajukan sedang diperiksa operator,
        // dan kunci yang diganti di sana ikut terkunci tanpa pernah dia lihat.
        if (! in_array($paket->status, ['terkunci', 'selesai'], true)) {
            $this->hentikan(back()->with('pesan', 'Kunci hanya bisa diperbaiki di sini sesudah paket dikunci operator.'));
        }

        $this->hentikan(HasilController::tolakKalauTersegel($this, $paket));

        // Menghitung ulang sesudah jawaban dibuang membaca jawaban kosong dan
        // menghapus nilai semua siswa. Audit 12 Oktober 2026.
        if ($paket->jawaban_dibuang_pada !== null) {
            $this->hentikan(back()->with('pesan', 'Jawaban ujian ini sudah dibuang, jadi kuncinya tidak bisa diperbaiki lagi.'));
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'soal_id' => ['required', 'integer'],
            'pilihan_id' => ['required', 'array', 'min:1'],
            'pilihan_id.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return ['pilihan_id.required' => 'Tandai dulu mana jawaban yang benar.'];
    }
}
