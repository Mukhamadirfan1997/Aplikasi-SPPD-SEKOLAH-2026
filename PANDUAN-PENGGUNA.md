# Panduan Pengguna SPPD Sekolah

Panduan ini untuk **staf tata usaha (TU) sekolah** yang memakai aplikasi SPPD Sekolah sehari-hari.
Semua data disimpan di komputer yang menjalankan aplikasi, bukan di internet.

Baru memakai aplikasi? Baca bagian **Pertama kali** dan **Cetak** terlebih dahulu. Kalau sudah terbiasa,
langsung saja ke **Alur singkat harian** di akhir panduan. Setiap langkah memakai kata yang sama dengan
tombol dan label yang Anda lihat di layar.

> **Penting:** aplikasi ini hanya memiliki **satu akun**. Simpan nama pengguna dan kata sandi di tempat
> aman. Siapa pun yang bisa membuka aplikasi atau alamat LAN dapat melihat data sekolah.

---

## 1. Menyalakan dan mematikan aplikasi

1. Buka **SPPD Sekolah** dari menu Start atau ikon di desktop.
2. Tunggu layar **"Menyiapkan aplikasi..."** sampai halaman masuk muncul. Biasanya 5–15 detik.
3. Jangan menutup jendela selama proses menyiapkan berjalan. Jendela hitam/CMD **tidak boleh** muncul;
   bila tetap muncul, beri tahu pembuat aplikasi kapan tepatnya kemunculannya.
4. Untuk mematikan, tutup jendela aplikasi seperti biasa. Server kecil di dalam aplikasi ikut berhenti.
   Data yang sudah disimpan tidak hilang.

Bila muncul peringatan **Windows SmartScreen** saat memasang aplikasi, lihat bagian
[Memasang atau memperbarui aplikasi](#12-memasang-atau-memperbarui-aplikasi).

---

## 2. Pertama kali memakai aplikasi

### 2.1 Mendaftarkan akun dan data sekolah

Saat aplikasi baru dipasang dan belum ada akun, halaman masuk menampilkan tulisan:

> **Daftarkan akun sekarang di komputer ini.**

Isi formulir **Buat akun pertama**:

1. **Data akun** — **Nama akun**, **Nama pengguna**, **Kata sandi** (minimal 8 karakter), dan
   **Ulangi kata sandi**.
2. **Data sekolah** — **Nama pemda**, **Nama dinas**, **Nama sekolah**, **Alamat sekolah**,
   kecamatan, kabupaten, nama kepala sekolah, dan NIP kepala sekolah.
3. Klik **Daftar & masuk**. Setelah berhasil, Anda langsung masuk ke Beranda.

Pendaftaran hanya bisa dilakukan **sekali**. Setelah akun pertama ada, formulir pendaftaran ditutup
dan hanya formulir masuk yang tampil. Bila ada orang lain di jaringan sekolah membuka halaman yang
sama sebelum akun dibuat, ia juga bisa membuat akun. Karena itu, daftarkan akun segera setelah aplikasi
dipasang.

### 2.2 Masuk dan keluar

- Masukkan **nama pengguna** dan **kata sandi**, lalu klik **Masuk**.
- Bila lupa kata sandi: belum ada tombol "lupa kata sandi". Gunakan cadangan data yang kata sandinya
  diketahui, atau hubungi pembuat aplikasi. Jangan menghapus data secara sembarangan.
- Untuk keluar, klik nama akun di kanan atas, lalu pilih **Keluar**.

### 2.3 Mengubah nama dan nama pengguna

1. Buka menu **Pengaturan**, lalu cari kartu **Akun Anda**.
2. Perbaiki **Nama** bila nama yang tampil di kanan atas kurang jelas.
3. Perbaiki **Nama pengguna** bila ingin nama masuk yang lain. Nama pengguna baru dipakai pada langkah
   masuk berikutnya.
4. Klik **Simpan Perubahan**.
5. Kata sandi **tidak** diubah di sini. Untuk kata sandi, pakai kartu **Kata sandi** di halaman yang sama,
   lalu klik **Simpan kata sandi**.

Gunakan nama pengguna yang mudah Anda ingat, misalnya `ops.sekolah`. Nama pengguna boleh memakai spasi
(seperti akun yang sudah ada), tetapi sebaiknya tetap konsisten. Jangan memakai kata sandi sebagai nama
pengguna.

---

## 3. Mengenal layar aplikasi

Menu di sisi kiri:

| Menu | Kegunaan |
|---|---|
| **Beranda** | Ringkasan jumlah pegawai, surat tugas, SPPD, dan daftar surat terbaru. |
| **Pegawai** | Menambah, mengubah, menonaktifkan, dan mengimpor data pegawai. |
| **Surat Tugas** | Membuat surat tugas, memilih pegawai, mencetak, dan mengekspor. |
| **SPPD** | Melihat dan mengubah SPPD yang dibuat dari surat tugas. |
| **Laporan** | Mengisi laporan perjalanan dinas. |
| **Pengaturan** | Data sekolah, akun, kata sandi, logo/stempel, dan alamat akses. |
| **Cadangan Data** | Membuat dan memulihkan cadangan `.zip`. |

Pada layar kecil (laptop sempit atau ponsel), menu dibuka lewat tombol garis tiga di kiri atas.

---

## 4. Mengatur data sekolah

Buka menu **Pengaturan**. Isi atau periksa:

- **Identitas sekolah**: **Nama kabupaten/kota**, **Nama dinas pendidikan**, **Nama sekolah**,
  **Alamat**, **Email**, **Telepon**, **Kecamatan**, dan **Kabupaten**. Di kartu yang sama ada nama
  dan NIP kepala sekolah serta nama dan NIP bendahara.
- **Tempat dokumen**: **Kota penandatanganan** dan **Tempat SPPD dikeluarkan**.
- **Teks yang dipakai berulang**: **Tembusan** dan **Catatan perhatian di SPPD**.
- **Logo dan stempel**: unggah gambar PNG. Logo tampil di kop surat; stempel tampil di blok tanda tangan
  bila opsi stempel diaktifkan.
- **Yang ditampilkan di dokumen**:
  - **Stempel**, **paraf**, **nomor lembar**, dan **kode nomor** bersifat **opsional** dan **default mati**.
    Biarkan mati bila dinas tidak mewajibkan. Bila diaktifkan, isiannya muncul di dokumen; bila mati,
    tempatnya tetap ada untuk diisi tangan.
  - Opsi gaji pokok dan tingkat biaya juga opsional.

Klik **Simpan data sekolah** setelah mengubah pengaturan. Periksa hasilnya lewat **Cetak** pada salah satu surat.

---

## 5. Mengelola pegawai

### 5.1 Menambah atau mengubah pegawai

1. Buka menu **Pegawai**.
2. Klik **Tambah Pegawai**.
3. Isi nama (wajib), NIP, pangkat/golongan, jabatan, dan status aktif.
4. Klik **Simpan**.

Gunakan **Ubah** untuk memperbaiki data dan **Hapus** hanya bila pegawai benar-benar tidak dipakai.
Pegawai yang tidak lagi bertugas sebaiknya **dinonaktifkan**, bukan dihapus, agar surat lama tetap utuh.

### 5.2 Impor banyak pegawai dari Excel/CSV

1. Buka **Pegawai**, lalu klik **Unduh Template** untuk mendapatkan contoh berkas.
2. Isi template. Jangan mengubah nama kolom. Satu baris untuk satu pegawai.
3. Klik **Impor Pegawai**, pilih berkas, lalu periksa **pratinjau hasil impor**:
   - **ditambahkan** — pegawai baru;
   - **diperbarui** — NIP sudah ada, datanya diperbarui;
   - **digagalkan** — ada isian yang tidak valid, perbaiki baris tersebut.
4. Setelah yakin, jalankan impor.

NIP dipakai sebagai kunci pencocokan. Bila NIP kosong, pegawai diperlakukan sebagai data baru.

---

## 6. Membuat Surat Tugas

1. Buka menu **Surat Tugas**, klik **Buat Surat Tugas**.
2. Isi:
   - nomor surat tugas, tanggal surat;
   - maksud/kegiatan;
   - tanggal pelaksanaan dan tanggal selesai (boleh sama untuk 1 hari);
   - jam, tempat;
   - tembusan bila diperlukan;
   - nama dan NIP pejabat tujuan bila diperlukan.
3. Pilih pegawai lewat panel **Pilih Pegawai**. Untuk setiap pegawai:
   - isi **tugas** masing-masing (misalnya "Mengikuti rapat koordinasi kurikulum");
   - isi **tempat/tujuan khusus** hanya bila pegawai itu pergi ke tempat yang berbeda dari tempat umum
     surat. Bila sama, biarkan kosong.
   - atur urutan dengan tombol naik/turun bila perlu.
4. Pilih status:
   - **Draf** — masih bisa diubah bebas;
   - **Final** — dianggap sah; perubahan harus lewat "kembalikan ke draf".
5. Klik **Simpan**.

Ringkasan hari dan rentang tanggal tampil otomatis, misalnya **"Sabtu s/d Senin"** dan
**"3 (tiga) Hari"**. Perhitungan final tetap dilakukan aplikasi, bukan diketik manual.

### 6.1 Mengubah surat yang sudah final

1. Klik **Ubah** pada surat berstatus **Final**.
2. Centang **"Kembalikan ke draf untuk mengubah surat yang sudah final."**
3. Simpan perubahan. Status kembali menjadi **Draf**. Bila perlu final lagi, ubah status ke **Final**
   dan simpan.

Tanpa centang tersebut, aplikasi menolak perubahan surat final. Ini disengaja agar dokumen yang sudah
ditandatangani tidak berubah diam-diam.

### 6.2 Menghapus surat

Tombol **Hapus** menghapus surat tugas **beserta SPPD, pengikut, dan laporannya**. Aplikasi meminta
konfirmasi. Periksa nomor surat dengan teliti. Bila ragu, buat cadangan terlebih dahulu.

---

## 7. Membuat dan mengubah SPPD

SPPD dibuat dari surat tugas, bukan diketik dari nol.

1. Di daftar **Surat Tugas**, klik **Buat SPPD** pada baris surat yang sudah memiliki pegawai.
2. Aplikasi mengelompokkan pegawai berdasarkan tempat/tujuan:
   - tujuan sama → **satu SPPD kolektif** untuk semua pegawai tersebut;
   - tujuan berbeda → **SPPD terpisah**, dengan akhiran nomor `-1`, `-2`, dan seterusnya.
3. Buka menu **SPPD** untuk melihat hasilnya.
4. Klik **Ubah** pada SPPD untuk melengkapi:
   - tempat berangkat dan tempat tujuan;
   - tanggal berangkat dan kembali;
   - alat angkut;
   - instansi yang dibebani dan mata anggaran;
   - tempat dan tanggal dikeluarkan;
   - pengikut bila ada.

Bila data pegawai atau tujuan pada surat tugas berubah, kembali ke **Surat Tugas** dan klik
**Perbarui SPPD**. Aplikasi akan menyegarkan SPPD yang ada dan menghapus SPPD lama yang tujuannya sudah
tidak dipakai.

> SPPD tidak memuat rincian biaya/kuitansi. Fitur itu memang belum diaktifkan pada versi ini.

---

## 8. Mengisi Laporan Perjalanan

1. Buka menu **Laporan**, atau klik **Laporan / Ubah Laporan** pada baris surat tugas.
2. Pilih surat tugas bila belum terpilih.
3. Beberapa isian terisi otomatis: dasar surat, maksud/tujuan, waktu pelaksanaan, dan daerah tujuan.
   Bila ingin menulis sendiri, centang **Isi sendiri**. Untuk kembali ke isian otomatis, klik
   **Pakai lagi isian otomatis**. Periksa dan lengkapi bagian:
   - hadir dalam pertemuan;
   - petunjuk/arahan;
   - masalah/temuan;
   - saran/tindakan;
   - lain-lain;
   - tanggal laporan.
4. Nama petugas (bagian IV) diambil otomatis dari pegawai surat tugas, tidak diketik ulang.
5. Klik **Simpan Laporan**.

Satu surat tugas memiliki satu laporan. Menyimpan ulang akan memperbarui laporan yang sama.

---

## 9. Mencetak dokumen (kertas F4/Folio)

### 9.1 Membuka pratinjau

- Klik **Cetak** pada baris surat tugas, SPPD, atau laporan.
- Pratinjau terbuka di **jendela aplikasi sendiri**, bukan di Chrome/Edge. Dialog cetak muncul otomatis.
- Dari halaman **Surat Tugas**, ketiga dokumen (Surat Tugas, SPPD, Laporan) dicentang secara default.
  Dari halaman **SPPD** hanya SPPD yang dicentang; dari halaman **Laporan** hanya laporan.
- Bila ingin mengubah pilihan dokumen: **Batalkan** dialog cetak, centang/hilangkan centang pada toolbar
  pratinjau, lalu klik tombol **Cetak** di toolbar pratinjau.

### 9.2 Pengaturan di dialog cetak

1. Pilih printer.
2. Pilih ukuran kertas **F4/Folio, 215 × 330 mm**. Nama di Windows bisa **Folio** atau **F4**.
   Bila tidak ada, buat ukuran khusus 215 × 330 mm di properti printer Windows.
3. Skala **100%** (atau **Default**). Jangan memakai "Fit to page" bila ingin ukuran asli.
4. Orientasi **Portrait**.
5. Pastikan **Headers and footers** tidak dicentang. Aplikasi sudah mengatur margin dokumen agar
   tanggal/judul halaman bawaan browser tidak ikut tercetak.
6. Klik **Print**.

Untuk menyimpan sebagai PDF: pilih printer **Microsoft Print to PDF**, klik **Print**, lalu tentukan
folder dan nama berkas.

### 9.3 Memeriksa hasil

- Halaman pertama setiap dokumen memuat kop sekolah.
- Pada halaman belakang SPPD, blok **Pejabat yang memberi perintah** dan nama pejabat berada di tengah.
- Pada halaman Laporan, **DASAR SURAT DARI** memuat nomor surat lengkap, termasuk angka urutan surat.
- Surat tugas dengan banyak pegawai dapat memakai lebih dari satu halaman; halaman terakhir memuat
  tanda tangan dan tembusan.
- Tidak boleh ada halaman kosong di akhir dokumen. Bila ada, pastikan tidak memilih dokumen yang kosong
  (misalnya laporan yang belum dibuat).
- Bila hasil terpotong, periksa kembali ukuran kertas dan skala printer.

---

## 10. Mengekspor PDF dan Word

1. Klik **Ekspor** pada surat tugas/SPPD, atau **Ekspor Laporan** di halaman laporan.
2. Centang dokumen yang ingin dimasukkan. Dokumen yang belum dibuat tidak bisa dipilih.
3. Pilih format:
   - **PDF** — siap dicetak, ukuran F4 215 × 330 mm;
   - **Word (.docx)** — masih bisa diedit di Microsoft Word.
4. Klik tombol ekspor. Aplikasi menampilkan jendela **Simpan berkas**. Pilih folder, periksa nama berkas,
   lalu klik **Simpan**. Berkas baru ditulis setelah Anda menekan **Simpan**.
5. Bila Anda menekan **Batal** atau `ESC`, tidak ada berkas yang dibuat dan tidak muncul pesan "berhasil".
   Ini normal, bukan kesalahan.
6. Nama berkas sudah diisi otomatis dari jenis dokumen, maksud kegiatan, dan tanggal. Karakter khusus
   (`/`, `?`, `*`, tanda kutip, dan sebagainya) dibersihkan agar aman disimpan di Windows. Anda boleh
   mengganti nama tersebut di jendela **Simpan berkas**.

PDF dan Word memakai tata letak yang sama dengan pratinjau cetak. Jumlah halaman PDF mengikuti isi
dokumen; bila memilih ketiga dokumen, semuanya digabung dalam satu berkas.

---

## 11. Cadangan dan pemulihan data

### 11.1 Membuat cadangan

1. Buka **Cadangan Data**.
2. Klik **Cadangkan**.
3. Pilih folder penyimpanan. Bawaan: **Dokumen\SPPD-Cadangan**.
4. Berkas bernama `cadangan-sppd_YYYY-MM-DD_HHmm.zip` berisi database, logo, dan stempel.

Lakukan cadangan **setiap minggu** dan sebelum menghapus data, mengganti komputer, atau memperbarui
aplikasi. Simpan salinan di flash disk/Google Drive sekolah, jangan hanya di komputer yang sama.

### 11.2 Memulihkan cadangan

1. Pastikan berkas `.zip` berasal dari aplikasi ini dan tidak rusak.
2. Buka **Cadangan Data**, klik **Pulihkan**, pilih berkas.
3. Baca peringatan: data saat ini akan diganti. Aplikasi otomatis membuat
   `cadangan-otomatis-sebelum-restore_*.zip` di folder cadangan.
4. Setelah berhasil, aplikasi meminta **mulai ulang**. Data lama diganti dengan isi cadangan.
5. Masuk kembali dengan akun yang tersimpan di cadangan tersebut.

### 11.3 Memindahkan ke komputer baru

1. Di komputer lama: buat cadangan, lalu salin berkas `.zip` ke flash disk.
2. Di komputer baru: pasang aplikasi, lalu daftarkan akun sementara dan data sekolah seadanya.
3. Masuk, buka **Cadangan Data → Pulihkan**, pilih zip dari komputer lama.
4. Setelah aplikasi mulai ulang, masuk dengan akun lama. Logo dan stempel ikut pulih.

---

## 12. Memasang atau memperbarui aplikasi

### Cara paling mudah: tombol Perbarui di dalam aplikasi

Mulai versi 1.1.0, komputer utama tidak perlu mengunduh installer manual:

1. Buka aplikasi, lalu buka **Pengaturan**.
2. Pada kartu **Pembaruan aplikasi**, klik **Periksa pembaruan**.
3. Bila ada versi baru, klik **Perbarui sekarang**. Aplikasi membuat cadangan data otomatis lebih dulu,
   lalu mengunduh dan memasang pembaruan.
4. Saat pemasang berjalan, aplikasi akan ditutup dengan sendirinya. Buka kembali aplikasi setelahnya
   dan masuk seperti biasa.

Perlu koneksi internet untuk memeriksa dan mengunduh pembaruan. Bila tidak ada internet, aplikasi
tetap bisa dipakai seperti biasa; pembaruan bisa ditunda sampai tersambung lagi. Data, logo, stempel,
dan akun tidak berubah setelah pembaruan.

### Cara manual (cadangan)

1. Tutup aplikasi yang sedang berjalan.
2. Buat cadangan data terlebih dahulu lewat **Cadangan Data → Buat Cadangan**.
3. Unduh installer terbaru dari halaman **Releases** di GitHub proyek, lalu jalankan
   **`SPPD Sekolah_1.x.x_x64-setup.exe`**.
4. Bila Windows menampilkan **"Windows protected your PC"**:
   - klik **More info / Informasi selengkapnya**;
   - periksa nama berkas, lalu klik **Run anyway / Tetap jalankan**.
   Peringatan ini muncul karena installer belum ditandatangani digital, bukan karena berkas rusak.
5. Ikuti proses pemasangan. Data di `%APPDATA%\id.sch.sppd.sekolah` **tidak dihapus** oleh installer.
6. Buka aplikasi dan masuk dengan akun yang sama.

Tombol **Perbarui** hanya tampil di komputer utama. Di laptop/HP yang membuka aplikasi lewat browser,
pembaruan tetap dilakukan di komputer utama.

Jangan menghapus folder `%APPDATA%\id.sch.sppd.sekolah` kecuali benar-benar ingin memulai dari nol.
Folder itu berisi database, logo, stempel, dan pengaturan.

---

## 13. Memakai dari perangkat lain (jaringan sekolah)

Komputer yang menjalankan aplikasi menjadi **host**. Perangkat lain (laptop/HP) membuka aplikasi lewat
browser di jaringan yang sama.

1. Di komputer host, buka aplikasi dan biarkan tetap berjalan.
2. Buka menu **Pengaturan**, cari kartu **Buka dari laptop atau HP lain**. Catat alamat yang tampil,
   misalnya `http://192.168.1.116:8000`.
3. Pastikan perangkat lain terhubung ke Wi-Fi/jaringan yang sama.
4. Bila Windows Firewall bertanya saat aplikasi pertama dijalankan, centang **Jaringan privat** dan
   klik **Izinkan**.
5. Di browser perangkat lain, buka alamat tersebut. Halaman masuk aplikasi akan tampil.
6. Masuk dengan akun yang sama. Beberapa perangkat boleh membuka bersamaan, tetapi sebaiknya tidak
   menyimpan data yang sama pada waktu yang persis bersamaan.

Bila alamat tidak bisa dibuka: pastikan komputer host menyala **dan aplikasinya masih terbuka**—saat
aplikasi ditutup, server kecilnya ikut berhenti sehingga alamat LAN tidak merespons. Periksa juga alamat
dan port, jaringan yang sama, serta izin firewall. Port dapat berubah (8000 → 8001 dan seterusnya) bila
8000 sedang dipakai; alamat terbaru selalu tampil di Pengaturan.

---

## 14. Masalah yang sering terjadi

| Gejala | Yang perlu diperiksa |
|---|---|
| Pesan "Aplikasi belum siap" terus muncul | Tunggu beberapa detik, klik **Coba lagi**. Bila tetap gagal, buka folder log dan periksa `server.log`. Pastikan tidak ada aplikasi lain yang memakai alamat 8000. |
| Alamat LAN tidak bisa dibuka dari HP | Host harus menyala dan aplikasi terbuka; perangkat harus di jaringan yang sama; firewall mengizinkan jaringan privat; gunakan alamat/port terbaru dari Pengaturan. |
| Pratinjau cetak kosong | Tunggu sampai dokumen selesai dimuat, lalu klik **Cetak** lagi. Pastikan surat memiliki pegawai dan dokumen yang dipilih memang sudah dibuat. |
| Dialog cetak tidak muncul | Klik tombol **Cetak** di toolbar pratinjau. Bila jendela pratinjau tertutup, ulangi dari daftar surat. |
| Hasil cetak terpotong | Pilih kertas Folio/F4 215 × 330 mm dan skala 100%; jangan A4 dengan "fit". |
| Muncul tanggal/judul halaman di hasil cetak | Hilangkan centang **Headers and footers** di dialog cetak. |
| PDF/Word tidak muncul di folder pilihan | Pastikan Anda menekan **Simpan**, bukan **Batal**, di jendela **Simpan berkas**. Periksa ruang disk dan izin folder. |
| Jendela CMD berkedip saat aplikasi dibuka | Gunakan installer terbaru. Versi terbaru sudah menyembunyikan jendela konsol. Bila masih muncul, catat waktunya dan laporkan. |
| Nomor surat di halaman Laporan tidak lengkap | Buka aplikasi sekali sampai selesai: versi terbaru membersihkan salinan nomor lama otomatis. Bila masih kurang, periksa nomor di menu **Surat Tugas**. |
| SmartScreen memblokir installer | Klik **More info → Run anyway** hanya untuk berkas yang dipercaya. |
| Data hilang atau aplikasi rusak | Pulihkan cadangan terakhir lewat **Cadangan Data → Pulihkan**. |

Bila masalah berlanjut, catat pesan yang muncul, waktu kejadian, dan langkah yang dilakukan, lalu
hubungi pembuat aplikasi. Jangan mengirim berkas database berisi data pribadi pegawai lewat saluran
umum.

---

## 15. Alur singkat harian

1. Nyalakan aplikasi → masuk.
2. Buat **Surat Tugas** dan pilih pegawai beserta tugasnya.
3. Klik **Buat SPPD**; lengkapi data perjalanan di menu SPPD.
4. Isi **Laporan** setelah perjalanan selesai.
5. Klik **Cetak**, pilih kertas F4, periksa pratinjau, lalu cetak.
6. Bila perlu berkas digital, klik **Ekspor** dan pilih PDF atau Word.
7. Cadangkan data secara berkala.
