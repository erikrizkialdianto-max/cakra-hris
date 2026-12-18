@echo off
REM =====================================================================
REM  Mulai CakraHR — klik dua kali berkas ini untuk membuka aplikasi.
REM  Pastikan XAMPP sudah terpasang di C:\xampp
REM =====================================================================
setlocal
cd /d "%~dp0"

echo ============================================
echo   CakraHR - HRIS ^& Payroll
echo ============================================
echo.

REM --- 1. MySQL harus jalan (data karyawan, absensi, payroll) -------------
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    echo [1/3] Menjalankan MySQL XAMPP...
    start "MySQL - CakraHR" "C:\xampp\mysql_start.bat"
    timeout /t 5 /nobreak >nul
) else (
    echo [1/3] MySQL sudah berjalan.
)

REM --- 2. Server Laravel (artisan serve) di port 8000 ---------------------
powershell -NoProfile -Command "if (Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue) { exit 0 } else { exit 1 }"
if errorlevel 1 (
    echo [2/3] Menjalankan server Laravel...
    start "Server CakraHR" "C:\xampp\php\php.exe" artisan serve
    timeout /t 4 /nobreak >nul
) else (
    echo [2/3] Server Laravel sudah berjalan di port 8000.
)

REM --- 3. Buka browser ----------------------------------------------------
echo [3/3] Membuka browser: http://127.0.0.1:8000
start "" "http://127.0.0.1:8000"

echo.
echo Login demo (password semuanya: password)
echo   admin@cakrahr.test    - Administrator
echo   hr@cakrahr.test       - HR / Payroll
echo   manager@cakrahr.test  - Manager cabang
echo   erik@cakrahr.test     - Karyawan
echo.
echo Jangan tutup jendela "Server CakraHR" selama aplikasi dipakai.
echo Untuk menghentikan: tutup jendela tersebut, atau tekan Ctrl+C di sana.
echo.
pause
