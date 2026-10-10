<?php

namespace App\Http\Controllers\Pengawas;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Sekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Sakelar kunci layar ujian satu sekolah, keputusan pemilik produk 10 Oktober
// 2026. Tombolnya di halaman Pengaturan operator, tetapi alamatnya sengaja di
// kelompok /pengawas: sakelar ini dipakai untuk mematikan kunci di tengah
// ujian kalau ada HP yang terkunci terus, dan pertolongan pada pagi hari
// ujian tidak boleh ikut terkunci hanya karena tanggal langganan terlewat.
class KunciLayarController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $orang = $request->user();

        abort_unless($orang->peran === Peran::Operator, 403);

        $isian = $request->validate(['kunci_layar' => ['required', 'boolean']]);

        Sekolah::whereKey($orang->sekolah_id)->update(['kunci_layar' => $isian['kunci_layar']]);

        return back()->with('berhasil', $isian['kunci_layar']
            ? 'Kunci layar menyala.'
            : 'Kunci layar dimatikan. HP siswa terbuka di kiriman berikutnya.');
    }
}
