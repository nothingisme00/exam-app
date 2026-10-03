<?php

namespace Tests\Concerns;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Models\Sekolah;

trait MembuatAkun
{
    protected function buatAkun(Peran $peran, string $identitas): Pengguna
    {
        $sekolah = Sekolah::firstOrCreate(
            ['nama' => 'SMK Uji'],
            ['aktif' => true],
        );

        return Pengguna::create([
            'sekolah_id' => $sekolah->id,
            'peran' => $peran,
            'nama' => 'Pengguna Uji',
            'identitas' => $identitas,
            'kata_sandi' => 'rahasia123',
        ]);
    }
}
