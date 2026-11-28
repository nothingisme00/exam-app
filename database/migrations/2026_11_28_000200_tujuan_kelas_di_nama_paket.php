<?php

use App\Models\PaketUjian;
use App\Support\TampilanSekolah;
use Illuminate\Database\Migrations\Migration;

// Nama paket menyebut tujuan kelasnya, keputusan pemilik produk 28 November
// 2026. Paket yang namanya masih buatan aplikasi, misalnya "UAS - Dasar
// Program Keahlian - Kelas X", ikut diganti lewat PaketUjian::namaUsulan
// supaya paket DPK tiap jurusan tidak lagi tertulis sama. Nama yang diketik
// guru sendiri dan paket lama tanpa jenjang dibiarkan. Semua status ikut,
// karena yang berubah hanya tulisan namanya, bukan isi maupun nilainya.
//
// Turunnya kosong, karena nama lama tidak berisi apa pun yang hilang.
return new class extends Migration
{
    public function up(): void
    {
        PaketUjian::with(['sekolah', 'mapel', 'kelas:kelas.id'])
            ->whereNotNull('tingkat')
            ->whereHas('kelas')
            ->each(function (PaketUjian $paket) {
                $sebutan = TampilanSekolah::sebutan($paket->sekolah)[$paket->jenis_ujian] ?? $paket->jenis_ujian;

                if ($paket->nama !== $sebutan.' - '.$paket->mapel->nama.' - '.PaketUjian::namaTingkat($paket->tingkat)) {
                    return;
                }

                $paket->update(['nama' => PaketUjian::namaUsulan(
                    $sebutan, $paket->mapel, $paket->tahun_ajaran_id, $paket->tingkat, $paket->kelas->pluck('id')->all(),
                )]);
            });
    }

    public function down(): void {}
};
