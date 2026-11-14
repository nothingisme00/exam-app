<?php

// Data contoh untuk tangkapan layar video tutorial. Dijalankan dari akar repo
// sesudah `php artisan migrate:fresh`:
//
//   php video-tutorial/alat/data-video.php [kosong]
//
// Dengan kosong, guru Budi belum pernah membuat paket dan hanya ketentuan UAS
// yang sudah ditetapkan operator, untuk video guru pertama yang dimulai dari
// keadaan baru. Tanpa argumen Budi sudah punya paket UTS yang sudah diujikan,
// untuk bab bank soal, koreksi, rekap, dan buku nilai.
//
// Hanya untuk database laptop. Semua nama karangan.

use App\Enums\Peran;
use App\Models\Jawaban;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\PeriodeSetoran;
use App\Models\Sekolah;
use App\Models\SesiUjian;
use App\Models\TahunAjaran;
use App\Support\BobotOtomatis;
use App\Support\PenilaiOtomatis;
use App\Support\SoalDalamPaket;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$kosong = ($argv[1] ?? '') === 'kosong';

if (app()->isProduction()) {
    exit("Bukan untuk server.\n");
}

$sekolah = Sekolah::create(['nama' => 'SMK Contoh', 'aktif' => true]);
$tahun = TahunAjaran::create(['sekolah_id' => $sekolah->id, 'nama' => '2026/2027', 'semester' => 1, 'aktif' => true]);

$akun = fn (Peran $peran, string $nama, string $username, string $sandi = 'rahasia123', ?string $nisn = null) => Pengguna::create([
    'sekolah_id' => $sekolah->id,
    'peran' => $peran,
    'nama' => $nama,
    'identitas' => $username,
    'nomor_induk' => $nisn,
    'kata_sandi' => $sandi,
    'kata_sandi_kartu' => $peran === Peran::Operator ? null : $sandi,
]);

$akun(Peran::Operator, 'Operator Sekolah', 'operator');
$budi = $akun(Peran::Guru, 'Budi Santoso', 'budi', 'pantaibaru58');
$sitiGuru = $akun(Peran::Guru, 'Siti Aminah', 'aminah');

$mtk = Mapel::create(['sekolah_id' => $sekolah->id, 'kode' => 'MTK', 'nama' => 'Matematika']);
$bin = Mapel::create(['sekolah_id' => $sekolah->id, 'kode' => 'BIN', 'nama' => 'Bahasa Indonesia']);
Mapel::create(['sekolah_id' => $sekolah->id, 'kode' => 'IPA', 'nama' => 'IPA']);

$kelas = [];
foreach ([['X DKV 1', 10], ['XI DKV 1', 11], ['XII DKV 1', 12], ['XII DKV 2', 12]] as [$nama, $tingkat]) {
    $kelas[$nama] = Kelas::create([
        'sekolah_id' => $sekolah->id,
        'tahun_ajaran_id' => $tahun->id,
        'nama' => $nama,
        'tingkat' => $tingkat,
        'jurusan' => 'DKV',
    ]);
}

$nama12 = ['Adi Nugroho', 'Bayu Pratama', 'Citra Lestari', 'Dewi Anggraini', 'Eka Saputra', 'Fajar Hidayat',
    'Gita Permata', 'Hendra Wijaya', 'Indah Puspita', 'Joko Susilo', 'Kartika Sari', 'Lukman Hakim'];
$nama12b = ['Maya Safitri', 'Nanda Putra', 'Oki Ramadhan', 'Putri Ayu', 'Rizky Maulana', 'Sari Wulan',
    'Tegar Prakoso', 'Umi Kalsum', 'Vina Oktavia', 'Wahyu Hidayat'];
$namaLain = ['Andi Saputra', 'Bunga Lestari', 'Candra Wijaya', 'Dina Marlina'];

$huruf = 'acdefghjkmnpqrtuvwxy';
$nisn = 81234500;
$siswaDari = function (array $daftar, Kelas $k) use (&$nisn, $akun, $huruf) {
    $hasil = [];
    foreach ($daftar as $i => $nama) {
        $username = substr(str_shuffle($huruf), 0, 4).random_int(20000, 99999);
        $s = $akun(Peran::Siswa, $nama, $username, 'k7m2pq9x', '00'.(++$nisn));
        $s->update(['jurusan' => 'DKV', 'agama' => 'Islam']);
        $k->siswa()->attach($s->id, ['nomor_absen' => $i + 1]);
        $hasil[$nama] = $s;
    }
    return $hasil;
};
$dkv1 = $siswaDari($nama12, $kelas['XII DKV 1']);
$siswaDari($nama12b, $kelas['XII DKV 2']);
$siswaDari(array_slice($namaLain, 0, 2), $kelas['X DKV 1']);
$siswaDari(array_slice($namaLain, 2), $kelas['XI DKV 1']);

foreach (($kosong ? ['UAS' => 12] : ['UTS' => -30, 'UAS' => 12]) as $jenis => $hari) {
    PeriodeSetoran::create([
        'tahun_ajaran_id' => $tahun->id,
        'jenis_ujian' => $jenis,
        'tenggat' => now()->addDays($hari)->toDateString(),
        'jumlah_soal_ditulis' => 20,
        'jumlah_soal_dikerjakan' => 20,
        'durasi_menit' => 90,
    ]);
}

// Soal pilihan ganda matematika sederhana, ditulis lewat pintu yang sama
// dengan layar guru.
$soalPg = function (int $i): array {
    $a = 3 + ($i * 7) % 11;
    $b = 2 + ($i * 5) % 9;
    $benar = $a * $b;
    $pilihan = [$benar - 2, $benar, $benar + 3, $benar + 6, $benar - 5];
    $geser = $i % 5;
    $pilihan = array_merge(array_slice($pilihan, $geser), array_slice($pilihan, 0, $geser));
    return [
        'jenis' => 'pg',
        'teks' => "Hasil dari {$a} × {$b} adalah ...",
        'pilihan' => array_map('strval', $pilihan),
        'kunci' => array_search($benar, $pilihan, true),
    ];
};

$paketBaru = function (Pengguna $guru, Mapel $mapel, string $jenis, array $daftarKelas, string $status) use ($sekolah, $tahun) {
    $p = PaketUjian::create([
        'sekolah_id' => $sekolah->id,
        'tahun_ajaran_id' => $tahun->id,
        'mapel_id' => $mapel->id,
        'nama' => "{$jenis} - {$mapel->nama} - Kelas XII",
        'jenis_ujian' => $jenis,
        'durasi_menit' => 90,
        'status' => 'draf',
        'dibuat_oleh' => $guru->id,
        'jumlah_soal_ditulis' => 20,
        'jumlah_soal_dikerjakan' => 20,
        'tingkat' => 12,
    ]);
    $p->kelas()->attach(array_map(fn ($k) => $k->id, $daftarKelas));
    return $p;
};

$uts = null;
$esai = [];
if (! $kosong) {
// Paket UTS Matematika: sudah diujikan kemarin, esainya menunggu koreksi.
// Dipakai layar Hasil, Koreksi esai, Rekap, Bank soal, dan Buku nilai.
$uts = $paketBaru($budi, $mtk, 'UTS', [$kelas['XII DKV 1']], 'draf');
for ($i = 0; $i < 18; $i++) {
    SoalDalamPaket::tulis($uts, $budi, $soalPg($i), rapikan: $i === 17);
}
$esai = [
    SoalDalamPaket::tulis($uts, $budi, ['jenis' => 'esai', 'teks' => 'Jelaskan langkah menyelesaikan persamaan 3x − 5 = 16.']),
    SoalDalamPaket::tulis($uts, $budi, ['jenis' => 'esai', 'teks' => 'Sebuah kotak berisi 4 bola merah dan 6 bola biru. Jelaskan cara menghitung peluang terambil bola merah.']),
];
$uts->update(['status' => 'terkunci', 'dikunci_pada' => now()->subDays(3), 'tampilkan_nilai' => true]);
BobotOtomatis::terapkan($uts->fresh());

$ruang1 = SesiUjian::create([
    'tahun_ajaran_id' => $tahun->id,
    'nama' => 'UTS · Ruang 1 · 07:30',
    'ruangan' => 'Ruang 1',
    'pengawas_id' => $budi->id,
    'jadwal_mulai' => now()->subDay()->setTime(7, 30),
    'jadwal_selesai' => now()->subDay()->setTime(9, 0),
    'status' => 'ditutup',
    'token' => '318274',
    'token_dibuka_pada' => now()->subDay()->setTime(7, 25),
]);

$jawabanEsai = [
    'Tambahkan 5 ke kedua ruas sehingga 3x = 21, kemudian bagi 3. Hasilnya x = 7. Dicek: 3 × 7 − 5 = 16, benar.',
    'Pindahkan 5 ke kanan jadi 3x = 21, lalu x = 7.',
    'x = 7 karena 3 kali 7 dikurangi 5 hasilnya 16.',
    '3x = 16 + 5 = 21, jadi x = 21 : 3 = 7.',
    'Ditambah 5 dulu lalu dibagi 3, x nya 7.',
];
$soalUts = $uts->soal()->orderBy('paket_soal.urutan')->get();
foreach (array_values($dkv1) as $n => $siswa) {
    $peserta = $ruang1->peserta()->create([
        'siswa_id' => $siswa->id,
        'paket_id' => $uts->id,
        'status' => 'dikumpulkan',
        'hadir' => true,
        'mulai_pada' => now()->subDay()->setTime(7, 32),
        'waktu_selesai' => now()->subDay()->setTime(9, 0),
        'dikumpulkan_pada' => now()->subDay()->setTime(8, 20 + $n * 3),
        'terakhir_sinkron' => now()->subDay()->setTime(8, 20 + $n * 3),
        'seed_acak' => random_int(1, 999999),
    ]);
    foreach ($soalUts as $k => $soal) {
        if ($soal->jenis === 'esai') {
            Jawaban::create([
                'peserta_id' => $peserta->id,
                'soal_id' => $soal->id,
                'teks' => $soal->id === $esai[0]->id ? $jawabanEsai[$n % 5] : 'Peluang bola merah adalah 4 dibagi 10, yaitu 2/5.',
                'versi_lokal' => 1,
            ]);
            continue;
        }
        $pilihan = $soal->pilihan()->get();
        $tepat = (($n * 7 + $k * 3) % 10) < 7 + ($n % 3);
        $pilih = $tepat ? $pilihan->firstWhere('benar', true) : $pilihan->firstWhere('benar', false);
        Jawaban::create([
            'peserta_id' => $peserta->id,
            'soal_id' => $soal->id,
            'pilihan_ids' => [$pilih->id],
            'versi_lokal' => 1,
        ]);
    }
    PenilaiOtomatis::hitung($peserta);
}

}

// Paket UAS Bahasa Indonesia milik guru lain, dipakai ruang pengawas.
$uas = $paketBaru($sitiGuru, $bin, 'UAS', [$kelas['XII DKV 1']], 'draf');
$uas->update(['nama' => 'UAS - Bahasa Indonesia - Kelas XII']);
for ($i = 0; $i < 20; $i++) {
    SoalDalamPaket::tulis($uas, $sitiGuru, $soalPg($i + 40), rapikan: $i === 19);
}
$uas->update(['status' => 'terkunci', 'dikunci_pada' => now()->subDays(2)]);
BobotOtomatis::terapkan($uas->fresh());

$mulai = now()->subMinutes(5)->second(0);
$ruang2 = SesiUjian::create([
    'tahun_ajaran_id' => $tahun->id,
    'nama' => 'UAS · Ruang 2 · '.$mulai->format('H:i'),
    'ruangan' => 'Ruang 2',
    'jadwal_mulai' => $mulai,
    'jadwal_selesai' => $mulai->copy()->addMinutes(90),
    'status' => 'terjadwal',
]);
$ruang2->forceFill(['kunci_pengawas' => 'videopengawasruangdua0000000000a'])->save();
foreach ($dkv1 as $siswa) {
    $ruang2->peserta()->create(['siswa_id' => $siswa->id, 'paket_id' => $uas->id, 'status' => 'belum_masuk']);
}

echo json_encode([
    'uts' => $uts?->id,
    'uas_bin' => $uas->id,
    'ruang2' => $ruang2->id,
    'esai' => array_map(fn ($s) => $s->id, $esai),
]).PHP_EOL;
