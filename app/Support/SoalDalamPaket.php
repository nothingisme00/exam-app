<?php

namespace App\Support;

use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\Soal;
use App\Models\Stimulus;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
    private const PESAN_GAMBAR = [
        'gambar.image' => 'Berkas itu bukan gambar. Pakai JPG, PNG, atau WebP.',
        'gambar.max' => 'Gambarnya terlalu besar. Paling besar 4 MB.',
        'gambar.dimensions' => GambarSoal::PESAN_SISI,
        // Berkas yang melewati upload_max_filesize dibuang PHP sebelum
        // sampai ke sini, jadi aturan max di atas tidak pernah sempat jalan.
        'gambar.uploaded' => 'Gambarnya terlalu besar untuk dikirim. Potong atau kecilkan dulu gambarnya.',
        'gambar_pilihan_baru.*.image' => 'Gambar pilihan itu bukan gambar. Pakai JPG, PNG, atau WebP.',
        'gambar_pilihan_baru.*.max' => 'Gambar pilihannya terlalu besar. Paling besar 4 MB.',
        'gambar_pilihan_baru.*.dimensions' => GambarSoal::PESAN_SISI,
        'gambar_pilihan_baru.*.uploaded' => 'Gambar pilihannya terlalu besar untuk dikirim. Potong atau kecilkan dulu gambarnya.',
    ];

    // Soal berhenti di target operator, keputusan pemilik produk 21 November
    // 2026. Ditolak kalau paket bertarget, soalnya bertambah, dan jumlahnya
    // jadi melebihi target. Paket yang sudah lebih karena targetnya
    // diturunkan tetap utuh dan boleh dikirim, hanya tidak bisa bertambah.
    //
    // Yang bisa membawa soal kembar menghitung sesudah menulis, di dalam
    // transaksinya, supaya soal yang dilewati tidak ikut terhitung dan kiriman
    // ulang soal terakhir tetap dibalas sudah tersimpan. Kembarannya
    // pesanTarget di resources/js/soal/nomor.js, tanpa titik di akhir.
    public static function pesanTarget(PaketUjian $paket, int $sebelum, int $sesudah): ?string
    {
        $target = $paket->jumlah_soal_ditulis;

        if ($target === null || $sesudah <= $sebelum || $sesudah <= $target) {
            return null;
        }

        return $sebelum >= $target
            ? 'Target '.$target.' soal sudah tercapai.'
            : 'Paket tinggal '.($target - $sebelum).' soal lagi, kurangi '.($sesudah - $target).'.';
    }

    public static function periksa(Request $request): array
    {
        $pemeriksa = validator($request->all(), [
            'jenis' => ['required', Rule::in(['pg', 'pgk', 'kategori', 'esai'])],
            'teks' => ['required', 'string'],
            'pilihan' => ['required_if:jenis,pg,pgk', 'array'],
            'pilihan.*' => ['nullable', 'string'],
            'kunci' => ['required_if:jenis,pg,pgk,kategori'],
            'stimulus_id' => ['nullable', 'integer'],
            'tetap' => ['nullable', 'array'],
            'tetap.*' => ['integer', 'between:0,4'],
            'gambar' => ['nullable', ...GambarSoal::ATURAN],
            'hapus_gambar' => ['nullable', 'boolean'],
            // Gambar di pilihan jawaban, sejajar dengan pilihan. Yang baru
            // berupa berkas, yang dipertahankan berupa nama, lihat
            // gambarPilihan di bawah.
            'gambar_pilihan_baru' => ['nullable', 'array'],
            'gambar_pilihan_baru.*' => ['nullable', ...GambarSoal::ATURAN],
            'gambar_pilihan_lama' => ['nullable', 'array'],
            'gambar_pilihan_lama.*' => ['nullable', 'string'],
            'lanjut' => ['nullable', 'boolean'],
        ], [
            'teks.required' => 'Tulis pertanyaannya.',
            'kunci.required_if' => 'Tandai mana jawaban yang benar.',
            'jenis.in' => 'Jenis soal itu belum ada.',
            ...self::PESAN_GAMBAR,
        ], [
            'teks' => 'pertanyaan',
            'kunci' => 'kunci jawaban',
            'gambar' => 'gambar',
        ]);

        $pemeriksa->after(fn (Validator $satu) => self::periksaPilihan($satu, $request));

        return $pemeriksa->validate();
    }

    // Cerita sudah ada sebelum soalnya ditulis, lewat impor Excel atau salinan
    // bank soal. Formulir tulis soal tidak lagi membuat cerita sejak 16
    // Oktober 2026, karena soal dihubungkan ke cerita lewat aturCerita.
    //
    // Penulis banyak soal sekaligus (impor dan salinan bank) memberi rapikan
    // false lalu merapikan sekali di akhir. Dirapikan tiap soal membuat
    // jumlah UPDATE tumbuh kuadratik. Audit November 2026.
    //
    // Dengan lewatiKembar, soal yang sama persis dengan soal di paket ini
    // tidak tersimpan, dan yang kembali soal lamanya. Pemanggil membedakannya
    // lewat wasRecentlyCreated. Barisnya ditulis dulu lalu dibuang, supaya
    // pembandingnya membaca soal yang sudah dirapikan PenulisSoal, bukan
    // menulis ulang aturan pilihan kosong di sini.
    public static function tulis(PaketUjian $paket, Pengguna $guru, array $isian, ?string $gambar = null, bool $rapikan = true, bool $lewatiKembar = false): Soal
    {
        // Cerita milik paket lain tidak boleh dipakai, kalau tidak soal di paket
        // ini akan menampilkan cerita dari paket yang belum tentu dibuka.
        if (! empty($isian['stimulus_id']) && ! $paket->stimulus()->whereKey($isian['stimulus_id'])->exists()) {
            throw ValidationException::withMessages(['stimulus_id' => 'Cerita itu bukan milik paket ini.']);
        }

        // Tanpa savepoint kalau pemanggil sudah di dalam transaksi, yaitu
        // impor Excel, salinan bank dan jenjang lain, dan simulasi. Tiap
        // savepoint yang menulis jadi subtransaksi, dan sesudah 64 subtransaksi
        // PostgreSQL membaca pg_subtrans di tiap pemeriksaan kunci asing.
        // Simulasi 19 kelas dulu 15 detik, satu sisipan pilihan 3,7 ms. Tidak
        // ada pemanggil yang menangkap galatnya lalu lanjut, jadi gagal tetap
        // membatalkan seluruh transaksi luar. 28 November 2026.
        $tulis = function () use ($paket, $guru, $isian, $gambar, $rapikan, $lewatiKembar) {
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

            if ($lewatiKembar && $kembar = SoalKembar::cari($paket, $soal)) {
                $soal->delete();

                return $kembar;
            }

            $paket->soal()->attach($soal->id, [
                'urutan' => ((int) $paket->soal()->max('urutan')) + 1,
                'bobot' => $soal->bobot,
            ]);

            // Soal cerita baru pindah ke akhir bloknya, bukan di akhir paket.
            if ($rapikan) {
                UrutanSoal::rapikan($paket);
            }

            return $soal;
        };

        return DB::transactionLevel() > 0 ? $tulis() : DB::transaction($tulis);
    }

    // Soal tetap di ceritanya, apapun kiriman cerita dari layar. Bobot di
    // paket ikut berganti, supaya pilihan ganda yang jadi esai bernilai 10.
    // Gambar baru menang atas hapus_gambar, dan tanpa keduanya gambar tetap.
    public static function ubah(PaketUjian $paket, Soal $soal, array $isian, ?string $gambar, bool $hapusGambar): void
    {
        DB::transaction(function () use ($paket, $soal, $isian, $gambar, $hapusGambar) {
            if ($hapusGambar) {
                $soal->gambar = null;
            }

            PenulisSoal::tulis($soal, [
                ...$isian,
                'stimulus_id' => $soal->stimulus_id,
                'mapel_id' => $paket->mapel_id,
                'bobot' => self::bobotBawaan($isian['jenis']),
                'gambar' => $gambar,
            ]);

            $paket->soal()->updateExistingPivot($soal->id, ['bobot' => $soal->bobot]);
        });
    }

    // Hanya mungkin di data dari sebelum 29 September 2026, waktu bank soal
    // masih memakai satu baris soal bersama.
    public static function adaYangDipakaiPaketLain(array $idSoal): bool
    {
        return DB::table('paket_soal')
            ->select('soal_id')
            ->whereIn('soal_id', $idSoal)
            ->groupBy('soal_id')
            ->havingRaw('count(*) > 1')
            ->exists();
    }

    // Soal dihubungkan ke cerita sesudah ditulis, keputusan pemilik produk 16
    // Oktober 2026. Satu pintu untuk cerita baru dan cerita lama: teksnya,
    // gambarnya, dan soal mana anggotanya. Soal milik cerita lain tidak bisa
    // dipindah lewat sini, supaya kiriman dari layar yang basi tidak diam
    // diam merampas soal cerita lain.
    public static function aturCerita(PaketUjian $paket, ?Stimulus $cerita, Request $request): void
    {
        $pemeriksa = validator($request->all(), [
            'teks' => ['required', 'string'],
            'gambar' => ['nullable', ...GambarSoal::ATURAN],
            'hapus_gambar' => ['nullable', 'boolean'],
            'soal' => ['required', 'array', 'min:1'],
            'soal.*' => ['integer'],
        ], [
            'teks.required' => 'Tulis ceritanya.',
            'soal.required' => 'Pilih paling sedikit satu soal.',
            'soal.min' => 'Pilih paling sedikit satu soal.',
            ...self::PESAN_GAMBAR,
        ]);

        $pemeriksa->after(function (Validator $satu) use ($paket, $cerita, $request) {
            $id = array_unique(array_map('intval', (array) $request->input('soal', [])));

            $boleh = $paket->soal()->whereKey($id)
                ->where(fn ($soal) => $soal->whereNull('soal.stimulus_id')
                    ->when($cerita, fn ($soal) => $soal->orWhere('soal.stimulus_id', $cerita->id)))
                ->count();

            if ($id !== [] && $boleh !== count($id)) {
                $satu->errors()->add('soal', 'Ada soal yang tidak bisa dipilih. Muat ulang halaman ini lalu pilih lagi.');
            }

            // Cerita ditulis di baris soal, jadi soal yang dipakai paket lain
            // ikut berganti cerita di paket itu. Sama dengan ubahSoal.
            if ($id !== [] && self::adaYangDipakaiPaketLain($id)) {
                $satu->errors()->add('soal', 'Ada soal yang dipakai paket lain. Keluarkan lalu tulis ulang.');
            }
        });

        $isian = $pemeriksa->validate();
        $id = array_unique(array_map('intval', $isian['soal']));
        // Disimpan sesudah semua pemeriksaan lolos, supaya kiriman yang
        // ditolak tidak meninggalkan berkas gambar yatim.
        $gambar = $request->hasFile('gambar') ? GambarSoal::simpan($request->file('gambar')) : null;

        DB::transaction(function () use ($paket, $cerita, $isian, $id, $gambar) {
            $cerita ??= $paket->stimulus()->make();
            $cerita->teks = trim($isian['teks']);

            if ($gambar) {
                $cerita->gambar = $gambar;
            } elseif (! empty($isian['hapus_gambar'])) {
                $cerita->gambar = null;
            }

            $cerita->save();

            // Anggota lama yang tidak dicentang lagi kembali jadi soal lepas.
            Soal::where('stimulus_id', $cerita->id)->whereKeyNot($id)->update(['stimulus_id' => null]);
            Soal::whereKey($id)->update(['stimulus_id' => $cerita->id]);

            // Soal satu cerita dikumpulkan di tempat anggota pertamanya.
            UrutanSoal::rapikan($paket);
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

        if ($pesan = TipeSoal::pesanTolak($tujuan, $sumber->pluck('jenis'))) {
            throw ValidationException::withMessages(['soal' => $pesan]);
        }

        // Mengembalikan jumlah yang benar benar masuk. Soal yang sudah ada di
        // paket tujuan dilewati, misalnya guru mengambil soal yang sama dua kali.
        return DB::transaction(function () use ($tujuan, $guru, $sumber) {
            $sebelum = $tujuan->soal()->count();
            $baru = self::salinSoal($tujuan, $guru, $sumber, lewatiKembar: true);

            if ($pesan = self::pesanTarget($tujuan, $sebelum, $tujuan->soal()->count())) {
                throw ValidationException::withMessages(['soal' => $pesan]);
            }

            UrutanSoal::rapikan($tujuan);

            return count(array_filter($baru, fn (Soal $soal) => $soal->wasRecentlyCreated));
        });
    }

    // Seluruh isi paket ke paket baru, untuk Salin ke jenjang lain. Tidak
    // lewat BankSoal, karena kepemilikan dan segel sudah diperiksa
    // controllernya dan bank hanya membaca empat semester terakhir. Urutan
    // dan soal yang tidak diacak ikut, karena guru menyalin paketnya utuh.
    public static function salinPaket(PaketUjian $asal, PaketUjian $tujuan, Pengguna $guru): int
    {
        $sumber = UrutanSoal::urutkan($asal->soal()->with(['pilihan', 'stimulus'])->orderBy('pivot_urutan')->get());

        return DB::transaction(function () use ($tujuan, $guru, $sumber) {
            foreach (self::salinSoal($tujuan, $guru, $sumber) as $urut => $baru) {
                if ($sumber[$urut]->pivot->tetap) {
                    $tujuan->soal()->updateExistingPivot($baru->id, ['tetap' => true]);
                }
            }

            UrutanSoal::rapikan($tujuan);

            return $sumber->count();
        });
    }

    // Satu cerita disalin sekali walaupun beberapa soalnya ikut, dan cerita
    // paket tujuan yang teks dan gambarnya sama dipakai ulang. Tanpa itu soal
    // kembar yang dilewati meninggalkan cerita kosong. Mengembalikan soal
    // menurut urutan sumber, soal lama untuk yang dilewati.
    private static function salinSoal(PaketUjian $tujuan, Pengguna $guru, Collection $sumber, bool $lewatiKembar = false): array
    {
        $cerita = [];
        $baru = [];

        foreach ($sumber->values() as $soal) {
            if ($soal->stimulus && ! isset($cerita[$soal->stimulus_id])) {
                $cerita[$soal->stimulus_id] = self::ceritaDi($tujuan, $soal->stimulus->teks, $soal->stimulus->gambar);
            }

            $baru[] = self::tulis(
                $tujuan,
                $guru,
                self::isianSalinan($soal, $soal->stimulus ? $cerita[$soal->stimulus_id] : null),
                $soal->gambar,
                rapikan: false,
                lewatiKembar: $lewatiKembar,
            );
        }

        return $baru;
    }

    // Dipakai juga impor Excel, supaya unggah ulang berkas yang sama tidak
    // membuat cerita kembar.
    public static function ceritaDi(PaketUjian $paket, string $teks, ?string $gambar): int
    {
        return $paket->stimulus()->firstOrCreate(['teks' => $teks, 'gambar' => $gambar])->id;
    }

    // Salin soal di paket yang sama, permintaan pemilik produk 19 November
    // 2026, untuk soal mirip yang hanya berbeda angkanya. Tetap di ceritanya,
    // bukan cerita baru seperti salinan bank, dan langsung di bawah aslinya.
    // Tanda tidak diacak tidak ikut, karena dua soal tidak bisa ditahan di
    // nomor yang sama.
    public static function gandakan(PaketUjian $paket, Soal $soal, Pengguna $guru): Soal
    {
        $soal->load('pilihan');
        $nomor = (int) $paket->soal()->whereKey($soal->id)->first()->pivot->urutan;

        return DB::transaction(function () use ($paket, $soal, $guru, $nomor) {
            $baru = self::tulis($paket, $guru, self::isianSalinan($soal, $soal->stimulus_id), $soal->gambar, rapikan: false);
            UrutanSoal::taruh($paket, $baru->id, $nomor + 1);

            return $baru;
        });
    }

    private static function isianSalinan(Soal $soal, ?int $stimulusId): array
    {
        $pilihan = $soal->pilihan->sortBy('urutan')->values();

        return [
            'jenis' => $soal->jenis,
            'teks' => $soal->teks,
            'stimulus_id' => $stimulusId,
            'pilihan' => $pilihan->pluck('teks')->all(),
            // Berkasnya dipakai bersama, sama dengan gambar soal.
            'gambar_pilihan' => $pilihan->pluck('gambar')->all(),
            'kunci' => $pilihan->filter->benar->keys()->all(),
            'tetap' => $pilihan->filter->tetap->keys()->all(),
        ];
    }

    // Dua pilihan yang isinya sama, dibandingkan tanpa peduli huruf besar dan
    // spasi berlebih. Mengembalikan huruf keduanya, misalnya ['B', 'D'].
    // Kembarannya pilihanKembar di resources/js/soal/lembar.js, dipakai juga
    // ValidasiSoalImpor supaya jalur Excel tidak lolos.
    public static function pilihanKembar(array $pilihan): ?array
    {
        $dilihat = [];

        foreach (array_values($pilihan) as $nomor => $teks) {
            $rata = mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $teks)));

            if ($rata === '') {
                continue;
            }

            if (isset($dilihat[$rata])) {
                return [chr(65 + $dilihat[$rata]), chr(65 + $nomor)];
            }

            $dilihat[$rata] = $nomor;
        }

        return null;
    }

    // Tiap esai bernilai 10, dan guru memberi skor 0 sampai 10 sesudah ujian.
    public static function bobotBawaan(string $jenis): int
    {
        return $jenis === 'esai' ? 10 : 1;
    }

    private static function periksaPilihan(Validator $pemeriksa, Request $request): void
    {
        // Pilihannya ditulis PenulisSoal sendiri, jadi yang diperiksa hanya
        // kuncinya: 0 Benar, 1 Salah.
        if ($request->input('jenis') === 'kategori') {
            if (! in_array((string) $request->input('kunci'), ['0', '1'], true)) {
                $pemeriksa->errors()->add('kunci', 'Pilih Benar atau Salah sebagai kunci.');
            }

            return;
        }

        if (! in_array($request->input('jenis'), ['pg', 'pgk'], true)) {
            return;
        }

        $pilihan = array_map(fn ($teks) => trim((string) $teks), $request->input('pilihan', []));

        // Pilihan bergambar saja juga terisi sejak 19 November 2026.
        $terisi = array_map(
            fn ($nomor) => $pilihan[$nomor] !== ''
                || $request->hasFile('gambar_pilihan_baru.'.$nomor)
                || filled($request->input('gambar_pilihan_lama.'.$nomor)),
            array_keys($pilihan),
        );

        if (count(array_filter($terisi)) < 2) {
            $pemeriksa->errors()->add('pilihan', 'Isi paling sedikit dua pilihan jawaban.');

            return;
        }

        if ($kembar = self::pilihanKembar($pilihan)) {
            $pemeriksa->errors()->add('pilihan', 'Pilihan '.$kembar[0].' dan '.$kembar[1].' isinya sama.');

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
            if (! ($terisi[(int) $nomor] ?? false)) {
                $pemeriksa->errors()->add('kunci', 'Kunci jawaban menunjuk pilihan yang masih kosong.');

                return;
            }
        }
    }

    // Nama gambar tiap pilihan sesudah disimpan, sejajar dengan pilihan.
    // Dipanggil sesudah periksa, supaya kiriman yang ditolak tidak
    // meninggalkan berkas. Gambar baru menang atas gambar lama. Gambar lama
    // hanya nama yang memang sudah dipakai pilihan soal itu, karena baris
    // pilihan ditulis ulang tiap disimpan dan nama dari layar tidak dipercaya.
    public static function gambarPilihan(Request $request, ?Soal $soal = null): array
    {
        $boleh = $soal ? $soal->pilihan()->whereNotNull('gambar')->pluck('gambar')->all() : [];

        return array_map(function ($nomor) use ($request, $boleh) {
            if ($request->hasFile('gambar_pilihan_baru.'.$nomor)) {
                return GambarSoal::simpan($request->file('gambar_pilihan_baru.'.$nomor));
            }

            $lama = $request->input('gambar_pilihan_lama.'.$nomor);

            return in_array($lama, $boleh, true) ? $lama : null;
        }, array_keys((array) $request->input('pilihan', [])));
    }
}
