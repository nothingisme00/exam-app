<?php

namespace App\Support;

use App\Models\JejakSuperadmin;
use App\Models\Sekolah;
use Illuminate\Http\Request;

// Pencatat jejak superadmin. Terpisah dari CatatanAudit dengan sengaja,
// karena PRD bagian 12 mengunci log_audit pada empat kejadian ujian dan
// tidak boleh bertambah. Tindakan superadmin bukan kejadian ujian.
//
// Nama pelaku dan nama sekolah ikut disalin supaya jejaknya tetap terbaca
// setelah akun atau sekolahnya dihapus.
class JejakSuperadminPencatat
{
    public static function catat(Request $request, string $aksi, string $keterangan, ?Sekolah $sekolah = null): void
    {
        $pelaku = $request->user();

        JejakSuperadmin::create([
            'pengguna_id' => $pelaku?->id,
            'nama_pelaku' => $pelaku?->nama ?? 'Tidak diketahui',
            'aksi' => $aksi,
            'sekolah_id' => $sekolah?->id,
            'nama_sekolah' => $sekolah?->nama,
            'keterangan' => $keterangan,
        ]);
    }
}
