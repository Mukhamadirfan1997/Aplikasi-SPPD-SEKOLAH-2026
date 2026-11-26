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
    Expand-Archive -Path $ZipPhp -DestinationPath $PhpDir -Force

    # Bersihkan berkas pengembangan yang tidak diperlukan.
    Remove-Item -Force -ErrorAction SilentlyContinue (Join-Path $PhpDir "phpdbg.exe")
}

Copy-Item -Force (Join-Path $Tauri "php.ini") (Join-Path $PhpDir "php.ini")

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
    "storage", "tests"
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
