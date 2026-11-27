<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

// Pembatas dua alamat mesin ujian yang dipanggil setiap HP berkali kali
// semenit, yaitu mulai dan sinkron. Sejak 27 November 2026 menggantikan
// throttle bawaan Laravel, yang di cache database memakai enam query tiap
// kiriman, lebih banyak dari kerja kiriman itu sendiri. Di sini satu
// pernyataan atomik, jadi kiriman yang datang bersamaan tetap terhitung tepat.
// Cache berkas tidak dipakai karena FileStore::increment membaca lalu menulis.
//
// Hitungannya per akun per menit, sama dengan pembatas yang digantikan.
// Kuncinya berawalan laju:, jadi tidak pernah bertabrakan dengan kunci
// DatabaseStore yang berawalan cache.prefix, dan ujian:bersihkan-cache tetap
// menyapu baris yang kedaluwarsa.
class BatasKiriman
{
    private const JENDELA_DETIK = 60;

    public function handle(Request $request, Closure $next, string $nama, int $maks): Response
    {
        $sekarang = now()->getTimestamp();
        $tabel = config('cache.stores.database.table');

        $jumlah = DB::selectOne(
            "insert into {$tabel} (key, value, expiration) values (?, '1', ?)
            on conflict (key) do update set
                value = case when {$tabel}.expiration <= ? then '1' else ({$tabel}.value::integer + 1)::text end,
                expiration = case when {$tabel}.expiration <= ? then excluded.expiration else {$tabel}.expiration end
            returning value::integer as jumlah",
            ['laju:'.$nama.':'.$request->user()->id, $sekarang + self::JENDELA_DETIK, $sekarang, $sekarang],
        )->jumlah;

        // 429 seperti pembatas bawaan, yang dibaca ujian/kirim.js sebagai
        // terlalu_sering.
        if ($jumlah > $maks) {
            throw new ThrottleRequestsException('Terlalu sering.');
        }

        return $next($request);
    }
}
