<?php

namespace App\Support;

use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use JsonException;
use ZipArchive;

// Cadangan data satu sekolah yang bisa dipulihkan utuh, keputusan pemilik
// produk 10 Desember 2026. Satu zip terkunci AES-256 dengan kata sandi yang
// diketik operator, jadi bisa dipulihkan di server mana pun tanpa SSH, dan
// bisa juga dibuka 7-Zip.
//
// Isinya satu berkas per tabel, satu baris JSON per baris tabel, ditambah
// gambar soal, logo, dan tanda tangan kepala sekolah. Memulihkan memberi
// nomor baru ke semua baris lalu memetakan kunci asingnya, jadi bisa masuk ke
// server yang nomornya sudah terpakai sekolah lain.
//
// Menimpa sekolah yang sudah berisi hanya boleh dengan berkas buatan server
// ini untuk sekolah ini, lewat tanda tangan APP_KEY di tanda-tangan.txt.
// Tanpa itu operator bisa mengubah nilai di dalam berkas lalu memulihkannya
// tanpa jejak audit. Berkas dari server lain tetap boleh ke sekolah kosong,
// karena itulah jalan pindah server.
//
// ponytail: satu kiriman dibatasi 20 MB oleh nginx dan PHP, kembar dengan
// BATAS_KIRIMAN di resources/js/berkas.js. Cadangan SMK 500 siswa sekitar 3 MB
// karena jawaban mentah dibuang sebulan sesudah ujian. Kalau suatu saat lewat,
// naikkan client_max_body_size dan post_max_size untuk alamat ini saja.
class CadanganSekolah
{
    public const VERSI = 1;

    // Urutan sisip, mengikuti kunci asing. Tiap tabel disaring ke sekolah itu
    // lewat sekolah_id, atau lewat kolom yang menunjuk tabel di atasnya.
    // Tidak ikut: langganan dan pengaturan milik superadmin, notifikasi_pengawas
    // milik HP, dan sekolah latihan simulasi.
    private const TABEL = [
        'tahun_ajaran' => 'sekolah_id',
        'pengguna' => 'sekolah_id',
        'kelas' => 'sekolah_id',
        'anggota_kelas' => ['kelas_id', 'kelas'],
        'mapel' => 'sekolah_id',
        'paket_ujian' => 'sekolah_id',
        'paket_kelas' => ['paket_id', 'paket_ujian'],
        'stimulus' => ['paket_id', 'paket_ujian'],
        'soal' => 'sekolah_id',
        'pilihan_soal' => ['soal_id', 'soal'],
        'paket_soal' => ['paket_id', 'paket_ujian'],
        'periode_setoran' => ['tahun_ajaran_id', 'tahun_ajaran'],
        'sesi_ujian' => ['tahun_ajaran_id', 'tahun_ajaran'],
        'peserta_ujian' => ['sesi_id', 'sesi_ujian'],
        'jawaban' => ['peserta_id', 'peserta_ujian'],
        'buka_kembali' => ['peserta_id', 'peserta_ujian'],
        'log_audit' => 'sekolah_id',
        'buku_nilai' => 'sekolah_id',
        'kolom_nilai' => ['buku_nilai_id', 'buku_nilai'],
        'nilai_harian' => ['kolom_id', 'kolom_nilai'],
        'nilai_buku' => ['buku_nilai_id', 'buku_nilai'],
        'nilai_rapor' => ['buku_nilai_id', 'buku_nilai'],
        'rapor_siswa' => ['kelas_id', 'kelas'],
        'ekskul_siswa' => ['kelas_id', 'kelas'],
        'pesan_pengawas' => ['sesi_id', 'sesi_ujian'],
    ];

    // Pola nama yang sama dengan pembuatnya. Pemulihan hanya menulis berkas
    // yang cocok, tidak pernah jalur sembarang dari dalam zip, dan tampilan
    // yang menunjuk jalur lain dibuang supaya /tanda-tangan-kepala tidak bisa
    // diarahkan ke berkas privat lain.
    private const POLA = [
        'public' => '#^(soal/([0-9a-f]{64}|[0-9A-Z]{26})\.webp|logo/[0-9A-Z]{26}\.webp)$#',
        'local' => '#^ttd/[0-9A-Z]{26}\.png$#',
    ];

    private const BERKAS_TAMPILAN = ['logo' => 'public', 'logo_kedua' => 'public', 'ttd_kepala' => 'local'];

    private const SALAH_SANDI = 'Kata sandi salah, atau berkas ini bukan cadangan data sekolah.';

    public static function buat(Sekolah $sekolah, string $sandi, ?string $tujuan = null): string
    {
        $jalur = $tujuan ?? tempnam(sys_get_temp_dir(), 'cadangan');
        $zip = new ZipArchive;
        $zip->open($jalur, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $sementara = [];
        $sidik = [];
        $gambar = [];
        $ringkasan = ['siswa' => 0, 'guru' => 0, 'paket' => 0, 'soal' => 0, 'nilai' => 0];

        foreach (array_keys(self::TABEL) as $tabel) {
            $berkas = $sementara[] = tempnam(sys_get_temp_dir(), 'tabel');
            $tulis = fopen($berkas, 'w');

            foreach (self::baris($tabel, $sekolah->id) as $baris) {
                $baris = (array) $baris;

                if ($tabel === 'pengguna') {
                    // Dikunci ulang dengan APP_KEY server tujuan saat dipulihkan.
                    $baris['kata_sandi_kartu'] = self::bukaKunci($baris['kata_sandi_kartu']);
                    $ringkasan['siswa'] += $baris['peran'] === 'siswa' ? 1 : 0;
                    $ringkasan['guru'] += $baris['peran'] === 'guru' ? 1 : 0;
                }

                if (in_array($tabel, ['soal', 'pilihan_soal', 'stimulus'], true) && $baris['gambar']) {
                    $gambar['public'][$baris['gambar']] = true;
                }

                $ringkasan['paket'] += $tabel === 'paket_ujian' ? 1 : 0;
                $ringkasan['soal'] += $tabel === 'soal' ? 1 : 0;
                $ringkasan['nilai'] += $tabel === 'peserta_ujian' && $baris['nilai'] !== null ? 1 : 0;

                fwrite($tulis, json_encode($baris, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
            }

            fclose($tulis);
            $sidik[$tabel] = hash_file('sha256', $berkas);
            self::masukkan($zip, "data/{$tabel}.ndjson", $sandi, berkas: $berkas);
        }

        $tampilan = $sekolah->tampilan ?? [];

        foreach (self::BERKAS_TAMPILAN as $kunci => $cakram) {
            if (! empty($tampilan[$kunci])) {
                $gambar[$cakram][$tampilan[$kunci]] = true;
            }
        }

        foreach ($gambar as $cakram => $daftar) {
            foreach (array_keys($daftar) as $nama) {
                if (Storage::disk($cakram)->exists($nama)) {
                    $awal = $cakram === 'public' ? 'berkas/public/' : 'berkas/private/';
                    self::masukkan($zip, $awal.$nama, $sandi, berkas: Storage::disk($cakram)->path($nama));
                }
            }
        }

        $manifest = json_encode([
            'versi' => self::VERSI,
            'migrasi' => DB::table('migrations')->max('migration'),
            'sekolah_id' => $sekolah->id,
            'nama' => $sekolah->nama,
            'dibuat_pada' => now()->toIso8601String(),
            'sekolah' => [
                'alamat' => $sekolah->alamat,
                'npsn' => $sekolah->npsn,
                'pakai_pengawas' => $sekolah->pakai_pengawas,
                'tampilan' => $tampilan,
            ],
            'ringkasan' => $ringkasan,
            'sidik' => $sidik,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        self::masukkan($zip, 'manifest.json', $sandi, isi: $manifest);
        self::masukkan($zip, 'tanda-tangan.txt', $sandi, isi: self::tandaTangan($manifest));
        $zip->close();

        array_map('unlink', $sementara);

        return $jalur;
    }

    // Langkah pertama memulihkan. Membuka dan memeriksa berkasnya, lalu
    // menyimpannya apa adanya, masih terkunci, sampai operator menekan
    // Pulihkan. Null berarti lolos.
    public static function periksa(UploadedFile $berkas, string $sandi, Sekolah $sekolah): ?string
    {
        self::batal($sekolah);

        $zip = new ZipArchive;

        if ($zip->open($berkas->getRealPath(), ZipArchive::RDONLY) !== true) {
            return 'Berkas ini bukan cadangan data sekolah.';
        }

        $zip->setPassword($sandi);
        $mentah = $zip->getFromName('manifest.json');

        if ($mentah === false) {
            return self::SALAH_SANDI;
        }

        $manifest = json_decode($mentah, true);

        if (($manifest['versi'] ?? null) !== self::VERSI) {
            return 'Berkas ini bukan cadangan data sekolah.';
        }

        if (! DB::table('migrations')->where('migration', (string) ($manifest['migrasi'] ?? ''))->exists()) {
            return 'Berkas ini dibuat versi aplikasi yang lebih baru. Perbarui aplikasinya dulu.';
        }

        foreach (array_keys(self::TABEL) as $tabel) {
            $aliran = $zip->getStream("data/{$tabel}.ndjson");

            if ($aliran === false) {
                return 'Berkas cadangan rusak. Unduh ulang cadangannya.';
            }

            $hash = hash_init('sha256');
            hash_update_stream($hash, $aliran);
            fclose($aliran);

            if (! hash_equals((string) ($manifest['sidik'][$tabel] ?? ''), hash_final($hash))) {
                return 'Berkas cadangan rusak. Unduh ulang cadangannya.';
            }
        }

        $sah = hash_equals(self::tandaTangan($mentah), (string) $zip->getFromName('tanda-tangan.txt'))
            && ($manifest['sekolah_id'] ?? null) === $sekolah->id;
        $zip->close();

        File::ensureDirectoryExists(self::folder($sekolah));
        File::copy($berkas->getRealPath(), self::folder($sekolah).'/cadangan.zip');
        File::put(self::folder($sekolah).'/ringkasan.json', json_encode([
            'asal' => $manifest['nama'] ?? '',
            'dibuat_pada' => $manifest['dibuat_pada'] ?? null,
            'ringkasan' => $manifest['ringkasan'] ?? [],
            'sah' => $sah,
        ]));

        return null;
    }

    public static function hasilPeriksa(Sekolah $sekolah): ?array
    {
        $jalur = self::folder($sekolah).'/ringkasan.json';

        return File::exists($jalur) ? json_decode(File::get($jalur), true) : null;
    }

    public static function batal(Sekolah $sekolah): void
    {
        File::deleteDirectory(self::folder($sekolah));
    }

    // Belum ada data yang bisa tertimpa. Operator boleh sudah ada, karena
    // superadmin membuatnya bersama sekolah baru.
    public static function kosong(Sekolah $sekolah): bool
    {
        return ! DB::table('tahun_ajaran')->where('sekolah_id', $sekolah->id)->exists()
            && ! DB::table('mapel')->where('sekolah_id', $sekolah->id)->exists()
            && ! DB::table('pengguna')->where('sekolah_id', $sekolah->id)->where('peran', '!=', 'operator')->exists();
    }

    // Langkah kedua. Null berarti berhasil. Kata sandinya dari langkah
    // pertama, dipakai membuka berkas dan mengunci cadangan sebelum menimpa.
    public static function pulihkan(Sekolah $sekolah, Pengguna $operator, ?string $sandi): ?string
    {
        $periksa = self::hasilPeriksa($sekolah);
        $zip = new ZipArchive;

        if ($periksa === null || $sandi === null || $zip->open(self::folder($sekolah).'/cadangan.zip', ZipArchive::RDONLY) !== true) {
            return 'Unggah berkas cadangannya lagi.';
        }

        $zip->setPassword($sandi);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);

        if (! is_array($manifest)) {
            return 'Unggah berkas cadangannya lagi.';
        }

        $kosong = self::kosong($sekolah);
        $tampilanLama = $sekolah->tampilan ?? [];

        if (! $kosong) {
            if (! $periksa['sah']) {
                return 'Berkas ini dari sekolah atau server lain, jadi hanya bisa dipulihkan ke sekolah yang masih kosong.';
            }

            $berjalan = SesiUjian::whereIn('tahun_ajaran_id', DB::table('tahun_ajaran')->where('sekolah_id', $sekolah->id)->select('id'))
                ->where('status', 'berjalan')
                ->exists();

            if ($berjalan) {
                return 'Masih ada ruang ujian yang berjalan. Tutup dulu ruangnya, baru pulihkan.';
            }

            File::ensureDirectoryExists(dirname(self::jalurSebelumPulih($sekolah)));
            self::buat($sekolah, $sandi, self::jalurSebelumPulih($sekolah));
        }

        try {
            self::pulihkanIsi($zip, $sekolah, $operator, $kosong, $manifest);
        } catch (QueryException|JsonException $galat) {
            // Biasanya berkas dari versi aplikasi yang jauh lebih lama, yang
            // belum punya kolom wajib sekarang. Transaksinya sudah dibatalkan.
            report($galat);
            $zip->close();

            return 'Berkas cadangan ini tidak cocok dengan aplikasi sekarang. Tidak ada data yang berubah.';
        }

        self::salinBerkas($zip);
        $zip->close();
        self::batal($sekolah);

        // Logo dan tanda tangan lama yang tidak dipakai lagi. Gambar soal
        // lama disapu ujian:bersihkan-gambar seperti biasa.
        foreach (self::BERKAS_TAMPILAN as $kunci => $cakram) {
            $lama = $tampilanLama[$kunci] ?? null;

            if ($lama && $lama !== ($sekolah->tampilan[$kunci] ?? null)) {
                Storage::disk($cakram)->delete($lama);
            }
        }

        return null;
    }

    private static function pulihkanIsi(ZipArchive $zip, Sekolah $sekolah, Pengguna $operator, bool $kosong, array $manifest): void
    {
        DB::transaction(function () use ($zip, $sekolah, $operator, $kosong, $manifest) {
            if (! $kosong) {
                self::kosongkan($sekolah, $operator);
            }

            self::sisipkan($zip, $sekolah, $operator, $kosong);

            $data = $manifest['sekolah'] ?? [];
            $tampilan = is_array($data['tampilan'] ?? null) ? $data['tampilan'] : [];

            foreach (self::BERKAS_TAMPILAN as $kunci => $cakram) {
                if (isset($tampilan[$kunci]) && preg_match(self::POLA[$cakram], (string) $tampilan[$kunci]) !== 1) {
                    unset($tampilan[$kunci]);
                }
            }

            $sekolah->forceFill([
                'alamat' => $data['alamat'] ?? null,
                'npsn' => $data['npsn'] ?? null,
                'pakai_pengawas' => (bool) ($data['pakai_pengawas'] ?? true),
                'tampilan' => $tampilan,
            ])->save();
        });
    }

    // Lewat cakram local, bukan storage_path, supaya Storage::fake di tes
    // tidak menulis ke penyimpanan sungguhan.
    public static function jalurSebelumPulih(Sekolah $sekolah): string
    {
        return Storage::disk('local')->path('cadangan/sebelum-pulih-'.$sekolah->id.'.zip');
    }

    private static function folder(Sekolah $sekolah): string
    {
        return Storage::disk('local')->path('cadangan/periksa-'.$sekolah->id);
    }

    private static function tandaTangan(string $manifest): string
    {
        return hash_hmac('sha256', $manifest, (string) config('app.key'));
    }

    private static function saring(string $tabel, int $sekolah)
    {
        $cara = self::TABEL[$tabel];

        if ($cara === 'sekolah_id') {
            return DB::table($tabel)->where('sekolah_id', $sekolah);
        }

        [$kolom, $induk] = $cara;

        return DB::table($tabel)->whereIn($kolom, self::saring($induk, $sekolah)->select('id'));
    }

    // Per 2000 baris lewat nomornya, supaya puluhan ribu jawaban tidak masuk
    // memori sekaligus. Urut nomor juga yang membuat soal.induk_id selalu
    // sudah terpetakan saat dipulihkan.
    private static function baris(string $tabel, int $sekolah): LazyCollection
    {
        $kueri = self::saring($tabel, $sekolah);

        return Schema::hasColumn($tabel, 'id') ? $kueri->lazyById(2000) : $kueri->cursor();
    }

    private static function masukkan(ZipArchive $zip, string $nama, string $sandi, ?string $berkas = null, ?string $isi = null): void
    {
        $berkas === null ? $zip->addFromString($nama, $isi) : $zip->addFile($berkas, $nama);
        $zip->setEncryptionName($nama, ZipArchive::EM_AES_256, $sandi);
    }

    private static function bukaKunci(?string $isi): ?string
    {
        if ($isi === null) {
            return null;
        }

        try {
            return Crypt::decryptString($isi);
        } catch (DecryptException) {
            return null;
        }
    }

    // Urutannya sama dengan HapusSekolah, tanpa menghapus baris sekolahnya,
    // akun operator yang sedang memulihkan, log_audit, dan langganan.
    private static function kosongkan(Sekolah $sekolah, Pengguna $operator): void
    {
        HapusSekolah::hapusUjian($sekolah);
        DB::table('buku_nilai')->where('sekolah_id', $sekolah->id)->delete();
        DB::table('tahun_ajaran')->where('sekolah_id', $sekolah->id)->delete();
        DB::table('mapel')->where('sekolah_id', $sekolah->id)->delete();
        DB::table('pengguna')->where('sekolah_id', $sekolah->id)->where('id', '!=', $operator->id)->delete();
    }

    private static function sisipkan(ZipArchive $zip, Sekolah $sekolah, Pengguna $operator, bool $kosong): void
    {
        $kunciAsing = [];

        foreach (DB::select(<<<'SQL'
            select c.conrelid::regclass::text as tabel, a.attname as kolom, c.confrelid::regclass::text as rujukan
            from pg_constraint c
            join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1]
            where c.contype = 'f'
            SQL) as $satu) {
            $kunciAsing[$satu->tabel][$satu->kolom] = $satu->rujukan;
        }

        $wajib = [];

        foreach (DB::select("select table_name, column_name from information_schema.columns where table_schema = current_schema() and is_nullable = 'NO'") as $satu) {
            $wajib[$satu->table_name][$satu->column_name] = true;
        }

        $peta = [];

        foreach (array_keys(self::TABEL) as $tabel) {
            // Kalau menimpa, catatan audit lama tetap dan isi berkas tidak
            // ditambahkan, supaya kejadian yang sama tidak tercatat dua kali.
            if ($tabel === 'log_audit' && ! $kosong) {
                continue;
            }

            $kolom = array_flip(Schema::getColumnListing($tabel));
            $aliran = $zip->getStream("data/{$tabel}.ndjson");
            $potong = [];

            while (($satu = fgets($aliran)) !== false) {
                $potong[] = json_decode($satu, true, flags: JSON_THROW_ON_ERROR);

                if (count($potong) === 1000) {
                    self::sisipPotong($tabel, $potong, $kolom, $peta, $kunciAsing[$tabel] ?? [], $wajib[$tabel] ?? [], $sekolah, $operator);
                    $potong = [];
                }
            }

            fclose($aliran);

            if ($potong) {
                self::sisipPotong($tabel, $potong, $kolom, $peta, $kunciAsing[$tabel] ?? [], $wajib[$tabel] ?? [], $sekolah, $operator);
            }
        }
    }

    // Nomor baru dipesan sekaligus lewat nextval, jadi peta nomor lama ke
    // baru sudah ada sebelum barisnya disisipkan.
    private static function sisipPotong(string $tabel, array $potong, array $kolom, array &$peta, array $kunciAsing, array $wajib, Sekolah $sekolah, Pengguna $operator): void
    {
        $adaId = isset($kolom['id']);
        $nomorBaru = $adaId
            ? array_column(DB::select("select nextval(pg_get_serial_sequence(?, 'id')) as id from generate_series(1, ?)", [$tabel, count($potong)]), 'id')
            : [];
        $siap = [];

        foreach ($potong as $urut => $baris) {
            $baris = array_intersect_key($baris, $kolom);
            $lama = $baris['id'] ?? null;

            if ($tabel === 'pengguna') {
                if ($baris['peran'] === 'superadmin') {
                    continue;
                }

                // Akun yang sedang memulihkan tidak ditimpa, supaya tidak
                // terlempar keluar.
                if ($baris['peran'] === 'operator' && $baris['identitas'] === $operator->identitas) {
                    $peta['pengguna'][$lama] = $operator->id;

                    continue;
                }

                $baris['kata_sandi_kartu'] = $baris['kata_sandi_kartu'] === null ? null : Crypt::encryptString($baris['kata_sandi_kartu']);
                unset($baris['remember_token'], $baris['dua_langkah_rahasia'], $baris['dua_langkah_terakhir'], $baris['dua_langkah_cadangan']);
            }

            foreach ($kunciAsing as $kolomAsing => $rujukan) {
                if (! isset($baris[$kolomAsing])) {
                    continue;
                }

                $baris[$kolomAsing] = $rujukan === 'sekolah' ? $sekolah->id : ($peta[$rujukan][$baris[$kolomAsing]] ?? null);

                if ($baris[$kolomAsing] === null && isset($wajib[$kolomAsing])) {
                    continue 2;
                }
            }

            $baris = self::rapikan($tabel, $baris, $peta);

            if ($adaId) {
                $baris['id'] = $nomorBaru[$urut];
                $peta[$tabel][$lama] = $nomorBaru[$urut];
            }

            $siap[] = $baris;
        }

        if ($siap) {
            DB::table($tabel)->insert($siap);
        }
    }

    // Nomor yang tersimpan di dalam isian, bukan di kolom berkunci asing.
    private static function rapikan(string $tabel, array $baris, array $peta): array
    {
        $petakan = fn (string $rujukan, array $nomor) => array_values(array_filter(
            array_map(fn ($satu) => $peta[$rujukan][$satu] ?? null, $nomor),
            fn ($satu) => $satu !== null,
        ));

        switch ($tabel) {
            case 'sesi_ujian':
                // Link pengawas dibuat ulang, dan ruang yang tercadang selagi
                // berjalan tidak boleh hidup lagi di server lain.
                $baris['kunci_pengawas'] = null;
                $baris['perangkat_pengawas'] = null;
                $baris['status'] = $baris['status'] === 'berjalan' ? 'ditutup' : $baris['status'];
                break;

            case 'peserta_ujian':
                if (isset($baris['soal_terpilih'])) {
                    $baris['soal_terpilih'] = json_encode($petakan('soal', json_decode($baris['soal_terpilih'], true) ?? []));
                }
                break;

            case 'jawaban':
                if (isset($baris['pilihan_ids'])) {
                    $nomor = array_filter(explode(',', trim($baris['pilihan_ids'], '{}')), 'strlen');
                    $baris['pilihan_ids'] = '{'.implode(',', $petakan('pilihan_soal', array_map('intval', $nomor))).'}';
                }
                break;

            case 'buka_kembali':
                $beku = json_decode((string) ($baris['jawaban_beku'] ?? '[]'), true) ?? [];
                $baris['jawaban_beku'] = json_encode(array_map(fn ($satu) => [
                    ...$satu,
                    'soal_id' => $peta['soal'][$satu['soal_id'] ?? 0] ?? null,
                    'pilihan_ids' => is_array($satu['pilihan_ids'] ?? null) ? $petakan('pilihan_soal', $satu['pilihan_ids']) : null,
                ], $beku));
                break;

            case 'log_audit':
                $baris['obyek_id'] = $peta[$baris['obyek_tipe']][$baris['obyek_id']] ?? null;
                break;
        }

        return $baris;
    }

    private static function salinBerkas(ZipArchive $zip): void
    {
        for ($urut = 0; $urut < $zip->numFiles; $urut++) {
            $nama = (string) $zip->getNameIndex($urut);

            foreach (['public' => 'berkas/public/', 'local' => 'berkas/private/'] as $cakram => $awal) {
                $jalur = substr($nama, strlen($awal));

                if (! str_starts_with($nama, $awal) || preg_match(self::POLA[$cakram], $jalur) !== 1 || Storage::disk($cakram)->exists($jalur)) {
                    continue;
                }

                $isi = $zip->getFromName($nama);

                if ($isi !== false) {
                    Storage::disk($cakram)->put($jalur, $isi);
                }
            }
        }
    }
}
