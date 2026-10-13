@echo off
title Penyala Beta Aplikasi Ujian
cd /d "%~dp0"

set PGBIN=%USERPROFILE%\pgsql18\pgsql\bin
set PGDATA_DIR=%USERPROFILE%\pgsql18\data
set PHPEXE=C:\php84\php.exe
set NODEDIR=D:\nvm\nodejs
set PATH=%NODEDIR%;%PATH%

echo.
echo   Menyalakan Beta Aplikasi Ujian lewat internet
echo   ---------------------------------------------
echo.

if not exist "%PHPEXE%" (
    echo   GAGAL. PHP tidak ditemukan di %PHPEXE%
    pause
    exit /b 1
)

if not exist ".env.production" (
    echo   GAGAL. Berkas .env.production belum ada. Lihat README bagian Beta.
    pause
    exit /b 1
)

where cloudflared >nul 2>&1
if errorlevel 1 (
    echo   GAGAL. cloudflared belum terpasang. Jalankan sekali:
    echo   winget install --id Cloudflare.cloudflared
    echo   lalu tutup jendela ini dan buka beta.bat lagi.
    pause
    exit /b 1
)

echo   1. Memeriksa database...
"%PGBIN%\pg_ctl.exe" -D "%PGDATA_DIR%" status >nul 2>&1
if errorlevel 1 (
    "%PGBIN%\pg_ctl.exe" -D "%PGDATA_DIR%" -l "%USERPROFILE%\pgsql18\server.log" -o "-p 5433" start >nul
    ping -n 4 127.0.0.1 >nul
)

echo   2. Membangun tampilan...
if exist "public\hot" del /q "public\hot"
call npm run build >nul
if errorlevel 1 (
    echo   GAGAL membangun tampilan. Jalankan npm run build untuk melihat sebabnya.
    pause
    exit /b 1
)

rem Dengan APP_ENV=production Laravel membaca .env.production, bukan .env,
rem jadi database ujian_beta dan mode debug mati.
set APP_ENV=production
"%PHPEXE%" artisan migrate --force

echo   3. Menjalankan Laravel, penjadwal, dan tunnel di jendela baru...
start "Laravel - jangan ditutup" cmd /k %PHPEXE% artisan serve
start "Penjadwal - jangan ditutup" cmd /k %PHPEXE% artisan schedule:work
start "Tunnel - jangan ditutup" cmd /k cloudflared tunnel --url http://127.0.0.1:8000

echo.
echo   Selesai. Di jendela Tunnel cari alamat yang berakhiran
echo   .trycloudflare.com. Alamat itu yang dibagikan ke guru dan siswa.
echo   Alamatnya berganti setiap beta.bat dijalankan ulang.
echo.
echo   Jangan menyalakan jalankan.bat selama beta berjalan.
echo   Laptop jangan sampai tidur.
echo.
pause
