<?php

namespace App\Http\Requests\Guru;

use App\Http\Requests\Isian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Mengambil buku nilai dari rak. Mapel jurusan dan agama yang tidak punya
// siswa di kelas itu ditolak controller sesudah isiannya lolos.
class AmbilBukuRequest extends Isian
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
        return [
            'mapel_id' => ['required', 'integer', Rule::exists('mapel', 'id')->where('sekolah_id', $this->user()->sekolah_id)],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $this->tahun->id)],
        ];
    }

    public function attributes(): array
    {
        return ['mapel_id' => 'mapel', 'kelas_id' => 'kelas'];
    }
}
