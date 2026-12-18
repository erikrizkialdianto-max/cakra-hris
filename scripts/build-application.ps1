# Cetak CV dan surat lamaran (HTML -> PDF) memakai Chrome/Edge headless,
# lalu gabungkan dengan portofolio menjadi satu berkas siap cetak.
# Jalankan dari root proyek:
#   powershell -ExecutionPolicy Bypass -File scripts\build-application.ps1

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$srcDir = Join-Path $root 'docs\application'
$cvHtml = Join-Path $srcDir 'cv.html'
$letterHtml = Join-Path $srcDir 'surat-lamaran.html'
$portfolioPdf = Join-Path $root 'docs\portfolio\Portofolio_CakraHR_Erik_Rizki_Aldianto.pdf'

$cvPdf = Join-Path $srcDir 'CV_Erik_Rizki_Aldianto.pdf'
$letterPdf = Join-Path $srcDir 'Surat_Lamaran_Erik_Rizki_Aldianto.pdf'
$bundlePdf = Join-Path $srcDir 'Berkas_Lamaran_Cakra_Erik_Rizki_Aldianto.pdf'

$downloads = Join-Path $env:USERPROFILE 'Downloads'
$cvOut = Join-Path $downloads 'CV_Erik_Rizki_Aldianto_Cakra_v2.pdf'
$letterOut = Join-Path $downloads 'Surat_Lamaran_Erik_Rizki_Aldianto_Cakra_v2.pdf'
$bundleOut = Join-Path $downloads 'Berkas_Lamaran_Cakra_Erik_Rizki_Aldianto.pdf'
# Nama tanpa "v2" ikut diperbarui agar tidak ada versi lama yang tertukar saat dicetak.
$cvMain = Join-Path $downloads 'CV_Erik_Rizki_Aldianto_Cakra.pdf'
$letterMain = Join-Path $downloads 'Surat_Lamaran_Erik_Rizki_Aldianto_Cakra.pdf'

$browsers = @(
    'C:\Program Files\Google\Chrome\Application\chrome.exe',
    'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
    'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
    'C:\Program Files\Microsoft\Edge\Application\msedge.exe'
) | Where-Object { Test-Path $_ }

if (-not $browsers) {
    throw 'Chrome/Edge tidak ditemukan. Pasang salah satunya lalu ulangi.'
}

foreach ($file in @($cvHtml, $letterHtml)) {
    if (-not (Test-Path $file)) {
        throw "Sumber HTML tidak ditemukan: $file"
    }
}

$browser = $browsers[0]

function Export-Pdf {
    param([string]$Html, [string]$Pdf)

    Remove-Item $Pdf -Force -ErrorAction SilentlyContinue
    $profile = Join-Path $env:TEMP ('cakrahr-application-' + [guid]::NewGuid().ToString('N'))
    $fileUrl = 'file:///' + ($Html -replace '\\', '/')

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
        "--print-to-pdf=$Pdf" `
        $fileUrl

    # Chrome kadang menulis berkas setelah proses induk selesai.
    $lastSize = -1
    for ($i = 0; $i -lt 40; $i++) {
        if (Test-Path $Pdf) {
            $size = (Get-Item $Pdf).Length
            if ($size -gt 0 -and $size -eq $lastSize) { break }
            $lastSize = $size
        }
        Start-Sleep -Milliseconds 500
    }

    Remove-Item $profile -Recurse -Force -ErrorAction SilentlyContinue

    if (-not (Test-Path $Pdf)) {
        throw "PDF gagal dibuat: $Pdf"
    }
}

Write-Host "Browser : $browser"

Write-Host "Mencetak CV..."
Export-Pdf -Html $cvHtml -Pdf $cvPdf

Write-Host "Mencetak surat lamaran..."
Export-Pdf -Html $letterHtml -Pdf $letterPdf

python (Join-Path $PSScriptRoot 'merge-pdf.py') $bundlePdf $letterPdf $cvPdf $portfolioPdf

Copy-Item $cvPdf $cvOut -Force
Copy-Item $letterPdf $letterOut -Force
Copy-Item $bundlePdf $bundleOut -Force
Copy-Item $cvPdf $cvMain -Force
Copy-Item $letterPdf $letterMain -Force

foreach ($pair in @(
    @{ Label = 'CV'; Path = $cvOut },
    @{ Label = 'Surat'; Path = $letterOut },
    @{ Label = 'Gabungan'; Path = $bundleOut }
)) {
    $kb = [math]::Round((Get-Item $pair.Path).Length / 1KB)
    Write-Host ("{0,-10}: {1} ({2} KB)" -f $pair.Label, $pair.Path, $kb)
}
