<?php

namespace App\Http\Requests\Operator;

use App\Http\Controllers\Operator\ImporSiswaController;

// Kelas baru selalu dibuat di tahun ajaran aktif, jadi impor siswa ditolak
// lebih dulu kalau belum ada.
class UnggahExcelSiswaRequest extends UnggahExcelRequest
{
    public function authorize(): bool
    {
        $this->hentikan(ImporSiswaController::tolakTanpaTahunAjaran($this));

        return true;
    }
}
