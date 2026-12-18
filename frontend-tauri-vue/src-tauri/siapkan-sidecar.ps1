# Siapkan sidecar PHP portable + salinan Laravel untuk build Tauri.
#
# Pemakaian (dari folder frontend-tauri-vue):
#   powershell -ExecutionPolicy Bypass -File src-tauri/siapkan-sidecar.ps1
#
# Hasil:
#   src-tauri/resources/php/      PHP 8.2.x Windows x64 + php.ini produksi
#   src-tauri/binaries/php-x86_64-pc-windows-msvc.exe
#   src-tauri/resources/laravel/  salinan aplikasi Laravel (tanpa data pengguna)
#
# Berkas hasil siapkan TIDAK di-commit (lihat .gitignore) agar repo tetap ringan.
#
# SOP UKURAN INSTALER (jangan diubah sembarangan):
#   1. Seluruh paket dibuat ulang dari nol oleh skrip ini sebelum `tauri build`.
#   2. PHP: buang folder dev, pustaka .lib, data ICU, dan ekstensi yang tidak
#      diaktifkan di php.ini. intl sengaja dimatikan.
#   3. Laravel: kecualikan `pint` dan seluruh `ttfonts`, lalu salin kembali
#      hanya font DejaVu yang dibutuhkan mPDF sebagai cadangan.
#   4. Skrip menggagalkan build bila Pint/ttfonts besar masuk lagi. Setelah
#      build, uji ekspor PDF sebelum installer didistribusikan.

param(
    [string]$PhpVersion = "8.2.36",
    [switch]$LewatiUnduh
)

$ErrorActionPreference = "Stop"
$Akar = Split-Path -Parent $PSScriptRoot          # frontend-tauri-vue
$Proyek = Split-Path -Parent $Akar                # SPPD-APP
$Tauri = $PSScriptRoot                            # src-tauri
$PhpDir = Join-Path $Tauri "resources\php"
$BinDir = Join-Path $Tauri "binaries"
$LaravelDir = Join-Path $Tauri "resources\laravel"
$CacheDir = Join-Path $Tauri ".cache"
$ZipPhp = Join-Path $CacheDir "php-$PhpVersion-Win32-vs16-x64.zip"
$UrlPhp = "https://windows.php.net/downloads/releases/archives/php-$PhpVersion-Win32-vs16-x64.zip"

Write-Host "== 1/4 PHP portable $PhpVersion ==" -ForegroundColor Cyan
New-Item -ItemType Directory -Force -Path $PhpDir, $BinDir, $CacheDir | Out-Null

if (-not (Test-Path (Join-Path $PhpDir "php.exe"))) {
    if (-not $LewatiUnduh -and -not (Test-Path $ZipPhp)) {
        Write-Host "Mengunduh $UrlPhp ..."
        curl.exe -L --fail --retry 3 -o $ZipPhp $UrlPhp
        if ($LASTEXITCODE -ne 0) { throw "Unduhan PHP gagal. Unduh manual lalu simpan di $ZipPhp." }
    }

    if (-not (Test-Path $ZipPhp)) { throw "Berkas $ZipPhp tidak ditemukan." }

    Write-Host "Mengekstrak PHP ..."
    # Expand-Archive pada Windows PowerShell 5.1 memanggil overload
    # ExtractToDirectory 3 argumen yang tidak tersedia. tar.exe bawaan Windows
    # bisa membaca zip dan bekerja di PowerShell 5.1 maupun 7.
    Get-ChildItem -Force $PhpDir -ErrorAction SilentlyContinue |
        Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
    tar.exe -xf $ZipPhp -C $PhpDir
    if ($LASTEXITCODE -ne 0) { throw "Ekstraksi PHP gagal dari $ZipPhp." }

    # Bersihkan berkas pengembangan yang tidak diperlukan.
    Remove-Item -Force -ErrorAction SilentlyContinue (Join-Path $PhpDir "phpdbg.exe")
}

Copy-Item -Force (Join-Path $Tauri "php.ini") (Join-Path $PhpDir "php.ini")

# Pangkas berkas pengembangan PHP. Yang dipakai sidecar hanya ekstensi yang
# diaktifkan di php.ini; sisanya (termasuk pustaka .lib dan data ICU untuk
# ekstensi intl yang tidak dipakai) hanya membengkakkan installer.
Remove-Item -Recurse -Force -ErrorAction SilentlyContinue (Join-Path $PhpDir "dev")
Remove-Item -Force -ErrorAction SilentlyContinue `
    (Join-Path $PhpDir "php8embed.lib"), (Join-Path $PhpDir "php8ts.lib")
Get-ChildItem (Join-Path $PhpDir "icudt*.dll"), (Join-Path $PhpDir "icuin*.dll"), `
    (Join-Path $PhpDir "icuuc*.dll") -ErrorAction SilentlyContinue |
    Remove-Item -Force -ErrorAction SilentlyContinue
$EkstensiDipakai = @(
    "php_fileinfo.dll", "php_gd.dll", "php_mbstring.dll", "php_openssl.dll",
    "php_pdo_sqlite.dll", "php_sqlite3.dll", "php_zip.dll", "php_curl.dll",
    "php_opcache.dll"
)
Get-ChildItem (Join-Path $PhpDir "ext") -Filter "php_*.dll" -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -notin $EkstensiDipakai } |
    Remove-Item -Force -ErrorAction SilentlyContinue

# Nama biner sidecar wajib memakai akhiran target triple (aturan Tauri v2).
Copy-Item -Force (Join-Path $PhpDir "php.exe") (Join-Path $BinDir "php-x86_64-pc-windows-msvc.exe")
Write-Host "PHP siap: $PhpDir"

Write-Host "== 2/4 Salinan folder Laravel ==" -ForegroundColor Cyan
if (-not (Test-Path (Join-Path $Proyek "vendor\autoload.php"))) {
    throw "Folder vendor Laravel belum ada. Jalankan 'composer install' di $Proyek terlebih dahulu."
}

# Mulai bersih agar tidak ada sisa versi lama.
if (Test-Path $LaravelDir) { Remove-Item -Recurse -Force $LaravelDir }
New-Item -ItemType Directory -Force -Path $LaravelDir | Out-Null

$PengecualianDir = @(
    ".git", "node_modules", "frontend-tauri-vue", "sneat-vuetify-vuejs-admin-template-free-main",
    "storage", "tests",
    # Pint hanya alat formatting saat pengembangan. Font ttfonts mPDF yang
    # lain tidak dipakai cetak; hanya DejaVu yang disalin kembali di bawah.
    "pint", "ttfonts"
)
$PengecualianBerkas = @(".env", ".env.*", "*.sqlite", "*.log", "*.zip", "*.7z")

$argumen = @(
    $Proyek, $LaravelDir, "/E", "/NFL", "/NDL", "/NJH", "/NJS", "/NP", "/R:1", "/W:1",
    "/XD"
) + $PengecualianDir + @("/XF") + $PengecualianBerkas

& robocopy @argumen | Out-Null
if ($LASTEXITCODE -ge 8) { throw "Robocopy gagal menyalin Laravel (kode $LASTEXITCODE)." }

# Buang hal yang tidak boleh ikut ke installer.
Remove-Item -Recurse -Force -ErrorAction SilentlyContinue (Join-Path $LaravelDir "public\storage")
Remove-Item -Recurse -Force -ErrorAction SilentlyContinue (Join-Path $LaravelDir "storage")
Remove-Item -Force -ErrorAction SilentlyContinue (Join-Path $LaravelDir ".env")
Get-ChildItem -Path (Join-Path $LaravelDir "database") -Filter "*.sqlite" -ErrorAction SilentlyContinue | Remove-Item -Force
Get-ChildItem -Path (Join-Path $LaravelDir "bootstrap\cache") -Filter "*.php" -ErrorAction SilentlyContinue | Remove-Item -Force

# Catat daftar aset frontend versi ini. Saat pembaruan, NSIS menimpa berkas
# yang sama tetapi tidak menghapus aset bernama hash dari versi lama. Aplikasi
# memakai daftar ini saat start untuk membuang berkas lama yang tidak terpakai.
$AsetDir = Join-Path $LaravelDir "public\app\assets"
$ManifestAset = Join-Path $LaravelDir "public\app\manifest-aset.json"
if (Test-Path $AsetDir) {
    $DaftarAset = @(Get-ChildItem $AsetDir -File | ForEach-Object { $_.Name })
    $DaftarAset | ConvertTo-Json -Compress | Set-Content -Path $ManifestAset -Encoding UTF8
    Write-Host "Aset frontend tercatat: $($DaftarAset.Count) berkas" -ForegroundColor DarkGray
}

# mPDF memakai font Times untuk tubuh surat, tetapi tetap memerlukan font
# DejaVu sebagai cadangan simbol. Salin hanya berkas itu, bukan seluruh
# ttfonts (~87 MiB berisi font bahasa lain yang tidak dipakai aplikasi).
$FontAsal = Join-Path $Proyek "vendor\mpdf\mpdf\ttfonts"
$FontTujuan = Join-Path $LaravelDir "vendor\mpdf\mpdf\ttfonts"
if (-not (Test-Path (Join-Path $FontAsal "DejaVuSerifCondensed.ttf"))) {
    throw "Font DejaVu mPDF tidak ditemukan di $FontAsal."
}
New-Item -ItemType Directory -Force -Path $FontTujuan | Out-Null
Get-ChildItem $FontAsal -File -Filter "DejaVu*" | Copy-Item -Destination $FontTujuan -Force

# Pengaman SOP ukuran: gagal lebih awal bila berkas besar masuk lagi.
if (Test-Path (Join-Path $LaravelDir "vendor\laravel\pint")) {
    throw "Pint masih ikut terpasang; periksa daftar /XD di skrip ini."
}
$jumlahFont = (Get-ChildItem $FontTujuan -File).Count
if ($jumlahFont -gt 25) {
    throw "Font mPDF melebihi batas SOP (${jumlahFont} berkas); seharusnya hanya DejaVu."
}
$MiBPhp = [math]::Round(((Get-ChildItem $PhpDir -Recurse -File | Measure-Object Length -Sum).Sum / 1MB), 1)
$MiBLaravel = [math]::Round(((Get-ChildItem $LaravelDir -Recurse -File | Measure-Object Length -Sum).Sum / 1MB), 1)
Write-Host "Ukuran paket: PHP $MiBPhp MiB, Laravel+vendor $MiBLaravel MiB" -ForegroundColor DarkGray

Write-Host "== 3/4 Periksa ekstensi wajib ==" -ForegroundColor Cyan
$wajib = @("php_pdo_sqlite.dll", "php_sqlite3.dll", "php_mbstring.dll", "php_openssl.dll",
    "php_fileinfo.dll", "php_zip.dll", "php_gd.dll")
foreach ($dll in $wajib) {
    if (-not (Test-Path (Join-Path $PhpDir "ext\$dll"))) { Write-Warning "Ekstensi $dll tidak ditemukan." }
}
$php = Join-Path $PhpDir "php.exe"
& $php -c (Join-Path $PhpDir "php.ini") -d "extension_dir=$(Join-Path $PhpDir 'ext')" -m |
    Select-String -Pattern "pdo_sqlite|sqlite3|mbstring|openssl|fileinfo|zip|xml|gd" |
    ForEach-Object { $_.Line }

Write-Host "== 4/4 Selesai ==" -ForegroundColor Green
Write-Host "Lanjutkan dengan: npm run tauri build"
