# PROMPT & PANDUAN PROYEK: Aplikasi SPPD Sekolah

> **Untuk asisten AI (Cursor, Copilot, Windsurf, Cline, dll.):**
> Baca seluruh dokumen ini sebelum menulis kode. Dokumen ini adalah satu-satunya sumber kebenaran (*source of truth*). Jika ada hal yang tidak tercantum, **tanyakan dulu**, jangan berasumsi. Kerjakan **per fase** (lihat Bagian 12) dan berhenti di akhir tiap fase untuk konfirmasi.

---

## 1. Ringkasan Proyek

Aplikasi untuk membuat dokumen **perjalanan dinas** di lingkungan **sekolah negeri (instansi pemerintah)**: Surat Tugas, SPPD (halaman depan dan belakang), dan Laporan Perjalanan Dinas, lalu mencetaknya di kertas **F4/Folio**.

- **Pengguna:** staf Tata Usaha (TU), Bendahara, Kepala Sekolah.
- **Sistem akun:** **1 akun tunggal** (tanpa multi-role/multi-user).
- **Bahasa:** semua label UI, pesan validasi, pesan error, dan komentar kode memakai **Bahasa Indonesia**. Nama tabel/kolom/variabel memakai Bahasa Indonesia sesuai skema di Bagian 5.
- **Prinsip:** sederhana, mudah dipakai staf non-teknis, bekerja tanpa internet, hasil cetak mirip contoh dokumen yang dipakai sekolah (Bagian 8).

## 2. Arsitektur & Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel (versi LTS terbaru), REST API, **Laravel Sanctum** (token) |
| Database | **SQLite** (satu file, tanpa server MySQL) |
| Frontend | Vue 3 (Composition API, `<script setup>`), **Vuetify 3 (tema Sneat)**, Vue Router (hash history), Axios, Vite |
| Desktop | Tauri v2 pada komputer host utama |
| Cetak | **HTML + CSS murni** (`@page`, `@media print`) sebagai tampilan utama |
| Ekspor | **PDF** (mPDF atau Dompdf) dan **Word .docx** (PhpWord), dibuat di backend dari data yang sama (lihat 8.6) |
| Sidecar | PHP portable (CLI) yang dibundel di dalam installer Tauri |

**Topologi:** satu komputer host menjalankan Laravel dan membuka aplikasi Tauri. Perangkat lain di LAN/Wi-Fi sekolah dapat mengakses lewat browser ke `http://IP-HOST:8000` (frontend hasil build disajikan Laravel dari folder `public/`), jadi cukup satu build frontend untuk Tauri dan browser.

### Konfigurasi jaringan (wajib)
- Server Laravel dijalankan oleh **sidecar Tauri** (lihat bagian di bawah), mendengarkan di `0.0.0.0:8000` agar bisa diakses dari LAN.
- Alamat API di frontend **configurable** (`VITE_API_URL` di `.env`, dan bisa diubah dari halaman Pengaturan di aplikasi Tauri). **Dilarang hardcode `localhost`**.
- `config/cors.php`: izinkan origin LAN (`http://192.168.*.*:*`), `tauri://localhost`, dan `http://tauri.localhost`.
- Tauri v2: atur izin akses HTTP ke IP LAN di `src-tauri/capabilities/`.
- Sarankan IP statis untuk komputer host.

### Menjalankan Laravel lewat Sidecar Tauri (KEPUTUSAN FINAL)
Staf TU tidak boleh perlu membuka terminal atau menginstal PHP. Spesifikasi:

1. **Bundel PHP portable** (CLI, Windows x64) beserta folder Laravel di dalam installer Tauri, didaftarkan sebagai `externalBin`/resource di `tauri.conf.json` (nama biner memakai akhiran target triple sesuai aturan Tauri v2). Ekstensi PHP yang wajib aktif: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `zip`, `xml`, `gd`.
2. **Start otomatis:** saat aplikasi Tauri dibuka, jalankan sidecar PHP (lewat plugin shell Tauri v2 dengan izin di `capabilities/`), arahkan ke folder Laravel, mendengarkan di `0.0.0.0:8000`. Gunakan PHP built-in server langsung (satu proses) agar mudah dimatikan; **verifikasi** bahwa tidak ada proses anak yang tertinggal.
3. **Stop otomatis:** matikan sidecar saat jendela aplikasi ditutup (termasuk saat aplikasi crash/dipaksa tutup; cek proses yatim saat start berikutnya).
4. **Health check:** frontend menunggu endpoint `GET /api/ping` merespons sebelum menampilkan halaman login; tampilkan layar "Menyiapkan aplikasi..." dengan pesan error yang jelas bila gagal (misal port 8000 dipakai aplikasi lain, dan beri opsi port cadangan).
5. **Lokasi data:** file `.sqlite`, `storage/`, dan `.env` disimpan di **folder data aplikasi** pengguna (AppData), **bukan** di folder instalasi, supaya data aman saat aplikasi diperbarui/dipasang ulang.
6. **Migrasi otomatis** (`php artisan migrate --force`) dijalankan saat start pertama dan setelah pembaruan aplikasi; buat `APP_KEY` otomatis pada start pertama.
7. **Windows Firewall:** saat pertama kali jalan akan muncul dialog izin jaringan; tambahkan petunjuk di UI untuk memilih **jaringan privat**, dan tampilkan alamat LAN (contoh `http://192.168.1.10:8000`) di halaman Pengaturan agar bisa dibuka dari perangkat lain.
8. Perangkat lain di LAN membuka aplikasi lewat browser ke alamat tersebut (frontend hasil build disajikan dari `public/`). Hanya komputer host yang memakai aplikasi Tauri.

## 3. Aturan Keamanan

- Login dengan Sanctum. Seluruh endpoint **kecuali `POST /api/login`** dilindungi `auth:sanctum`.
- Password di-hash (bcrypt/argon). Akun tunggal dibuat lewat *seeder* + halaman ganti password.
- Batasi percobaan login (*rate limiting*).
- Data pegawai (NIP, golongan) tidak boleh dapat diakses tanpa token.
- Validasi memakai `FormRequest`; response memakai `API Resource`; format error JSON seragam:
  ```json
  { "pesan": "Data tidak valid.", "kesalahan": { "tanggal_kembali": ["Tanggal kembali tidak boleh sebelum tanggal berangkat."] } }
  ```

## 4. Keputusan Desain Utama (jangan diubah tanpa konfirmasi)

1. **Surat Tugas boleh untuk banyak pegawai** (tabel NO, NAMA, NIP, TUGAS). Kolom `tugas` (misal Guru Kelas, Guru PAI, Guru PJOK) disimpan **per pegawai per surat tugas**.
2. **SPPD boleh kolektif** untuk pegawai dengan tempat/tujuan yang sama; jika berbeda, dibuat terpisah per kelompok tujuan (1 pegawai 1 SPPD bila tujuannya sendiri-sendiri). Tombol **"Buat SPPD"** mengelompokkan otomatis (aturan lengkap di Bagian 14.9). Butir "Pengikut" hanya untuk keluarga/pendamping, **bukan** rekan kerja.
3. **Laporan Perjalanan Dinas: satu per Surat Tugas**, dengan banyak penandatangan (semua pegawai yang ditugaskan).
4. **Nomor Surat Tugas diinput manual dan bebas** (`nomor_surat_tugas`), karena format tiap dinas berbeda. Nomor SPPD, Lembar ke, dan Kode No adalah **nilai turunan** yang dihitung terpusat oleh `SppdDataTurunan` saat ditampilkan/dicetak/diekspor; tidak ditulis duplikat di Blade, controller, maupun `EksporWord`. Nomor SPPD = nomor Surat Tugas **tanpa akhiran**; Lembar ke = urutan tujuan; Kode No = Kode No manual pada Surat Tugas. Pengguna dapat mengubah nilai turunan lewat override, lalu mengembalikannya ke nilai otomatis (lihat 14.10).
5. **Biaya/kuitansi DITUNDA.** Saat ini belum dibutuhkan. Tabel `sppd_biaya` boleh dibuat di migrasi supaya siap dikembangkan, tetapi **jangan membuat UI biaya, kuitansi, atau endpoint biaya** pada fase awal (lihat fase 10 sebagai opsional). Cetakan SPPD tidak menampilkan biaya.
6. **Perjalanan 1 hari maupun beberapa hari.** Tanggal pelaksanaan berupa rentang (`tanggal_pelaksanaan` s/d `tanggal_selesai`), lama perjalanan dan tampilan tanggal mengikuti rentang itu (aturan di Bagian 6 dan 8).
7. **Ekspor PDF dan Word dibutuhkan**, di samping cetak langsung (Bagian 8.6).
8. **Elemen tambahan dari dinas belum diketahui** (stempel, kode nomor, lembar ke, paraf). Jadikan semuanya **opsional dan dapat diisi/dikosongkan** (Bagian 5 dan 8), jangan dihilangkan dari tata letak.
9. **Teks hukum dan butir opsional dapat diatur**, jangan di-hardcode: teks "PERHATIAN" di SPPD belakang, serta tampil/sembunyi baris "Gaji Pokok" dan "Tingkat menurut perjalanan dinas".
10. **Backup/restore:** salin file `.sqlite` (tombol "Cadangkan data" dan "Pulihkan data"), simpan otomatis ke folder pilihan pengguna.

## 5. Skema Database

Gunakan migrasi Laravel. Semua tabel memakai `id`, `created_at`, `updated_at`.

### `users`
Akun tunggal: `nama`, `username` (unik), `password`.

### `sekolah_settings` (satu baris)
| Kolom | Keterangan |
|---|---|
| `nama_pemda` | contoh: PEMERINTAH KABUPATEN PASURUAN |
| `nama_dinas` | contoh: DINAS PENDIDIKAN |
| `nama_sekolah` | contoh: SDN PATUGURAN I REJOSO |
| `alamat`, `email`, `telepon` | untuk kop surat |
| `kecamatan`, `kabupaten` | dipakai di kalimat "DARI" |
| `kota_penandatanganan` | contoh: Rejoso (untuk "Rejoso, 18 April 2026") |
| `tempat_dikeluarkan` | untuk SPPD ("Dikeluarkan di ...") |
| `logo_path` | lambang/logo untuk kop |
| `stempel_path` | gambar stempel (opsional, transparan PNG) |
| `tampilkan_stempel`, `tampilkan_paraf`, `tampilkan_lembar_kode` | boolean; elemen tambahan dinas yang belum pasti, default mati |
| `kepala_sekolah_nama`, `kepala_sekolah_nip` | penandatangan |
| `bendahara_nama`, `bendahara_nip` | opsional |
| `tembusan_default` | contoh: Kepala Koordinator Pendidikan Kecamatan Rejoso |
| `teks_perhatian_sppd` | teks "PERHATIAN" SPPD belakang (dapat diedit) |
| `tampilkan_gaji_pokok`, `tampilkan_tingkat_biaya` | boolean |

### `pegawai`
`nama` (teks bebas, termasuk gelar; **jangan format/ubah otomatis**), `nip`, `pangkat_golongan` (contoh: Penata Muda Tk. I, III/b), `jabatan` (contoh: Guru), `gaji_pokok` (nullable), `tingkat_biaya` (nullable), `aktif` (boolean).

### `surat_tugas`
`nomor_surat_tugas` (teks bebas), `tanggal_surat`, `maksud` (judul kegiatan, contoh: "Sosialisasi SINDARA"), `hari`, `tanggal_pelaksanaan`, `tanggal_selesai` (nullable, untuk lebih dari 1 hari), `jam` (contoh: "09.00 s/d selesai"), `tempat`, `tembusan` (teks), `pejabat_tujuan_nama`, `pejabat_tujuan_nip` (penandatangan "Tiba di" pada SPPD belakang), `status` (`draf` | `final`).

### `surat_tugas_pegawai` (pivot)
`surat_tugas_id`, `pegawai_id`, `tugas` (teks, contoh: Guru Kelas), `tempat_tujuan` (nullable; kolom lama, kosong = pakai `surat_tugas.tempat`), `urutan` (integer), `surat_tugas_tujuan_id` (nullable, tautan ke baris tujuan Surat Tugas). Unik pada (`surat_tugas_id`, `pegawai_id`). Kolom lama **tidak dihapus** agar cadangan sebelum Fase 9b tetap dapat dipulihkan.

### `tujuan` (master Tempat Tujuan; Fase 9b)
`nama_tempat` (unik abaikan huruf/spasi, cari juga lewat `Tujuan::cariNama`), `alamat`, `pejabat_nama`, `pejabat_nip`, `pejabat_jabatan`, `aktif` (boolean). Master hanya dipakai sebagai **sumber saat mengisi** Surat Tugas; setelah tersimpan, dokumen memakai salinan (snapshot) sehingga perubahan/hapus master tidak mengubah arsip.

### `surat_tugas_tujuan` (tujuan dalam satu Surat Tugas; Fase 9b)
`surat_tugas_id`, `tujuan_id` (nullable; master boleh dihapus), `nama_tempat`, `pejabat_nama`, `pejabat_nip`, `pejabat_jabatan` (snapshot), `urutan`. Satu Surat Tugas dapat memiliki banyak baris tujuan.

### `sppd` (satu baris per SPPD/tujuan; boleh kolektif, lihat 14.10)
`surat_tugas_id`, `surat_tugas_tujuan_id` (nullable), `pegawai_id` (pegawai utama, kompatibilitas cetak), `nomor_sppd`, `lembar_ke`, `kode_no`, `alat_angkut` (contoh: Sepeda Motor), `tempat_berangkat`, `tempat_tujuan`, `tanggal_berangkat`, `tanggal_kembali`, `lama_perjalanan_hari` (dihitung backend), `instansi_beban` (contoh: SDN PATUGURAN I REJOSO), `mata_anggaran` (contoh: BOSP), `keterangan_lain`, `tempat_dikeluarkan`, `tanggal_dikeluarkan`, `tembusan_sppd` (teks, tiga baris). Kolom yang kini menjadi turunan dibuat **nullable**: kosong berarti pakai nilai dari Surat Tugas; Terbilang/Hari serta format tanggal tetap dihitung oleh layanan. Relasi pegawai tambahan disimpan di `sppd_pegawai`.

### `sppd_pengikut` (opsional)
`sppd_id`, `nama`, `umur`, `hubungan_keterangan`.

### `sppd_biaya` (opsional, baris dinamis)
`sppd_id`, `uraian`, `qty`, `satuan`, `harga_satuan`, `jumlah`, `is_riil` (boolean), `keterangan`.

### `laporan_perjalanan` (satu per surat tugas)
`surat_tugas_id` (unik), `dasar_surat` (default: "Surat Tugas Kepala {nama sekolah}"), `maksud_tujuan`, `waktu_pelaksanaan`, `daerah_tujuan`, `hadir_dalam_pertemuan`, `petunjuk_arahan`, `masalah_temuan`, `saran_tindakan`, `lain_lain`, `tanggal_laporan`.

## 6. Aturan Bisnis & Validasi

- `tanggal_kembali` tidak boleh sebelum `tanggal_berangkat`.
- `lama_perjalanan_hari` = selisih hari + 1, **dihitung di backend**. Tampilkan dengan terbilang: "1 (satu) Hari", "3 (tiga) Hari".
- **Perjalanan multi-hari:** jika `tanggal_selesai` kosong atau sama dengan `tanggal_pelaksanaan`, perlakukan sebagai 1 hari dan tampilkan satu tanggal ("18 April 2026"). Jika lebih dari 1 hari, tampilkan rentang: "18 s/d 20 April 2026" (bulan sama), "30 April s/d 2 Mei 2026" (bulan beda), dan tahun ditulis di akhir. Kolom "Hari" di Surat Tugas menjadi rentang hari ("Sabtu s/d Senin"). `tanggal_berangkat` dan `tanggal_kembali` di SPPD otomatis terisi dari rentang ini tetapi tetap dapat diubah.
- `tanggal_selesai` tidak boleh sebelum `tanggal_pelaksanaan`.
- `jumlah = qty × harga_satuan` **dihitung ulang di backend**; jangan percaya nilai dari frontend. Total biaya = jumlah semua baris.
- Fungsi **terbilang rupiah** (untuk kuitansi) dan **terbilang angka** (lama hari).
- Format tanggal Indonesia: `18 April 2026` (nama bulan Indonesia, tanpa nol di depan hari).
- NIP: izinkan 18 digit; tampilkan apa adanya, **jangan** menambah spasi/format.
- Satu pegawai tidak boleh dobel pada satu Surat Tugas.
- Surat Tugas berstatus `final` tidak dapat diubah, kecuali dikembalikan ke `draf` secara eksplisit.
- Menghapus Surat Tugas ikut menghapus SPPD, biaya, pengikut, dan laporannya (dengan dialog konfirmasi).
- Saat "Buat SPPD" ditekan: buat **satu SPPD per tujuan** yang memiliki pegawai (lihat 14.10). Tujuan sama → satu SPPD kolektif; tujuan berbeda → SPPD terpisah. Nilai awal diambil dari Surat Tugas (tempat berangkat = nama sekolah, tempat tujuan = tujuan, tanggal berangkat/kembali = rentang pelaksanaan, lama hari = selisih + 1, instansi beban = nama sekolah, mata anggaran = `BOSP`, alat angkut = `Sepeda Motor`). Jika sudah ada, jangan dobel; kembalikan `409` dengan jumlah yang sudah ada, dan sediakan `perbarui` untuk menyegarkan nilai turunan. **Jangan pernah menghapus** SPPD/laporan yang sudah ada.
- **Sumber nilai tunggal (Fase 9b):** `SppdDataTurunan` dan `LaporanDataTurunan` menghitung nilai efektif (`override ?? turunan`), flag override, nilai override mentah, dan peringatan. Blade cetak, `EksporWord`, dan API **wajib** memakai layanan itu; dilarang menghitung ulang di tempat lain. Perubahan Surat Tugas otomatis tercermin di SPPD/Laporan yang tidak di-override; frontend memberi peringatan "SPPD/Laporan ikut berubah."
- Nama master `tujuan` unik (abaikan huruf besar/kecil dan spasi). Impor Excel/CSV mencatat baris valid, duplikat (diperbarui), dan gagal beserta alasannya. Perubahan atau penghapusan master **tidak mengubah** snapshot pada Surat Tugas/SPPD/Laporan.

## 7. Endpoint API (prefiks `/api`)

| Metode | Endpoint | Keterangan |
|---|---|---|
| POST | `/login`, `/logout` | autentikasi |
| POST | `/ganti-password` | ganti password akun |
| GET/PUT | `/pengaturan-sekolah` | satu baris pengaturan |
| POST | `/pengaturan-sekolah/logo` | unggah logo |
| apiResource | `/pegawai` | CRUD pegawai, dengan pencarian `?q=` |
| apiResource | `/tujuan` | CRUD master Tempat Tujuan (Fase 9b) |
| GET | `/tujuan/template?format=xlsx\|csv` | unduh template impor |
| POST | `/tujuan/import` | impor Excel/CSV, ringkasan valid/duplikat/gagal |
| apiResource | `/surat-tugas` | CRUD, termasuk daftar tujuan + pegawai dan tugas per pegawai |
| POST | `/surat-tugas/{id}/buat-sppd` | membuat SPPD per tujuan; `409` bila semua sudah ada, `perbarui` untuk menyegarkan |
| apiResource | `/sppd` | CRUD SPPD (+ pengikut + biaya) |
| GET/PUT | `/surat-tugas/{id}/laporan` | laporan perjalanan |
| GET | `/surat-tugas/{id}/cetak` | data lengkap untuk halaman cetak |
| GET | `/surat-tugas/{id}/ekspor/pdf?dokumen=surat_tugas,sppd,laporan` | unduh PDF (pilih dokumen) |
| GET | `/surat-tugas/{id}/ekspor/docx?dokumen=surat_tugas,sppd,laporan` | unduh Word .docx (pilih dokumen) |
| GET | `/ping` | health check untuk sidecar (tanpa auth) |
| GET/POST | `/backup` | cadangkan ke `.zip` (GET = unduh, POST `{folder}` = simpan ke folder) |
| GET | `/backup/daftar` | daftar cadangan di folder bawaan/pilihan |
| POST | `/restore` | pulihkan `.zip` (multipart `file`) dengan cadangan otomatis |
| GET | `/server-info` | alamat lokal/LAN host + catatan firewall |

Daftar memakai paginasi dan pencarian. Gunakan `FormRequest` dan `API Resource` pada semua endpoint.

## 8. Dokumen Cetak (HTML + CSS murni)

**Aturan umum:**
- `@page { size: 215mm 330mm; margin: 15mm 15mm 15mm 20mm; }` (F4/Folio).
- Font **Times New Roman / serif**, ukuran 11 sampai 12pt. Sembunyikan semua elemen UI saat cetak (`@media print`).
- Tiap dokumen diakhiri `page-break-after: always`. Hindari tabel terpotong di tengah baris (`break-inside: avoid`).
- **Kop surat** (dipakai Surat Tugas, SPPD depan, Laporan): logo di kiri; di tengah tiga baris teks tebal rata tengah (`nama_pemda`, `nama_dinas`, `nama_sekolah`), lalu baris kecil "Alamat : ... Email : ..."; di bawahnya garis ganda (tebal-tipis).
- Tombol "Cetak" memanggil `window.print()`. Sediakan pratinjau sebelum cetak dan pilihan dokumen yang ingin dicetak (Surat Tugas / SPPD / Laporan / semua).
- **Elemen opsional dinas (belum pasti):** stempel (gambar di atas tanda tangan, tampil bila `tampilkan_stempel`), paraf (kotak kecil di blok tanda tangan), serta isian "Lembar ke", "Kode No" di SPPD. Semuanya tidak dihapus dari tata letak, hanya diaktifkan/dimatikan di pengaturan; bila mati, ruang kosong dibiarkan supaya bisa diisi tangan.

### 8.1 Surat Tugas
```
[KOP]
        S U R A T   T U G A S          (huruf spasi lebar, garis bawah)
   Nomor : {nomor_surat_tugas}

I.  DARI
    Kepala Sekolah {nama_sekolah} Kecamatan {kecamatan} Kabupaten {kabupaten}.
II. MENUGASKAN
    Kepada
    [Tabel berbingkai: NO | NAMA | NIP | TUGAS]   (satu baris per pegawai, urut `urutan`)
III. ISI TUGAS :
    {maksud}  pada :
    Hari    : {hari}
    Tanggal : {tanggal_pelaksanaan}
    Jam     : {jam}
    Tempat  : {tempat}
IV. Demikian Surat Tugas ini dibuat agar dilaksanakan dengan sebaik-sebaiknya.

                              {kota_penandatanganan}, {tanggal_surat}
                              Kepala {nama_sekolah}
                              Kecamatan {kecamatan}
                              (ruang tanda tangan)
                              NAMA KEPALA (tebal, garis bawah)
                              NIP.{nip}

Tembusan disampaikan kepada :
 {tembusan}
```
> Fase 9b: butir II dapat memuat beberapa tujuan; **Tempat** dan pejabat tujuan diambil dari baris `surat_tugas_tujuan`, bukan lagi hanya dari kolom lama `tempat`/`pejabat_tujuan_*`.

### 8.2 SPPD Halaman Depan (satu per SPPD; boleh kolektif, lihat 14.10)
```
[KOP]
                                   Lembar ke : ........
                                   Kode No   : ........
                                   Nomor     : {nomor_sppd}
        SURAT PERINTAH PERJALANAN DINAS        (tebal, garis tebal di bawah)

[Tabel berbingkai dua kolom + kolom nomor butir]
1  Pejabat berwenang yang memberi perintah | {nama kepala sekolah}
2  Nama pegawai yang diperintahkan         | {nama pegawai}   (satu atau beberapa pegawai kolektif; bila >1 diberi nomor)
3  a. Pangkat           | {pangkat_golongan}
   b. Jabatan           | {jabatan}
   c. Gaji Pokok        | {gaji_pokok}        (tampil jika diaktifkan)
   d. Tingkat menurut perjalanan dinas | {tingkat_biaya}  (tampil jika diaktifkan)
4  Maksud perjalanan    | {maksud}
5  Alat angkutan yang dipergunakan | {alat_angkut}
6  a. Tempat berangkat  | {tempat_berangkat}
   b. Tempat tujuan     | {tempat_tujuan}
7  a. Lama perjalanan dinas | {lama} (terbilang) Hari
   b. Tanggal berangkat | {tanggal_berangkat}
   c. Tanggal harus kembali | {tanggal_kembali}
8  Pengikut | Nama | umur | Hubungan keluarga/keterangan
   (baris 1..n dari `sppd_pengikut`; jika kosong tampilkan 2 baris titik-titik)
9  Pembebanan anggaran
   1. Instansi        | a. {instansi_beban}
   2. Mata anggaran   | b. {mata_anggaran}
10 Keterangan lain    | {keterangan_lain}

Tembusan Disampaikan kepada Yth.        Dikeluarkan di {tempat_dikeluarkan}
 1. ....................                Pada tanggal {tanggal_dikeluarkan}
 2. ....................                Kepala {nama_sekolah}
 3. ....................                (ruang tanda tangan)
                                        NAMA KEPALA (tebal, garis bawah)
                                        NIP.{nip}
```

> Fase 9b: **Nomor** = nomor Surat Tugas tanpa akhiran `-1`/`-2`; **Lembar ke** = urutan tujuan; **Kode No** = Kode No manual Surat Tugas. Ketiganya diambil dari `SppdDataTurunan` (nilai efektif `override ?? turunan`), termasuk saat Lembar ke/Kode No disembunyikan oleh `tampilkan_lembar_kode`.

### 8.3 SPPD Halaman Belakang (satu per SPPD; boleh kolektif, lihat 14.10)
Tabel bernomor Romawi I sampai VII:
```
I   Berangkat dari : {tempat_berangkat} (tempat kedudukan)     | Ke : {tempat_tujuan}
    Pada tanggal   : {tanggal_berangkat}
    Kepala Sekolah / Pejabat yang memberi perintah  (nama + NIP kepala sekolah)
II  Tiba di : {tempat_tujuan}          | Berangkat dari : {tempat_tujuan}
    Pada tanggal : {tanggal}           | Ke : {tempat_berangkat}
    Pada tanggal : {tanggal}
    Kepala Sekolah tujuan (nama + NIP dari `pejabat_tujuan_*`)   | (tanda tangan yang sama)
III Tiba di / Berangkat dari / Ke / Pada tanggal   (dikosongkan untuk diisi tangan)
IV  Tiba di / Berangkat dari / Ke / Pada tanggal   (dikosongkan untuk diisi tangan)
V   Tiba kembali di : {tempat_berangkat} (tempat kedudukan)
    Pada tanggal : {tanggal_kembali}
    Telah diperiksa dengan keterangan bahwa perjalanan tersebut di atas benar dilakukan
    atas perintah dan semata-mata untuk kepentingan jabatan dalam waktu yang
    sesingkat-singkatnya.
    Pejabat yang memberi perintah (nama + NIP kepala sekolah)
VI  Catatan lain-lain
VII PERHATIAN : {teks_perhatian_sppd}
```
> Teks "PERHATIAN" di contoh asli mengutip SK Direksi tahun 1988 (format lama). Karena itu dibuat **dapat diedit** di pengaturan, jangan ditulis tetap.

> Fase 9b: butir II memakai `pejabat_jabatan` dari baris `surat_tugas_tujuan`; nama pejabat kosong ditampilkan sebagai titik-titik agar bisa diisi tangan. Butir I–V berasal dari `SppdDataTurunan`.

### 8.4 Laporan Perjalanan Dinas (satu per Surat Tugas)
```
[KOP]
        LAPORAN PERJALANAN DINAS
I    DASAR SURAT DARI                  : {dasar_surat}
II   MAKSUD DAN TUJUAN                 : {maksud_tujuan}
III  WAKTU PELAKSANAAN                 : {waktu_pelaksanaan}
IV   NAMA PETUGAS                      : {daftar nama pegawai yang ditugaskan}
V    DAERAH TUJUAN / INSTANSI YANG DIKUNJUNGI : {daerah_tujuan}
VI   HADIR DALAM PERTEMUAN             : {hadir_dalam_pertemuan}
VII  PETUNJUK / ARAH YANG DIBERIKAN    : {petunjuk_arahan}
VIII MASALAH TEMUAN                    : {masalah_temuan}
IX   SARAN TINDAKAN                    : {saran_tindakan}
X    LAIN-LAIN                         : {lain_lain}

                                   {kota_penandatanganan}, {tanggal_laporan}
                                   PELAPOR
   (satu blok per pegawai: NAMA, NIP.{nip}, dan "(....................)" untuk paraf/tanda tangan,
    disusun dua kolom agar hemat halaman dan boleh lanjut ke halaman berikutnya)
```
> Catatan: pada contoh asli butir IV "Nama Petugas" terisi nama kepala sekolah, itu keliru. Di aplikasi, butir IV berisi **pegawai yang ditugaskan**.

> Fase 9b: butir I, II, III, dan V adalah nilai turunan dari Surat Tugas lewat `LaporanDataTurunan` (read-only di UI). Butir VI–X berupa narasi pengguna. Override pada I–II dan V dapat dikembalikan ke nilai Surat Tugas. **Tidak** ditambahkan butir "Berdasarkan Surat Tugas Nomor ..." maupun `tampilkan_dasar_surat_tugas`.

### 8.5 Kuitansi / Rincian Biaya (DITUNDA, belum dibutuhkan)
> **Jangan dibuat pada fase awal.** Bagian ini hanya catatan untuk pengembangan lanjutan (fase 10): tabel uraian, qty, satuan, harga satuan, jumlah, penanda **riil**, total, kalimat terbilang rupiah, dan tanda tangan penerima, bendahara, dan kepala sekolah.

### 8.6 Ekspor PDF dan Word
Cetak langsung (HTML/CSS di Bagian 8) tetap menjadi tampilan utama. Ekspor dibuat di backend:

- **Sumber tata letak tunggal:** buat template **Blade** untuk tiap dokumen di `resources/views/cetak/` (surat tugas, sppd depan, sppd belakang, laporan, partial kop). Template yang sama dipakai untuk pratinjau/cetak di browser dan untuk PDF, agar tampilan tidak bercabang. Jangan menulis tata letak dua kali.
- **PDF:** render Blade ke PDF dengan **mPDF** (lebih baik untuk tabel dan font serif) atau Dompdf; kertas F4 (`215mm x 330mm`), margin sama dengan CSS cetak. Gunakan CSS sederhana yang didukung library (tabel, border, `page-break-after`), hindari flexbox/grid pada template ekspor.
- **Word (.docx):** buat dengan **PhpWord** dari data yang sama (bukan konversi HTML mentah), supaya hasilnya bisa diedit rapi: kop (gambar logo + teks), tabel berbingkai, tanda tangan, ukuran halaman F4. Satu berkas .docx dapat memuat beberapa dokumen dengan pemisah halaman.
- **Pilihan ekspor:** pengguna memilih dokumen (Surat Tugas / SPPD semua pegawai / Laporan / semua) dan format (PDF atau Word). Nama berkas: `Surat-Tugas_{maksud}_{tanggal}.pdf`, `SPPD_{nama-pegawai}_{tanggal}.docx`, dan seterusnya.
- **Simpan berkas di aplikasi Tauri:** gunakan dialog "Simpan sebagai" bawaan Tauri; di browser LAN, unduhan biasa.
- **Kejujuran hasil:** tata letak Word tidak akan 100% sama dengan PDF/cetak. Tulis di UI catatan singkat bahwa hasil Word dapat sedikit berbeda dan bisa disesuaikan manual.
- Tambahkan ekstensi `zip`, `xml`, `gd`, `mbstring` pada PHP portable sidecar (sudah tercantum di Bagian 2).

## 9. Antarmuka (Vue 3)

Halaman: **Login**, **Dashboard** (ringkasan jumlah + panel **Data Terbaru**; panel pratinjau iframe sudah dihapus),
**Pegawai** (CRUD + cari), **Surat Tugas** (daftar, buat/ubah, pilih banyak pegawai + isi tugas masing-masing,
tombol "Buat SPPD", "Cetak", "Ekspor PDF", "Ekspor Word"), **SPPD** (daftar per Surat Tugas, ubah kolektif,
pengikut, cetak), **Laporan** (isi + cetak), **Pengaturan Sekolah** (kop, pejabat, teks default, logo, stempel,
alamat LAN + petunjuk firewall), **Cadangan Data** (cadangkan, pulihkan, daftar, pengingat 7 hari).

Pada instalasi baru, halaman Login menampilkan peringatan **"Daftarkan akun sekarang di komputer ini."**
sebelum formulir pendaftaran akun pertama.

Panduan UI: kerangka aplikasi memakai **dashboard sidebar modern** dari template **Sneat** (Vuetify 3) — sidebar kiri
`fixed` (tidak ikut scroll) dengan ikon + menu aktif, header judul dengan **dropdown akun/Keluar di kanan atas**, konten
di area utama yang dapat discroll sendiri; drawer pada layar kecil. Halaman masuk/daftar tanpa sidebar. **Responsif
mobile-first** dengan grid Vuetify (`VRow`/`VCol cols="12" sm="6" md="4"`): tabel (`d-none d-md-block`, dibungkus
`overflow-x-auto`) berubah menjadi kartu (`d-md-none`) di layar hp. Formulir ringkas dengan label jelas, pesan validasi
per kolom dalam Bahasa Indonesia, tombol simpan yang menunjukkan status memuat, dialog konfirmasi untuk hapus, tampilan
nyaman di layar laptop sekolah (1366×768) maupun ponsel. Warna utama tema diubah ke hijau teal `#0F766E`.

Halaman **Tempat Tujuan** (Fase 9b) mengelola master dengan pencarian, tambah/ubah, nonaktifkan/aktifkan, hapus, unduh template, dan impor Excel/CSV. Form **Surat Tugas** memiliki bagian Tujuan (banyak baris, pilih master atau tulis sendiri) dan pilihan tujuan per pegawai. Form **SPPD** menampilkan nilai turunan bersifat read-only dengan tombol "Ubah di Surat Tugas", serta override opsional yang dapat dikembalikan ke nilai otomatis. Form **Laporan** menampilkan butir I–III dan V sebagai nilai turunan, dengan opsi "Ubah manual" / "Kembali ke Surat Tugas".

**Perapian UI (sesudah Fase 9b):** keempat halaman daftar (Surat Tugas, SPPD, Pegawai, Tempat Tujuan)
memakai satu komponen `src/components/AksiBaris.vue`. Aksi utama berupa tombol ikon dengan tooltip dan
`aria-label`; aksi lain masuk menu titik tiga. **Hapus** hanya ada di menu, selalu meminta konfirmasi
yang menyebut nama/nomor data dan dampaknya, dengan tombol **Batal** sebagai fokus awal. Kolom aksi
tidak membungkus (lebar ±160px) dan dipakai ulang di kartu layar hp.

**Palet warna:** teal `#0F766E` tetap sebagai `primary` (hover `#115E59`, tonal `#CCFBF1`), ditambah
aksen emas `#D4A017` yang tampil hemat pada pin lambang logo — bukan tombol utama. Latar
`#F6F8FA`, kartu `#FFFFFF`, teks `#1F2937`/`#475569`, `success #2E7D32`, `info #0284C7`,
`warning #F59E0B` (teks gelap), `error #DC2626`. Tema gelap memakai teal terang `#14B8A6`/`#2DD4BF`
di atas permukaan `#1E293B`. Semua warna diambil dari variabel tema Vuetify; tidak ada hex di komponen.

**Logo aplikasi:** `Logo/sppd-logo.svg` dipakai di kop sidebar dan halaman Login, `Logo/favicon.svg`
disalin ke `public/favicon.svg`, dan seluruh ikon Tauri/installer dibuat dari
`Logo/sppd-logo-1024.png`. Lambang daerah/logo sekolah tetap menjadi unggahan Pengaturan Sekolah
untuk kop surat, bukan logo aplikasi.

## 10. Struktur Folder

```text
sppd-sekolah/
├── backend-laravel/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── SekolahSettingController.php
│   │   │   │   ├── PegawaiController.php
│   │   │   │   ├── SuratTugasController.php
│   │   │   │   ├── SppdController.php
│   │   │   │   ├── LaporanPerjalananController.php
│   │   │   │   ├── BackupController.php
│   │   │   │   └── ExportController.php        # ekspor PDF & Word
│   │   │   ├── Requests/
│   │   │   └── Resources/
│   │   ├── Models/
│   │   │   ├── SekolahSetting.php
│   │   │   ├── Pegawai.php
│   │   │   ├── SuratTugas.php
│   │   │   ├── Sppd.php
│   │   │   ├── SppdPengikut.php
│   │   │   ├── SppdBiaya.php                 # ditunda, belum dipakai
│   │   │   └── LaporanPerjalanan.php
│   │   └── Support/Terbilang.php        # terbilang angka & rupiah, tanggal Indonesia
│   ├── config/cors.php
│   ├── resources/views/cetak/           # template Blade: kop, surat tugas, sppd depan/belakang, laporan
│   ├── database/{migrations,seeders}/
│   └── routes/api.php
└── frontend-tauri-vue/
    ├── src-tauri/
    │   ├── capabilities/
    │   ├── binaries/                    # PHP portable (sidecar)
    │   └── tauri.conf.json
    └── src/
        ├── services/api.js
        ├── router/index.js
        ├── stores/                      # Pinia (opsional)
        ├── utils/                       # format tanggal, terbilang
        ├── components/
        │   ├── PilihPegawaiTugas.vue    # pilih banyak pegawai + kolom tugas
        │   ├── SppdForm.vue
        │   ├── BiayaDinamis.vue              # ditunda (fase 11), jangan dibuat dulu
        │   ├── KopSurat.vue
        │   ├── PrintSuratTugas.vue
        │   ├── PrintSppdDepan.vue
        │   ├── PrintSppdBelakang.vue
        │   └── PrintLaporan.vue
        ├── views/
        │   ├── LoginView.vue
        │   ├── DashboardView.vue
        │   ├── PegawaiView.vue
        │   ├── SuratTugasView.vue
        │   ├── SppdView.vue
        │   ├── LaporanView.vue
        │   ├── PengaturanSekolahView.vue
        │   └── CadanganView.vue
        └── App.vue
```

## 11. Konvensi Kode

- Laravel: controller tipis, validasi di `FormRequest`, response lewat `API Resource`, logika hitung di model/service. Gunakan transaksi database saat membuat banyak SPPD sekaligus.
- Vue: Composition API + `<script setup>`, satu komponen satu tanggung jawab, pemanggilan API hanya lewat `services/api.js` (interceptor menyisipkan token dan menangani 401 dengan kembali ke Login).
- Komentar dan pesan dalam Bahasa Indonesia. Tidak ada kunci rahasia di dalam kode; gunakan `.env`.
- Sediakan *seeder* data contoh (1 sekolah, 8 pegawai, 1 surat tugas) agar tampilan cetak bisa langsung diuji dengan data seperti contoh dokumen.

## 12. Tahapan Kerja (kerjakan berurutan, konfirmasi di akhir tiap fase)

1. **Fondasi:** inisialisasi Laravel + SQLite, migrasi, model, relasi, seeder data contoh.
2. **API & auth:** Sanctum, login/ganti password, CORS, semua endpoint (Bagian 7), validasi, `Terbilang`, hitung lama hari.
3. **Pengaturan & Pegawai:** halaman Login, Pengaturan Sekolah (termasuk logo), CRUD Pegawai.
4. **Surat Tugas:** form dengan pilih banyak pegawai + tugas per orang, daftar, status draf/final.
5. **SPPD:** tombol "Buat SPPD" kolektif per kelompok tujuan (14.9), form pegawai + pengikut (tanpa UI biaya).
6. **Laporan perjalanan.**
7. **Tampilan cetak:** template Blade + komponen `KopSurat`, Surat Tugas, SPPD depan, SPPD belakang, Laporan; uji di F4 lewat pratinjau cetak, untuk perjalanan 1 hari dan multi-hari.
8. **Ekspor PDF dan Word** (mPDF/Dompdf dan PhpWord) dari template yang sama, dengan dialog pilihan dokumen dan format.
9. **Backup/restore** dan **pembungkus Tauri dengan sidecar** (bundel PHP portable, start/stop otomatis, health check, data di folder AppData, izin LAN, build installer Windows).
10. **Pengujian akhir:** skenario 1 Surat Tugas dengan 8 pegawai menghasilkan 1 Surat Tugas, 8 SPPD (depan+belakang), dan 1 Laporan yang tercetak rapi di F4 serta bisa diekspor ke PDF dan Word; uji juga perjalanan 3 hari, uji dari komputer lain di LAN, dan uji install bersih di komputer tanpa PHP.
11. **(Opsional, nanti)** Rincian biaya dan kuitansi (Bagian 8.5), hanya bila diminta pemilik proyek.

## 13. Keputusan yang Sudah Diambil dan yang Masih Terbuka

**Sudah diputuskan:**
- Laravel dijalankan lewat **sidecar Tauri** (Bagian 2).
- Perjalanan bisa **1 hari atau beberapa hari** (Bagian 6 dan 8).
- **Kuitansi dan rincian biaya ditunda**, belum dibutuhkan (Bagian 4 butir 5, Bagian 8.5).
- **Ekspor PDF dan Word dibutuhkan** selain cetak (Bagian 8.6).
- **Stempel, paraf, kode nomor, dan "Lembar ke" bersifat OPSIONAL, default MATI, dan keputusan ini FINAL
  untuk v1.0.0.** Tempatnya tetap disediakan di tata letak agar dapat diisi tangan; pengguna dapat
  mengaktifkannya di Pengaturan Sekolah bila dinas menghendaki. Tidak ada lagi keputusan terbuka mengenai
  keempat elemen ini.

**Masih terbuka (jangan berasumsi, buat opsional/dapat diatur):**
- Tidak ada keputusan yang menghambat rilis v1.0.0. Pertanyaan tentang kuitansi/rincian biaya tetap ditunda
  seperti tercatat di Bagian 4 butir 5 dan Bagian 8.5.

---

## 14. Perubahan yang Disetujui Pengguna (menimpa bagian sebelumnya)

Keputusan berikut diberikan pengguna saat implementasi dan **berlaku sebagai bagian dari sumber kebenaran**.

### 14.1 Struktur folder
Backend Laravel berada **langsung di folder kerja proyek** (folder induk `SPPD-APP`), bukan di `backend-laravel/`.
Bagian 10 tetap dipakai untuk struktur di dalam backend; frontend Tauri/Vue ditempatkan di `frontend-tauri-vue/` di dalam folder proyek yang sama.

### 14.2 Versi Laravel
Lingkungan pengembangan memakai PHP 8.2.12, sehingga dipakai **Laravel 12 LTS** (Laravel 13 mensyaratkan PHP ^8.3).
Jika PHP nanti di-upgrade, evaluasi ulang tanpa mengubah fitur.

### 14.3 Data awal harus kosong
- `DatabaseSeeder` **tidak mengisi data apa pun**, termasuk akun admin.
- Data contoh (1 sekolah, 8 pegawai, 1 surat tugas beserta SPPD dan laporannya) dipindah ke `ContohDataSeeder`
  dan hanya dijalankan manual: `php artisan db:seed --class=ContohDataSeeder`.
- Saat aplikasi pertama dipakai pengguna lain, kondisinya benar-benar kosong: belum ada akun, pegawai, maupun surat.

### 14.4 Registrasi akun pertama (first-run)
- Akun tetap **tunggal** (Bagian 1 dan 4 tidak berubah).
- Endpoint baru `POST /api/register` hanya berhasil saat belum ada baris di tabel `users`.
  Jika sudah ada akun, kembalikan error 403 dengan pesan "Akun sudah terdaftar. Silakan masuk.".
- Halaman Login menyediakan tautan/Form **"Daftar akun"** yang tampil hanya setelah `/api/register` masih tersedia
  (frontend mengecek lewat `GET /api/register/status`, lalu menampilkan satu form akun + data sekolah).
- Field registrasi (form first-run, satu halaman):
  - Akun: `nama`, `username`, `password`, `password_confirmation`.
  - Data sekolah: `nama_pemda`, `nama_dinas`, `nama_sekolah`, `alamat`, `email`, `telepon`,
    `kecamatan`, `kabupaten`, `kota_penandatanganan`, `tempat_dikeluarkan`,
    `kepala_sekolah_nama`, `kepala_sekolah_nip`, `bendahara_nama`, `bendahara_nip`,
    `tembusan_default`, `teks_perhatian_sppd`.
  - Logo, stempel, dan opsi tampilan (lembar/kode/paraf/gaji pokok/tingkat biaya) diisi kemudian
    di halaman Pengaturan Sekolah; saat registrasi semua boolean default mati.
- `POST /api/register` membuat akun **dan** baris `sekolah_settings` dalam satu transaksi database.
- Setelah registrasi berhasil, aplikasi otomatis masuk (token Sanctum dikembalikan).

### 14.5 Impor data pegawai
- Endpoint baru:
  - `GET /api/pegawai/template` → unduh template pegawai (`.xlsx`; menyediakan juga `.csv` lewat query `?format=csv`).
  - `POST /api/pegawai/import` → unggah file `.xlsx`/`.csv`, baca baris, validasi, lalu simpan.
- Kolom template: `nama`, `nip`, `pangkat_golongan`, `jabatan`, `gaji_pokok`, `tingkat_biaya`, `aktif`.
  Baris pertama adalah header. Nama tidak diubah/format otomatis (Bagian 5).
- Aturan duplikasi: **upsert berdasarkan NIP** — NIP yang sudah ada diperbarui datanya, NIP baru ditambahkan.
  Baris tanpa NIP ditolak dan dilaporkan di hasil impor.
- Respons hasil impor memuat jumlah `ditambahkan`, `diperbarui`, `digagalkan`, serta daftar baris yang gagal beserta alasannya.
- Gunakan `maatwebsite/excel` (PhpSpreadsheet). File template disimpan di `storage/app/templates/` dan dihasilkan lewat perintah artisan, bukan ditulis manual biner.
- UI (Fase 3): tombol **"Unduh Template"** dan **"Impor Pegawai"** di halaman Pegawai, dengan pratinjau hasil impor.

### 14.6 Endpoints tambahan pada Bagian 7
| Metode | Endpoint | Keterangan |
|---|---|---|
| POST | `/register` | registrasi akun pertama (tanpa auth) |
| GET | `/register/status` | cek apakah pendaftaran masih terbuka (tanpa auth) |
| GET | `/pegawai/template` | unduh template impor pegawai |
| POST | `/pegawai/import` | impor pegawai dari Excel/CSV |

Semua endpoint selain `/login`, `/register`, `/register/status`, dan `/ping` tetap dilindungi `auth:sanctum`.

### 14.7 Fase yang terpengaruh
- Fase 1: seeder disesuaikan (14.3).
- Fase 2: registrasi (14.4), endpoint impor/template (14.5), dependency Excel.
- Fase 3: tombol unduh template dan impor di halaman Pegawai.

### 14.8 Catatan selesai Fase 2 (API & auth)
- Semua balasan error API memakai bentuk `{ "pesan": "...", "kesalahan": { ... } }` dan pesan Bahasa Indonesia.
- Validasi memakai `FormRequest` dengan `lang/id/validation.php`; API tidak pernah membalas halaman debug HTML.
- Pendaftaran akun pertama sekaligus menyimpan `sekolah_settings` dalam satu transaksi; pendaftaran ulang ditolak 403.
- Login memakai verifikasi hash langsung dan menerbitkan token Sanctum; token lama dicabut saat login ulang.
- Endpoint cetak `/surat-tugas/{id}/cetak` mengembalikan data lengkap pengaturan + surat tugas + SPPD + laporan
  untuk dipakai Fase 7 (belum ada PDF/Word sampai Fase 8).
- Perintah `php artisan template:pegawai` menghasilkan template `.xlsx` dan `.csv` di `storage/app/templates/`.

### 14.9 Aturan SPPD kolektif (keputusan Fase 5)
- Satu SPPD **boleh memuat banyak pegawai** apabila tempat/tujuan mereka sama (contoh: undangan rapat ke tempat yang sama).
- Jika tempat/tujuan berbeda, aplikasi membuat **SPPD terpisah per kelompok tujuan**; kelompok dengan satu pegawai berarti 1 pegawai 1 SPPD.
- Tempat/tujuan umum berasal dari kolom `tempat` di `surat_tugas`. Pegawai yang perlu tujuan berbeda mengisi
  `tempat_tujuan` pada baris pegawai di Surat Tugas (kolom pivot `surat_tugas_pegawai`, nullable; kosong = pakai tempat umum).
- Relasi baru `sppd_pegawai` menyimpan semua pegawai dalam satu SPPD (`sppd_id`, `pegawai_id`, `urutan`);
  kolom `sppd.pegawai_id` tetap dipakai sebagai pegawai utama untuk kompatibilitas cetakan.
- `sppd_pengikut` tetap dipakai untuk pengikut/keluarga, bukan untuk pegawai yang ditugaskan.
- Aturan akhiran `-1`, `-2`, ... pada Nomor SPPD **dicabut** oleh Fase 9b (lihat 14.10).

### 14.10 Sumber data tunggal Tempat Tujuan dan nilai turunan (Fase 9b)

- Master `tujuan` adalah daftar tempat tujuan yang dipakai saat mengisi Surat Tugas. Master **bukan** sumber data tersimpan pada dokumen: Surat Tugas menyimpan snapshot di `surat_tugas_tujuan`; SPPD dan Laporan membaca snapshot itu.
- Satu Surat Tugas dapat memiliki banyak tujuan. Setiap pegawai pada Surat Tugas ditautkan ke salah satu tujuan lewat `surat_tugas_tujuan_id` pada pivot (kolom lama `tempat_tujuan` tetap ada untuk kompatibilitas).
- Tombol **Buat SPPD / Perbarui SPPD** membuat satu SPPD per tujuan yang memiliki pegawai, **menambah yang belum ada saja**, mengembalikan `409` bila tidak ada yang ditambahkan (kecuali `perbarui`), dan **tidak pernah menghapus** SPPD/Laporan milik pengguna. `perbarui` hanya menyegarkan nilai turunan/snapshot, bukan menghapus override.
- Nilai turunan SPPD: **Nomor** = nomor Surat Tugas tanpa akhiran; **Lembar ke** = urutan tujuan; **Kode No** = Kode No manual Surat Tugas; tempat berangkat = nama sekolah; tanggal berangkat/kembali dan lama hari = rentang pelaksanaan; instansi beban = nama sekolah; mata anggaran = `BOSP`; alat angkut = `Sepeda Motor`.
- Nilai turunan Laporan: butir I (Dasar Surat), II (Maksud dan Tujuan), III (Waktu Pelaksanaan), dan V (Daerah Tujuan) diambil dari Surat Tugas. Butir IV (Nama Petugas) memakai pegawai yang ditugaskan. Butir VI–X tetap narasi pengguna.
- Nilai efektif = `override ?? turunan`, dihitung **hanya** oleh `SppdDataTurunan` / `LaporanDataTurunan`. Override disimpan di kolom lama yang sudah nullable; mengosongkan override mengembalikan nilai ke sumber Surat Tugas. `tampilkan_lembar_kode` default **aktif** pada pendaftaran/seed.
- Migrasi bersifat aditif dan dapat diulang: `tujuan`, `surat_tugas_tujuan`, kolom nullable, serta `2026_11_28_000005_migrasi_data_fase_9b.php` (backfill sekali jalan, hanya mengosongkan override yang sama dengan turunan). Semua kolom/tabel lama dipertahankan supaya cadangan sebelum Fase 9b dapat dipulihkan lalu dimigrasi.

---

## 15. Catatan Hasil Tiap Fase

Bagian ini **wajib diperbarui di akhir setiap fase**. Berisi bukti pengerjaan, hasil uji, dan catatan yang
harus dibawa ke fase berikutnya. Jika suatu fase belum selesai, tulis status "Berjalan" dan hambatannya.

### Fase 1 — Fondasi ✅
- Migrasi lengkap untuk `users`, `sekolah_settings`, `pegawai`, `surat_tugas`, pivot `surat_tugas_pegawai`,
  `sppd`, `sppd_pengikut`, `sppd_biaya`, dan `laporan_perjalanan`.
- Model dengan `$table` eksplisit (mengatasi nama tabel jamak Laravel yang tidak sesuai skema).
- `DatabaseSeeder` sengaja kosong; data contoh dipindah ke `ContohDataSeeder` (dijalankan manual).
- Uji sebelum perubahan seeder: `user=1 sekolah=1 pegawai=8 surat_tugas=1 sppd=8 laporan=1`.
- Status akhir: database dikembalikan kosong untuk skema pemakaian pertama.

### Fase 2 — API & Auth ✅
- `routes/api.php` berisi seluruh endpoint publik dan endpoint terlindungi `auth:sanctum`.
- Registrasi akun pertama sekaligus menyimpan data sekolah dalam satu transaksi; pendaftaran ulang `403`.
- Login/Logout/Ganti password memakai token Sanctum, error JSON seragam, validasi Bahasa Indonesia.
- `app/Support/Terbilang.php` menghitung terbilang, tanggal, rentang, dan lama perjalanan di backend.
- Impor Excel/CSV memakai `maatwebsite/excel`; upsert berdasarkan NIP; template dibuat perintah artisan.
- Uji alur penuh: registrasi `201`, registrasi ulang `403`, login `200`, tanpa token `401`, impor
  `1 ditambahkan / 1 diperbarui / 1 digagalkan`, surat tugas `201`, SPPD dibuat `1`, pembuatan ulang `409`,
  laporan tersimpan, endpoint cetak/template/backup `200`.
- Status akhir: database kembali kosong; server uji dihentikan.

### Fase 3 — Pengaturan & Pegawai ✅
- Frontend Vue 3 dibuat di `frontend-tauri-vue/` (Vue Router + Axios + Tailwind CSS 4 + Vite).
- `src/services/api.js`: alamat API dari `VITE_API_URL`/localStorage (boleh diubah di halaman Pengaturan),
  interceptor token, penanganan `401`, dan unduh berkas. Tidak ada `localhost` yang di-hardcode.
- `src/stores/auth.js` dan `src/stores/sekolah.js` menyimpan sesi dan pengaturan sekolah.
- `App.vue` melakukan health check `GET /api/ping` dengan layar "Menyiapkan aplikasi..." dan form alamat API
  bila server belum tersedia.
- Halaman:
  - `LoginView.vue`: otomatis menampilkan **form pendaftaran akun + data sekolah** bila `register/status`
    masih tersedia, jika tidak maka form login biasa.
  - `DashboardView.vue`: ringkasan jumlah pegawai, surat tugas, dan SPPD.
  - `PegawaiView.vue` + `FormPegawai.vue`: CRUD pegawai, pencarian, paginasi, unduh template XLSX/CSV,
    impor dengan pratinjau hasil (ditambahkan/diperbarui/digagalkan per baris).
  - `PengaturanView.vue`: seluruh field sekolah, opsi tampilan cetakan, unggah logo/stempel, ganti kata sandi,
    dan pengaturan alamat API untuk akses LAN/Tauri.
- Hasil build: `npm run build` sukses (93 modul) dan hasilnya disalin ke `public/app/`;
  `GET /app/` dan `GET /api/ping` keduanya `200` saat diuji dengan `php artisan serve`.
- Saat itu belum dibuat: wrapper Tauri/sidecar (Fase 9), form Surat Tugas/SPPD/Laporan (Fase 4–6), cetak (Fase 7), ekspor (Fase 8). Surat Tugas kemudian dibuat di Fase 4.

### Fase 4 — Surat Tugas ✅
- Halaman `SuratTugasView.vue`: daftar dengan pencarian dan paginasi, kolom nomor, maksud, tanggal pelaksanaan,
  jumlah pegawai, status (Draf/Final), serta aksi Lihat/Ubah/Hapus.
- `PilihPegawaiTugas.vue`: pencarian pegawai, pilih banyak pegawai, isi **tugas per orang**, urutan bisa diatur
  dengan tombol naik/turun, dan daftar pegawai nonaktif tetap tersedia untuk surat lama.
- Form mencakup nomor, tanggal surat, maksud, tanggal mulai/selesai, jam, tempat, tembusan, dan pejabat tujuan.
  Hari dan rentang tanggal ditampilkan sebagai pratinjau; perhitungan final tetap di backend (`Terbilang`).
- Perbaikan backend yang menyertai fase ini:
  - `PegawaiResource` kini menyertakan `tugas` dan `urutan` dari pivot saat dipakai dalam surat tugas.
  - `SuratTugasResource` menyertakan `jumlah_pegawai` dari `withCount`.
  - `SuratTugasController::update` memakai `tanggal_selesai` yang tersimpan bila tidak dikirim, sehingga `hari`
    tidak berubah menjadi satu hari saat mengubah surat tanpa mengubah tanggal.
  - Tombol Ubah mengambil detail (`GET /surat-tugas/{id}`) sebelum mengisi form agar pivot `tugas` tidak hilang.
- Uji alur: buat surat final dengan 2 pegawai `201` (tugas & urutan terbaca di respons), lihat detail `200`,
  ubah tanpa `kembalikan_ke_draf` `403`, ubah dengan `kembalikan_ke_draf: true` `200` dan status menjadi `draf`.
- Build frontend sukses (95 modul). Database dikembalikan kosong; server uji dihentikan.

### Fase 5 — SPPD ✅
- Halaman `SppdView.vue`: daftar SPPD dengan pencarian/filter surat tugas, nomor SPPD, daftar pegawai, lama perjalanan,
  jumlah pengikut, serta aksi Lihat/Ubah/Hapus dan **Hitung ulang**.
- Form SPPD mendukung **beberapa pegawai dalam satu SPPD** (kolektif), pengikut tetap terpisah di `sppd_pengikut`.
  Tampilan memberi peringatan bila pegawai yang dipilih memiliki tujuan berbeda.
- Sesuai keputusan Bagian 14.9, tombol **Buat SPPD** di halaman Surat Tugas mengelompokkan pegawai berdasarkan
  tempat/tujuan: sama → satu SPPD kolektif; berbeda → beberapa SPPD (1 pegawai per kelompok). Data lama yang tidak
  dipakai lagi dihapus saat tombol **Perbarui SPPD** ditekan. Tanpa `perbarui`, backend tetap membalas `409`.
- Perubahan backend:
  - Tabel baru `sppd_pegawai` + model `SppdPegawai` + relasi `Sppd::pegawaiBersama()`.
  - Kolom pivot `surat_tugas_pegawai.tempat_tujuan` (nullable) dan `withPivot` diperbarui.
  - `SppdRequest` mewajibkan `pegawai` minimal satu dan mencegah duplikat/pegawai utama di luar daftar.
  - `SppdController` menyimpan daftar pegawai kolektif, menghitung ulang `lama_perjalanan_hari` pada simpan/ubah,
    serta mengizinkan beberapa SPPD per surat tugas selama tujuannya berbeda.
  - `SppdResource` menyertakan `pegawai_bersama`, `jumlah_pegawai_bersama`, dan `jumlah_pengikut`.
- Uji alur: surat tugas 3 pegawai (2 ke `Kecamatan A`, 1 ke `Kecamatan B`) → tombol Buat SPPD menghasilkan
  `2 SPPD` (`dibuat: 2`), daftar menampilkan `2 pegawai` dan `1 pegawai`, buat ulang `409`, perbarui `200`
  (`diperbarui: 2`), ubah SPPD kolektif dengan tanggal kembali diubah menghitung ulang menjadi `5 (lima) Hari`,
  dan pengikut tersimpan di detail.
- Build frontend sukses (96 modul). Database dikembalikan kosong; server uji dihentikan.

### Fase 6 — Laporan Perjalanan ✅
- Halaman `LaporanView.vue` (route `/laporan`, nav "Laporan", kartu dashboard): pilih surat tugas, lalu isi laporan
  sesuai format `acuan-laporan-perjalanan-dinas.md` (bagian I–X).
- Bagian **IV NAMA PETUGAS** ditampilkan otomatis dari pegawai surat tugas (nama + NIP), tidak diinput manual.
- Saat laporan belum ada, form diisi otomatis: dasar surat (nomor/tanggal/perihal surat tugas), maksud tujuan,
  waktu pelaksanaan (rentang tanggal + jam), dan daerah tujuan (gabungan tujuan pegawai, menghormati `tempat_tujuan`
  per pegawai dari Bagian 14.9). Kota penandatanganan diambil dari Pengaturan Sekolah (read-only).
- Tombol **Laporan / Ubah Laporan** di daftar Surat Tugas membuka halaman laporan dengan surat terpilih
  (`/laporan?surat={id}`). Penyimpanan memakai `PUT /surat-tugas/{id}/laporan` (satu laporan per surat tugas).
- Perubahan backend:
  - `SuratTugasController::index` menambah `withCount('laporanPerjalanan')`; `SuratTugasResource` menyertakan
    `jumlah_laporan` untuk penanda di daftar.
  - `show`/`cetak` kini memuat `sppd.pegawaiBersama` agar data kolektif siap untuk Fase 7.
  - **Perbaikan bug lama:** data tidak ditemukan membalas `500`, karena Laravel mengubah `ModelNotFoundException`
    menjadi `NotFoundHttpException` sebelum callback render dijalankan. `bootstrap/app.php` kini menangkap
    `NotFoundHttpException` (404) dan `HttpException` umum (kode sesuai), sehingga semua endpoint membalas
    `404 {"pesan":"Data yang diminta tidak ditemukan."}` dengan benar.
- Uji alur: laporan awal `200` dengan `data: null`, simpan `200` (dasar surat terisi otomatis oleh backend),
  baca ulang `200`, ubah `200` (id tetap), tanpa `tanggal_laporan` `422` pesan Bahasa Indonesia,
  `jumlah_laporan: 1` di daftar, cetak `200`, surat/SPPD/pegawai tidak ada `404`, tanpa token `401`.
- Build frontend sukses (97 modul). Database dikembalikan kosong; server uji dihentikan.

### Fase 7 — Tampilan cetak ✅
- Template Blade di `resources/views/cetak/` sebagai **sumber tunggal tata letak** (Bagian 8.6): pratinjau/cetak
  browser dan ekspor PDF (Fase 8) nanti memakai CSS yang sama, tidak ditulis dua kali.
  - `partials/gaya.blade.php`: CSS cetak bersama — `@page` F4/Folio `215mm 330mm`, margin `15mm 15mm 15mm 20mm`,
    font Times New Roman/serif, `page-break-after: always`, `break-inside: avoid`; tanpa flexbox/grid.
  - `partials/kop.blade.php`: logo kiri, tiga baris identitas rata tengah, baris alamat/email, garis ganda tebal-tipis.
  - `partials/ttd-kepala.blade.php`: blok tanda tangan kepala sekolah; stempel & paraf tampil bila diaktifkan.
  - `surat-tugas.blade.php`, `sppd-depan.blade.php`, `sppd-belakang.blade.php`, `laporan.blade.php`.
  - `pratinjau.blade.php`: toolbar pilihan dokumen (Surat Tugas / SPPD / Laporan) + tombol Cetak (`window.print()`);
    toolbar disembunyikan saat cetak; halaman terakhir yang terlihat tidak memaksa halaman kosong tambahan.
- SPPD kolektif (Bagian 14.9): butir 2 memuat semua `pegawai_bersama` (bernomor bila >1), butir 3 dirinci per pegawai,
  satu halaman belakang per SPPD. Tujuan khusus per pegawai ditampilkan di Surat Tugas bila berbeda dari tempat umum.
  Lembar ke/Kode No selalu tersedia; bila pengaturan mati dibiarkan titik-titik untuk diisi tangan.
- Route web `GET /cetak/surat-tugas/{suratTugas}` dilindungi middleware `signed`. URL bertanda tangan sementara
  (berlaku 30 menit) dibuat oleh `GET /api/surat-tugas/{id}/cetak` yang kini menyertakan `url_pratinjau` dan mendukung
  `?dokumen=` untuk prapilih dokumen. Tautan kedaluwarsa/diubah dibalas halaman ramah `403`.
- Tombol **Cetak** di `SuratTugasView` (baris + detail), `SppdView` (prapilih SPPD), dan `LaporanView` (prapilih Laporan).
- `DashboardView.vue` kini memuat panel **Hasil Cetak Terbaru**: pratinjau cetak surat tugas terbaru ditanam dalam
  `<iframe>` di dashboard (diambil dari `url_pratinjau`) sehingga hasilnya langsung terlihat tanpa membuka menu,
  dengan tombol **Buka penuh ↗** untuk tab tersendiri saat akan mencetak.
- **Tata letak antarmuka model dashboard sidebar modern** (catatan historis: saat itu dibuat dengan Tailwind di
  `App.vue`, lalu diganti dengan komponen Vuetify saat migrasi — lihat sub-bab setelah Fase 7). Mengikuti pola Sneat
  (https://github.com/themeselection/sneat-vuetify-vuejs-admin-template-free):
  sidebar kiri **fixed** berisi identitas aplikasi + nama sekolah, enam menu dengan ikon SVG inline (Beranda, Pegawai,
  Surat Tugas, SPPD, Laporan, Pengaturan), dan penanda menu aktif. Kerangka memakai `h-screen overflow-hidden`:
  hanya area konten yang discroll, sehingga sidebar tidak ikut bergeser. Info akun dan tombol **Keluar** berada di
  **dropdown kanan atas header** (nama, `@username`, Keluar; ditutup lewat klik di luar). Header menampilkan judul
  halaman. Pada layar kecil sidebar menjadi drawer yang dibuka tombol hamburger dan ditutup lewat overlay/perpindahan
  rute. Halaman Login/Daftar sengaja tanpa sidebar. Z-index: drawer `z-50`, header `z-30`, dropdown `z-50`,
  modal dialog `z-[60]` agar tidak tertutup sidebar.
- **Responsivitas seluruh halaman** saat itu mengikuti Tailwind CSS (`sm` 640px, `md` 768px,
  `lg` 1024px, `xl` 1280px; dokumen: https://tailwindcss.com/docs/responsive-design):
  - Tabel daftar Pegawai, Surat Tugas, dan SPPD tampil sebagai tabel pada `md` ke atas (`hidden md:block`) dan
    sebagai **kartu** pada layar hp (`md:hidden`). Aksi pada tabel dibungkus `flex-wrap` agar tidak bertumpuk.
    Tabel di dalam dialog detail dibungkus `overflow-x-auto`.
  - Tombol aksi utama lebar penuh di hp (`w-full sm:w-auto`); kolom pencarian dan filter menyesuaikan lebar;
    baris pagination memakai `flex-wrap`; padding kartu `p-4 sm:p-5/6`.
  - Dialog form memakai `max-h-[92vh]` + `overflow-y-auto` dan `p-3 sm:p-4` agar bisa digulir di hp.
  - Panel pratinjau cetak di dashboard memakai tinggi `h-[420px] sm:h-[560px] lg:h-[780px]`.
  - `index.html` sudah memuat `<meta name="viewport" content="width=device-width, initial-scale=1.0" />`.
- Perbaikan yang menyertai fase ini:
  - Middleware session/CSRF dilepas dari grup web (`bootstrap/app.php`) karena aplikasi memakai token Sanctum dan
    tabel `sessions` memang tidak dibuat. Kelas CSRF Laravel 12 bernama `ValidateCsrfToken` (bukan `VerifyCsrfToken`).
  - URL logo/stempel memakai `asset('storage/...')` yang mengikuti host permintaan aktif, bukan `APP_URL`, supaya
    gambar tetap termuat saat aplikasi berjalan di port/IP lain (mis. sidecar Tauri). `php artisan storage:link` dibuat.
  - `Pegawai::suratTugas()` `withPivot` ditambah `tempat_tujuan` agar konsisten dengan relasi sebaliknya.
- Uji alur: surat multi-hari (18–20 April) 3 pegawai 2 tujuan → 2 SPPD; pratinjau `200` memuat semua penanda
  (Surat Tugas, SPPD depan/belakang, Laporan, terbilang "3 (tiga) Hari", rentang "18 s/d 20 April 2026",
  "Sabtu s/d Senin", `@page 215mm 330mm`, PERHATIAN, PELAPOR, pengikut, pejabat tujuan, tembusan, nama pelapor kapital).
  Tanda tangan URL diubah → `403` halaman ramah; prapilih `?dokumen=sppd` aktif; perjalanan 1 hari → "1 (satu) Hari"
  + tanggal tunggal; surat tanpa SPPD/laporan → info "belum dibuat". Opsi gaji/tingkat/paraf/lembar-kode tampil saat
  diaktifkan. Logo & stempel terunggah → dirender di kop/blok tanda tangan dan dapat diakses `200 image/png`.
- Build frontend sukses (97 modul). Database dikembalikan kosong; server uji dihentikan.

### Perubahan setelah Fase 7 — Migrasi frontend ke Sneat (Vuetify) ✅
- Template **Sneat Vuetify Vue JS Admin** (MIT) diunduh pengguna ke `sneat-vuetify-vuejs-admin-template-free-main/`
  di root proyek. Versi **JavaScript** yang dipakai (bukan TypeScript); versi TypeScript dan arsip unduhan dibiarkan
  sebagai referensi, bukan bagian dari build.
- Isi `javascript-version/` disalin ke `frontend-tauri-vue/`, menggantikan frontend Vue 3 + Tailwind 4 sebelumnya.
  Cadangan frontend lama disimpan sementara di luar proyek (`.../Temp/opencode/frontend-tauri-vue-backup`) dan bukan
  bagian dari aplikasi. Atribusi ThemeSelection tetap terpasang di `Footer.vue` sesuai ketentuan lisensi MIT.
- `vite.config.js`: `base: './'`, `build.outDir: '../public/app'`, `emptyOutDir: true` — satu hasil build dipakai
  baik oleh Tauri maupun Laravel di `/app/`. `axios` ditambahkan ke dependensi.
- `src/plugins/router/index.js` memakai `createWebHashHistory()` agar tidak memerlukan rewrite server Tauri/Laravel,
  serta pengaman rute: halaman selain Login dialihkan ke Login bila belum ada token. `routes.js` berisi tujuh rute:
  Beranda, Pegawai, Surat Tugas, SPPD, Laporan, Pengaturan, dan Login.
- Tema `src/plugins/vuetify/theme.js` memakai warna utama hijau teal `#0F766E` (turunan `#115E59`/`#0D9488`).
- Layout Sneat disesuaikan: `DefaultLayoutWithVerticalNav.vue` menampilkan kop "SPPD Sekolah" + nama sekolah dan judul
  halaman, `NavItems.vue` berisi enam menu utama, `UserProfile.vue` memuat dropdown nama/`@username`, tautan
  Pengaturan, dan **Keluar**, `Footer.vue` berisi atribusi tema. `App.vue` hanya membungkus `<VApp><RouterView /></VApp>`.
- Tujuh halaman di-port ke komponen Vuetify tanpa mengubah endpoint/aturan bisnis Fase 3–7:
  `login.vue` (masuk + pendaftaran awal sekaligus data sekolah), `dashboard.vue` (ringkasan + panel **Hasil Cetak
  Terbaru** ber-`iframe`), `pegawai.vue`, `surat-tugas.vue`, `sppd.vue`, `laporan.vue`, `pengaturan.vue`, dengan
  komponen `FormPegawai.vue` dan `PilihPegawaiTugas.vue`. Semua label, pesan validasi, dan komentar tetap Bahasa Indonesia.
- `src/services/api.js` dan `src/stores/auth.js` / `sekolah.js` dipertahankan apa adanya: token Sanctum, alamat API
  dari `VITE_API_URL`/localStorage (boleh diubah di Pengaturan), penanganan `401` kembali ke Login, dan unduh berkas.
- Responsivitas tetap mobile-first lewat utilitas Vuetify: `VRow`/`VCol cols="12" sm="6" md="4"`, tabel
  `d-none d-md-block` dalam `div.overflow-x-auto`, kartu hp `d-md-none`, dialog `scrollable`, dan tinggi pratinjau
  `420px` → `560px` → `780px` bertahap.
- Karena `App.vue` kini hanya membungkus router, penanganan "server belum tersedia" dipindah ke `login.vue`:
  bila `GET /api/register/status` gagal dengan status jaringan (`0`), halaman menampilkan kartu **Alamat API** yang
  bisa diubah memakai `aturUrlApi()` lalu **Simpan & coba lagi** — berguna saat Tauri dipindah ke IP host lain.
- Hasil build: `npm run build` sukses, **369 modul**, hasil langsung ditulis ke `public/app/` (backend tidak perlu
  menyalin manual). `GET /app/`, `/api/ping`, `/app/loader.css`, dan `/app/favicon.svg` semuanya `200`.
- Uji render nyata memakai Chrome headless: halaman Login, Beranda (kartu **Hasil Cetak Terbaru** beserta nomor
  `421.3/021/DPD/2026` dan tombol **Buka penuh**), Pegawai, Surat Tugas, SPPD, Laporan (dengan `?surat=1`, bagian IV
  dan tombol Simpan tampil), serta Pengaturan semuanya ter-render tanpa pesan gagal. API demo tetap mengembalikan
  4 pegawai, 1 surat tugas, 2 SPPD, dan URL pratinjau cetak `200`.
- Peringatan build `./loader.css doesn't exist at build time` bersifat noninformatif: berkas memang berada di
  `public/loader.css`, ikut tersalin ke `public/app/loader.css`, dan di `<head>` hasil build ditulis sebagai
  `./loader.css` sehingga tetap termuat di `/app/` maupun Tauri.

### Perapian tampilan setelah tinjauan pengguna ✅
- Warna utama teal `#0F766E` dipertahankan, tetapi warna status diganti ke nilai yang lebih tenang dan kontras:
  sukses `#2E7D32`, info `#0284C7`, peringatan `#F59E0B` dengan teks gelap `#1F2937`, galat `#DC2626`.
  Latar halaman `#F6F8FA`, skala abu-abu `slate`, bayangan kartu diperlembut. Tema gelap ikut diselaraskan.
- Default komponen Vuetify dirapikan: tombol dan kartu `rounded="lg"`, chip `size="small"`, tabel dan pagination
  `density="compact"`, dialog selalu `scrollable`, dan alert memakai `variant="tonal"`.
- Header menampilkan breadcrumb **Beranda › Nama halaman** (kecuali di Beranda, yang menampilkan tagline sistem),
  dan kop sidebar memakai ikon dokumen di dalam kotak teal sebagai pengganti huruf "S".
- Halaman/contoh demo Sneat dibuang dari source: delapan halaman contoh, seluruh folder `src/views/`, dan
  `UpgradeToPro.vue`. Yang tersisa di `src/pages/` hanya tujuh halaman aplikasi.
- Build ulang sukses (369 modul). Uji Chrome headless mengonfirmasi variabel tema baru aktif, breadcrumb tampil,
  dan Beranda/Pegawai/Surat Tugas tetap merender tanpa pesan gagal.
- Perbaikan lanjutan sesuai masukan pengguna:
  - Teks **Selamat datang** di kartu Beranda awalnya mengikuti warna kartu primary sehingga kurang terbaca.
    Kini memakai warna putih eksplisit: sapaan `#ffffffd1`, nama `#fff`, nama sekolah `#fffffff0`.
  - Nama aplikasi di sidebar terpotong karena aturan global Sneat `.app-logo-title` memaksa ukuran `28px` dan
    huruf kecil. Ditambahkan kelas `judul-aplikasi` yang menimpa aturan itu menjadi `1.0625rem`, huruf normal,
    `white-space: nowrap`; lebar sidebar juga dinaikkan dari `260px` menjadi `288px` dan ruang nama sekolah
    dari `10rem` menjadi `13rem` lewat override `$layout-vertical-nav-width` di `@core/scss/base/_variables.scss`.
- **Perbaikan perpindahan halaman sendiri (loop Login ↔ Dashboard):** interceptor `401` dulu hanya menghapus
  localStorage dan mengubah `window.location.hash`, sehingga `auth.token` di state tetap terisi dan halaman Login
  mengira sesi masih aktif lalu memaksa ke Dashboard lagi. Sekarang `api.js` memanggil callback
  `pasangPenanganSesiBerakhir()` dari `auth.js` (yang menjalankan `hapusSesiLokal()`) dan
  `pasangPenanganPerluLogin()` dari router (yang memakai `router.replace`). Halaman Login juga **tidak lagi
  mengalihkan otomatis** ke Beranda: ia menampilkan info "Anda masih masuk sebagai …" dengan tombol
  **Buka Beranda** bila token masih berlaku.
- Uji tiga skenario memakai Chrome headless: token sah membuka `/dashboard` → tetap di Beranda; token palsu
  → diarahkan ke Login dan **tidak kembali** ke Beranda; `/login` dengan token sah → tetap di Login dengan info sesi.
- **Perapian halaman Login** sesuai masukan pengguna: kop, alert, dan form kini berada dalam satu kartu dengan
  lebar proporsional (`460px` saat masuk, `900px` saat daftar); penanda huruf "S" diganti ikon dokumen
  `bx-file-blank` dengan kotak teal; nama pengguna diberi `autofocus`; tombol Memakai ikon (`bx-log-in-circle`,
  `bx-user-plus`, `bx-refresh`); judul bagian pendaftaran diberi garis teal; dan footer singkat
  "SPPD Sekolah · Surat Tugas, SPPD, dan Laporan Perjalanan Dinas" ditaruh di bawah kartu. Info sesi aktif
  kini menggunakan tata letak fleksibel agar tombol **Buka Beranda** tidak mendesak teks.
- Build ulang sukses (369 modul) dan uji render headless memastikan ikon, kartu, tombol, serta info sesi tampil
  baik di halaman Login.

### Fase 8 — Ekspor PDF & Word ✅
- Dependensi baru: `mpdf/mpdf` **8.3.1** dan `phpoffice/phpword` **1.4.0** (`setasign/fpdi` ikut terpasang sebagai
  dependensi mPDF). Ekstensi PHP yang dipakai: `gd`, `mbstring`, `xml`, `zip`, `fileinfo` — semuanya tersedia.
- Sumber tata letak tetap tunggal: template Blade baru `resources/views/cetak/ekspor.blade.php` memakai partial
  yang sama dengan pratinjau (`gaya`, `kop`, `ttd-kepala`, `surat-tugas`, `sppd-depan`, `sppd-belakang`, `laporan`).
  Tidak ada tata letak dokumen yang ditulis dua kali.
- Endpoint baru di `routes/api.php` (masih di grup `auth:sanctum`):
  `GET /api/surat-tugas/{id}/ekspor/pdf` dan `GET /api/surat-tugas/{id}/ekspor/docx`, keduanya menerima
  `?dokumen=surat_tugas,sppd,laporan`. Controller `EksporController` memvalidasi pilihan (pesan Bahasa Indonesia,
  `422` bila tidak dikenal atau dokumen belum tersedia), memuat relasi yang sama dengan pratinjau, dan mengirim
  `Content-Disposition` agar nama berkas mengikuti pola Bagian 8.6.
- PDF: mPDF dengan `format [215, 330]`, margin kiri `20mm` serta kanan/atas/bawah `15mm`, font `times`, direktori
  sementara `storage/app/mpdf`. URL gambar dari `asset()` diganti ke path lokal `storage/app/public` sebelum
  `WriteHTML()`, dan halaman terakhir ditandai `halaman-terakhir` agar tidak ada halaman kosong tambahan.
- Word: `app/Support/EksporWord.php` menyusun elemen Word nyata (bukan konversi HTML) memakai PhpWord: halaman
  `21,5 × 33 cm`, margin `2/1,5/1,5/1,5 cm`, Times New Roman 12pt, kop dua garis, tabel berbingkai, tanda tangan,
  logo/stempel tertanam, dan `addPageBreak()` antar dokumen. Satu `.docx` dapat memuat beberapa dokumen.
- Frontend: komponen baru `src/components/DialogEkspor.vue` berisi pilihan dokumen (dinonaktifkan bila belum ada)
  dan pilihan format PDF/Word, dipasang di halaman Surat Tugas, SPPD, dan Laporan. `unduhBerkas()` di `api.js`
  kini mengambil nama berkas dari header `Content-Disposition` bila nama tidak diberikan.
- Uji dengan data sementara (2 pegawai, 1 surat tugas, 2 SPPD kolektif, 1 laporan):
  - PDF gabungan `200`, `54.435` byte, **6 halaman** (1 Surat Tugas + 4 halaman SPPD + 1 Laporan),
    `MediaBox [0 0 609.449 935.433]` = `215 × 330 mm`.
  - DOCX gabungan `200`, `11.715` byte, tanda tangan berkas `PK`, `w:pgSz w:w="12188.98" w:h="18708.66"`,
    memuat judul ketiga dokumen, nama pegawai, dan blok PERHATIAN/PELAPOR.
  - Setelah logo + stempel diaktifkan: PDF `44.974` byte dengan 2 objek gambar; DOCX `9.079` byte dengan 1
    berkas `word/media/`; keduanya `200` tanpa error di `storage/logs/laravel.log`.
  - Validasi `?dokumen=asal` mengembalikan `422` dengan pesan `Pilihan dokumen tidak dikenal: asal.`
  - `npm run build` sukses, **376 modul**, hasil ditulis ke `public/app/`. Uji Chrome headless menunjukkan tombol
    **Ekspor** di Surat Tugas/SPPD dan **Ekspor Laporan** di Laporan.
- Biaya/kuitansi **tetap ditunda**: tidak ada UI, endpoint, kolom baru, maupun teks biaya yang ditambahkan.
- Database dikembalikan kosong di akhir fase: `users=0 sekolah=0 pegawai=0 surat=0 sppd=0 laporan=0`; logo uji
  dihapus dan server port `8000` dihentikan.

### Penyesuaian setelah tinjauan Fase 8 ✅
- Beranda: panel **Hasil Cetak Terbaru** ber-`iframe` dihapus sesuai masukan pengguna, diganti panel **Data Terbaru**.
  Panel ini menampilkan **maksimal 10 surat tugas terakhir** dalam tabel (layar sedang/besar) dan kartu (hp),
  dengan kolom nomor, tanggal surat, maksud, status, jumlah pegawai/SPPD/laporan, serta tautan **Lihat semua**.
- Dashboard tidak lagi memanggil endpoint `/surat-tugas/{id}/cetak` hanya untuk membuat URL pratinjau. Ia memakai
  hasil `/surat-tugas` yang sudah diurutkan `latest('tanggal_surat')`, lalu memotongnya di sisi tampilan menjadi 10.
- Cetak tetap membuka tab baru memakai `url_pratinjau` bertanda tangan (berlaku 30 menit, tanpa token, hanya baca).
  `window.open()` kini memakai argumen ketiga `'noopener'` di `surat-tugas.vue`, `sppd.vue`, dan `laporan.vue`,
  sehingga tab pratinjau tidak bisa mengakses jendela aplikasi. Aman di desktop, tidak menulis data, dan tab bisa
  ditutup kapan saja.
- Uji memakai 12 surat tugas sementara: tepat 10 entri unik tampil (`421.3/UJI-03/2026` s/d `421.3/UJI-12/2026`);
  teks **Hasil Cetak Terbaru** dan kelas `pratinjau-cetak` tidak lagi ditemukan di DOM. Build sukses (376 modul),
  lalu database dikembalikan kosong dan server dihentikan.
- Uji responsivitas lanjutan pada lebar tampilan `1366×768`, `1280×800`, `1920×1080`, dan `2560×1440`:
  `clientWidth = scrollWidth` (tidak ada gulir horizontal halaman), tabel **Data Terbaru** muat penuh di area konten,
  dan kartu/tabel Surat Tugas tetap berada di dalam konten. Tabel dashboard dibungkus `overflow-x-auto` sebagai
  jaga-jaga bila zoom browser dinaikkan. Sidebar otomatis tersembunyi di `1280px` (perilaku bawaan Sneat) dan
  tampil mulai `1366px`.

### Catatan kelanjutan (24 November 2026)
- Setelah istirahat, pengguna berkata "lanjut yuk"; perapian Login dianggap diterima dan urutan lanjutan dijalankan:
  server dihentikan, `php artisan migrate:fresh --force` dijalankan, dan `isi-data-demo.ps1` dihapus.
- Fase 8 selesai pada hari yang sama; tidak perlu menunggu keesokan harinya.
- Sebelum Fase 9, repo git diinisialisasi dan seluruh kondisi Fase 1-8 di-commit sebagai titik kembali
  (`Titik kembali sebelum Fase 9 (backup/restore + Tauri sidecar)`). Perubahan Fase 9 di-commit terpisah.

### Fase 9 — Backup/restore `.zip` & pembungkus Tauri ✅

**Backup/restore (backend).**
- `app/Support/VersiAplikasi.php` membaca versi aplikasi (`config('app.version')`) dan **versi skema** dari nama
  berkas migrasi terakhir, sehingga cadangan tahu apakah dibuat oleh versi yang lebih baru.
- `app/Support/CadanganData.php` menyalin database dengan `VACUUM INTO` (bukan menyalin berkas mentah), lalu
  membungkus `database.sqlite` + `storage/public` + `info.json` menjadi satu `.zip`. Nama berkas
  `cadangan-sppd_YYYY-MM-DD_HHmm.zip`; folder bawaan `Dokumen/SPPD-Cadangan`.
- `POST /api/backup` menyimpan ke folder pilihan pengguna dari dialog Tauri; `GET /api/backup` mengunduh
  langsung (dipakai browser LAN). `GET /api/backup/daftar` menampilkan daftar cadangan.
- `POST /api/restore` memvalidasi isi zip, menolak cadangan dengan skema lebih baru, membuat
  `cadangan-otomatis-sebelum-restore_*.zip`, menutup koneksi database, mengganti berkas, menjalankan
  `migrate --force` bila perlu, dan meminta mulai ulang. Bila gagal, berkas lama dikembalikan (rollback).
- `RestoreRequest` hanya menerima `.zip` maksimal 200 MB. Semua endpoint backup/restore tetap
  `auth:sanctum`.
- Logo/stempel disajikan lewat route fallback `GET /storage/{jalur}` sehingga tetap tampil walau symlink
  Windows gagal dibuat.

**Halaman Cadangan Data.** Menu sidebar baru berisi tombol **Cadangkan** dan **Pulihkan**, daftar cadangan,
peringatan sebelum memulihkan, dan pengingat bila cadangan terakhir lebih dari 7 hari.

**Pembungkus Tauri v2.** Folder `frontend-tauri-vue/src-tauri/` berisi Rust, `tauri.conf.json`,
`capabilities/default.json`, `php.ini` produksi, dan `siapkan-sidecar.ps1`.
- PHP **8.2.36 x64** dibundel sebagai `externalBin` (`binaries/php-x86_64-pc-windows-msvc.exe`) dan folder
  Laravel sebagai resource. Ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `zip`,
  `xml`, `gd` aktif; `display_errors=Off`, `memory_limit=512M`, unggahan 200 MB.
- Saat start: siapkan folder AppData, tulis `.env` + `APP_KEY` acak per instalasi, buat SQLite kosong,
  jalankan migrasi hanya bila penanda `.skema` berubah, lalu nyalakan **PHP built-in server** (bukan
  `artisan serve`) satu proses di `0.0.0.0:8000` dengan router Laravel 12.
- Port 8000 terpakai → coba 8001-8020, simpan pilihan di `server.json`, tampilkan di Pengaturan. Deteksi
  memakai koneksi + bind karena Windows mengizinkan `0.0.0.0` walau `127.0.0.1` sudah dipakai.
- Frontend menunggu `GET /api/ping` (layar "Menyiapkan aplikasi...", tombol coba lagi dan buka log).
  Alamat API runtime diambil dari perintah Rust `status_server` (`window.__SPPD_API_URL__`), tanpa
  hardcode `localhost`.
- Saat jendela ditutup, proses PHP dimatikan (`kill` + `taskkill /T /F`). Saat start, `php.pid` dan proses
  yatim yang memakai folder aplikasi dibersihkan lebih dulu.
- `bootstrap/app.php` memanggil `useStoragePath()` dari `getenv('LARAVEL_STORAGE_PATH')` karena PHP built-in
  server tidak selalu menaruh variabel lingkungan di `$_SERVER`; tanpa ini cache view/session tetap menulis
  ke folder instalasi (sempat menyebabkan PDF gagal dengan pesan "Please provide a valid cache path").
- Installer **NSIS currentUser**, nama "SPPD Sekolah", ikon dari `public/favicon.svg`, versi 1.0.0,
  bahasa Indonesia. `beforeBuildCommand` membangun frontend ke `public/app` lalu menyegarkan salinan
  Laravel agar aset di installer tidak usang.

**Bukti uji.**
- Backup: `cadangan-sppd_2026-11-26_0606.zip` berisi `database.sqlite`, `info.json`, dan dua gambar
  `storage/public/gambar/*.png` hasil unggah logo & stempel.
- Restore valid → membuat `cadangan-otomatis-sebelum-restore_2026-11-26_0606.zip` di `Dokumen/SPPD-Cadangan`.
  Zip rusak ditolak ("bukan .zip yang valid atau rusak"); cadangan skema `2099_...` ditolak dengan pesan
  agar memperbarui aplikasi lebih dulu.
- Installer: `SPPD Sekolah_1.0.0_x64-setup.exe` 86,61 MiB. Dipasang `/S` di komputer tanpa PHP di PATH;
  aplikasi start, migrasi 14 berkas, `GET /api/ping` 200, proses PHP memakai `%LOCALAPPDATA%\SPPD Sekolah\php.exe`.
- Data bertahan: akun dibuat, installer dijalankan ulang, `GET /api/register/status` tetap
  `tersedia=false`, login berhasil.
- Tutup normal → tidak ada `php.exe` tersisa. Paksa tutup (`taskkill /F`) → proses PHP yatim ada, lalu
  dibersihkan otomatis pada start berikutnya dan hanya satu proses PHP yang berjalan.
- Port 8000 diblokir proses lain → aplikasi memakai 8001, `server.json` berisi `"port": 8001`, dan server
  menjawab di 8001.
- Logo uji diunggah → berkas tersimpan di
  `%APPDATA%\id.sch.sppd.sekolah\storage\app\public\gambar\*.png` (bukan folder instalasi), tampil lewat
  `GET /storage/...` tanpa symlink, dan ikut masuk zip cadangan.
- Cadangan baru `cadangan-sppd_2026-11-26_0738.zip` (6.007 byte) berisi `database.sqlite`, `info.json`, dan
  `storage/public/gambar/pLjAKrMlXj0irIIVCjOc6ENe13UkEZuoorEWXqvS.png`; restore valid membuat cadangan
  otomatis `cadangan-otomatis-sebelum-restore_2026-11-26_0738.zip`.
- LAN (IP host DHCP `192.168.1.116`, port 8001): `GET /api/ping` 200, `GET /app/` 200. Ekspor PDF lewat LAN
  1.319 ms (47.960 byte) dan Word 788 ms (9.571 byte). Dua unduhan PDF bersamaan sama-sama berhasil
  (1.343 ms dan 2.377 ms) — antrean proses tunggal membuat permintaan kedua lebih lambat, bukan gagal.

### Fase 10 — Pengujian akhir v1.0.0 ✅ (27 November 2026)

Fase ini **tidak menambah fitur**. Isinya pengujian aplikasi terpasang, perbaikan bug yang ditemukan, dan
bukti serah terima. Istilah status: **LULUS**, **GAGAL-DIPERBAIKI** (ditemukan gagal lalu diperbaiki dan
diuji ulang), dan **BELUM DIUJI** (tidak dapat dilakukan pada lingkungan uji, disertai alasan).

**Lingkungan uji.** Aplikasi v1.0.0 terpasang di `%LOCALAPPDATA%\SPPD Sekolah`, data di
`%APPDATA%\id.sch.sppd.sekolah`, server `http://127.0.0.1:8000` (LAN `http://192.168.1.116:8000`).
Data contoh: **12 pegawai**, **3 surat tugas**, **4 SPPD**, **2 laporan**.

- `800/001/SD-TY.1/2026` — **final**, 1 hari (`Selasa, 1 Desember 2026`), **8 pegawai**, 1 SPPD kolektif,
  1 laporan.
- `800/002/SD-TY.1/2026` — draf, **3 hari** (`Sabtu s/d Senin`, 5–7 Desember 2026), 2 pegawai, 1 SPPD,
  1 laporan. Pratinjau memuat teks **"Sabtu s/d Senin"** dan **"3 (tiga) Hari"**.
- `800/003/SD-TY.1/2026` — draf, 4 pegawai, **2 tujuan berbeda** → **2 SPPD** bernomor
  `800/003/SD-TY.1/2026-1` dan `-2`.

**Bug yang ditemukan dan diperbaiki pada Fase 10.**

| Temuan | Perbaikan | Status |
|---|---|---|
| Perangkat LAN membuka `/` melihat halaman sambutan Laravel, bukan aplikasi | `routes/web.php`: `/` dialihkan ke `/app/` | **GAGAL-DIPERBAIKI** — `/` → `302 /app`, `/app` → `200` |
| Tombol **Cetak** tidak membuka apa pun di Tauri (`window.open` tidak didukung WebView2) | Perintah Rust `buka_di_browser`, lalu jendela internal `buka_pratinjau` | **GAGAL-DIPERBAIKI** — jendela `Pratinjau Cetak - SPPD Sekolah` terbuka dan dialog cetak muncul |
| Jendela pratinjau sempat putih karena pembuatan WebView2 dari command sinkron deadlock | `buka_pratinjau` dijadikan `async`, jendela dipakai ulang lewat `navigate` | **GAGAL-DIPERBAIKI** — pratinjau terisi dan dialog cetak tampil |
| Menutup jendela pratinjau ikut mematikan server/aplikasi | Hanya jendela `main` yang memanggil `matikan_server`; pratinjau ditutup saat main ditutup | **GAGAL-DIPERBAIKI** — setelah pratinjau ditutup, `GET /api/ping` tetap `200` |
| Tombol Cetak membalas **"Data tidak valid"** | Frontend mengirim `langsung: 1`; validasi menerima `1/0/true/false` lewat `boolean()` | **GAGAL-DIPERBAIKI** — keempat nilai diuji `200` |
| Hasil cetak berpotensi memuat tanggal/judul halaman bawaan browser | `@page` margin `0`; margin dokumen dipindah ke `padding` `.halaman` saat cetak | **GAGAL-DIPERBAIKI** — PDF uji 7 halaman, tidak ada halaman kosong |
| Nama pegawai id 4 mengandung karakter tak terlihat U+200C di awal | Karakter zero-width dibersihkan dari data contoh (`ENDAH SURYANTI,S.Pd.SD`) | **GAGAL-DIPERBAIKI** (data); sanitasi impor otomatis belum ditambahkan |

**Hasil pengujian.**

| No | Uji | Status | Bukti / alasan |
|---|---|---|---|
| A1 | Data contoh 8 pegawai, 3 hari, 2 tujuan | **LULUS** | 12 pegawai; surat 3 hari `Sabtu s/d Senin` + `3 (tiga) Hari`; 2 tujuan → 2 SPPD `-1`/`-2` |
| A2 | 8 pegawai dimasukkan lewat antarmuka | **BELUM DIUJI** | Data contoh 8 pegawai dibuat lewat API; sesi desktop terputus saat pengujian sehingga entri 8 pegawai lewat UI belum terekam |
| A3 | Surat final menolak perubahan | **LULUS** | `PUT` tanpa `kembalikan_ke_draf` → `403` "Surat tugas berstatus final tidak dapat diubah" |
| A4 | Kembalikan ke draf, ubah, buat SPPD, laporan | **LULUS** | `PUT` dengan `kembalikan_ke_draf` → `200`, status `draf`; `buat-sppd` → `200` (1 SPPD); laporan → `200` |
| A5 | Hapus surat tanpa sisa (cascade) | **LULUS** | Sebelum hapus `sppd=1, laporan=1, pivot=1`; sesudah `0,0,0`; detail → `404` |
| B1 | Pratinjau cetak di jendela aplikasi sendiri | **LULUS** | Jendela Tauri `Pratinjau Cetak - SPPD Sekolah`; dialog cetak WebView2 muncul, bukan Chrome eksternal |
| B2 | Ukuran F4 215 × 330 mm, tanpa halaman kosong | **LULUS** | Cetak Chrome headless: **7 halaman**, `MediaBox [0 0 609.12 935.04]` = 215,00 × 330,00 mm; aliran isi halaman 1,4–16,6 KB (tanda tangan/tembusan), bukan halaman kosong |
| B3 | Cetak ke printer F4 fisik, periksa margin/skala | **BELUM DIUJI** | Tidak ada printer F4 terpasang; dialog hanya menyediakan **Microsoft Print to PDF** |
| B4 | Bandingkan PDF/Word dengan cetak | **LULUS (PDF)** / **BELUM DIUJI (visual)** | PDF ekspor **7 halaman**, `MediaBox [0 0 609.449 935.433]` = 215 × 330 mm, sama dengan cetak; Word 90.385 byte, ukuran halaman `21,5 × 33 cm`; perbandingan visual dengan Word/printer belum dilakukan |
| B5 | Nama berkas dengan karakter khusus | **LULUS** | Maksud `Rapat "Kurikulum" / Evaluasi: 50% & <Uji>`, pegawai `UJI / BUDI ? * " : < > |` → `SPPD_uji-budi_rapat-kurikulum-evaluasi-50-uji-1_20261201.pdf` (tanpa karakter terlarang) |
| C1 | Akses dari perangkat lain via Wi-Fi + dua perangkat | **BELUM DIUJI** | Tidak ada perangkat fisik kedua pada pengujian ini; Fase 9 mencatat PDF/Word lewat LAN dan dua unduhan paralel berhasil |
| C2 | Firewall akun standar vs admin | **BELUM DIUJI** | Memerlukan akun Windows kedua/perangkat lain; tidak tersedia |
| C3 | Instalasi bersih tanpa PHP di PATH | **LULUS** | Fase 9: installer 86,64 MiB dipasang `/S`, migrasi 14 berkas, `ping 200`, PHP dari `%LOCALAPPDATA%` |
| C4 | Catatan SmartScreen di README | **LULUS** | Bagian **Peringatan Windows SmartScreen** ditambahkan ke `README.md` |
| C5 | Pembaruan 1.0.1 + migrasi di atas data lama | **BELUM DIUJI** | Belum ada build 1.0.1; Fase 10 tidak menambah fitur/migrasi baru |
| C6 | Restore di instalasi bersih (logo/stempel/akun lama) | **BELUM DIUJI** | Restore pada instalasi yang sama lulus di Fase 9; restore di instalasi bersih belum diulang |
| C7 | Matikan paksa / cabut jaringan saat ekspor | **BELUM DIUJI** | Fase 9 menguji paksa tutup dan pembersihan proses yatim; pencabutan jaringan saat ekspor belum diuji |
| D1 | Peringatan first-run tampil | **LULUS** | DB sementara kosong + Chrome headless: teks **"Daftarkan akun sekarang di komputer ini."** dan formulir data sekolah tampil |
| D2 | `POST /register` sekali saja | **LULUS** | DB baru: pertama `201`, kedua `403`; status berubah `tersedia: true` → `false` |
| D3 | Tanpa token semua endpoint terlindungi → `401` | **LULUS** | 36 dari 36 endpoint (auth, pengaturan, pegawai, surat, SPPD, laporan, cetak, backup, restore, server-info, ekspor) → `401` |
| D4 | URL pratinjau diubah/kedaluwarsa → `403` | **LULUS** | URL sah `200`; ID diubah `403`; parameter diubah `403`; tanda tangan rusak `403`; kedaluwarsa `403` |
| D5 | Tidak ada kunci/rahasia di installer/repo; `APP_DEBUG` mati | **LULUS** | Tidak ada `.env` di folder instalasi/staging; `.env` tidak dilacak git; tidak ada `APP_KEY=base64` di berkas terlacak; `.env` data berisi `APP_DEBUG=false` |
| E1 | `PANDUAN-PENGGUNA.md` untuk staf TU | **LULUS** | Panduan 15 bagian: first-run, pegawai, surat, SPPD, laporan, cetak F4, ekspor, cadangan, LAN, pemasangan, masalah |
| E2 | Dokumen UTF-8 dan karakter rusak dirapikan | **LULUS** | `PANDUAN-PROYEK.md` UTF-8 valid; mojibake pohon folder dipulihkan (`├──`, `│`, `└──`); `Ã—` → `×`; tidak ada `â`/`Ã`/U+FFFD |
| E3 | Salin repo ke lokasi cadangan luar komputer + tag `v1.0.0` | **SEBAGIAN** | Commit dan tag dibuat; lokasi cadangan luar komputer menunggu lokasi dari pengguna (lihat catatan rilis) |

**Catatan rilis.**

- Pratinjau cetak kini memakai jendela internal Tauri. Perilaku lama yang disebut pada Fase 7–8
  ("tab baru browser", `window.open`) **tidak berlaku lagi** untuk aplikasi desktop; di akses LAN
  lewat browser, pratinjau tetap memakai tab browser biasa.
- Tombol **Cetak** di halaman Surat Tugas memilih **semua** dokumen yang tersedia. Untuk memilih sebagian,
  batalkan dialog cetak, ubah centang di toolbar pratinjau, lalu klik **Cetak** di toolbar tersebut.
- Halaman terakhir setiap dokumen tidak memaksa halaman kosong; penanda `halaman-terakhir` ditambahkan
  sebelum dialog cetak.
- Data contoh dan akun pengguna **tidak dihapus** oleh installer. Cadangan tetap wajib dibuat sebelum
  pembaruan besar.

### Status serah terima v1.0.0

- Seluruh kode Fase 1–10, panduan proyek, panduan pengguna, dan README berada di repo git.
- Installer final dibangun ulang setelah perbaikan Fase 10 dan diuji pasang.
- Tag rilis `v1.0.0` dibuat pada commit serah terima.
- Salinan repo untuk cadangan luar komputer disiapkan sebagai arsip; lokasi tujuan (flash disk/cloud)
  ditentukan pengguna.

### Fase 9b — Master Tempat Tujuan & nilai turunan (30 November 2026) ✅

Fase ini dikerjakan **di atas kode Fase 10** (bukan "sebelum Fase 10" seperti rencana awal); semua perubahan bersifat aditif dan kompatibel dengan cadangan lama. Tidak ada endpoint, tabel, atau kolom lama yang dihapus.

**Bukti pengujian.** Istilah status seperti didefinisikan pada Fase 10.

| No | Uji | Status | Bukti / alasan |
|---|---|---|---|
| F1 | Migrasi `000001`–`000005` pada database kosong | **LULUS** | `php artisan migrate --force`: kelima berkas `DONE` |
| F2 | Migrasi di atas data nyata skema sebelum 9b | **LULUS** | Salinan skema dari `git HEAD` diisi 1 sekolah, 3 pegawai, 2 surat, 4 pivot, 4 SPPD, 2 laporan; setelah migrasi: 3 `surat_tugas_tujuan`, 4 pivot tertaut, 4 SPPD tertaut |
| F3 | Nilai pengguna tidak hilang saat backfill | **LULUS** | Override sengaja berbeda (`OVERRIDE/SPPD/2026`, Lembar `9`) dan narasi laporan custom tetap ada; override yang sama dengan turunan dikosongkan |
| F4 | Migrasi data dapat diulang | **LULUS** | `2026_11_28_000005_migrasi_data_fase_9b.php` dijalankan 3×: jumlah tujuan/pivot/SPPD/override tidak berubah |
| F5 | Alur API 3 pegawai + 2 tujuan | **LULUS** | `Fase9bTest`: `buat-sppd` → 2 SPPD, nomor sama tanpa akhiran, Lembar `1`/`2`, pegawai `2`/`1`; pemanggilan ulang → `409` tanpa duplikat |
| F6 | Perubahan Surat Tugas tercermin + override | **LULUS** | Nomor, tanggal, lama hari, pejabat, dan maksud mengikuti Surat Tugas; override manual menang, lalu dikembalikan ke nilai otomatis dengan `null` |
| F7 | Laporan I–III/V turunan, VI–X narasi | **LULUS** | `dasar_surat`, `maksud_tujuan`, `waktu_pelaksanaan`, `daerah_tujuan` sesuai Surat Tugas; narasi tersimpan; override dapat dikembalikan |
| F8 | Master tidak mengubah dokumen lama | **LULUS** | Ubah/hapus master `tujuan`: snapshot `surat_tugas_tujuan` tetap `CAMAT UJI` |
| F9 | Nama master ganda & impor baris gagal | **LULUS** | Nama `kantor uji` ditolak `422`; impor CSV mencatat 1 valid, 1 gagal (baris 3), duplikat diperbarui |
| F10 | Pratinjau cetak & `tampilkan_lembar_kode` | **LULUS** | Blade memakai nilai efektif; tidak ada butir "Berdasarkan Surat Tugas Nomor"; dengan pengaturan mati, Lembar ke/Kode No menjadi `........` |
| F11 | Ekspor Word/PDF memakai layanan yang sama | **LULUS (kode)** / **BELUM DIUJI (visual)** | `EksporWord` dan Blade cetak memanggil layanan turunan; perbandingan visual hasil Word belum dilakukan |
| F12 | Sintaks PHP, rute, dan build frontend | **LULUS** | `php -l` semua berkas diubah tanpa galat; 7 rute `/tujuan` termasuk `template`/`import`; `npm run build` sukses |
| F13 | Seluruh uji otomatis | **LULUS** | `php artisan test`: 8 uji, 94 asersi, semuanya lulus |
| F14 | Uji bawaan Laravel gagal (`/` → 302) | **GAGAL-DIPERBAIKI** | `ExampleTest` disesuaikan dengan keputusan Fase 10 (`/` → redirect `/app`); uji ulang lulus |
| F15 | Restore cadangan sebelum 9b lalu migrasi di instalasi bersih | **BELUM DIUJI** | Diuji memakai salinan DB dengan skema lama dari `git HEAD`, bukan berkas `.zip` hasil instalasi |
| F16 | Cetak ke printer F4 & akses LAN dua perangkat | **BELUM DIUJI** | Tidak ada printer F4/perangkat kedua pada lingkungan ini (sama seperti Fase 10) |

**Catatan Fase 9b.**

- Nomor SPPD tidak lagi memakai akhiran `-1`/`-2`; pembeda antar SPPD dalam satu Surat Tugas adalah **Lembar ke**. Aturan lama pada 14.9 dicabut dan digantikan 14.10.
- `SppdDataTurunan` dan `LaporanDataTurunan` adalah satu-satunya tempat perhitungan nilai efektif. Blade, controller, resource, dan `EksporWord` hanya memanggil layanan.
- Kolom turunan lama sengaja tetap ada dan dibuat nullable; kolom kosong berarti "ikut Surat Tugas". Tidak ada penghapusan tabel/kolom.
- Perubahan `Footer.vue` ("By: OPS — Rejoso") sudah ada sebelum Fase 9b dan **tidak** diubah dalam fase ini.

### Perapian UI — AksiBaris, palet, dan logo (30 November 2026) ✅

Pekerjaan ini hanya mengubah tampilan. Tidak ada endpoint, aturan bisnis, atau skema yang diubah;
`git status` tidak menunjukkan perubahan pada `app/`, `routes/`, `database/`, maupun `tests/`.
Komponen `src/components/AksiBaris.vue` dipakai di empat halaman daftar, baik tabel desktop maupun
kartu layar hp. Palet dan logo mengikuti Bagian 9.

**Bukti pengujian.** Istilah status seperti didefinisikan pada Fase 10.

| No | Uji | Status | Bukti / alasan |
|---|---|---|---|
| U1 | Tombol aksi utama dan menu titik tiga | **LULUS** | Chrome headless: tiap baris Surat Tugas memuat 3 tombol ikon (`Lihat`, `Ubah`, `Cetak`) + menu; `aria-label` sesuai label |
| U2 | Pemetaan menu Surat Tugas | **LULUS** | `Perbarui SPPD`, `Ubah Laporan`, `Ekspor`, `Hapus`; Hapus paling bawah dan berwarna `error` |
| U3 | Pemetaan menu SPPD | **LULUS** | `Ekspor`, `Hitung ulang`, `Hapus` (pemisah sebelum Hapus) |
| U4 | Pemetaan menu Pegawai & Tempat Tujuan | **LULUS** | `Nonaktifkan`, `Hapus` pada kedua halaman; status dapat diubah tanpa mengubah endpoint |
| U5 | Dialog konfirmasi hapus | **LULUS** | Menyebut nomor `421.3/021/DPD/2026` dan dampak "SPPD dan laporan terkait ikut terhapus"; tombol **Batal** menjadi fokus awal |
| U6 | Surat Tugas final | **LULUS** | Status sementara diubah menjadi `final`: tombol Ubah tetap tampil, nonaktif, tooltip/aria-label "Surat final, kembalikan ke draf untuk mengubah"; status dikembalikan ke draf |
| U7 | Logo aplikasi | **LULUS** | Sidebar dan halaman Masuk memuat `sppd-logo.svg`; `favicon.svg` tersedia di `public/` dan hasil build |
| U8 | Warna tertanam | **LULUS** | Tidak ada hex di komponen `.vue`; seluruh warna memakai variabel tema Vuetify (`on-primary` untuk teks putih); satu aksen emas `#D4A017` pada kop sidebar |
| U9 | Tampilan hp | **LULUS** | Lembar 390×844: kartu Surat Tugas memakai komponen `AksiBaris` yang sama dengan tabel |
| U10 | Build frontend & installer | **LULUS** | `npm run build` sukses (23,41s); `npm run tauri icon Logo/sppd-logo-1024.png` memperbarui seluruh ikon; `npm run tauri build` menghasilkan NSIS `SPPD Sekolah_1.0.0_x64-setup.exe` |
| U11 | Uji langsung Chrome headless | **LULUS** | 20 asersi DOM pada 6 layar + 7 asersi khusus Surat Tugas final, 0 galat JavaScript; skrip di `storage/app/uji/uji-ui.mjs` (berkas bantu, diabaikan git) |
| U12 | Cetak printer F4, Word visual, dan LAN dua perangkat | **BELUM DIUJI** | Tidak ada printer F4, Word, atau perangkat kedua pada lingkungan ini (sama seperti Fase 9b) |
| U13 | Pasang installer di laptop pengembangan | **LULUS** | `SPPD Sekolah_1.0.0_x64-setup.exe /S` keluar 0; `sppd-sekolah.exe` di `C:\Users\yudhi\AppData\Local\SPPD Sekolah` diperbarui; pintasan Start Menu dibuat; aplikasi dijalankan, server sampingan memakai port 8001, `GET /api/ping` dan `GET /app/index.html` keduanya 200; data lama tetap ada (1 sekolah, 12 pegawai, 2 surat tugas, 2 SPPD) |
| U14 | Perbaikan halaman Pendaftaran Awal setelah pemasangan | **LULUS** | Sebab: `sppd_api_url` lama `http://127.0.0.1:8000/api` di localStorage WebView2 mengalahkan port sidecar 8001; server 8000 memakai database proyek yang kosong sehingga `GET /api/register/status` menjawab `tersedia:true`. localStorage WebView2 dibersihkan dengan aplikasi ditutup; setelah dibuka ulang, log server menampilkan `GET /api/register/status` di port 8001 yang menjawab `tersedia:false`, sehingga form kembali ke "Masuk"; akun `MUKHAMAD IRFAN` dan seluruh data terpasang tetap utuh |
| U15 | Prioritas alamat API permanen | **LULUS** | `services/api.js` memakai alamat runtime Tauri bila nilai tersimpan bertujuan ke `localhost`/`127.0.0.1`; alamat LAN buatan pengguna tetap dihormati. Uji CDP: permintaan `/api/register/status` ke `8001` saat runtime ada, dan tetap ke `8000` bila runtime tidak ada |
| U16 | Dialog simpan berkas unduhan pada aplikasi terpasang | **LULUS** | Installer final dipasang ulang (`/S`, keluar 0). UIAutomation: tombol **Template Excel** memunculkan jendela anak `Simpan berkas` (bukan unduhan otomatis). Mengisi nama lalu **Simpan** menulis `template-pegawai-uji.xlsx` (6.520 byte) dan pesan `Template XLSX berhasil disimpan.` baru muncul setelahnya. Mengisi nama lalu **Batal** (`ESC`) tidak menulis `template-batal.xlsx` dan tidak menampilkan pesan sukses/gagal |
| U17 | Verifikasi akhir halaman Masuk pada installer final | **LULUS** | Setelah Local Storage WebView2 dibersihkan dan aplikasi dibuka ulang, `GET /api/register/status` tercatat di port 8001; UIAutomation menampilkan `Masuk ke Aplikasi SPPD`, `Nama pengguna`, `Kata sandi`, dan tombol **Masuk**, tanpa `Pendaftaran Awal`. Akun `MUKHAMAD IRFAN` dan data terpasang tetap utuh |
| U18 | Kedipan jendela CMD saat aplikasi dibuka | **LULUS** | Penyebab: `matikan_proses_yatim` menjalankan `taskkill` dan `powershell` memakai `std::process::Command` biasa, sehingga Windows mengalokasikan konsol yang tampak sekejap. Seluruh perintah bantu (`taskkill`, `powershell`, `php` migrasi, `explorer`) kini memakai flag `CREATE_NO_WINDOW`; build release dan `cargo check` sukses; installer dipasang ulang dan aplikasi tetap berjalan normal tanpa jendela konsol |
| U19 | Posisi tanda tangan butir V dan nomor pada halaman Laporan | **LULUS** | Blok `Pejabat yang memberi perintah` pada SPPD belakang kini di tengah, baik di Blade (`blok-ttd-tengah` + `text-align: center`) maupun di Word (`EksporWord` memakai paragraf `alignment: center`). Nomor yang tampil di `DASAR SURAT DARI` berasal dari `LaporanDataTurunan`; salinan lama yang nomornya tertinggal (`400.3.5.08 /    / 101 .501/2026`) dibersihkan oleh migrasi rerunnable `2026_11_30_000006`. `php artisan test`: 11 uji, 106 asersi, semuanya lulus. Installer final 86,75 MiB dipasang `/S` (keluar 0); log server mencatat migrasi `2026_11_30_000006` DONE; verifikasi pada basis data terpasang menampilkan `NOMOR_LENGKAP=ya` dan `TTD_V_TENGAH=ya` |
| U20 | Edit nama dan nama pengguna di Pengaturan | **LULUS** | Kartu **Akun Anda** memakai endpoint baru `PUT /api/akun` (`PerbaruiAkunRequest`, `AuthController::perbaruiAkun`). Perubahan tersimpan di `users` dan langsung memperbarui `sppd_pengguna` di perangkat; kata sandi tetap memakai `POST /ganti-password`. Uji `AkunTest`: perubahan berhasil dan nama pengguna ganda ditolak dengan pesan Bahasa Indonesia. Pada instalasi akhir, token uji sementara mengubah akun menjadi `Staf Uji SPPD` / `UJI STAF SPPD`, basis data terpasang sesuai, lalu dikembalikan ke `Ops Sekolah` / `MUKHAMAD IRFAN`; token dihapus setelah uji |
| U21 | Perapian kata-kata dan tata letak ringan | **LULUS** | Istilah teknis diganti di Masuk, Beranda, Pengaturan, Surat Tugas, SPPD, Laporan, Cadangan, dan layar penyiapan: `read-only` → `terisi otomatis`, `override` → `isian khusus/isi sendiri`, `server/host/Tauri` → `komputer utama/aplikasi`, `Alamat API & akses LAN` → `Buka dari laptop atau HP lain`. Kartu akun ditambahkan di atas data sekolah; warna tidak berubah dan tidak ada hex baru di `.vue`. `npm run build` sukses dan asetnya ikut terpasang pada installer akhir; `PANDUAN-PENGGUNA.md` diselaraskan dengan label akhir |
| U22 | Isian tetap tampil setelah data sekolah disimpan | **LULUS** | **GAGAL-DIPERBAIKI**: `simpanSekolah()` dulu mengembalikan pembungkus `{ pesan, data }`, sedangkan `isiForm()` menyalin dari objek sekolah, sehingga semua kolom menjadi kosong setelah klik **Simpan data sekolah** walaupun API menyimpan nilai benar. Store kini mengembalikan `sekolah.data` dan halaman memakai `isiForm(sekolah.data)`. Uji CDP sebelum perbaikan: `SESUDAH nilai=""` dengan API `UJI SEKOLAH CEK 2`; sesudah perbaikan: `SESUDAH nilai="UJI SEKOLAH SETELAH PERBAIKAN"` dan API sama. Data uji dikembalikan ke `SDN TOYANING I REJOSO` |
| U23 | Tombol Perbarui di aplikasi (versi 1.1.0) | **DITERAPKAN / BELUM DIUJI RILIS** | `tauri-plugin-updater` + izin `updater:default`, `createUpdaterArtifacts: true`, endpoint `latest.json` GitHub Releases, kartu **Pembaruan aplikasi** di Pengaturan, dan cadangan otomatis `POST /api/backup { simpan: true }` sebelum install. `cargo check`, `npm run build`, dan `php artisan test` (11 uji/106 asersi) lulus. Menunggu verifikasi `.sig` pada build rilis dan uji klik Perbarui dari 1.0.0 |
| U24 | Sidecar mengunci DLL saat installer pembaruan | **LULU UJI LOKAL** | Sebab: `downloadAndInstall()` menutup aplikasi secara paksa sebelum `RunEvent::Exit`, sehingga sidecar PHP yang tercatat di `php.pid` tetap hidup dan mengunci `resources/php/brotlidec.dll`; NSIS lalu gagal dengan "Tidak bisa menulis pada berkas". Alur kini `download()` → perintah Tauri `hentikan_sidecar` → `install()`. Perintah menghentikan `CommandChild`, menjalankan `taskkill /PID /T /F` secara sinkron lewat `status()` (jalur tutup jendela tetap memakai `spawn()` agar UI tidak menunggu), lalu menulis `SIDECAR_DIHENTIKAN_MS` ke log. `cargo check`, `npm run build`, dan eslint lulus. Uji menyeluruh 19 Desember 2026 dengan endpoint lokal bertanda tangan: cadangan `POST /api/backup` tercatat 00:28:19, sidecar mati dengan `SIDECAR_DIHENTIKAN_MS=6933` pada 00:28:27, NSIS menyelesaikan pemasangan 1.1.0 → 1.1.1 tanpa galat `brotlidec.dll`, versi registry dan `getVersion()` menjadi 1.1.1, aplikasi dibuka kembali dengan data utuh |

**Catatan perapian UI.**

- Panduan pemakaian untuk staf tata usaha tersedia di `PANDUAN-PENGGUNA.md` (akar proyek) dan ikut
  diperbarui setiap ada perubahan label atau alur kerja.
- Akun dan token untuk uji langsung dibuat sementara di basis data lokal memakai berkas bantu
  `storage/app/uji/`; status Surat Tugas dikembalikan ke `draf` setelah uji.
- Berkas bantu uji (`uji-masuk.html`, `uji-ui.mjs`, tangkapan layar) berada di luar sumber aplikasi
  dan dihapus/diabaikan git, sehingga tidak ikut dirilis.
- Pemasangan di laptop pengembangan memakai perintah
  `Start-Process "SPPD Sekolah_1.0.0_x64-setup.exe" -ArgumentList "/S" -Wait`. Data aplikasi tetap
  berada di `%APPDATA%\id.sch.sppd.sekolah\` dan tidak ditimpa oleh pemasangan ulang.
- Alamat API disimpan di localStorage WebView2 sebagai `sppd_api_url`. Sejak perbaikan ini, alamat
  runtime yang diberikan Rust selalu dipakai bila nilai tersimpan bertujuan ke `localhost`/`127.0.0.1`,
  sehingga port lama tidak lagi memicu Pendaftaran Awal. Alamat LAN yang disimpan pengguna tetap
  dihormati. Pada instalasi lama, hapus Local Storage WebView2 di
  `%LOCALAPPDATA%\id.sch.sppd.sekolah\EBWebView\Default\Local Storage\leveldb\` selagi aplikasi
  ditutup, lalu buka kembali agar alamat diambil dari `server.json`.

## 16. SOP Ukuran Installer (wajib setiap kali build rilis)

Tujuan: installer tetap mudah dikirim/diunduh dan aplikasi tidak membawa berkas yang tidak dipakai.
Sasaran: **PHP ≤ 50 MiB, Laravel + vendor ≤ 75 MiB, installer < 60 MiB**.

Aturan yang sudah diotomatisasi di `frontend-tauri-vue/src-tauri/siapkan-sidecar.ps1`:

1. **Bangun dari nol.** `npm run tauri build` menjalankan `npm run build` (`emptyOutDir: true`,
   jadi tidak ada aset Vue lama) lalu skrip penyiapan. Skrip menghapus
   `resources/laravel/` dan menyalinnya ulang dengan `robocopy`. Jangan menambah berkas manual ke
   `resources/laravel/` atau `resources/php/`, karena akan hilang pada build berikutnya.
2. **PHP portable dipangkas.** Folder `dev/`, pustaka `php8embed.lib`/`php8ts.lib`, data ICU, dan
   semua `ext/php_*.dll` yang tidak diaktifkan di `php.ini` dibuang. Ekstensi intl sengaja dimatikan
   karena aplikasi tidak memakainya. Yang wajib ada: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`,
   `fileinfo`, `zip`, `gd`, `curl`, dan `opcache`.
3. **Laravel dibersihkan.** `tests/`, `storage/`, `.env`, `*.sqlite`, `*.log`, dan cache bootstrap
   tidak ikut disalin. `vendor/laravel/pint` (alat formatting) dikecualikan.
4. **Font mPDF dibatasi.** Seluruh `vendor/mpdf/mpdf/ttfonts/` dikecualikan, lalu hanya 21 berkas
   `DejaVu*` (≈8,7 MiB) yang disalin kembali. mPDF memakai font Times untuk surat dan DejaVu sebagai
   cadangan simbol. Menghapus seluruh ttfonts membuat ekspor PDF gagal, jadi jangan melakukannya.
5. **Skrip menggagalkan build** bila Pint masuk lagi atau jumlah font mPDF melebihi 25 berkas.
   Periksa baris `Ukuran paket: PHP … MiB, Laravel+vendor … MiB` pada keluaran skrip.

Pemeriksaan wajib sebelum installer disebarkan:

- [ ] `npm run tauri build` sukses dan skrip penyiapan mencetak ukuran sesuai sasaran.
- [ ] `php artisan test` tetap lulus (11 uji).
- [ ] Aplikasi terpasang dibuka, lalu ekspor **PDF** dan **Word** dicoba; keduanya harus berhasil.
- [ ] Pemasangan ulang memakai `/S`; data di `%APPDATA%\id.sch.sppd.sekolah\` tidak dihapus.
- [ ] Bila pemasangan lama sudah ada, hapus folder `laravel\public\app\assets` lama sebelum
      mengukur ukuran akhir: NSIS menimpa berkas yang sama tetapi tidak menghapus aset hash lama.

Catatan hasil pemangkasan: ukuran terpasang turun dari **265,4 MiB** menjadi sekitar **112,8 MiB**
(PHP 85,8 → 44,8 MiB; Laravel 174,2 → 67,7 MiB). Uji PDF pada salinan yang sudah dipangkas
berhasil: `PDF_OK=ya BYTE=28709`.

## 17. Pembaruan otomatis lewat GitHub Releases (versi 1.1.0)

Tujuan: pengguna cukup klik tombol di dalam aplikasi untuk mendapat versi terbaru, termasuk ketika
berada di versi lama dan langsung melompat ke rilis terbaru.

### Alur yang dipakai

1. Versi dinaikkan ke **1.1.0** di `tauri.conf.json`, `Cargo.toml`, `package.json`, dan `config/app.php`.
2. `tauri-plugin-updater` aktif dengan izin `updater:default`; `bundle.createUpdaterArtifacts = true`
   menghasilkan berkas `.exe.sig` yang diverifikasi sebelum pemasangan.
3. Endpoint statis: `https://github.com/Mukhamadirfan1997/Aplikasi-SPPD-SEKOLAH-2026/releases/latest/download/latest.json`.
4. Tombol **Periksa pembaruan** / **Perbarui sekarang** ada di `src/pages/pengaturan.vue`; logikanya di
   `src/utils/pembaruan.js`. Di browser (akses LAN) kartu hanya memberi penjelasan.
5. Sebelum memasang, aplikasi memanggil `POST /api/backup` dengan `{ simpan: true }`. Bila cadangan
   gagal, pembaruan dibatalkan agar data tetap aman.
6. `plugins.updater.windows.installMode = "passive"`. Windows menutup aplikasi otomatis saat pemasang
   berjalan, sehingga cadangan harus diselesaikan lebih dulu.
7. Sisa aset frontend bernama hash dari versi lama dibuang saat start memakai
   `public/app/manifest-aset.json` yang ditulis `siapkan-sidecar.ps1`; hasilnya dicatat sebagai
   `ASET_LAMA_DIBUANG=n` di log server.

### Kunci penandatanganan (wajib)

- Pasangan kunci dibuat di `C:\Users\yudhi\.tauri\sppd-sekolah.key` dan `.pub`.
- **Private key tidak boleh masuk repo/git.** Public key ditanam di `tauri.conf.json`.
- Sebelum rilis, isi GitHub Secret **`TAURI_SIGNING_PRIVATE_KEY`** dengan isi private key. Tanpa itu
  workflow gagal dan `.sig` tidak dibuat.
- Kehilangan private key berarti pengguna yang sudah terpasang tidak bisa menerima pembaruan lagi.
  Simpan cadangan kunci di tempat aman.

### Cara merilis

- Tag `v1.1.0`, `v1.2.0`, dan seterusnya memicu `.github/workflows/release.yml`.
- Workflow: `npm ci` → `npm run siapkan-sidecar` (mengunduh PHP) → `tauri-apps/tauri-action@v0`
  dengan `includeUpdaterJson: true`, `updaterJsonPreferNsis: true`, dan `releaseDraft: false`.
- Release **tidak boleh berstatus draft**, kalau tidak updater tidak menemukan `latest.json`.
- `__VERSION__` diganti otomatis oleh action dari versi di `tauri.conf.json`.

### Aturan saat loncat versi

- Updater langsung memasang artefak terbaru; tidak perlu berurutan 1.0 → 1.1 → 1.2. `check()`
  memakai perbandingan SemVer.
- Risikonya ada pada data, bukan unduhan. Setiap rilis wajib memakai migrasi yang aditif dan
  idempoten, serta menjalankan `migrate --force` saat aplikasi start.
- Uji wajib sebelum rilis: pasang versi lama → isi data nyata → klik **Perbarui** langsung ke versi
  terbaru → pastikan data, akun, pengaturan, cetak, PDF, dan Word tetap normal.
- Bila pembaruan gagal di tengah, cadangan otomatis tersedia lewat halaman **Cadangan Data**.

### Pemeriksaan rilis 1.1.0

- [x] `cargo check` lolos.
- [x] `npm run build` lolos.
- [x] `php artisan test` tetap 11 uji / 106 asersi lulus.
- [x] `TAURI_SIGNING_PRIVATE_KEY=<path> npm run tauri build` menghasilkan
      `SPPD Sekolah_1.1.0_x64-setup.exe` (24,70 MiB) dan `.exe.sig` (444 byte). Paket: PHP 44,8 MiB,
      Laravel+vendor 67,7 MiB; manifest berisi 58 aset frontend.
- [ ] GitHub Secret `TAURI_SIGNING_PRIVATE_KEY` terisi; Release `v1.1.0` memuat `latest.json`,
      installer, dan `.sig`.
- [ ] Uji klik **Perbarui** dari 1.0.0 ke 1.1.0 pada aplikasi yang terpasang, lalu cek data utuh.

---

*Akhir dokumen.*
