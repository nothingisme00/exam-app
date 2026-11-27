<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Requests\Isian;
use App\Support\WewenangPengawas;
use Illuminate\Validation\Rule;

// Buka kembali ujian siswa. Wewenang diperiksa sebelum isian supaya ruang
// sekolah lain selalu 403, lalu diperiksa ulang controller di dalam transaksi
// yang mengunci baris siswanya.
class BukaKembaliRequest extends Isian
{
    public function authorize(): bool
    {
        abort_unless(WewenangPengawas::bolehBukaKembali($this->user(), $this->route('peserta')), 403);

        return true;
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', Rule::in(WewenangPengawas::ALASAN)],
            'catatan' => ['required_if:alasan,lainnya', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['catatan.required_if' => 'Alasan lainnya wajib disertai catatan.'];
    }
}
