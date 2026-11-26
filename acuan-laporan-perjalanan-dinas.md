# Acuan Template — Laporan Perjalanan Dinas

Dokumen ini menjadi acuan bentuk, isi, dan aturan penformatan **Laporan Perjalanan Dinas**
yang dihasilkan oleh aplikasi SPPD.Placeholder ditulis dalam tanda kurung kurawal `{...}`
dan harus diganti dengan data nyata saat dokumen dicetak/diunduh.

---

## 1. Template Mentah (Placeholder)

```text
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

---

## 2. Daftar Field / Placeholder

| No | Bagian | Placeholder | Keterangan | Contoh Isi |
|----|--------|-------------|------------|------------|
| — | KOP | `[KOP]` | Kop instansi (logo + nama instansi + alamat). Diambil dari identitas aplikasi, bukan diisi per surat. | `PEMERINTAH KOTA X / DINAS PENDIDIKAN` |
| — | Judul | — | Tetap: `LAPORAN PERJALANAN DINAS`, ditulis di tengah (center). | — |
| I | DASAR SURAT DARI | `{dasar_surat}` | Nomor, tanggal, dan perihal surat perintah/SPPD yang menjadi dasar. | `Surat Perintah No. 090/.../DPD, tanggal 12 November 2026` |
| II | MAKSUD DAN TUJUAN | `{maksud_tujuan}` | Tujuan pelaksanaan tugas secara ringkas. | `Melakukan monitoring dan evaluasi kegiatan belajar mengajar` |
| III | WAKTU PELAKSANAAN | `{waktu_pelaksanaan}` | Rentang tanggal (dan jam bila perlu). | `12 s.d. 14 November 2026` |
| IV | NAMA PETUGAS | `{daftar nama pegawai yang ditugaskan}` | Daftar pegawai yang ditugaskan. Bisa satu atau banyak nama, ditulis per baris atau dipisah koma. | `Drs. A. Supardi, M.Pd.; Siti Rahmawati, S.Pd.` |
| V | DAERAH TUJUAN / INSTANSI YANG DIKUNJUNGI | `{daerah_tujuan}` | Lokasi/instansi tujuan kunjungan. | `SMA Negeri 1 Kota X` |
| VI | HADIR DALAM PERTEMUAN | `{hadir_dalam_pertemuan}` | Pihak yang hadir mewakili instansi tujuan (nama + jabatan). | `Kepala Sekolah dan 5 guru mata pelajaran` |
| VII | PETUNJUK / ARAH YANG DIBERIKAN | `{petunjuk_arahan}` | Arahan/tindak lanjut yang disampaikan pada pertemuan. | `Menindaklanjuti hasil monitoring paling lambat 30 November 2026` |
| VIII | MASALAH TEMUAN | `{masalah_temuan}` | Temuan atau kendala di lapangan. Isi `-` bila tidak ada. | `Belum tersedianya laboratorium komputer` |
| IX | SARAN TINDAKAN | `{saran_tindakan}` | Rekomendasi tindak lanjut atas temuan. | `Mengajukan pengadaan perangkat komputer` |
| X | LAIN-LAIN | `{lain_lain}` | Keterangan tambahan di luar poin I–IX. Isi `-` bila tidak ada. | `Foto kegiatan terlampir` |
| — | Kota penandatanganan | `{kota_penandatanganan}` | Kota tempat laporan ditandatangani, diikuti koma. | `Kota X` |
| — | Tanggal laporan | `{tanggal_laporan}` | Tanggal laporan dibuat, setelah koma. | `18 November 2026` |
| — | Blok pelapor | `{nip}` | NIP tiap pegawai. Dipakai berulang, satu nilai untuk setiap blok pegawai. | `19750101 200311 1 003` |

> **Catatan:** pada field IV, placeholder `{daftar nama pegawai yang ditugaskan}` bersifat deskriptif.
> Saat generate dokumen, nilai ini berasal dari daftar pegawai pada SPPD yang sama.
> `{nip}` juga berasal dari daftar pegawai yang sama, sehingga jumlah blok tanda tangan
> harus sama dengan jumlah nama pada field IV.

---

## 3. Aturan Penformatan

1. **KOP** berada di baris paling atas, di tengah, sesuai identitas instansi.
2. **Judul** `LAPORAN PERJALANAN DINAS` ditulis di tengah dengan huruf kapital.
3. Bagian **I–X** memakai nomor Romawi, rata kiri, dengan titik dua sebagai pemisah
   antara label dan nilai. Label sejajar menggunakan spasi tetap seperti pada template.
4. Baris nilai yang panjang boleh **wrap** ke baris berikutnya dengan indentasi yang rapi;
   nomor dan label tidak boleh terpotong.
5. **Blok tanda tangan / pelapor**
   - Satu blok dibuat untuk **setiap pegawai** yang tercantum pada field IV.
   - Tiap blok berisi tiga baris:
     1. `NAMA` (huruf kapital),
     2. `NIP.{nip}` (awalan `NIP.` diikuti nilai nip),
     3. `(....................)` sebagai ruang paraf/tanda tangan.
   - Blok-blok tersebut **disusun dua kolom** agar hemat halaman.
   - Apabila jumlah pegawai melebihi kapasitas satu halaman, blok **boleh lanjut
     ke halaman berikutnya** dengan pola dua kolom yang sama.
6. **Kota, tanggal, dan kata `PELAPOR`** ditulis di atas blok tanda tangan,
   rata kanan/kanan tengah sesuai contoh template.
7. Sisanya mengikuti template: tidak menambah atau mengurangi nomor bagian I–X
   tanpa persetujuan.

---

## 4. Contoh Terisi (Ringkas)

```text
[KOP DINAS PENDIDIKAN KOTA X]
              LAPORAN PERJALANAN DINAS

I    DASAR SURAT DARI                  : Surat Perintah No. 090/123/DPD, tanggal 12 November 2026
II   MAKSUD DAN TUJUAN                 : Melakukan monitoring dan evaluasi kegiatan belajar mengajar
III  WAKTU PELAKSANAAN                 : 12 s.d. 14 November 2026
IV   NAMA PETUGAS                      : Drs. A. Supardi, M.Pd.; Siti Rahmawati, S.Pd.
V    DAERAH TUJUAN / INSTANSI YANG DIKUNJUNGI : SMA Negeri 1 Kota X
VI   HADIR DALAM PERTEMUAN             : Kepala Sekolah dan 5 guru mata pelajaran
VII  PETUNJUK / ARAH YANG DIBERIKAN    : Menindaklanjuti hasil monitoring paling lambat 30 November 2026
VIII MASALAH TEMUAN                    : Belum tersedianya laboratorium komputer
IX   SARAN TINDAKAN                    : Mengajukan pengadaan perangkat komputer
X    LAIN-LAIN                         : Foto kegiatan terlampir

                                   Kota X, 18 November 2026
                                   PELAPOR

     DRS. A. SUPARDI, M.Pd.              SITI RAHMAWATI, S.Pd.
     NIP.19750101 200311 1 003           NIP.19820304 200604 2 012
     (....................)              (....................)
```

---

## 5. Peta Variabel untuk Implementasi

| Variabel template | Sumber data disarankan |
|-------------------|------------------------|
| `[KOP]` | Pengaturan identitas instansi |
| `{dasar_surat}` | `surat_perintah.no`, `surat_perintah.tanggal`, `surat_perintah.perihal` |
| `{maksud_tujuan}` | `sppd.maksud_tujuan` |
| `{waktu_pelaksanaan}` | `sppd.tanggal_mulai`, `sppd.tanggal_selesai` |
| `{daftar nama pegawai yang ditugaskan}` | `sppd.pegawai[].nama` |
| `{daerah_tujuan}` | `sppd.tujuan` / `sppd.instansi_tujuan` |
| `{hadir_dalam_pertemuan}` | `laporan.hadir_pertemuan` |
| `{petunjuk_arahan}` | `laporan.petunjuk_arahan` |
| `{masalah_temuan}` | `laporan.masalah_temuan` |
| `{saran_tindakan}` | `laporan.saran_tindakan` |
| `{lain_lain}` | `laporan.lain_lain` |
| `{kota_penandatanganan}` | `pengaturan.kota` |
| `{tanggal_laporan}` | `laporan.tanggal` |
| `{nip}` | `sppd.pegawai[].nip` (diulang per blok) |
