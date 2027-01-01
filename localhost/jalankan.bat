@echo off
rem Dipanggil oleh BUKA-SI-LISDA.bat dan ULANG-DATA.bat. Argumen diteruskan ke mulai.php.
setlocal
cd /d "%~dp0.."
set "PHPDIR=%CD%\php"
if exist "%PHPDIR%\php.exe" goto periksa
echo PHP belum ada di paket ini dan akan diunduh dari situs resmi php.net.
powershell -NoProfile -ExecutionPolicy Bypass -File "localhost\pasang-php.ps1"
if not exist "%PHPDIR%\php.exe" goto gagal
:periksa
rem Kode galat DLL yang hilang bernilai negatif, jadi "if errorlevel 1" tidak menangkapnya.
"%PHPDIR%\php.exe" -n -v >nul 2>&1
if not "%errorlevel%"=="0" goto runtime
set "SILISDA_PHP_EXT=%PHPDIR%\ext"
"%PHPDIR%\php.exe" -c "%CD%\localhost\php.ini" "localhost\mulai.php" %*
if not "%errorlevel%"=="0" goto gagal
exit /b 0
:runtime
echo.
echo PHP tidak dapat dijalankan. Biasanya karena Microsoft Visual C++ Redistributable x64 belum terpasang.
echo Unduhan resmi Microsoft akan dibuka di peramban. Pasang, lalu buka lagi file ini.
echo https://aka.ms/vs/17/release/vc_redist.x64.exe
start "" https://aka.ms/vs/17/release/vc_redist.x64.exe
pause
exit /b 1
:gagal
echo.
echo SI-LISDA berhenti. Foto atau salin pesan di atas bila memerlukan bantuan.
pause
exit /b 1
