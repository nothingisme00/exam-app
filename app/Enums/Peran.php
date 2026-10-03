<?php

namespace App\Enums;

// Kelima peran di kolom pengguna.peran. Nilainya harus sama persis dengan
// tipe ENUM peran_pengguna di database.
//
// Superadmin adalah pemilik sistem dan bukan warga sekolah manapun, jadi
// dia satu satunya peran yang sekolah_id nya kosong.
//
// Pengawas dibuat sendiri saat link pengawas satu ruang dibuka, dengan nama
// yang diketik orangnya. Kata sandinya acak dan tidak diketahui siapapun,
// jadi akun ini hanya bisa masuk lewat link itu.
enum Peran: string
{
    case Superadmin = 'superadmin';
    case Operator = 'operator';
    case Guru = 'guru';
    case Siswa = 'siswa';
    case Pengawas = 'pengawas';

    // Halaman utama tiap peran. Dipakai saat selesai masuk dan saat pengguna
    // membuka alamat yang bukan haknya.
    public function beranda(): string
    {
        return match ($this) {
            self::Superadmin => 'superadmin.beranda',
            self::Operator => 'operator.beranda',
            self::Guru => 'guru.beranda',
            self::Siswa => 'siswa.beranda',
            self::Pengawas => 'pengawas.beranda',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Pemilik sistem',
            self::Operator => 'Operator sekolah',
            self::Guru => 'Guru',
            self::Siswa => 'Siswa',
            self::Pengawas => 'Pengawas',
        };
    }
}
