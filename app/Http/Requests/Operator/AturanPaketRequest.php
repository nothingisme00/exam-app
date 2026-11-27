<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\PaketUjianController;
use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use Illuminate\Validation\Rule;

// Operator mengatur durasi dan jumlah soal paket, kapan saja selama belum
// dikunci. Aturan lte yang sama ada di KetentuanSetoranRequest, karena kedua
// layar menulis kolom yang sama dan tidak boleh berbeda pendapat.
class AturanPaketRequest extends Isian
{
    public function authorize(): bool
    {
        $paket = $this->route('paket');

        PaketUjianController::pastikanBoleh($this, $paket);

        if (! in_array($paket->status, ['draf', 'diajukan'], true)) {
            $this->hentikan(back()->with('pesan', 'Paket yang sudah dikunci tidak bisa diubah aturannya.'));
        }

        return true;
    }

    // Target soal ditulis boleh kosong. Kalau diisi, jumlah dikerjakan tidak
    // boleh melebihinya.
    public function rules(): array
    {
        $dikerjakan = ['required', 'integer', 'min:1', 'max:300'];

        if (filled($this->input('jumlah_soal_ditulis'))) {
            $dikerjakan[] = 'lte:jumlah_soal_ditulis';
        }

        return [
            'nama' => ['required', 'string', 'max:150'],
            'jenis_ujian' => ['required', Rule::in(PaketUjian::JENIS_UJIAN)],
            'durasi_menit' => ['required', 'integer', 'between:5,480'],
            'jumlah_soal_ditulis' => ['nullable', 'integer', 'between:1,300'],
            'jumlah_soal_dikerjakan' => $dikerjakan,
            'acak_soal' => ['required', 'boolean'],
            'tampilkan_nilai' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Beri nama paketnya.',
            'durasi_menit.required' => 'Isi durasi ujiannya.',
            'durasi_menit.between' => 'Durasi antara 5 sampai 480 menit.',
            'jumlah_soal_dikerjakan.required' => 'Isi berapa soal yang dikerjakan tiap siswa.',
            'jumlah_soal_dikerjakan.lte' => 'Tidak boleh lebih dari target soal ditulis guru.',
        ];
    }
}
