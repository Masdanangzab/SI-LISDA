# Mengunduh PHP resmi untuk Windows dan memeriksa sidik jarinya sebelum dipakai.
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
$name = 'php-8.3.38-nts-Win32-vs16-x64.zip'
$sha = '609140c75d5a7af995ab350be3f5a0013940b9c36bfb5d7396ce11c94a50ca03'
$root = Split-Path -Parent $PSScriptRoot
$zip = Join-Path $root 'php-unduhan.zip'
$part = Join-Path $root 'php-baru'
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12
foreach ($base in 'https://downloads.php.net/~windows/releases/', 'https://downloads.php.net/~windows/releases/archives/') {
    try {
        Write-Host "Mengunduh $base$name"
        Invoke-WebRequest -Uri ($base + $name) -OutFile $zip -UseBasicParsing
        if ((Get-FileHash $zip -Algorithm SHA256).Hash -ne $sha) { throw 'Sidik jari file tidak cocok.' }
        if (Test-Path $part) { Remove-Item $part -Recurse -Force }
        Expand-Archive -Path $zip -DestinationPath $part
        Rename-Item $part 'php'
        Remove-Item $zip
        Write-Host 'PHP siap.'
        exit 0
    } catch {
        Write-Host "Belum berhasil: $($_.Exception.Message)"
        if (Test-Path $zip) { Remove-Item $zip }
    }
}
Write-Host 'PHP tidak dapat diunduh. Periksa sambungan internet, lalu coba lagi.'
exit 1
