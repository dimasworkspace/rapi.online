@echo off
rem Menjalankan Rapi di komputer sendiri (Windows). Klik dua kali file ini.
cd /d "%~dp0"
set PORT=8080
set PHP=php
where php >nul 2>nul || (if exist "C:\xampp\php\php.exe" (set "PHP=C:\xampp\php\php.exe") else (if exist "C:\laragon\bin\php\php.exe" (set "PHP=C:\laragon\bin\php\php.exe") else (echo PHP belum ditemukan. Pasang XAMPP atau Laragon, atau tambahkan php ke PATH. & pause & exit /b 1)))
"%PHP%" -m | findstr /i pdo_sqlite >nul || (echo Ekstensi pdo_sqlite belum aktif. Buka php.ini lalu aktifkan: extension=pdo_sqlite & pause & exit /b 1)
echo.
echo Rapi lokal berjalan di  http://localhost:%PORT%   (tutup jendela ini untuk berhenti)
echo Email pemulihan password tidak dikirim; tautannya ditulis ke folder local\outbox\
start "" http://localhost:%PORT%
"%PHP%" -S 127.0.0.1:%PORT% -t . local\router.php
