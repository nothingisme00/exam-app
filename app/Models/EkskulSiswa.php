<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

// Ekstrakurikuler satu siswa di satu semester, diisi wali kelas.
#[Table('ekskul_siswa')]
#[Fillable(['kelas_id', 'siswa_id', 'nama', 'predikat'])]
class EkskulSiswa extends Model
{
    public const PREDIKAT = ['Sangat baik', 'Baik', 'Cukup'];
}
