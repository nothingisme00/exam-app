<?php

namespace App\Http\Requests\Guru;

use App\Http\Requests\Isian;
use App\Models\PaketUjian;
use App\Models\TahunAjaran;
use Illuminate\Validation\Rule;

// Guru membuat paket, sejak 3 Oktober 2026. Satu jenjang dan sasaran mapel
// diperiksa controller lewat periksaKelas. Aturan nama dan kelas tujuan
// dipakai juga Ubah paket dan Salin ke jenjang lain.
class PaketBaruRequest extends Isian
{
    public TahunAjaran $tahun;

    public const PESAN_KELAS = [
        'nama.required' => 'Beri nama paketnya.',
        'kelas_ids.required' => 'Pilih minimal satu kelas.',
        'kelas_ids.*.exists' => 'Ada kelas yang tidak dikenal. Muat ulang halaman ini.',
    ];

    public function authorize(): bool
    {
        $tahun = TahunAjaran::aktif($this->user()->sekolah_id);

        if ($tahun === null) {
            $this->hentikan(back()->with('pesan', 'Operator belum mengatur tahun ajaran. Hubungi operator dulu.'));
        }

        $this->tahun = $tahun;

        return true;
    }

    public function rules(): array
    {
        return [
            ...self::aturanKelas($this->tahun->id),
            'mapel_id' => ['required', 'integer', Rule::exists('mapel', 'id')->where('sekolah_id', $this->user()->sekolah_id)],
            'jenis_ujian' => ['required', Rule::in([PaketUjian::ULANGAN, ...PaketUjian::JENIS_UJIAN])],
        ];
    }

    public function messages(): array
    {
        return [
            ...self::PESAN_KELAS,
            'mapel_id.required' => 'Pilih mata pelajarannya.',
            'jenis_ujian.required' => 'Pilih jenis ujiannya.',
        ];
    }

    // Kelas dari tahun ajaran paketnya.
    public static function aturanKelas(int $tahunAjaranId): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            // KKM diisi guru, 8 Desember 2026. Kosong berarti tanpa KKM.
            'kkm' => ['nullable', 'integer', 'min:0', 'max:100'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $tahunAjaranId)],
        ];
    }
}
