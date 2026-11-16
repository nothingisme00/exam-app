<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Support\HapusDataImpor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// Tombol Hapus semua di tiap halaman impor, supaya berkas yang terlanjur
// diunggah bisa diulang. Aturan apa yang dilewati ada di HapusDataImpor.
class HapusDataImporController extends Controller
{
    public function siswa(Request $request): RedirectResponse
    {
        $hasil = HapusDataImpor::siswa($request->user()->sekolah_id);

        return back()->with('berhasil', $hasil['siswa'].' siswa dan '.$hasil['kelas'].' kelas dihapus.'
            .($hasil['dilewati'] ? ' '.$hasil['dilewati'].' siswa dilewati karena sudah ikut ujian atau punya nilai.' : ''));
    }

    public function guru(Request $request): RedirectResponse
    {
        $hasil = HapusDataImpor::guru($request->user()->sekolah_id);

        return back()->with('berhasil', $hasil['guru'].' guru dihapus.'
            .($hasil['dilewati'] ? ' '.$hasil['dilewati'].' guru dilewati karena sudah membuat paket, memegang buku nilai, atau mengawas.' : ''));
    }

    public function mapel(Request $request): RedirectResponse
    {
        $hasil = HapusDataImpor::mapel($request->user()->sekolah_id);

        return back()->with('berhasil', $hasil['mapel'].' mata pelajaran dihapus.'
            .($hasil['dilewati'] ? ' '.$hasil['dilewati'].' dilewati karena sudah dipakai paket atau buku nilai.' : ''));
    }
}
