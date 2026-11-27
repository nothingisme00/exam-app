<?php

namespace App\Http\Requests\Operator;

use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use App\Support\TipeSoal;
use Illuminate\Validation\Rule;

// Ketentuan satu jenis ujian di Setoran soal. Ketiga angkanya boleh kosong,
// artinya belum ditetapkan. Aturan lte yang sama ada di AturanPaketRequest,
// karena kedua layar menulis kolom yang sama dan tidak boleh berbeda pendapat.
class KetentuanSetoranRequest extends Isian
{
    public TahunAjaran $tahun;

    public function authorize(): bool
    {
        $tahun = TahunAjaran::aktif($this->user()->sekolah_id);

        abort_if($tahun === null, 409, 'Belum ada tahun ajaran yang dipakai.');

        $this->tahun = $tahun;

        return true;
    }

    public function rules(): array
    {
        $dikerjakan = ['nullable', 'integer', 'between:1,300'];

        if (filled($this->input('jumlah_soal_ditulis'))) {
            $dikerjakan[] = 'lte:jumlah_soal_ditulis';
        }

        return [
            'jenis_ujian' => ['required', Rule::in(PaketUjian::JENIS_UJIAN)],
            'tenggat' => ['required', 'date'],
            'jumlah_soal_ditulis' => ['nullable', 'integer', 'between:1,300'],
            'jumlah_soal_dikerjakan' => $dikerjakan,
            'durasi_menit' => ['nullable', 'integer', 'between:5,480'],
            // Kuncinya jenjang 7 sampai 13, sama dengan pilihan tingkat kelas.
            'durasi_per_tingkat' => ['nullable', 'array:7,8,9,10,11,12,13'],
            'durasi_per_tingkat.*' => ['nullable', 'integer', 'between:5,480'],
            // Tidak dikirim berarti halaman lama dari sebelum 22 November
            // 2026, dan tipenya dibiarkan seperti yang tersimpan.
            'jenis_soal_boleh' => ['sometimes', 'array', 'min:1'],
            'jenis_soal_boleh.*' => [Rule::in(TipeSoal::SEMUA)],
            'terapkan' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_soal_boleh.min' => 'Centang paling sedikit satu tipe soal.',
            'jenis_soal_boleh.array' => 'Centang paling sedikit satu tipe soal.',
            'tenggat.required' => 'Tetapkan tanggal batas pengumpulan soal.',
            'durasi_menit.between' => 'Durasi antara 5 sampai 480 menit.',
            'durasi_per_tingkat.*.between' => 'Durasi antara 5 sampai 480 menit.',
            'jumlah_soal_dikerjakan.lte' => 'Tidak boleh lebih dari target soal ditulis guru.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_ujian' => 'jenis ujian',
            'tenggat' => 'tenggat',
            'jumlah_soal_ditulis' => 'target soal ditulis guru',
            'jumlah_soal_dikerjakan' => 'soal dikerjakan siswa',
            'durasi_menit' => 'durasi',
        ];
    }
}
