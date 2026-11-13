<?php

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

// Aplikasi berbahasa id, dan pesan yang tidak punya terjemahan tampil sebagai
// kodenya mentah, misalnya "validation.required" di layar masuk.
class PesanSalahTest extends TestCase
{
    public function test_layar_masuk_kosong_menyebut_isian_yang_kurang(): void
    {
        $this->post('/masuk', [])->assertSessionHasErrors([
            'identitas' => 'Username wajib diisi.',
            'kata_sandi' => 'Kata sandi wajib diisi.',
        ]);
    }

    public function test_tiap_aturan_yang_dipakai_punya_pesan_indonesia(): void
    {
        $aturan = [
            'a' => 'required', 'b' => 'string', 'c' => 'integer', 'd' => 'numeric',
            'e' => 'boolean', 'f' => 'array', 'g' => 'date', 'h' => 'email',
            'i' => 'in:x', 'j' => 'max:1', 'k' => 'min:5', 'l' => 'between:5,6',
            'm' => 'lte:c', 'n' => 'decimal:0', 'o' => 'after:2000-01-01',
            'p' => 'regex:/^x$/', 'q' => 'file', 'r' => 'image', 's' => 'mimes:xlsx',
            't' => 'not_in:y', 'u' => 'gte:c', 'w' => 'size:3', 'x' => 'prohibits:b',
        ];
        $isi = [
            'a' => '', 'b' => [1], 'c' => 'x', 'd' => 'x', 'e' => 'x', 'f' => 'x',
            'g' => 'x', 'h' => 'x', 'i' => 'z', 'j' => 'xyz', 'k' => 'x', 'l' => 'x',
            'm' => 9, 'n' => 'x', 'o' => '1999-01-01', 'p' => 'z', 'q' => 'x',
            'r' => 'x', 's' => 'x', 't' => 'y', 'u' => 0, 'w' => 'x', 'x' => 'x',
        ];

        $pesan = Validator::make($isi, $aturan)->errors()->all();
        $this->assertCount(count($aturan), $pesan);

        // Berkas yang melewati batas unggah PHP tiba sebagai aturan uploaded.
        $pesan[] = __('validation.uploaded');
        $pesan[] = __('pagination.next');
        foreach ($pesan as $satu) {
            $this->assertDoesNotMatchRegularExpression('/(validation|pagination)\./', $satu);
        }
    }

    public function test_halaman_galat_berbahasa_indonesia_tanpa_rincian_dalam(): void
    {
        Route::get('/coba-galat/{kode}', fn (int $kode) => abort($kode, 'No query results for model [App\Models\Soal]'));

        $this->get('/tidak-ada-halaman-ini')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->get('/coba-galat/403')->assertForbidden()->assertSee('tidak punya akses')->assertDontSee('App\Models');
        $this->get('/coba-galat/429')->assertStatus(429)->assertSee('Terlalu sering');
        $this->get('/coba-galat/503')->assertStatus(503)->assertSee('Coba lagi');

        config(['app.debug' => false]);
        $this->get('/coba-galat/500')->assertStatus(500)->assertSee('Server bermasalah')->assertDontSee('App\Models');
    }

    // Layar masuk yang dibiarkan terbuka melewati umur sesi dulu berakhir di
    // halaman "419 Page Expired".
    public function test_halaman_kedaluwarsa_kembali_dengan_pesan(): void
    {
        Route::post('/coba-kedaluwarsa', fn () => throw new TokenMismatchException)->middleware('web');

        $this->from('/masuk')->post('/coba-kedaluwarsa')
            ->assertRedirect('/masuk')
            ->assertSessionHas('pesan', 'Halaman kedaluwarsa. Coba lagi.');
    }

    public function test_galat_419_alamat_ujian_tetap_json(): void
    {
        Route::post('/api/coba-kedaluwarsa', fn () => throw new TokenMismatchException);

        $this->postJson('/api/coba-kedaluwarsa')->assertStatus(419);
    }

    public function test_nama_kolom_ditulis_seperti_label_di_layar(): void
    {
        $pesan = Validator::make(['nomor_induk' => ''], ['nomor_induk' => 'required'])->errors()->first();

        $this->assertSame('NISN wajib diisi.', $pesan);
    }
}
