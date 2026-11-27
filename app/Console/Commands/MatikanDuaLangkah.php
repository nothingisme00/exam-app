<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\Pengguna;
use App\Support\KodeDuaLangkah;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Jalan terakhir kalau HP superadmin hilang dan kode cadangannya juga habis
// atau ikut hilang. Kode cadangannya ikut dibuang. Sengaja hanya dari
// server, karena siapapun yang bisa mematikannya dari layar juga bisa
// melewatinya. Sesudah ini, masuk berikutnya langsung diminta menyalakan lagi.
#[Signature('ujian:matikan-dua-langkah {username}')]
#[Description('Mematikan kode dari HP seorang superadmin, misalnya karena HP-nya hilang')]
class MatikanDuaLangkah extends Command
{
    public function handle(): int
    {
        $pengguna = Pengguna::where('peran', Peran::Superadmin)
            ->where('identitas', $this->argument('username'))
            ->first();

        if ($pengguna === null) {
            $this->error('Superadmin dengan username itu tidak ada.');

            return self::FAILURE;
        }

        $pengguna->forceFill([
            'dua_langkah_rahasia' => null,
            'dua_langkah_terakhir' => null,
            'dua_langkah_cadangan' => null,
            'remember_token' => null,
        ])->save();

        // HP yang hilang biasanya masih memegang sesi yang masuk.
        KodeDuaLangkah::hapusSesiLain($pengguna->id);

        $this->info('Kode dari HP '.$pengguna->identitas.' sudah dimatikan. Masuk lagi untuk memindai QR baru.');

        return self::SUCCESS;
    }
}
