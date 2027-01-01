@echo off
title SI-LISDA ulang data
echo Data sekarang akan disisihkan sebagai cadangan, lalu SI-LISDA disiapkan dari awal.
choice /c YT /n /m "Lanjutkan? Y = ya, T = tidak: "
if errorlevel 2 exit /b 0
call "%~dp0localhost\jalankan.bat" --ulang
