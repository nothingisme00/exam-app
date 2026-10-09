<?php

namespace Tests\Unit;

use App\Support\TeksRumus;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PHPUnit\Framework\TestCase;

// Contohnya sama persis dengan tests/js/tempel.test.js. Template Excel dan
// halaman tulis soal harus menghasilkan soal yang sama.
class TeksRumusTest extends TestCase
{
    public function test_memakai_huruf_pangkat_kalau_semua_hurufnya_ada(): void
    {
        $this->assertSame('²', TeksRumus::naik('2'));
        $this->assertSame('ⁿ⁺¹', TeksRumus::naik('n+1'));
        $this->assertSame('²⁻', TeksRumus::naik('2-'));
        $this->assertSame('₂', TeksRumus::turun('2'));
        $this->assertSame('ₙ', TeksRumus::turun('n'));
    }

    public function test_menulis_utuh_dengan_tanda_kalau_ada_huruf_tanpa_versi_kecil(): void
    {
        $this->assertSame('^q', TeksRumus::naik('q'));
        $this->assertSame('^(q+1)', TeksRumus::naik('q+1'));
        $this->assertSame('^(q+1)', TeksRumus::naik('(q+1)'));
        $this->assertSame('_(i=1)', TeksRumus::turun('i=1'));
    }

    public function test_sel_berformat_jadi_huruf_pangkat(): void
    {
        $sel = new RichText;
        $sel->createText('Rumus x');
        $sel->createTextRun('2')->getFont()->setSuperscript(true);
        $sel->createText(' dan H');
        $sel->createTextRun('2')->getFont()->setSubscript(true);
        $sel->createText('O');

        $this->assertSame('Rumus x² dan H₂O', TeksRumus::dariSel($sel));
    }

    public function test_huruf_miring_rumus_dan_karakter_tak_terlihat_diratakan(): void
    {
        $this->assertSame(
            'x² + y = h dan sin θ, 2x',
            TeksRumus::dariSel("𝑥² + 𝑦 = ℎ\u{00A0}dan sin\u{2061}𝜃, 2\u{2062}𝑥"),
        );
    }

    public function test_sel_biasa_tidak_berubah(): void
    {
        $this->assertSame('Berapa hasil 7 dikali 8?', TeksRumus::dariSel('Berapa hasil 7 dikali 8?'));
        $this->assertSame('10', TeksRumus::dariSel(10));
        $this->assertSame('', TeksRumus::dariSel(null));
    }
}
