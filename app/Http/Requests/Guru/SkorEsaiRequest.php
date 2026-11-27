<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\HasilController;
use App\Http\Controllers\Guru\MemilikiPaket;
use App\Http\Requests\Isian;
use App\Support\KoreksiEsai;

// Skor satu jawaban esai, dari Koreksi esai maupun lembar jawaban. Skor
// paling tinggi adalah bobot soal itu di paketnya.
class SkorEsaiRequest extends Isian
{
    use MemilikiPaket;

    public mixed $bobot;

    public function authorize(): bool
    {
        $paket = $this->route('paket');
        $soal = $this->route('soal');

        $this->pastikanBolehAtasPaket($this, $paket);
        abort_unless($soal->jenis === 'esai', 404);

        $this->hentikan(HasilController::tolakKalauTersegel($this, $paket));

        // Penjaga terakhir untuk layar koreksi dan lembar jawaban sekaligus.
        if ($alasan = KoreksiEsai::alasanBelumBisa($paket)) {
            $this->hentikan(back()->with('pesan', $alasan));
        }

        $this->bobot = $paket->soal()->whereKey($soal->id)->firstOrFail()->pivot->bobot;

        return true;
    }

    public function rules(): array
    {
        return [
            'jawaban_id' => ['required', 'integer'],
            'skor' => ['required', 'numeric', 'min:0', 'max:'.$this->bobot],
        ];
    }

    public function messages(): array
    {
        return [
            'skor.max' => 'Skor paling tinggi '.$this->bobot.' untuk soal ini.',
            'skor.min' => 'Skor tidak boleh kurang dari nol.',
        ];
    }

    public function attributes(): array
    {
        return ['skor' => 'skor'];
    }
}
