<?php

use App\Models\Pengguna;

return [

    /*
    |--------------------------------------------------------------------------
    | Bawaan
    |--------------------------------------------------------------------------
    |
    | Satu penjaga saja. Keempat peran ada di satu tabel pengguna, dibedakan
    | oleh kolom peran, jadi tidak ada penjaga terpisah untuk siswa.
    |
    | Bagian password reset bawaan Laravel sengaja dibuang. PRD bagian 7.1
    | menyatakan tidak ada lupa kata sandi, ganti kata sandi, maupun reset untuk
    | peran manapun, dan tabel password_reset_tokens memang tidak dibuat.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'pengguna',
        ],
    ],

    'providers' => [
        'pengguna' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', Pengguna::class),
        ],
    ],

];
