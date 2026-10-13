<?php

namespace Tests\Unit;

use App\Support\KodeDuaLangkah;
use PHPUnit\Framework\TestCase;

class KodeDuaLangkahTest extends TestCase
{
    // Rahasia ASCII "12345678901234567890" dalam base32, dari RFC 6238
    // lampiran B. Kodenya 8 angka di sana, 6 angka terakhirnya yang dipakai.
    private const RAHASIA = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_kode_sama_dengan_contoh_rfc_6238(): void
    {
        foreach ([59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 2000000000 => '279037'] as $detik => $kode) {
            $this->assertSame($kode, KodeDuaLangkah::kode(self::RAHASIA, intdiv($detik, 30)));
        }
    }

    public function test_jam_hp_boleh_meleset_satu_langkah(): void
    {
        $detik = 1111111109;
        $langkah = intdiv($detik, 30);
        $kode = KodeDuaLangkah::kode(self::RAHASIA, $langkah);

        $this->assertSame($langkah, KodeDuaLangkah::langkahCocok(self::RAHASIA, $kode, null, $detik + 30));
        $this->assertNull(KodeDuaLangkah::langkahCocok(self::RAHASIA, $kode, null, $detik + 90));
        $this->assertNull(KodeDuaLangkah::langkahCocok(self::RAHASIA, '12345', null, $detik));
    }

    public function test_kode_yang_sudah_dipakai_ditolak(): void
    {
        $detik = 1111111109;
        $langkah = intdiv($detik, 30);
        $kode = KodeDuaLangkah::kode(self::RAHASIA, $langkah);

        $this->assertNull(KodeDuaLangkah::langkahCocok(self::RAHASIA, $kode, $langkah, $detik));
    }

    public function test_rahasia_baru_32_huruf_base32_dan_bisa_dibaca_balik(): void
    {
        $rahasia = KodeDuaLangkah::rahasiaBaru();

        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $rahasia);
        $this->assertSame(6, strlen(KodeDuaLangkah::kode($rahasia, 1)));
    }

    public function test_kode_cadangan_delapan_dan_tidak_kembar(): void
    {
        $kode = KodeDuaLangkah::cadanganBaru();

        $this->assertCount(KodeDuaLangkah::JUMLAH_CADANGAN, $kode);
        $this->assertCount(count($kode), array_unique($kode));

        foreach ($kode as $satu) {
            $this->assertMatchesRegularExpression('/^[acdefghjkmnpqrtuvwxy2-9]{5}-[acdefghjkmnpqrtuvwxy2-9]{5}$/', $satu);
        }
    }
}
