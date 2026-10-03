<?php

namespace App\Support;

use App\Models\LogAudit;
use Illuminate\Http\Request;

// Empat hal saja yang dicatat permanen. Mencatat semuanya membuat catatan
// tidak terbaca saat benar benar dibutuhkan, jadi daftar ini tertutup dan
// menambahnya harus lewat keputusan pemilik produk.
class CatatanAudit
{
    public const AKSI = [
        'lihat_paket_terkunci',
        'buka_kembali',
        'ubah_nilai',
        'perangkat_baru',
    ];

    public static function catat(
        Request $request,
        string $aksi,
        string $obyekTipe,
        ?int $obyekId,
        int $sekolahId,
        array $rincian = [],
    ): void {
        abort_unless(in_array($aksi, self::AKSI, true), 500, 'Aksi audit itu tidak terdaftar.');

        LogAudit::create([
            'sekolah_id' => $sekolahId,
            'aktor_id' => $request->user()?->id,
            'aksi' => $aksi,
            'obyek_tipe' => $obyekTipe,
            'obyek_id' => $obyekId,
            'rincian' => $rincian,
            'ip' => $request->ip(),
        ]);
    }
}
