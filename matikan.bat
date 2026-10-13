@echo off
title Pemati Aplikasi Ujian
cd /d "%~dp0"

echo.
echo   Mematikan Aplikasi Ujian Sekolah
echo   --------------------------------
echo.
echo   1. Menutup Laravel dan tampilan...
taskkill /f /t /fi "WINDOWTITLE eq Laravel - jangan ditutup*" >nul 2>&1
taskkill /f /t /fi "WINDOWTITLE eq Tampilan - jangan ditutup*" >nul 2>&1
taskkill /f /t /fi "WINDOWTITLE eq Beta Laravel - jangan ditutup*" >nul 2>&1
taskkill /f /t /fi "WINDOWTITLE eq Penjadwal - jangan ditutup*" >nul 2>&1
taskkill /f /t /fi "WINDOWTITLE eq Tunnel - jangan ditutup*" >nul 2>&1

echo   2. Mematikan database...
"%USERPROFILE%\pgsql18\pgsql\bin\pg_ctl.exe" -D "%USERPROFILE%\pgsql18\data" stop >nul 2>&1

echo.
echo   Sudah mati semua. Jendela ini boleh ditutup.
echo.
pause
