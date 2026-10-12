<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Soal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

// Soal ditulis langsung di dalam satu paket ujian, bukan lewat bank soal yang
// dipakai ulang. Keputusan pemilik produk 21 September 2026.
//
// Akibatnya soal tidak lagi punya bab, level, maupun tingkat. Bab dan level
// dulu hanya dipakai perakitan otomatis yang sekarang tidak ada, dan kelas
// ditentukan waktu paketnya dijadwalkan ke ruang, bukan waktu soal ditulis.
//
// Menulis dan memasukkan ke paket sengaja jadi satu langkah. Kalau dipisah,
// ada keadaan di mana soal sudah tersimpan tetapi belum masuk paket, dan guru
// tidak punya cara melihatnya lagi.
class SoalDalamPaket
{
    public static function periksa(Request $request): array
    {
        $pemeriksa = validator($request->all(), [
            'jenis' => ['required', Rule::in(['pg', 'pgk', 'esai'])],
            'teks' => ['required', 'string'],
            'pilihan' => ['required_if:jenis,pg,pgk', 'array'],
            'pilihan.*' => ['nullable', 'string'],
            'kunci' => ['required_if:jenis,pg,pgk'],
            'stimulus_id' => ['nullable', 'integer'],
            'cerita' => ['nullable', 'string'],
            'gambar_cerita' => ['nullable', ...GambarSoal::ATURAN],
            'tetap' => ['nullable', 'array'],
            'tetap.*' => ['integer', 'between:0,4'],
            'gambar' => ['nullable', ...GambarSoal::ATURAN],
            'hapus_gambar' => ['nullable', 'boolean'],
            'lanjut' => ['nullable', 'boolean'],
        ], [
            'teks.required' => 'Tulis pertanyaannya.',
            'kunci.required_if' => 'Tandai mana jawaban yang benar.',
            'jenis.in' => 'Jenis soal itu belum ada.',
            'gambar.image' => 'Berkas itu bukan gambar. Pakai JPG, PNG, atau WebP.',
            'gambar.max' => 'Gambarnya terlalu besar. Paling besar 4 MB.',
            'gambar.dimensions' => GambarSoal::PESAN_SISI,
            // Berkas yang melewati upload_max_filesize dibuang PHP sebelum
            // sampai ke sini, jadi aturan max di atas tidak pernah sempat jalan.
            'gambar.uploaded' => 'Gambarnya terlalu besar untuk dikirim. Potong atau kecilkan dulu gambarnya.',
            'gambar_cerita.image' => 'Berkas itu bukan gambar. Pakai JPG, PNG, atau WebP.',
            'gambar_cerita.max' => 'Gambarnya terlalu besar. Paling besar 4 MB.',
            'gambar_cerita.dimensions' => GambarSoal::PESAN_SISI,
            'gambar_cerita.uploaded' => 'Gambarnya terlalu besar untuk dikirim. Potong atau kecilkan dulu gambarnya.',
        ], [
            'teks' => 'pertanyaan',
            'kunci' => 'kunci jawaban',
            'gambar' => 'gambar',
        ]);

        $pemeriksa->after(fn (Validator $satu) => self::periksaPilihan($satu, $request));

        return $pemeriksa->validate();
    }

    // Satu tempat saja, karena pemanggilnya ikut memakainya untuk memutuskan
    // apakah gambar cerita perlu disimpan ke cakram. Dua syarat yang terpisah
    // akan menyimpang dan gambar yatim kembali menumpuk.
    public static function ceritaBaru(array $isian): bool
    {
        return empty($isian['stimulus_id']) && trim($isian['cerita'] ?? '') !== '';
    }

    public static function tulis(PaketUjian $paket, Pengguna $guru, array $isian, ?string $gambar = null): Soal
    {
        // Cerita milik paket lain tidak boleh dipakai, kalau tidak soal di paket
        // ini akan menampilkan cerita dari paket yang belum tentu dibuka.
        if (! empty($isian['stimulus_id']) && ! $paket->stimulus()->whereKey($isian['stimulus_id'])->exists()) {
            throw ValidationException::withMessages(['stimulus_id' => 'Cerita itu bukan milik paket ini.']);
        }

        return DB::transaction(function () use ($paket, $guru, $isian, $gambar) {
            // Cerita baru ditulis bersama soal pertamanya dalam satu
            // transaksi, jadi soal yang ditolak tidak meninggalkan cerita
            // tanpa soal.
            if (self::ceritaBaru($isian)) {
                $isian['stimulus_id'] = $paket->stimulus()->create([
                    'teks' => trim($isian['cerita']),
                    'gambar' => $isian['gambar_cerita'] ?? null,
                ])->id;
            }

            $soal = PenulisSoal::tulis(new Soal([
                'sekolah_id' => $paket->sekolah_id,
                'pembuat_id' => $guru->id,
                'versi' => 1,
            ]), [
                ...$isian,
                'mapel_id' => $paket->mapel_id,
                // Tidak pernah dari kiriman. Guru tidak lagi menulis skor
                // tertinggi esai sejak 12 Oktober 2026, dan bobot soal lain
                // ditimpa BobotOtomatis saat paket dikunci.
                'bobot' => self::bobotBawaan($isian['jenis']),
                'gambar' => $gambar,
            ]);

            $paket->soal()->attach($soal->id, [
                'urutan' => ((int) $paket->soal()->max('urutan')) + 1,
                'bobot' => $soal->bobot,
            ]);

            // Soal cerita baru pindah ke akhir bloknya, bukan di akhir paket.
            UrutanSoal::rapikan($paket);

            return $soal;
        });
    }

    // Soal dari bank disalin jadi baris baru, bukan dipakai bersama. Perbaikan
    // kunci di HasilController mengubah baris pilihan langsung, jadi soal yang
    // dipakai dua paket ikut berubah kuncinya di paket lain yang nilainya
    // mungkin sudah dirilis.
    //
    // Lewat tulis() supaya salinannya persis seperti soal yang diketik. Berkas
    // gambar dipakai bersama karena tidak pernah dihapus bersama soalnya.
    public static function salin(PaketUjian $tujuan, Pengguna $guru, array $idSoal): int
    {
        $idSoal = array_unique(array_map('intval', $idSoal));

        $sumber = BankSoal::untukSalin($guru, $tujuan)
            ->flatMap(fn (PaketUjian $paket) => $paket->soal)
            ->unique('id')
            ->whereIn('id', $idSoal)
            ->values();

        if ($sumber->count() !== count($idSoal)) {
            throw ValidationException::withMessages(['soal' => 'Ada soal yang tidak bisa diambil. Muat ulang halaman ini lalu pilih lagi.']);
        }

        return DB::transaction(function () use ($tujuan, $guru, $sumber) {
            // Satu cerita disalin sekali walaupun beberapa soalnya ikut diambil.
            $cerita = [];

            foreach ($sumber as $soal) {
                if ($soal->stimulus && ! isset($cerita[$soal->stimulus_id])) {
                    $cerita[$soal->stimulus_id] = $tujuan->stimulus()->create([
                        'teks' => $soal->stimulus->teks,
                        'gambar' => $soal->stimulus->gambar,
                    ])->id;
                }

                $pilihan = $soal->pilihan->sortBy('urutan')->values();

                self::tulis($tujuan, $guru, [
                    'jenis' => $soal->jenis,
                    'teks' => $soal->teks,
                    'stimulus_id' => $soal->stimulus ? $cerita[$soal->stimulus_id] : null,
                    'pilihan' => $pilihan->pluck('teks')->all(),
                    'kunci' => $pilihan->filter->benar->keys()->all(),
                    'tetap' => $pilihan->filter->tetap->keys()->all(),
                ], $soal->gambar);
            }

            return $sumber->count();
        });
    }

    // Tiap esai bernilai 10, dan guru memberi skor 0 sampai 10 sesudah ujian.
    public static function bobotBawaan(string $jenis): int
    {
        return $jenis === 'esai' ? 10 : 1;
    }

    private static function periksaPilihan(Validator $pemeriksa, Request $request): void
    {
        if (! in_array($request->input('jenis'), ['pg', 'pgk'], true)) {
            return;
        }

        $pilihan = array_map(fn ($teks) => trim((string) $teks), $request->input('pilihan', []));

        if (count(array_filter($pilihan, fn (string $teks) => $teks !== '')) < 2) {
            $pemeriksa->errors()->add('pilihan', 'Isi paling sedikit dua pilihan jawaban.');

            return;
        }

        $dikirim = $request->input('kunci');

        // Pilihan ganda biasa hanya boleh punya satu jawaban benar. Kalau dua
        // kunci lolos ke sini, penilaian otomatis akan memberi nilai penuh
        // kepada dua jawaban yang berbeda.
        if ($request->input('jenis') === 'pg' && is_array($dikirim) && count($dikirim) > 1) {
            $pemeriksa->errors()->add('kunci', 'Pilihan ganda biasa hanya boleh punya satu jawaban benar.');

            return;
        }

        $kunci = array_values(array_filter(
            (array) $dikirim,
            fn ($nomor) => $nomor !== null && $nomor !== '',
        ));

        if ($kunci === []) {
            $pemeriksa->errors()->add('kunci', 'Tandai mana jawaban yang benar.');

            return;
        }

        // Kunci menunjuk nomor pilihan seperti yang dikirim, jadi kunci yang
        // menunjuk pilihan kosong akan menghasilkan soal tanpa jawaban benar.
        foreach ($kunci as $nomor) {
            if (($pilihan[(int) $nomor] ?? '') === '') {
                $pemeriksa->errors()->add('kunci', 'Kunci jawaban menunjuk pilihan yang masih kosong.');

                return;
            }
        }
    }
}
