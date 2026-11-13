@echo off
title Penyala Aplikasi Ujian
cd /d "%~dp0"

set PGBIN=%USERPROFILE%\pgsql18\pgsql\bin
set PGDATA_DIR=%USERPROFILE%\pgsql18\data
set PHPEXE=C:\php84\php.exe
set NODEDIR=D:\nvm\nodejs

rem Node dari nvm tidak masuk PATH di komputer ini, jadi jendela tampilan
rem tidak menemukan npm dan diam diam memakai hasil bangun lama.
set PATH=%NODEDIR%;%PATH%

echo.
echo   Menyalakan Aplikasi Ujian Sekolah
echo   ---------------------------------
echo.

if not exist "%PHPEXE%" (
    echo   GAGAL. PHP tidak ditemukan di %PHPEXE%
    echo   Periksa lagi letak PHP 8.4 di komputer ini.
    echo.
    pause
    exit /b 1
)

if not exist "%NODEDIR%\npm.cmd" (
    echo   GAGAL. Node tidak ditemukan di %NODEDIR%
    echo   Periksa lagi letak nvm di komputer ini.
    echo.
    pause
    exit /b 1
)

echo   1. Memeriksa database...
"%PGBIN%\pg_ctl.exe" -D "%PGDATA_DIR%" status >nul 2>&1
if errorlevel 1 (
    echo      Database masih mati. Menyalakan sekarang.
    "%PGBIN%\pg_ctl.exe" -D "%PGDATA_DIR%" -l "%USERPROFILE%\pgsql18\server.log" -o "-p 5433" start >nul
    ping -n 4 127.0.0.1 >nul
    "%PGBIN%\pg_ctl.exe" -D "%PGDATA_DIR%" status >nul 2>&1
    if errorlevel 1 (
        echo      GAGAL menyalakan database.
        echo      Catatan kesalahannya ada di %USERPROFILE%\pgsql18\server.log
        echo.
        pause
        exit /b 1
    )
    echo      Database hidup.
) else (
    echo      Database sudah hidup.
)

if exist "public\hot" del /q "public\hot"

echo   2. Menjalankan Laravel di jendela baru...
start "Laravel - jangan ditutup" cmd /k %PHPEXE% artisan serve

echo   3. Menjalankan tampilan di jendela baru...
start "Tampilan - jangan ditutup" cmd /k npm run dev

rem Penjadwal menutup ruang ujian yang sudah lewat waktunya, tiap menit.
rem Tanpa ini ruang yang lupa ditutup tetap tertulis berjalan.
start "Penjadwal - jangan ditutup" cmd /k %PHPEXE% artisan schedule:work

echo   4. Menunggu keduanya siap...
ping -n 9 127.0.0.1 >nul

echo   5. Membuka browser.
start http://127.0.0.1:8000

echo.
echo   Selesai. Tiga jendela hitam yang baru muncul JANGAN DITUTUP
echo   selama Anda memakai aplikasi.
echo.
echo   Masuk sebagai admin dengan kata sandi rahasia123
echo.
pause
