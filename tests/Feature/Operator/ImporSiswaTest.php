<?php

namespace Tests\Feature\Operator;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\Pengguna;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use App\Support\ImporSiswa;
use App\Support\TemplatePolos;
use App\Support\TemplateSiswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\MembuatAkun;
use Tests\TestCase;

class ImporSiswaTest extends TestCase
{
    use MembuatAkun;
    use RefreshDatabase;

    private Pengguna $operator;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->buatAkun(Peran::Operator, 'operator');
        $this->kelas = $this->buatKelas($this->operator->sekolah_id, 'X TKJ 1');
    }

    public function test_template_berisi_daftar_kelas_sekolah_itu_saja(): void
    {
        $this->buatKelas(Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true])->id, 'X RPL 9');

        $daftar = $this->unduhTemplate()->getSheetByName('Daftar kelas');

        $this->assertSame('X TKJ 1', $daftar->getCell('A1')->getValue());
        $this->assertSame(1, $daftar->getHighestDataRow());
    }

    public function test_template_enam_kolom_dan_bisa_diunduh_sebelum_ada_kelas(): void
    {
        $this->kelas->delete();

        $buku = $this->unduhTemplate();
        $kertas = $buku->getSheet(0);

        $this->assertNull($buku->getSheetByName('Daftar kelas'));
        // Polos sejak 12 November 2026: judul di baris 1, tanpa NO dan tanpa
        // baris contoh, keterangan di lembar kedua. ROMBEL sejak 16 November
        // 2026.
        $this->assertSame(['NISN', 'NAMA', 'KELAS', 'JURUSAN', 'ROMBEL', 'AGAMA'], $kertas->rangeToArray('A1:F1')[0]);
        $this->assertNull($kertas->getCell('G1')->getValue());
        $this->assertSame("'Daftar agama'!\$A\$1:\$A\$6", $kertas->getCell('F2')->getDataValidation()->getFormula1());
        $this->assertNull($kertas->getCell('A2')->getValue());
        $this->assertSame('Cara mengisi', $buku->getSheet(1)->getTitle());
    }

    // Template lama berjudul di baris 7, berkolom NO, dan berbaris contoh di
    // baris 8 yang tidak boleh ikut jadi akun siswa.
    public function test_template_lama_tetap_terbaca_tanpa_baris_contoh(): void
    {
        $lembar = new Spreadsheet;
        $kertas = $lembar->getActiveSheet()->setTitle('Siswa');
        $kertas->setCellValue('A1', 'TEMPLATE DATA SISWA');
        $kertas->fromArray([
            ['NO', 'NISN', 'NAMA', 'KELAS', 'JURUSAN (boleh kosong)'],
            ['1', '0059999999', 'Contoh Saja', 'X TKJ 1', ''],
            ['1', '0051234567', 'Siti Rahma', 'X TKJ 1', ''],
        ], null, 'A7');

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        $this->actingAs($this->operator)
            ->post('/operator/siswa/impor', ['berkas' => [new UploadedFile($jalur, 'lama.xlsx', null, null, true)]])
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman
                ->has('hasil.siswa', 1)
                ->where('hasil.siswa.0.nama', 'Siti Rahma')
                ->where('hasil.siswa.0.baris', 9));
    }

    public function test_berkas_yang_terlalu_besar_ditolak_sebelum_dibaca(): void
    {
        $berkas = UploadedFile::fake()->create('siswa.xlsx', 3000, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->operator)
            ->post('/operator/siswa/impor', ['berkas' => [$berkas]])
            ->assertSessionHasErrors(['berkas.0' => 'Ada berkas yang lebih dari 2 MB. Hapus lembar lain di dalamnya lalu unggah lagi.']);
    }

    public function test_semua_kesalahan_tampil_sekaligus_dengan_nomor_baris(): void
    {
        $this->actingAs($this->operator)->post('/operator/siswa/impor', [
            'berkas' => [$this->berkas([
                ['0051234567', 'Siti Rahma', 'X TKJ 1', 'TKJ'],
                ['0051234568', '', 'x  tkj 1', ''],
                ['0051234569', 'Budi', 'TKJ 3', ''],
                ['0051234567', 'Siti Kembar', 'X TKJ 1', ''],
                ['0051234570', 'Dewi', 'X TKJ 1', 'TKJ', 'Kepercayaan'],
                ['0051234571', 'Eka', 'XI TKJ 1', ''],
            ])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->component('Operator/ImporSiswa')
            ->where('hasil.kesalahan', [
                ['baris' => 3, 'pesan' => 'kolom NAMA masih kosong', 'berkas' => null],
                ['baris' => 4, 'pesan' => 'nama kelas TKJ 3 harus diawali jenjang, misalnya X TKJ 1 atau 7A', 'berkas' => null],
                ['baris' => 5, 'pesan' => 'NISN 0051234567 sudah ada di baris 2', 'berkas' => null],
                ['baris' => 6, 'pesan' => 'agama Kepercayaan tidak ada di daftar, tulis Islam, Kristen, Katolik, Hindu, Buddha, atau Khonghucu', 'berkas' => null],
            ])
            ->where('hasil.siswa.1.kelas_id', $this->kelas->id)
            ->where('hasil.siswa.5.kelas_baru', true)
            ->where('hasil.siswa.5.tingkat', 11));

        $this->assertSame(0, Pengguna::where('peran', Peran::Siswa)->count());
    }

    // Operator boleh membagi siswa ke beberapa berkas, misalnya satu per
    // jenjang. Nomor baris dari dua berkas bisa sama, jadi pesannya menyebut
    // nama berkas, dan NISN kembar antar berkas tetap tertangkap.
    public function test_beberapa_berkas_sekaligus_menyebut_nama_berkasnya(): void
    {
        $this->actingAs($this->operator)->post('/operator/siswa/impor', [
            'berkas' => [
                $this->berkas([['0051234567', 'Siti Rahma', 'X TKJ 1', '']], 'kelas-x.xlsx'),
                $this->berkas([['0051234567', 'Siti Kembar', 'XI TKJ 1', '']], 'kelas-xi.xlsx'),
            ],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('namaBerkas', 'kelas-x.xlsx, kelas-xi.xlsx')
            ->where('hasil.siswa.0.berkas', 'kelas-x.xlsx')
            ->where('hasil.kesalahan', [
                ['baris' => 2, 'pesan' => 'NISN 0051234567 sudah ada di kelas-x.xlsx baris 2', 'berkas' => 'kelas-xi.xlsx'],
            ]));
    }

    public function test_paling_banyak_tiga_berkas_sekali_unggah(): void
    {
        $berkas = fn () => $this->berkas([['0051234567', 'Siti Rahma', 'X TKJ 1', '']]);

        $this->actingAs($this->operator)
            ->post('/operator/siswa/impor', ['berkas' => [$berkas(), $berkas(), $berkas(), $berkas()]])
            ->assertSessionHasErrors(['berkas' => 'Paling banyak 3 berkas sekali unggah.']);
    }

    public function test_jenjang_dibaca_dari_awal_nama_kelas(): void
    {
        $contoh = [
            'X TKJ 1' => 10, 'XI DKV 2' => 11, 'xii-rpl' => 12, 'XIII TKJ' => 13,
            'VII A' => 7, 'VIII B' => 8, 'IX C' => 9, '7A' => 7, '10 TKJ 1' => 10,
            'TKJ X' => null, 'XTKJ' => null, '6A' => null, '14 A' => null,
        ];

        foreach ($contoh as $nama => $tingkat) {
            $this->assertSame($tingkat, ImporSiswa::tingkatDariNama($nama), $nama);
        }
    }

    public function test_nisn_yang_terbaca_sebagai_angka_mendapat_nol_di_depan(): void
    {
        $lembar = TemplateSiswa::buat(collect(['X TKJ 1']));
        $kertas = $lembar->getActiveSheet();
        $kertas->setCellValueExplicit('A'.TemplatePolos::BARIS_MULAI, 51234567, DataType::TYPE_NUMERIC);
        $kertas->setCellValue('B'.TemplatePolos::BARIS_MULAI, 'Siti Rahma');
        $kertas->setCellValue('C'.TemplatePolos::BARIS_MULAI, 'X TKJ 1');

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        $this->assertSame('0051234567', ImporSiswa::baca($jalur)[0]['nisn']);
    }

    public function test_simpan_membuat_username_sendiri_dan_melewati_yang_sudah_terdaftar(): void
    {
        $this->actingAs($this->operator)->post('/operator/siswa', [
            'nama' => 'Siti Rahma', 'nomor_induk' => '0051234567', 'kelas_id' => $this->kelas->id,
        ]);

        $this->simpan([
            ['0051234567', 'Siti Rahma', 'X TKJ 1', ''],
            ['0051234568', 'Budi Santoso', 'x tkj 1', ''],
            ['0051234569', 'Citra Dewi', 'X TKJ 1', ''],
        ])->assertRedirect('/operator/siswa')->assertSessionHas('berhasil');

        $siswa = Pengguna::where('peran', Peran::Siswa)->get();
        $budi = $siswa->firstWhere('nomor_induk', '0051234568');

        $this->assertCount(3, $siswa);
        $this->assertCount(3, $siswa->pluck('identitas')->unique());
        $siswa->each(fn (Pengguna $satu) => $this->assertMatchesRegularExpression('/^[a-z]{4}[2-9]{5}$/', $satu->identitas));
        $siswa->each(fn (Pengguna $satu) => $this->assertDoesNotMatchRegularExpression('/[ilosbz]/', $satu->identitas));
        $this->assertTrue(Hash::check($budi->kata_sandi_kartu, $budi->kata_sandi));
        $this->assertDatabaseHas('anggota_kelas', ['kelas_id' => $this->kelas->id, 'siswa_id' => $budi->id]);
    }

    public function test_siswa_baru_masuk_dengan_username_bukan_nisn(): void
    {
        $this->simpan([['0051234568', 'Budi Santoso', 'X TKJ 1', '']]);

        $budi = Pengguna::where('nomor_induk', '0051234568')->sole();

        auth()->logout();

        $this->post('/masuk', ['identitas' => '0051234568', 'kata_sandi' => $budi->kata_sandi_kartu])
            ->assertSessionHasErrors('identitas');

        $this->post('/masuk', ['identitas' => $budi->identitas, 'kata_sandi' => $budi->kata_sandi_kartu])
            ->assertRedirect();

        $this->assertAuthenticatedAs($budi);
    }

    public function test_kelas_baru_dibuat_sekali_dengan_jenjang_dan_jurusannya(): void
    {
        $this->simpan([
            ['0051234567', 'Siti Rahma', 'XI TKJ 3', ''],
            ['0051234568', 'Budi Santoso', 'xi  tkj 3', 'Teknik Komputer dan Jaringan'],
        ])->assertRedirect('/operator/siswa')->assertSessionHas('berhasil');

        $baru = Kelas::where('nama', 'XI TKJ 3')->sole();

        $this->assertSame($this->kelas->tahun_ajaran_id, $baru->tahun_ajaran_id);
        $this->assertSame($this->operator->sekolah_id, $baru->sekolah_id);
        $this->assertSame(11, $baru->tingkat);
        $this->assertSame('Teknik Komputer dan Jaringan', $baru->jurusan);
        $this->assertSame(2, $baru->siswa()->count());
        // Siti tidak menulis jurusan, jadi ikut satu satunya jurusan kelasnya.
        $this->assertSame(['Teknik Komputer dan Jaringan'], $baru->siswa()->pluck('jurusan')->unique()->values()->all());
    }

    public function test_jurusan_kelas_lama_hanya_diisi_kalau_masih_kosong(): void
    {
        $dkv = $this->buatKelas($this->operator->sekolah_id, 'X DKV 1');
        $dkv->update(['jurusan' => 'Desain Komunikasi Visual']);

        $this->simpan([
            ['0051234567', 'Siti Rahma', 'X TKJ 1', 'TKJ'],
            ['0051234568', 'Budi Santoso', 'X DKV 1', 'DKV'],
        ])->assertSessionHas('berhasil');

        $this->assertSame('TKJ', $this->kelas->fresh()->jurusan);
        $this->assertSame('Desain Komunikasi Visual', $dkv->fresh()->jurusan);
        // Jurusan siswa ditulis dari barisnya sendiri, bukan dari kelasnya.
        $this->assertSame('DKV', Pengguna::where('nomor_induk', '0051234568')->value('jurusan'));
    }

    // Keputusan pemilik produk 13 November 2026: satu kelas boleh berisi
    // beberapa jurusan, misalnya X TLM/DKV/SPA. Jurusan dan agama menempel di
    // tiap siswa, dan kelasnya tidak diberi jurusan karena isinya campur.
    public function test_kelas_campuran_jurusan_dan_agama_tersimpan_per_siswa(): void
    {
        $this->simpan([
            ['0051234567', 'Ani', 'X TLM/DKV/SPA', 'DKV', 'Islam'],
            ['0051234568', 'Budi', 'X TLM/DKV/SPA', 'TLM', 'budha'],
            ['0051234569', 'Citra', 'X TLM/DKV/SPA', 'SPA', ''],
        ])->assertSessionHas('berhasil');

        $this->assertNull(Kelas::where('nama', 'X TLM/DKV/SPA')->value('jurusan'));
        $this->assertSame(
            [['Ani', 'DKV', 'Islam'], ['Budi', 'TLM', 'Buddha'], ['Citra', 'SPA', null]],
            Pengguna::where('peran', Peran::Siswa)->orderBy('nama')->get()->map(fn ($s) => [$s->nama, $s->jurusan, $s->agama])->all(),
        );
    }

    // Keputusan pemilik produk 16 November 2026: KELAS yang hanya jenjang
    // digabung dengan JURUSAN, jadi siswa langsung terpilah ke kelasnya.
    public function test_jenjang_saja_digabung_dengan_jurusan_jadi_kelas_baru(): void
    {
        $this->simpan([
            ['0051234567', 'Afra', 'X', 'DKV'],
            ['0051234568', 'Kanaya', 'x', 'DKV'],
            ['0051234569', 'Hasya', 'XI', 'LAYKES'],
        ])->assertSessionHas('berhasil');

        $dkv = Kelas::where('nama', 'X DKV')->sole();
        $laykes = Kelas::where('nama', 'XI LAYKES')->sole();

        $this->assertSame([10, 'DKV', 2], [$dkv->tingkat, $dkv->jurusan, $dkv->siswa()->count()]);
        $this->assertSame([11, 'LAYKES', 1], [$laykes->tingkat, $laykes->jurusan, $laykes->siswa()->count()]);
        $this->assertFalse(Kelas::where('nama', 'X')->exists());
    }

    public function test_jenjang_saja_masuk_kelas_yang_sudah_ada(): void
    {
        $dkv = $this->buatKelas($this->operator->sekolah_id, 'X DKV');
        $farmasi = $this->buatKelas($this->operator->sekolah_id, 'X FARMASI A');

        $this->actingAs($this->operator)->post('/operator/siswa/impor', [
            'berkas' => [$this->berkas([['0051234567', 'Afra', 'x', 'dkv'], ['0051234568', 'Angel', 'X', 'Farmasi']])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.kesalahan', [])
            ->where('hasil.kelas_baru', [])
            ->where('hasil.siswa.0.kelas', 'X DKV')
            ->where('hasil.siswa.0.kelas_id', $dkv->id)
            ->where('hasil.siswa.1.kelas', 'X FARMASI A')
            ->where('hasil.siswa.1.kelas_id', $farmasi->id));

        $this->simpan([['0051234567', 'Afra', 'X DKV', 'dkv'], ['0051234568', 'Angel', 'X FARMASI A', 'Farmasi']])
            ->assertSessionHas('berhasil');

        $this->assertSame(1, $dkv->siswa()->count());
        $this->assertSame(1, $farmasi->siswa()->count());
        $this->assertSame(3, Kelas::count());
    }

    // Membagi rata hanya menebak, padahal kelas tercetak di kartu ujian dan
    // daftar hadir. Sekolah yang tahu siapa di A dan siapa di B.
    public function test_jurusan_berkelas_dua_wajib_ditulis_lengkap(): void
    {
        $a = $this->buatKelas($this->operator->sekolah_id, 'X FARMASI A');
        $b = $this->buatKelas($this->operator->sekolah_id, 'X FARMASI B');

        $this->actingAs($this->operator)->post('/operator/siswa/impor', [
            'berkas' => [$this->berkas([['0051234567', 'Angel', 'X', 'FARMASI'], ['0051234568', 'Asyifa', 'X FARMASI B', 'FARMASI']])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.kesalahan', [
                ['baris' => 2, 'pesan' => 'X FARMASI punya 2 kelas, isi ROMBEL A atau B', 'berkas' => null],
            ])
            ->where('hasil.siswa.1.kelas_id', $b->id));

        $this->simpan([['0051234567', 'Angel', 'X', 'FARMASI']])->assertRedirect('/operator/siswa/impor');

        $this->assertSame(0, $a->siswa()->count() + $b->siswa()->count());
    }

    public function test_jenjang_saja_tanpa_jurusan_tetap_kelas_jenjang(): void
    {
        $this->simpan([['0051234567', 'Afra', 'X', '']])->assertSessionHas('berhasil');

        $this->assertSame(1, Kelas::where('nama', 'X')->sole()->siswa()->count());
    }

    // Kolom ROMBEL sejak 16 November 2026, keputusan pemilik produk: kelas
    // paralel ditulis hurufnya saja, dan aplikasi menyusun nama kelasnya.
    public function test_rombel_menyusun_nama_kelas_paralel(): void
    {
        $b = $this->buatKelas($this->operator->sekolah_id, 'X FARMASI B');

        $this->simpan([
            ['0051234567', 'Angel', 'X', 'FARMASI', '', 'A'],
            ['0051234568', 'Asyifa', 'X', 'FARMASI', '', 'b'],
            ['0051234569', 'Afra', 'X', 'DKV', '', ''],
        ])->assertSessionHas('berhasil');

        $this->assertSame(['Angel'], Kelas::where('nama', 'X FARMASI A')->sole()->siswa()->pluck('nama')->all());
        $this->assertSame(['Asyifa'], $b->siswa()->pluck('nama')->all());
        $this->assertSame(['Afra'], Kelas::where('nama', 'X DKV')->sole()->siswa()->pluck('nama')->all());
    }

    // Layar mengirim balik nama kelas yang sudah tersusun, jadi KELAS yang
    // sudah berakhiran rombelnya tidak boleh ditambah lagi.
    public function test_kelas_lengkap_dengan_rombel_yang_sama_tidak_ganda(): void
    {
        $this->simpan([['0051234567', 'Angel', 'X FARMASI A', 'FARMASI', '', 'A']])->assertSessionHas('berhasil');

        $this->assertSame(1, Kelas::where('nama', 'X FARMASI A')->count());
        $this->assertFalse(Kelas::where('nama', 'X FARMASI A A')->exists());
    }

    public function test_rombel_yang_bukan_huruf_atau_angka_jadi_kesalahan(): void
    {
        $this->actingAs($this->operator)->post('/operator/siswa/impor', [
            'berkas' => [$this->berkas([['0051234567', 'Angel', 'X', 'FARMASI', '', 'A-1']])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.kesalahan', [
                ['baris' => 2, 'pesan' => 'ROMBEL A-1 hanya boleh huruf atau angka, paling banyak 5', 'berkas' => null],
            ]));
    }

    // Jurusan yang ditulis sekali untuk satu kelas tetap berlaku untuk baris
    // lain yang kosong, seperti berkas sebelum 13 November 2026.
    public function test_jurusan_kosong_mewarisi_jurusan_kelas(): void
    {
        $this->kelas->update(['jurusan' => 'TKJ']);

        $this->simpan([['0051234567', 'Siti Rahma', 'X TKJ 1', '']])->assertSessionHas('berhasil');

        $this->assertSame('TKJ', Pengguna::where('nomor_induk', '0051234567')->value('jurusan'));
    }

    // Siswa lama dilewati seperti biasa, tetapi jurusan dan agama yang masih
    // kosong diisi, supaya sekolah cukup mengunggah ulang berkas lengkapnya.
    public function test_siswa_terdaftar_hanya_dilengkapi_yang_kosong(): void
    {
        $this->simpan([['0051234567', 'Siti Rahma', 'X TKJ 1', 'TKJ']]);
        $siti = Pengguna::where('nomor_induk', '0051234567')->sole();
        $username = $siti->identitas;

        $this->actingAs($this->operator)->post('/operator/siswa/impor', [
            'berkas' => [$this->berkas([['0051234567', 'Siti Rahma', 'X TKJ 1', 'DKV', 'Kristen']])],
        ])->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('hasil.siswa.0.lengkapi', ['agama']));

        $this->simpan([['0051234567', 'Siti Rahma', 'X TKJ 1', 'DKV', 'Kristen']])
            ->assertSessionHas('berhasil', '1 siswa dilengkapi agama atau jurusannya.');

        $siti->refresh();
        $this->assertSame('Kristen', $siti->agama);
        $this->assertSame('TKJ', $siti->jurusan);
        $this->assertSame($username, $siti->identitas);
        $this->assertSame(1, Pengguna::where('peran', Peran::Siswa)->count());
    }

    public function test_nama_kelas_sekolah_lain_menjadi_kelas_baru_milik_sendiri(): void
    {
        $tetangga = $this->buatKelas(Sekolah::create(['nama' => 'SMK Tetangga', 'aktif' => true])->id, 'X RPL 9');

        $this->simpan([['0051234567', 'Siti Rahma', 'X RPL 9', '']])->assertSessionHas('berhasil');

        $this->assertSame(0, $tetangga->siswa()->count());
        $this->assertSame(1, Kelas::where('sekolah_id', $this->operator->sekolah_id)->where('nama', 'X RPL 9')->count());
    }

    public function test_simpan_menolak_kiriman_yang_masih_salah(): void
    {
        $this->simpan([
            ['0051234567', 'Siti Rahma', 'RPL 9', ''],
            ['0051234568', 'Budi Santoso', 'X TKJ 1', ''],
        ])->assertRedirect('/operator/siswa/impor')->assertSessionHas('pesan');

        $this->assertSame(0, Pengguna::where('peran', Peran::Siswa)->count());
        $this->assertSame(1, Kelas::count());
    }

    private function buatKelas(int $sekolahId, string $nama): Kelas
    {
        $tahun = TahunAjaran::firstOrCreate(
            ['sekolah_id' => $sekolahId, 'aktif' => true],
            ['nama' => '2026/2027', 'semester' => 1],
        );

        return Kelas::create([
            'sekolah_id' => $sekolahId, 'tahun_ajaran_id' => $tahun->id, 'nama' => $nama, 'tingkat' => 10,
        ]);
    }

    // Menyimpan memakai set_time_limit(0), jadi tanpa batas satu kiriman
    // bisa menahan satu proses PHP berjam jam.
    public function test_simpan_menolak_lebih_dari_tiga_ribu_siswa(): void
    {
        $baris = array_map(fn ($urut) => [sprintf("%010d", $urut), "Siswa $urut", "X TKJ 1", ""], range(1, 3001));

        $this->simpan($baris)->assertSessionHasErrors("siswa");

        $this->assertSame(0, Pengguna::where("peran", Peran::Siswa)->count());
    }

    private function simpan(array $baris)
    {
        return $this->actingAs($this->operator)->post('/operator/siswa/impor/simpan', [
            'siswa' => array_map(fn ($isi, $urut) => [
                'baris' => TemplatePolos::BARIS_MULAI + $urut,
                'nisn' => $isi[0], 'nama' => $isi[1], 'kelas' => $isi[2], 'jurusan' => $isi[3], 'agama' => $isi[4] ?? '', 'rombel' => $isi[5] ?? '',
            ], $baris, array_keys($baris)),
        ]);
    }

    private function unduhTemplate()
    {
        $balasan = $this->actingAs($this->operator)->get('/operator/siswa/impor/template');
        $balasan->assertOk();

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        file_put_contents($jalur, $balasan->streamedContent());

        return IOFactory::load($jalur);
    }

    private function berkas(array $baris, string $nama = 'Siswa.xlsx'): UploadedFile
    {
        $lembar = TemplateSiswa::buat(collect(['X TKJ 1']));
        $kertas = $lembar->getActiveSheet();

        foreach ($baris as $urut => $isi) {
            // Urutan isian NISN, NAMA, KELAS, JURUSAN, AGAMA, ROMBEL, sama
            // dengan tes lama. Di lembarnya ROMBEL kolom 5 dan AGAMA kolom 6.
            foreach ($isi as $kolom => $nilai) {
                $kertas->setCellValueExplicit([[1, 2, 3, 4, 6, 5][$kolom], TemplatePolos::BARIS_MULAI + $urut], $nilai, DataType::TYPE_STRING);
            }
        }

        $jalur = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        (new Xlsx($lembar))->save($jalur);

        return new UploadedFile($jalur, $nama, null, null, true);
    }
}
