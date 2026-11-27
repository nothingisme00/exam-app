<?php

namespace App\Http\Requests\Guru;

use App\Http\Controllers\Guru\BukuNilaiController;
use App\Http\Requests\Isian;

// Induk isian buku nilai yang hanya boleh dikirim pemegang buku selama buku
// belum dikirim akhir semester. Penulisan sesudah terkunci ditolak di sini,
// bukan hanya dimatikan di layar.
abstract class IsianBukuNilai extends Isian
{
    public function authorize(): bool
    {
        $buku = $this->route('buku');

        if ($kolom = $this->route('kolom')) {
            BukuNilaiController::pastikanKolom($this, $buku, $kolom);
        } else {
            BukuNilaiController::pastikanPemegang($this, $buku);
        }

        $this->hentikan(BukuNilaiController::tolakKalauTerkunci($buku));

        return true;
    }
}
