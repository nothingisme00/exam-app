<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Random\Randomizer;

// Nomor baris pilihan ikut terkirim ke HP siswa, dan dulu berurutan sesuai
// urutan guru menulisnya. Siswa yang membuka alat pengembang bisa
// mengurutkannya lalu tahu mana pilihan A asli, jadi kunci ketahuan kalau guru
// terbiasa menaruh jawaban benar di A. Audit 9 Oktober 2026. Pilihan baru
// sudah disimpan acak oleh PenulisSoal, dan migrasi ini menyusul pilihan lama.
//
// Hanya soal yang belum pernah diunduh siswa manapun. HP yang sudah memegang
// paket mengirim jawaban dengan nomor lama, dan server membuang nomor yang
// tidak dikenal sebagai pilihan palsu. Soal yang sudah dijawab ikut terlewati
// karena itu, dan memang wajib, sebab jawaban dan salinan beku buka kembali
// menyimpan nomor pilihan. Tidak ada tabel lain yang merujuk nomor itu.
return new class extends Migration
{
    public function up(): void
    {
        $idSoal = DB::table('soal')
            ->whereIn('jenis', ['pg', 'pgk'])
            ->whereNotExists(fn ($isi) => $isi->from('jawaban')->whereColumn('jawaban.soal_id', 'soal.id'))
            ->whereNotExists(fn ($isi) => $isi->from('paket_soal')
                ->join('peserta_ujian', 'peserta_ujian.paket_id', '=', 'paket_soal.paket_id')
                ->whereColumn('paket_soal.soal_id', 'soal.id')
                ->whereIn('peserta_ujian.status', ['mengerjakan', 'dikumpulkan']))
            ->pluck('id');

        $acak = new Randomizer;

        foreach ($idSoal->chunk(500) as $potongan) {
            DB::transaction(function () use ($potongan, $acak) {
                $semua = DB::table('pilihan_soal')->whereIn('soal_id', $potongan)->get()->groupBy('soal_id');

                foreach ($semua as $soalId => $pilihan) {
                    DB::table('pilihan_soal')->where('soal_id', $soalId)->delete();

                    foreach ($acak->shuffleArray($pilihan->all()) as $satu) {
                        DB::table('pilihan_soal')->insert([
                            'soal_id' => $soalId,
                            'urutan' => $satu->urutan,
                            'teks' => $satu->teks,
                            'benar' => $satu->benar,
                            'tetap' => $satu->tetap,
                        ]);
                    }
                }
            });
        }
    }

    // Nomor baris lama tidak bisa dan tidak perlu dikembalikan.
    public function down(): void {}
};
