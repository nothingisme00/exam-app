<?php

namespace App\Http\Requests\Guru;

// Kiriman beruntun dari layar Isi nilai. Siswa yang bukan anggota kelas dan
// kolom yang sudah dihapus dilewati controller, bukan ditolak, karena antrean
// di HP bisa basi dan kiriman yang ditolak akan dikirim ulang selamanya.
class IsiNilaiRequest extends IsianBukuNilai
{
    public function rules(): array
    {
        return [
            'perubahan' => ['required', 'array', 'max:500'],
            'perubahan.*.siswa_id' => ['required', 'integer'],
            'perubahan.*.kolom' => ['required', 'string', 'max:20'],
            'perubahan.*.nilai' => ['nullable', 'integer', 'between:0,100'],
        ];
    }

    public function attributes(): array
    {
        return ['perubahan.*.nilai' => 'nilai'];
    }
}
