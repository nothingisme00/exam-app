<?php

namespace App\Http\Requests\Pengawas;

use App\Http\Requests\Isian;
use App\Support\NotifikasiPengawas;
use App\Support\WewenangPengawas;
use Closure;

// HP pengawas minta dikabari saat siswa ruang ini keluar halaman, lihat
// App\Support\NotifikasiPengawas. Wewenang diperiksa lebih dulu dari isian,
// supaya ruang sekolah lain selalu dibalas 403.
class NotifikasiRequest extends Isian
{
    public function authorize(): bool
    {
        abort_unless(WewenangPengawas::bolehMemantau($this->user(), $this->route('sesi')), 403);

        return true;
    }

    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:1000', function (string $kolom, mixed $nilai, Closure $gagal) {
                if (! is_string($nilai) || ! NotifikasiPengawas::alamatSah($nilai)) {
                    $gagal('Alamat notifikasi tidak dikenal.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100', function (string $kolom, mixed $nilai, Closure $gagal) {
                if (! NotifikasiPengawas::kunciSah((string) $this->input('keys.p256dh'), (string) $nilai)) {
                    $gagal('Kunci notifikasi tidak sah.');
                }
            }],
        ];
    }
}
