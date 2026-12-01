{{--
    Gaya cetak bersama (Bagian 8 panduan): kertas F4/Folio, font serif,
    kop surat, tabel berbingkai, dan blok tanda tangan.
    Dipakai oleh pratinjau browser dan nantinya ekspor PDF (Fase 8)
    agar tata letak tidak bercabang. Hindari flexbox/grid di sini.
--}}
<style>
    @page { size: 215mm 330mm; margin: 15mm 15mm 15mm 20mm; }

    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 12pt;
        color: #000;
        line-height: 1.35;
    }

    .halaman { page-break-after: always; }
    .halaman-terakhir { page-break-after: auto !important; }

    table { border-collapse: collapse; width: 100%; }
    tr { break-inside: avoid; }
    td, th { vertical-align: top; }

    /* Kop surat */
    .kop td { border: none; padding: 0; vertical-align: middle; }
    .kop-logo { width: 24mm; text-align: center; }
    .gambar-logo { width: 21mm; height: auto; }
    .kop-teks { text-align: center; }
    .kop-baris { font-weight: bold; font-size: 12pt; line-height: 1.3; text-transform: uppercase; }
    .kop-sekolah { font-size: 14pt; }
    .kop-alamat { font-size: 9pt; font-style: italic; margin-top: 2px; }
    .kop-garis { border-top: 3px solid #000; border-bottom: 1px solid #000; height: 2px; margin: 3px 0 12px; }

    /* Judul dokumen */
    .judul-surat {
        text-align: center;
        font-weight: bold;
        font-size: 14pt;
        letter-spacing: 3px;
        text-decoration: underline;
        margin: 6px 0 2px;
    }
    .judul-sppd {
        text-align: center;
        font-weight: bold;
        font-size: 13pt;
        text-decoration: underline;
        text-decoration-thickness: 2px;
        margin: 6px 0 10px;
    }
    .judul-laporan {
        text-align: center;
        font-weight: bold;
        font-size: 13pt;
        text-decoration: underline;
        margin: 6px 0 14px;
    }
    .nomor-surat { text-align: center; margin-bottom: 14px; }

    /* Butir romawi Surat Tugas */
    .tabel-butir td { border: none; padding: 2px 0; }
    .butir-nomor { width: 10mm; }
    .butir-judul { font-weight: bold; }
    .butir-isi { margin: 2px 0 6px; }

    /* Tabel berbingkai */
    .tabel-berbingkai, .tabel-berbingkai th, .tabel-berbingkai td { border: 1px solid #000; }
    .tabel-berbingkai th, .tabel-berbingkai td { padding: 4px 6px; }
    .tabel-berbingkai th { text-align: center; font-weight: bold; }
    .rata-tengah { text-align: center; }

    .tabel-pegawai { margin: 4px 0 8px; }
    .tabel-pegawai .kolom-no { width: 10mm; }
    .tabel-pegawai .kolom-nip { width: 42mm; }
    .tabel-pegawai .kolom-tugas { width: 38mm; }

    /* Rincian Hari/Tanggal/Jam/Tempat */
    .tabel-rincian td { border: none; padding: 1px 0; }
    .rincian-label { width: 22mm; }

    /* Blok tanda tangan */
    .tabel-ttd { width: 85mm; margin-left: auto; margin-top: 18px; }
    .tabel-ttd td { border: none; padding: 1px 0; }
    .ruang-ttd { height: 22mm; position: relative; }
    .gambar-stempel { width: 28mm; height: auto; opacity: 0.9; }
    .nama-ttd { font-weight: bold; text-decoration: underline; }
    .kotak-paraf {
        width: 16mm;
        height: 12mm;
        border: 1px solid #000;
        font-size: 8pt;
        text-align: center;
        vertical-align: bottom;
    }

    .tembusan { margin-top: 16px; font-size: 11pt; }

    /* SPPD depan */
    .blok-kanan-atas { text-align: right; margin-bottom: 4px; }
    .tabel-sppd, .tabel-sppd th, .tabel-sppd td { border: 1px solid #000; }
    .tabel-sppd td { padding: 4px 6px; }
    .sppd-nomor { width: 8mm; text-align: center; }
    .sppd-label { width: 62mm; }
    .tabel-pengikut, .tabel-pengikut th, .tabel-pengikut td { border: 1px solid #000; }
    .tabel-pengikut th, .tabel-pengikut td { padding: 2px 6px; font-size: 11pt; }
    .tabel-pengikut .kolom-umur { width: 16mm; text-align: center; }
    .tabel-bawah td { border: none; padding: 0; vertical-align: top; }
    .tabel-bawah .kolom-kiri { width: 50%; padding-right: 8mm; }
    .nama-pegawai-sppd { font-weight: bold; margin-top: 2px; }

    /* SPPD belakang */
    .tabel-belakang, .tabel-belakang td { border: 1px solid #000; }
    .tabel-belakang td { padding: 6px 8px; width: 50%; }
    .romawi { font-weight: bold; display: inline-block; width: 8mm; }
    .baris-belakang { margin: 2px 0; }
    .label-belakang { display: inline-block; width: 34mm; }
    .ruang-ttd-kecil { height: 14mm; }
    .blok-ttd-tengah { text-align: center; }
    .blok-perhatian { font-size: 11pt; }

    /* Laporan */
    .tabel-laporan td { border: none; padding: 3px 0; }
    .laporan-nomor { width: 12mm; }
    .laporan-label { width: 72mm; }
    .laporan-titik { width: 4mm; }
    .tabel-pelapor { margin-top: 10px; }
    .tabel-pelapor td { border: none; width: 50%; padding: 6px 4mm 6px 0; text-align: center; }
    .pelapor-judul { text-align: center; font-weight: bold; margin-top: 16px; }
    .tanda-tangan-kurung { margin-top: 14mm; }
</style>
