# Cetak portofolio CakraHR (HTML -> PDF) memakai Chrome/Edge headless.
# Jalankan dari root proyek: powershell -ExecutionPolicy Bypass -File scripts\build-portfolio.ps1

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$html = Join-Path $root 'docs\portfolio\portfolio-cakrahr.html'
$localPdf = Join-Path $root 'docs\portfolio\Portofolio_CakraHR_Erik_Rizki_Aldianto.pdf'
$downloadsPdf = Join-Path $env:USERPROFILE 'Downloads\Portofolio_Sistem_Erik_Rizki_Aldianto_Cakra_v2.pdf'

$browsers = @(
    'C:\Program Files\Google\Chrome\Application\chrome.exe',
    'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
    'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
    'C:\Program Files\Microsoft\Edge\Application\msedge.exe'
) | Where-Object { Test-Path $_ }

if (-not $browsers) {
    throw 'Chrome/Edge tidak ditemukan. Pasang salah satunya lalu ulangi.'
}

if (-not (Test-Path $html)) {
    throw "Sumber HTML tidak ditemukan: $html"
}

$browser = $browsers[0]
$profile = Join-Path $env:TEMP ('cakrahr-portfolio-' + [guid]::NewGuid().ToString('N'))
$fileUrl = 'file:///' + ($html -replace '\\', '/')

Remove-Item $localPdf -Force -ErrorAction SilentlyContinue
Remove-Item $downloadsPdf -Force -ErrorAction SilentlyContinue

Write-Host "Browser : $browser"
Write-Host "Sumber  : $html"

& $browser `
    --headless=new `
    --disable-gpu `
    --no-first-run `
    --no-default-browser-check `
    --allow-file-access-from-files `
    --no-pdf-header-footer `
    --run-all-compositor-stages-before-draw `
    --virtual-time-budget=8000 `
    "--user-data-dir=$profile" `
    "--print-to-pdf=$localPdf" `
    $fileUrl

Start-Sleep -Seconds 1

# Chrome kadang menulis PDF setelah proses induk selesai; tunggu sampai ukuran stabil.
$lastSize = -1
for ($i = 0; $i -lt 40; $i++) {
    if (Test-Path $localPdf) {
        $size = (Get-Item $localPdf).Length
        if ($size -gt 0 -and $size -eq $lastSize) { break }
        $lastSize = $size
    }
    Start-Sleep -Milliseconds 500
}

if (-not (Test-Path $localPdf)) {
    throw 'PDF gagal dibuat.'
}

Copy-Item $localPdf $downloadsPdf -Force
$downloadsAlias = Join-Path $env:USERPROFILE 'Downloads\Portofolio_CakraHR_Erik_Rizki_Aldianto.pdf'
Copy-Item $localPdf $downloadsAlias -Force

$kb = [math]::Round((Get-Item $localPdf).Length / 1KB)
Write-Host "Selesai : $localPdf ($kb KB)"
Write-Host "Salinan : $downloadsPdf"
Write-Host "Salinan : $downloadsAlias"

Remove-Item $profile -Recurse -Force -ErrorAction SilentlyContinue
