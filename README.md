# SPPD Sekolah

Aplikasi Surat Tugas, SPPD, dan Laporan Perjalanan Dinas untuk sekolah. Backend Laravel 12 + SQLite,
frontend Vue 3 (Vuetify/Sneat), dan pembungkus desktop **Tauri v2** dengan **PHP portable** sebagai sidecar.
Komputer host menjalankan aplikasi Tauri; perangkat lain di jaringan sekolah cukup membuka browser.

## Fitur utama

- Surat Tugas dengan banyak pegawai dan tugas per orang, SPPD kolektif per tujuan, laporan perjalanan.
- Cetak F4/Folio, ekspor **PDF** (mPDF) dan **Word .docx** (PhpWord) dari template yang sama.
- Cadangan satu berkas `.zip` berisi database SQLite, logo/stempel, dan `info.json`; pemulihan dengan
  cadangan otomatis sebelum menimpa data.
- Akses LAN: alamat host ditampilkan di halaman **Pengaturan**, termasuk petunjuk Windows Firewall.
- Data pengguna disimpan di **AppData**, bukan folder instalasi, sehingga aman saat pembaruan/reinstall.

## Kebutuhan pengembangan

- PHP 8.2 x64 dengan ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `zip`, `xml`, `gd`
- Composer, Node.js 20+, Rust (toolchain MSVC) + WebView2 untuk build Tauri
- Windows 10/11 x64 (target installer)

## Menjalankan saat pengembangan

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --force

# Terminal 1 - backend
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 2 - frontend (hot reload)
cd frontend-tauri-vue
npm install
npm run dev
```

Build frontend untuk mode produksi/LAN:

```powershell
cd frontend-tauri-vue
npm run build        # hasil ke ../public/app, disajikan Laravel di /app/
```

## Build installer Windows (Tauri v2)

```powershell
cd frontend-tauri-vue
npm install

# 1) Siapkan PHP portable 8.2.x + salinan Laravel ke src-tauri/resources
npm run siapkan-sidecar

# 2) Build aplikasi + installer NSIS
npm run tauri build
```

Hasil:

```text
frontend-tauri-vue/src-tauri/target/release/sppd-sekolah.exe
frontend-tauri-vue/src-tauri/target/release/bundle/nsis/SPPD Sekolah_1.0.0_x64-setup.exe
```

Catatan build:

- `npm run siapkan-sidecar` mengunduh PHP dari `windows.php.net` (sekali), menyalin `php.ini` produksi,
  membuat sidecar `binaries/php-x86_64-pc-windows-msvc.exe`, lalu menyalin Laravel tanpa `.env`, `storage`,
  dan database pengguna. Folder hasil (`.cache`, `binaries`, `resources`, `target`) tidak di-commit.
- `beforeBuildCommand` pada `tauri.conf.json` menjalankan build frontend lalu menyegarkan salinan Laravel,
  sehingga aset di installer selalu sama dengan kode terbaru.
- Installer memakai mode **currentUser** (tidak perlu hak administrator) dengan bahasa Indonesia.
- Butuh koneksi internet pada build pertama untuk mengunduh PHP dan komponen NSIS.

## Peringatan Windows SmartScreen

Installer v1.0.0 **belum ditandatangani secara digital** (belum memakai sertifikat code signing berbayar).
Karena itu Windows dapat menampilkan layar biru **"Windows protected your PC"** saat installer pertama kali
dijalankan. Ini normal untuk aplikasi yang baru diunduh dan belum dikenal Microsoft, bukan tanda bahwa
berkasnya rusak.

Cara melanjutkan:

1. Klik **More info** / **Informasi selengkapnya**.
2. Periksa nama berkas dan penerbit yang tampil, lalu klik **Run anyway** / **Tetap jalankan**.
3. Bila muncul pertanyaan UAC, pilih **Yes** hanya bila Anda memasang dari berkas yang Anda percaya.

Selalu jalankan installer yang diperoleh langsung dari pembuat aplikasi (guru/TU/panitia), bukan dari
situs tidak dikenal. Bila sekolah ingin menghilangkan peringatan ini, installer perlu ditandatangani dengan
sertifikat code signing dan dibangun ulang.

## Lokasi data saat aplikasi terpasang

```text
%APPDATA%\id.sch.sppd.sekolah\
  .env                  # APP_KEY unik per instalasi, konfigurasi produksi
  .skema                # penanda migrasi terakhir yang sudah dijalankan
  server.json           # port yang dipakai (8000 atau port cadangan)
  database\database.sqlite
  storage\app\public\   # logo & stempel
  storage\app\cadangan\ # cadangan bawaan
  logs\                 # server.log, php-error.log
```

Data ini **tidak dihapus** oleh installer saat memperbarui atau memasang ulang. Hapus manual hanya bila
benar-benar ingin memulai dari nol.

## Cara kerja sidecar

- Saat aplikasi dibuka, Rust menyiapkan `.env` + `APP_KEY`, database kosong, menjalankan `migrate --force`
  bila skema berubah, lalu menyalakan PHP built-in server satu proses di `0.0.0.0:8000`.
- Bila port 8000 terpakai, aplikasi memilih port cadangan (8001-8020), menyimpannya di `server.json`,
  dan menampilkannya di halaman Pengaturan.
- Frontend menunggu `GET /api/ping` sebelum menampilkan halaman masuk (layar "Menyiapkan aplikasi...").
- Saat jendela ditutup, proses PHP dimatikan. Bila aplikasi dipaksa tutup/crash, proses PHP yatim
  dibersihkan otomatis pada start berikutnya.
- Log server ada di `%APPDATA%\id.sch.sppd.sekolah\logs\server.log` dan dapat dibuka dari layar
  "Menyiapkan aplikasi...".

## Akses dari perangkat lain (LAN)

1. Buka aplikasi di komputer host.
2. Saat Windows Firewall bertanya, centang **Jaringan privat** lalu **Izinkan**.
3. Buka **Pengaturan → Alamat API & akses LAN**, salin alamat `http://IP-HOST:PORT`.
4. Di perangkat lain, buka alamat tersebut di browser. Hanya host yang memakai aplikasi Tauri.

## Cadangan dan pemulihan

- **Cadangkan** dari halaman *Cadangan Data*. Berkas `.zip` disimpan ke folder pilihan
  (bawaan `Dokumen\SPPD-Cadangan`) dengan nama `cadangan-sppd_YYYY-MM-DD_HHmm.zip`.
- **Pulihkan** menerima `.zip` buatan aplikasi ini. Sebelum menimpa, aplikasi membuat
  `cadangan-otomatis-sebelum-restore_*.zip`, memvalidasi isi dan versi skema, lalu meminta mulai ulang.
- Cadangan berisi `database.sqlite`, `storage/public/`, dan `info.json` (tanggal, versi aplikasi,
  versi skema).

## Pengujian cepat

```powershell
# backend
php artisan test

# frontend
cd frontend-tauri-vue
npm run build
```

## Lisensi

Kode aplikasi sekolah ini disediakan untuk kebutuhan internal sekolah.
