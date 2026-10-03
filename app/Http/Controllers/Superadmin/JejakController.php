<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\JejakSuperadmin;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

// Catatan seluruh tindakan superadmin. Gunanya satu, yaitu menjawab
// pertanyaan siapa mengubah apa dan kapan, tanpa perlu percaya ingatan.
class JejakController extends Controller
{
    public function index(Request $request): Response
    {
        $daftar = JejakSuperadmin::query()
            ->when($request->string('sekolah')->toString(), fn ($isi, $nama) => $isi->where('nama_sekolah', $nama))
            ->when($request->string('aksi')->toString(), fn ($isi, $aksi) => $isi->where('aksi', $aksi))
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (JejakSuperadmin $satu) => [
                'id' => $satu->id,
                'waktu' => $satu->created_at->translatedFormat('j F Y, H:i'),
                'pelaku' => $satu->nama_pelaku,
                'aksi' => $satu->aksi,
                'sekolah' => $satu->nama_sekolah,
                'keterangan' => $satu->keterangan,
            ]);

        return Inertia::render('Superadmin/Jejak', [
            'daftar' => $daftar,
            'saringan' => [
                'sekolah' => $request->string('sekolah')->toString(),
                'aksi' => $request->string('aksi')->toString(),
            ],
            'pilihanAksi' => JejakSuperadmin::query()
                ->distinct()
                ->orderBy('aksi')
                ->pluck('aksi'),
        ]);
    }
}
