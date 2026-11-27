<?php

use App\Http\Middleware\AkunMasihAktif;
use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\BatasKiriman;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LanggananSekolah;
use App\Http\Middleware\ModePerawatan;
use App\Http\Middleware\PesertaUjianAktif;
use App\Http\Middleware\TajukKeamanan;
use App\Http\Middleware\WajibDuaLangkah;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/masuk');
        $middleware->redirectUsersTo('/');
        // Cloudflare Tunnel untuk beta di laptop meneruskan dari 127.0.0.1. Di
        // VPS Nginx memanggil PHP-FPM langsung, jadi baris ini tidak berpengaruh.
        $middleware->trustProxies(at: '127.0.0.1');
        $middleware->append(TajukKeamanan::class);
        // Kabar lunas dari payment gateway tidak membawa token CSRF. Pengamannya
        // tanda tangan di PembayaranGateway::kabarSah.
        $middleware->preventRequestForgery(except: ['bayar/kabar']);
        // Pilihan mode gelap ditulis resources/js/tema.js, jadi tidak bisa
        // dienkripsi. Isinya hanya gelap atau kosong.
        $middleware->encryptCookies(except: ['tema']);
        // AuthenticateSession mengeluarkan sesi dan cookie ingat saya yang
        // membawa kata sandi lama, begitu kata sandinya diganti siapapun.
        // Turunan milik aplikasi, bukan bawaan Laravel, supaya sidik akun yang
        // sudah dihapus tidak mengeluarkan akun berikutnya. Lihat kelasnya.
        $middleware->web(append: [AuthenticateSession::class, AkunMasihAktif::class, HandleInertiaRequests::class]);
        $middleware->alias([
            'peran' => EnsureRole::class,
            'peserta' => PesertaUjianAktif::class,
            'batas' => BatasKiriman::class,
            'langganan' => LanggananSekolah::class,
            'perawatan' => ModePerawatan::class,
            'dua-langkah' => WajibDuaLangkah::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Sesi habis karena halaman terlalu lama terbuka, biasanya layar masuk.
        // Dulu berakhir di halaman "419 Page Expired" berbahasa Inggris.
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            if ($response->getStatusCode() === 419 && ! $request->is('api/*') && ! $request->expectsJson()) {
                return back()->with('pesan', 'Halaman kedaluwarsa. Coba lagi.');
            }

            return $response;
        });
    })->create();
