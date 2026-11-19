<?php

namespace Tests\Feature\Guru;

use App\Enums\Peran;
use App\Models\PaketUjian;
use App\Models\Pengguna;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\TahunAjaran;
use App\Support\SegelPaket;
use App\Support\SoalDalamPaket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\MembuatBankSoal;
use Tests\TestCase;

// Bank soal otomatis, keputusan pemilik produk 29 September 2026. Guru tetap
// menulis soal di dalam paket, lalu bisa mengambil soalnya sendiri dari paket
// lain bermapel sama, misalnya dari paket kelas X ke paket kelas XI.
class BankSoalTest extends TestCase
{
    use MembuatBankSoal;
    use RefreshDatabase;

    private PaketUjian $asal;

    private PaketUjian $tujuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanGuru();
        $this->asal = $this->buatPaketDraf(['nama' => 'UAS Matematika Kelas X', 'tingkat' => 10]);
        $this->tujuan = $this->buatPaketDraf(['nama' => 'UAS Matematika Kelas XII']);
    }

    public function test_hanya_soal_sendiri_bermapel_sama_yang_tampil(): void
    {
        $milikSendiri = $this->soalDi($this->asal);

        $lain = $this->buatAkun(Peran::Guru, 'sari');
        $this->soalDi($this->buatPaketDraf(['dibuat_oleh' => $lain->id]), $lain, ['teks' => 'Soal milik guru lain']);

        $this->soalDi($this->buatPaketDraf(['mapel_id' => $this->mapelLain()->id]), ganti: ['teks' => 'Soal mapel lain']);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->component('Guru/AmbilDariBank')
            ->has('asal', 1)
            ->where('asal.0.id', $this->asal->id)
            ->where('asal.0.jenjang', 'Kelas X')
            ->has('asal.0.soal', 1)
            ->where('asal.0.soal.0.id', $milikSendiri->id)
        );
    }

    // Bilah bawah menulis "Paket jadi 5 dari 30", supaya guru tahu kapan
    // targetnya tercapai tanpa kembali ke halaman paket.
    public function test_target_dan_jumlah_soal_paket_tujuan_ikut_dikirim(): void
    {
        $this->tujuan->update(['jumlah_soal_ditulis' => 30]);
        $this->soalDi($this->tujuan, ganti: ['teks' => 'Soal yang sudah ada di tujuan']);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->where('paket.target', 30)
            ->where('paket.jumlah_soal', 1)
        );
    }

    // Paket terkunci tidak bisa dibaca siapapun sampai ujiannya mulai. Bank
    // soal tidak boleh jadi pintu belakang untuk membacanya.
    public function test_soal_dari_paket_tersegel_tidak_tampil_dan_tidak_bisa_diambil(): void
    {
        $soal = $this->soalDi($this->asal);
        $this->asal->update(['status' => 'terkunci']);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman->has('asal', 0));

        $this->ambil([$soal->id])->assertSessionHasErrors('soal');

        $this->assertSame(0, $this->tujuan->soal()->count());
    }

    // Dulu layar bank menulis "Belum ada soal Anda di paket lain" padahal
    // soalnya ada dan hanya disegel, dan guru mengira soalnya hilang. Yang
    // dikirim hanya jumlahnya, isinya tetap tidak.
    public function test_soal_tersegel_dihitung_supaya_guru_tahu_soalnya_tidak_hilang(): void
    {
        $this->soalDi($this->asal, ganti: ['teks' => 'Soal tersegel pertama']);
        $this->soalDi($this->asal, ganti: ['teks' => 'Soal tersegel kedua']);
        $this->asal->update(['status' => 'terkunci']);
        $lampau = $this->paketSudahDiujikan('UTS Matematika lampau');

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->has('asal', 1)
            ->where('asal.0.id', $lampau->id)
            ->where('tersegel', 2)
        );
    }

    // Detail satu soal diambil saat diketuk saja, karena isi bank sengaja
    // tanpa pilihan jawaban supaya ringan. Permintaan pemilik produk 11
    // Oktober 2026: guru melihat soal beserta kuncinya sebelum mengambil.
    public function test_detail_soal_membawa_pilihan_berurutan_beserta_kuncinya(): void
    {
        $soal = $this->soalDi($this->asal);

        // Membuka bank biasa tidak ikut membawa detail.
        $this->actingAs($this->guru)
            ->get('/guru/paket/'.$this->tujuan->id.'/bank?lihat='.$soal->id)
            ->assertInertia(fn (AssertableInertia $halaman) => $halaman->missing('detail'));

        $detail = $this->detailSoal($soal->id);

        $this->assertSame($soal->id, $detail['id']);
        $this->assertSame('pg', $detail['jenis']);
        $this->assertSame('Berapakah hasil dari 7 dikali 8?', $detail['teks']);
        $this->assertNull($detail['cerita']);
        $this->assertSame(
            [['teks' => '54', 'gambar' => null, 'benar' => false], ['teks' => '56', 'gambar' => null, 'benar' => true], ['teks' => '63', 'gambar' => null, 'benar' => false], ['teks' => '48', 'gambar' => null, 'benar' => false]],
            $detail['pilihan'],
        );
    }

    // Detail lewat aturan bank yang sama, jadi soal guru lain dan soal paket
    // tersegel tidak bisa dibaca dengan mengetik ?lihat sendiri.
    public function test_detail_soal_di_luar_bank_kosong(): void
    {
        $lain = $this->buatAkun(Peran::Guru, 'sari');
        $milikLain = $this->soalDi($this->buatPaketDraf(['dibuat_oleh' => $lain->id]), $lain, ['teks' => 'Soal milik guru lain']);
        $tersegel = $this->soalDi($this->asal);
        $this->asal->update(['status' => 'terkunci']);

        foreach ([$milikLain->id, $tersegel->id, 999999] as $id) {
            $this->assertNull($this->detailSoal($id), 'Soal '.$id.' bukan isi bank guru ini.');
        }
    }

    public function test_tanpa_soal_tersegel_jumlahnya_nol(): void
    {
        $this->soalDi($this->asal);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman->where('tersegel', 0));
    }

    public function test_mengambil_membuat_baris_baru_yang_sama_persis(): void
    {
        $sumber = $this->soalDi($this->asal, ganti: ['tetap' => [3]]);
        $sumber->update(['gambar' => 'soal/grafik.webp']);
        $this->soalDi($this->tujuan, ganti: ['teks' => 'Soal yang sudah ada di tujuan']);

        $this->ambil([$sumber->id])
            ->assertRedirect('/guru/paket/'.$this->tujuan->id)
            ->assertSessionHas('berhasil');

        $salinan = $this->tujuan->soal()->where('soal.id', '!=', $sumber->id)->where('teks', $sumber->teks)->firstOrFail();

        $this->assertSame(2, $salinan->pivot->urutan);
        $this->assertSame('soal/grafik.webp', $salinan->gambar);
        $this->assertSame($sumber->sidik_teks, $salinan->sidik_teks);
        $this->assertSame($this->pilihanDari($sumber), $this->pilihanDari($salinan));
        $this->assertSame(1, $this->asal->soal()->count());
    }

    // Alasan utama soal disalin, bukan dipakai bersama. Perbaikan kunci
    // mengubah baris pilihan langsung, jadi baris yang dipakai dua paket akan
    // ikut mengubah kunci paket lain yang nilainya mungkin sudah dirilis.
    public function test_memperbaiki_kunci_salinan_tidak_mengubah_sumber(): void
    {
        $sumber = $this->soalDi($this->asal);
        $kunciAwal = $this->pilihanDari($sumber);

        $this->ambil([$sumber->id]);

        $salinan = $this->tujuan->soal()->firstOrFail();
        $salinan->pilihan()->update(['benar' => false]);
        $salinan->pilihan()->where('urutan', 0)->update(['benar' => true]);

        $this->assertSame($kunciAwal, $this->pilihanDari($sumber->fresh()));
    }

    public function test_soal_cerita_membawa_ceritanya_ke_paket_tujuan(): void
    {
        $cerita = $this->asal->stimulus()->create(['teks' => 'Tabel harga buah di pasar.']);
        $pertama = $this->soalDi($this->asal, ganti: ['stimulus_id' => $cerita->id]);
        $kedua = $this->soalDi($this->asal, ganti: ['stimulus_id' => $cerita->id, 'teks' => 'Buah mana yang paling murah?']);

        $this->ambil([$pertama->id, $kedua->id]);

        $ceritaBaru = $this->tujuan->stimulus()->sole();

        $this->assertSame('Tabel harga buah di pasar.', $ceritaBaru->teks);
        $this->assertSame([$ceritaBaru->id], $this->tujuan->soal()->pluck('stimulus_id')->unique()->values()->all());
        $this->assertSame(1, $this->asal->stimulus()->count());
    }

    public function test_paket_tujuan_yang_bukan_draf_ditolak(): void
    {
        $soal = $this->soalDi($this->asal);
        $this->tujuan->update(['status' => 'diajukan']);

        $this->ambil([$soal->id])->assertSessionHas('pesan');

        $this->assertSame(0, $this->tujuan->soal()->count());
    }

    private function soalDi(PaketUjian $paket, ?Pengguna $pembuat = null, array $ganti = []): Soal
    {
        return SoalDalamPaket::tulis($paket, $pembuat ?? $this->guru, $this->isianPilihanGanda($ganti));
    }

    private function bukaBank()
    {
        return $this->actingAs($this->guru)->get('/guru/paket/'.$this->tujuan->id.'/bank');
    }

    // Permintaan sebagian seperti router.reload({ only: ['detail'] }) di layar.
    // ReloadRequest bawaan Inertia tidak mengirim tajuk X-Inertia, jadi
    // tajuknya ditulis sendiri.
    private function detailSoal(int $soalId): ?array
    {
        $alamat = '/guru/paket/'.$this->tujuan->id.'/bank?lihat='.$soalId;
        $versi = $this->actingAs($this->guru)->get($alamat)->viewData('page')['version'];

        $props = $this->actingAs($this->guru)->get($alamat, [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $versi,
            'X-Inertia-Partial-Component' => 'Guru/AmbilDariBank',
            'X-Inertia-Partial-Data' => 'detail',
        ])->assertOk()->json('props');

        // Kalau tidak dijaga, prop yang belum ada pun terbaca null.
        $this->assertArrayHasKey('detail', $props);

        return $props['detail'];
    }

    private function ambil(array $idSoal)
    {
        return $this->actingAs($this->guru)
            ->from('/guru/paket/'.$this->tujuan->id.'/bank')
            ->post('/guru/paket/'.$this->tujuan->id.'/bank', ['soal' => $idSoal]);
    }

    private function pilihanDari(Soal $soal): array
    {
        return $soal->pilihan()->orderBy('urutan')->get(['teks', 'benar', 'tetap'])->toArray();
    }

    // BankSoal dulu membaca seluruh riwayat guru tanpa batas tahun. Tahun
    // kelima itu ribuan soal beserta pilihannya, semuanya masuk memori PHP
    // lalu dikirim sekaligus ke HP guru dalam satu muatan halaman.
    public function test_paket_di_luar_jendela_tahun_ajaran_tidak_tampil(): void
    {
        $this->soalDi($this->asal);

        // Jendelanya empat semester. Tahun ajaran aktif dari siapkanGuru sudah
        // satu, jadi tiga lagi mengisinya penuh dan yang kelima ini di luar.
        foreach ([['2026/2027', 2], ['2025/2026', 2], ['2025/2026', 1]] as [$nama, $semester]) {
            $this->tahunAjaranLain($nama, $semester);
        }

        $lama = $this->buatPaketDraf([
            'nama' => 'UAS Matematika zaman dulu',
            'tahun_ajaran_id' => $this->tahunAjaranLain('2019/2020', 1)->id,
        ]);
        $this->soalDi($lama, ganti: ['teks' => 'Soal dari lima tahun lalu']);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman
            ->has('asal', 1)
            ->where('asal.0.id', $this->asal->id)
        );
    }

    public function test_paket_di_dalam_jendela_tetap_tampil(): void
    {
        $this->soalDi($this->asal);

        $tahunLalu = $this->buatPaketDraf([
            'nama' => 'UAS Matematika tahun lalu',
            'tahun_ajaran_id' => $this->tahunAjaranLain('2025/2026', 2)->id,
        ]);
        $this->soalDi($tahunLalu, ganti: ['teks' => 'Soal tahun lalu']);

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman->has('asal', 2));
    }

    // Paket lama yang baru disentuh lagi sekarang tetap melihat soal dari
    // zamannya sendiri, walaupun tahun ajarannya sudah di luar jendela.
    public function test_tahun_ajaran_paket_tujuan_selalu_ikut(): void
    {
        $tahunTua = $this->tahunAjaranLain('2019/2020', 1);

        foreach ([['2026/2027', 2], ['2025/2026', 2], ['2025/2026', 1]] as [$nama, $semester]) {
            $this->tahunAjaranLain($nama, $semester);
        }

        $asalTua = $this->buatPaketDraf(['nama' => 'Asal zaman dulu', 'tahun_ajaran_id' => $tahunTua->id]);
        $this->soalDi($asalTua, ganti: ['teks' => 'Soal zaman dulu']);

        $tujuanTua = $this->buatPaketDraf(['nama' => 'Tujuan zaman dulu', 'tahun_ajaran_id' => $tahunTua->id]);

        $this->actingAs($this->guru)->get('/guru/paket/'.$tujuanTua->id.'/bank')->assertInertia(
            fn (AssertableInertia $halaman) => $halaman
                ->has('asal', 1)
                ->where('asal.0.id', $asalTua->id)
        );
    }

    // Isi bank sesungguhnya adalah paket yang sudah diujikan, dan pemeriksaan
    // segelnya dulu satu query per paket. Guru dengan riwayat panjang
    // membuatnya tumbuh terus, padahal jawabannya sama untuk semuanya.
    public function test_memeriksa_segel_banyak_paket_hanya_satu_query(): void
    {
        $paket = collect(range(1, 5))->map(fn (int $nomor) => $this->paketSudahDiujikan('Paket lampau '.$nomor));

        $query = 0;
        DB::listen(function () use (&$query) {
            $query++;
        });

        $hasil = SegelPaket::tersegelBanyak($paket);

        $this->assertSame(1, $query, 'Satu query untuk semua paket, bukan satu per paket.');
        $this->assertSame([false, false, false, false, false], $hasil->values()->all());
    }

    public function test_jumlah_query_tidak_ikut_naik_bersama_jumlah_paket_asal(): void
    {
        $this->paketSudahDiujikan('Paket lampau pertama');

        $hitung = function (): int {
            $query = 0;
            DB::listen(function () use (&$query) {
                $query++;
            });

            $this->bukaBank()->assertOk();

            return $query;
        };

        // Permintaan pertama ikut memuat sekolah dan pengaturan yang
        // sesudahnya ditembolok, jadi dipanaskan dulu supaya yang dibandingkan
        // dua permintaan yang sama sama hangat.
        $hitung();

        $satuPaket = $hitung();

        foreach (range(2, 5) as $nomor) {
            $this->paketSudahDiujikan('Paket lampau '.$nomor);
        }

        $limaPaket = $hitung();

        $this->bukaBank()->assertInertia(fn (AssertableInertia $halaman) => $halaman->has('asal', 5));
        $this->assertSame($satuPaket, $limaPaket, 'Jumlah query tidak boleh tumbuh bersama jumlah paket asal.');
    }

    // Paket terkunci yang ujiannya sudah lewat, jadi segelnya terbuka dan
    // isinya boleh jadi sumber bank.
    private function paketSudahDiujikan(string $nama): PaketUjian
    {
        $paket = $this->buatPaketDraf(['nama' => $nama, 'status' => 'selesai', 'dikunci_pada' => now()->subMonths(2)]);
        $this->soalDi($paket, ganti: ['teks' => 'Soal dari '.$nama]);

        // Ruangnya dibedakan per paket, karena satu ruang pada satu jam hanya
        // boleh punya satu sesi.
        $sesi = SesiUjian::create([
            'tahun_ajaran_id' => $this->tahun->id,
            'nama' => $nama.' Ruang '.$paket->id,
            'ruangan' => 'Ruang '.$paket->id,
            'jadwal_mulai' => now()->subMonths(2),
            'jadwal_selesai' => now()->subMonths(2)->addHours(2),
            'status' => 'ditutup',
            'token' => str_pad((string) $paket->id, 6, '0', STR_PAD_LEFT),
        ]);
        // Segel hanya terbuka oleh ruang yang benar benar pernah dibuka.
        $sesi->forceFill(['token_dibuka_pada' => now()->subMonths(2)])->save();

        $sesi->peserta()->create([
            'siswa_id' => $this->guru->id,
            'paket_id' => $paket->id,
            'status' => 'dikumpulkan',
            'hadir' => true,
        ]);

        return $paket;
    }

    private function tahunAjaranLain(string $nama, int $semester): TahunAjaran
    {
        return TahunAjaran::create([
            'sekolah_id' => $this->guru->sekolah_id,
            'nama' => $nama,
            'semester' => $semester,
            'aktif' => false,
        ]);
    }
}
