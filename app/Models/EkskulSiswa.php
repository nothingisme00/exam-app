<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Ekstrakurikuler satu siswa di satu semester, diisi wali kelas.
class EkskulSiswa extends Model
{
    protected $table = 'ekskul_siswa';

    protected $fillable = ['kelas_id', 'siswa_id', 'nama', 'predikat'];

    public const PREDIKAT = ['Sangat baik', 'Baik', 'Cukup'];
}
