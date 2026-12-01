<?php

namespace App\Support;

use App\Models\SekolahSetting;
use App\Models\Sppd;
use App\Models\SuratTugas;
use App\Services\LaporanDataTurunan;
use App\Services\SppdDataTurunan;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;

/**
 * Penyusun berkas .docx dari data yang sama dengan template cetak.
 * Elemen Word dibangun nyata (tabel, paragraf, gambar), bukan konversi HTML,
 * supaya hasilnya masih bisa diedit rapi di Word.
 */
class EksporWord
{
    private const FONT = 'Times New Roman';

    private PhpWord $dokumen;

    private Section $bagian;

    public function __construct(private SekolahSetting $sekolah)
    {
        $this->dokumen = new PhpWord();
        $this->dokumen->setDefaultFontName(self::FONT);
        $this->dokumen->setDefaultFontSize(12);
    }

    /**
     * Susun satu berkas berisi dokumen yang dipilih, dipisah halaman baru.
     */
    public function buat(SuratTugas $surat, array $dokumen): PhpWord
    {
        $this->bagian = $this->dokumen->addSection([
            // F4/Folio: 215 x 330 mm, margin sama dengan CSS cetak (8.6).
            'pageSizeW' => Converter::cmToTwip(21.5),
            'pageSizeH' => Converter::cmToTwip(33),
            'marginLeft' => Converter::cmToTwip(2),
            'marginRight' => Converter::cmToTwip(1.5),
            'marginTop' => Converter::cmToTwip(1.5),
            'marginBottom' => Converter::cmToTwip(1.5),
        ]);

        $pertama = true;

        foreach ($dokumen as $jenis) {
            if (! $pertama) {
                $this->bagian->addPageBreak();
            }
            $pertama = false;

            match ($jenis) {
                'surat_tugas' => $this->tambahSuratTugas($surat),
                'sppd' => $this->tambahSppd($surat),
                'laporan' => $this->tambahLaporan($surat),
            };
        }

        return $this->dokumen;
    }

    /* ------------------------------------------------------------------ */
    /* Bagian yang dipakai bersama                                        */
    /* ------------------------------------------------------------------ */

    /** Tulis paragraf dengan font cetak yang seragam. */
    private function tulis(string $teks, array $font = [], array $paragraf = []): void
    {
        $this->tulisKe($this->bagian, $teks, $font, $paragraf);
    }

    /** Tulis paragraf ke section maupun ke dalam sel tabel. */
    private function tulisKe($wadah, string $teks, array $font = [], array $paragraf = []): void
    {
        $wadah->addText(
            $teks,
            array_merge(['name' => self::FONT, 'size' => 12], $font),
            $paragraf,
        );
    }

    /** Tulis beberapa baris sekaligus (teks sudah dipisah newline). */
    private function tulisBeberapaBaris($wadah, string $teks, array $font = [], array $paragraf = []): void
    {
        foreach (preg_split('/\r\n|\r|\n/', $teks) ?: [] as $baris) {
            $this->tulisKe($wadah, $baris, $font, $paragraf);
        }
    }

    /** Lokal file gambar di storage public, atau null bila tidak ada. */
    private function gambar(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $lokasi = Storage::disk('public')->path($path);

        return is_file($lokasi) ? str_replace('\\', '/', $lokasi) : null;
    }

    /** Kop surat: logo kiri, identitas tengah, garis ganda. */
    private function tambahKop(): void
    {
        $tabel = $this->bagian->addTable(['borderSize' => 0, 'cellMargin' => 0]);
        $tabel->addRow();

        $kiri = $tabel->addCell(Converter::cmToTwip(2.4));
        $logo = $this->gambar($this->sekolah->logo_path);
        if ($logo) {
            $kiri->addImage($logo, ['width' => Converter::cmToPixel(2.1)]);
        }

        $tengah = $tabel->addCell(Converter::cmToTwip(13.2));
        $identitas = array_filter([
            $this->sekolah->nama_pemda,
            $this->sekolah->nama_dinas,
            $this->sekolah->nama_sekolah,
        ]);
        $daftarIdentitas = array_values($identitas);

        foreach ($daftarIdentitas as $indeks => $baris) {
            $this->tulisKe(
                $tengah,
                (string) $baris,
                ['bold' => true, 'size' => $indeks === count($daftarIdentitas) - 1 ? 14 : 12],
                ['alignment' => 'center', 'spaceAfter' => 0],
            );
        }

        $alamat = 'Alamat : '.($this->sekolah->alamat ?: '........................................................');
        if ($this->sekolah->email) {
            $alamat .= '   Email : '.$this->sekolah->email;
        }
        if ($this->sekolah->telepon) {
            $alamat .= '   Telp. '.$this->sekolah->telepon;
        }

        $this->tulisKe($tengah, $alamat, ['size' => 9, 'italic' => true], [
            'alignment' => 'center',
            'spaceBefore' => 40,
        ]);

        $tabel->addCell(Converter::cmToTwip(2.4));

        // Garis ganda tebal-tipis sesuai partials/kop.blade.php.
        $this->tulis('', [], ['borderBottomSize' => 12, 'borderBottomColor' => '000000', 'spaceAfter' => 0]);
        $this->tulis('', [], ['borderBottomSize' => 4, 'borderBottomColor' => '000000', 'spaceAfter' => 120]);
    }

    /** Blok tanda tangan kepala sekolah, kanan. */
    private function tambahTtd(string $tanggal, array $barisJabatan): void
    {
        $tabel = $this->bagian->addTable(['borderSize' => 0, 'cellMargin' => 0, 'alignment' => 'right']);
        $tabel->addRow();

        if ($this->sekolah->tampilkan_paraf) {
            $this->tulisKe($tabel->addCell(Converter::cmToTwip(1.8)), 'Paraf', ['size' => 8], [
                'alignment' => 'center',
                'borderSize' => 6,
            ]);
        }

        $sel = $tabel->addCell(Converter::cmToTwip(8.5));

        if ($tanggal !== '') {
            $this->tulisKe($sel, $this->sekolah->kota_penandatanganan.', '.$tanggal);
        }
        foreach ($barisJabatan as $baris) {
            $this->tulisKe($sel, (string) $baris);
        }

        $this->tulisKe($sel, '', [], ['spaceBefore' => Converter::cmToTwip(2.2)]);

        if ($this->sekolah->tampilkan_stempel) {
            $stempel = $this->gambar($this->sekolah->stempel_path);
            if ($stempel) {
                $sel->addImage($stempel, ['width' => Converter::cmToPixel(2.8)]);
            }
        }

        $this->tulisKe($sel, (string) $this->sekolah->kepala_sekolah_nama, ['bold' => true, 'underline' => true]);
        $this->tulisKe($sel, 'NIP. '.($this->sekolah->kepala_sekolah_nip ?: '................................'));
    }

    /** Tabel tanpa bingkai untuk rincian "Label : Nilai". */
    private function tabelRincian(array $pasangan): void
    {
        $tabel = $this->bagian->addTable(['borderSize' => 0]);

        foreach ($pasangan as [$label, $nilai]) {
            $tabel->addRow();
            $tabel->addCell(Converter::cmToTwip(2.2))->addText((string) $label);
            $tabel->addCell(Converter::cmToTwip(0.4))->addText(':');
            $this->tulisBeberapaBaris($tabel->addCell(), (string) $nilai);
        }
    }

    /* ------------------------------------------------------------------ */
    /* Surat Tugas                                                         */
    /* ------------------------------------------------------------------ */

    private function tambahSuratTugas(SuratTugas $surat): void
    {
        $this->tambahKop();

        $this->tulis('S U R A T   T U G A S', ['bold' => true, 'underline' => true, 'size' => 14], [
            'alignment' => 'center',
            'spaceBefore' => 120,
            'spaceAfter' => 40,
        ]);
        $this->tulis('Nomor : '.$surat->nomor_surat_tugas, [], ['alignment' => 'center', 'spaceAfter' => 200]);

        $this->tulis('I. DARI', ['bold' => true]);
        $this->tulis(sprintf(
            'Kepala Sekolah %s Kecamatan %s Kabupaten %s.',
            $this->sekolah->nama_sekolah,
            $this->sekolah->kecamatan,
            $this->sekolah->kabupaten,
        ));

        $this->tulis('II. MENUGASKAN', ['bold' => true]);
        $this->tulis('Kepada');

        $tabel = $this->bagian->addTable(['borderSize' => 6, 'borderColor' => '000000']);
        $tabel->addRow();
        foreach (['NO', 'NAMA', 'NIP', 'TUGAS'] as $judul) {
            $this->tulisKe($tabel->addCell(), $judul, ['bold' => true], ['alignment' => 'center']);
        }

        foreach ($surat->pegawai as $pegawai) {
            $tabel->addRow();
            $this->tulisKe($tabel->addCell(Converter::cmToTwip(1)), (string) ($surat->pegawai->search($pegawai, true) + 1), [], ['alignment' => 'center']);
            $tabel->addCell(Converter::cmToTwip(7))->addText((string) $pegawai->nama);
            $tabel->addCell(Converter::cmToTwip(4.2))->addText((string) ($pegawai->nip ?: '-'));
            $tabel->addCell(Converter::cmToTwip(5.8))->addText((string) ($pegawai->pivot->tugas ?: $pegawai->jabatan));
        }

        $this->tulis('III. ISI TUGAS :', ['bold' => true]);
        $this->tulis($surat->maksud.' pada :');
        $this->tabelRincian([
            ['Hari', $surat->hari ?: Terbilang::rentangHari($surat->tanggal_pelaksanaan, $surat->tanggal_selesai)],
            ['Tanggal', Terbilang::rentangTanggal($surat->tanggal_pelaksanaan, $surat->tanggal_selesai)],
            ['Jam', $surat->jam ?: '................................'],
            ['Tempat', $surat->tujuanTugas->pluck('nama_tempat')->filter()->implode(', ') ?: $surat->tempat],
        ]);

        $this->tulis('IV. Demikian Surat Tugas ini dibuat agar dilaksanakan dengan sebaik-baiknya.');

        $this->tambahTtd(Terbilang::tanggal($surat->tanggal_surat), array_filter([
            'Kepala '.$this->sekolah->nama_sekolah,
            $this->sekolah->kecamatan ? 'Kecamatan '.$this->sekolah->kecamatan : null,
        ]));

        $tembusan = $surat->tembusan ?: $this->sekolah->tembusan_default;
        if ($tembusan) {
            $this->tulis('Tembusan disampaikan kepada :', ['bold' => true], ['spaceBefore' => 200]);
            $nomor = 1;
            foreach (preg_split('/\r\n|\r|\n/', $tembusan) ?: [] as $baris) {
                if (trim($baris) !== '') {
                    $this->tulis($nomor++.'. '.trim($baris));
                }
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* SPPD depan dan belakang                                            */
    /* ------------------------------------------------------------------ */

    private function tambahSppd(SuratTugas $surat): void
    {
        $pertama = true;

        foreach ($surat->sppd as $sppd) {
            if (! $pertama) {
                $this->bagian->addPageBreak();
            }
            $pertama = false;

            $this->tambahSppdDepan($surat, $sppd);
            $this->bagian->addPageBreak();
            $this->tambahSppdBelakang($surat, $sppd);
        }
    }

    /** Daftar pegawai efektif SPPD dari service terpusat. */
    private function daftarPegawai(Sppd $sppd)
    {
        return app(SppdDataTurunan::class)->nilai($sppd)['pegawai'];
    }

    private function tambahSppdDepan(SuratTugas $surat, Sppd $sppd): void
    {
        $this->tambahKop();
        $t = app(SppdDataTurunan::class)->nilai($sppd);
        $lembar = $this->sekolah->tampilkan_lembar_kode && filled($t['lembar_ke']) ? $t['lembar_ke'] : '........';
        $kode = $this->sekolah->tampilkan_lembar_kode && $sppd->kode_no ? $sppd->kode_no : '........';

        $this->tulis('Lembar ke : '.$lembar, [], ['alignment' => 'right', 'spaceAfter' => 0]);
        $this->tulis('Kode No   : '.$kode, [], ['alignment' => 'right', 'spaceAfter' => 0]);
        $this->tulis('Nomor     : '.($t['nomor_sppd'] ?: '....................'), [], ['alignment' => 'right', 'spaceAfter' => 120]);

        $this->tulis('SURAT PERINTAH PERJALANAN DINAS', ['bold' => true, 'underline' => true, 'size' => 13], [
            'alignment' => 'center',
            'spaceAfter' => 160,
        ]);

        $daftarPegawai = $t['pegawai'];
        $kolektif = $daftarPegawai->count() > 1;

        $namaPegawai = [];
        $rincianPegawai = [];
        foreach ($daftarPegawai as $pegawai) {
            $awal = $kolektif ? $daftarPegawai->search($pegawai, true) + 1 : null;
            $namaPegawai[] = $awal ? $awal.'. '.$pegawai->nama : $pegawai->nama;

            if ($kolektif) {
                $rincianPegawai[] = $awal.'. '.$pegawai->nama;
            }
            $rincianPegawai[] = 'a. '.($pegawai->pangkat_golongan ?: '-');
            $rincianPegawai[] = 'b. '.($pegawai->jabatan ?: '-');
            if ($this->sekolah->tampilkan_gaji_pokok) {
                $rincianPegawai[] = 'c. '.($pegawai->gaji_pokok !== null
                    ? 'Rp '.number_format((float) $pegawai->gaji_pokok, 0, ',', '.')
                    : '-');
            }
            if ($this->sekolah->tampilkan_tingkat_biaya) {
                $rincianPegawai[] = 'd. '.($pegawai->tingkat_biaya ?: '-');
            }
        }

        $labelPangkat = "a. Pangkat\nb. Jabatan";
        if ($this->sekolah->tampilkan_gaji_pokok) {
            $labelPangkat .= "\nc. Gaji Pokok";
        }
        if ($this->sekolah->tampilkan_tingkat_biaya) {
            $labelPangkat .= "\nd. Tingkat menurut perjalanan dinas";
        }

        $pengikut = $sppd->pengikut->isNotEmpty()
            ? $sppd->pengikut->map(fn ($item) => $item->nama.' - '.$item->umur.' - '.$item->hubungan_keterangan)->implode("\n")
            : "........................\n........................";

        $baris = [
            ['1', 'Pejabat berwenang yang memberi perintah', (string) $t['pejabat_pemberi_perintah_nama']],
            ['2', 'Nama pegawai yang diperintahkan', implode("\n", $namaPegawai)],
            ['3', $labelPangkat, implode("\n", $rincianPegawai)],
            ['4', 'Maksud perjalanan', (string) $t['maksud']],
            ['5', 'Alat angkutan yang dipergunakan', (string) $sppd->alat_angkut],
            ['6', "a. Tempat berangkat\nb. Tempat tujuan", 'a. '.$t['tempat_berangkat']."\nb. ".$t['tempat_tujuan']],
            ['7', "a. Lama perjalanan dinas\nb. Tanggal berangkat\nc. Tanggal harus kembali",
                'a. '.$t['lama_perjalanan_teks']."\n"
                .'b. '.Terbilang::tanggal($t['tanggal_berangkat'])."\n"
                .'c. '.Terbilang::tanggal($t['tanggal_kembali'])],
            ['8', 'Pengikut', $pengikut],
            ['9', 'Pembebanan anggaran', '1. Instansi : a. '.$sppd->instansi_beban."\n2. Mata anggaran : b. ".$sppd->mata_anggaran],
            ['10', 'Keterangan lain', (string) ($sppd->keterangan_lain ?: '-')],
        ];

        $tabel = $this->bagian->addTable(['borderSize' => 6, 'borderColor' => '000000']);
        foreach ($baris as [$nomor, $label, $nilai]) {
            $tabel->addRow();
            $this->tulisKe($tabel->addCell(Converter::cmToTwip(0.8)), (string) $nomor, [], ['alignment' => 'center']);
            $this->tulisBeberapaBaris($tabel->addCell(Converter::cmToTwip(6.2)), (string) $label);
            $this->tulisBeberapaBaris($tabel->addCell(Converter::cmToTwip(11)), (string) $nilai);
        }

        $this->tulis('Tembusan Disampaikan kepada Yth.', ['bold' => true], ['spaceBefore' => 160]);
        $tembusan = $t['tembusan_sppd'];
        if ($tembusan) {
            $nomor = 1;
            foreach (preg_split('/\r\n|\r|\n/', $tembusan) ?: [] as $barisTembusan) {
                if (trim($barisTembusan) !== '') {
                    $this->tulis($nomor++.'. '.trim($barisTembusan));
                }
            }
        } else {
            $this->tulis("1. ....................\n2. ....................\n3. ....................");
        }

        $this->tulis('Dikeluarkan di '.$t['tempat_dikeluarkan'], [], ['spaceBefore' => 160]);
        $this->tulis('Pada tanggal '.Terbilang::tanggal($t['tanggal_dikeluarkan']));
        $this->tambahTtd('', ['Kepala '.$this->sekolah->nama_sekolah]);
    }

    private function tambahSppdBelakang(SuratTugas $surat, Sppd $sppd): void
    {
        $t = app(SppdDataTurunan::class)->nilai($sppd);
        $pejabatNama = $t['pejabat_nama'] ?: '................................';
        $pejabatNip = $t['pejabat_nip'] ?: '................................';

        $tabel = $this->bagian->addTable(['borderSize' => 6, 'borderColor' => '000000']);
        $lebar = Converter::cmToTwip(9);

        $tabel->addRow();
        $this->tulisBeberapaBaris($tabel->addCell($lebar), implode("\n", [
            'I Berangkat dari : '.$t['tempat_berangkat'].' (tempat kedudukan)',
            'Pada tanggal : '.Terbilang::tanggal($t['tanggal_berangkat']),
            'Kepala Sekolah / Pejabat yang memberi perintah',
            '',
            $this->sekolah->kepala_sekolah_nama,
            'NIP. '.($this->sekolah->kepala_sekolah_nip ?: '................................'),
        ]));
        $this->tulisBeberapaBaris($tabel->addCell($lebar), 'Ke : '.$t['tempat_tujuan']);

        $tabel->addRow();
        $this->tulisBeberapaBaris($tabel->addCell($lebar), implode("\n", [
            'II Tiba di : '.$t['tempat_tujuan'],
            'Pada tanggal : '.Terbilang::tanggal($t['tanggal_berangkat']),
            ($t['pejabat_jabatan'] ?: 'Pejabat tujuan'),
            '',
            $pejabatNama,
            'NIP. '.$pejabatNip,
        ]));
        $this->tulisBeberapaBaris($tabel->addCell($lebar), implode("\n", [
            'Berangkat dari : '.$t['tempat_tujuan'],
            'Ke : '.$t['tempat_berangkat'],
            'Pada tanggal : '.Terbilang::tanggal($t['tanggal_kembali']),
            '',
            $this->sekolah->kepala_sekolah_nama,
            'NIP. '.($this->sekolah->kepala_sekolah_nip ?: '................................'),
        ]));

        $kosong = "Tiba di : ................................................\nBerangkat dari : ................................\nKe : ....................................................\nPada tanggal : ....................................\n";
        $tabel->addRow();
        $this->tulisBeberapaBaris($tabel->addCell($lebar), 'III '.$kosong);
        $this->tulisBeberapaBaris($tabel->addCell($lebar), 'IV '.$kosong);

        $tabel->addRow();
        $sel = $tabel->addCell(Converter::cmToTwip(18), ['gridSpan' => 2]);
        $this->tulisBeberapaBaris($sel, implode("\n", [
            'V Tiba kembali di : '.$t['tempat_berangkat'].' (tempat kedudukan)',
            'Pada tanggal : '.Terbilang::tanggal($t['tanggal_kembali']),
            'Telah diperiksa dengan keterangan bahwa perjalanan tersebut di atas benar dilakukan atas perintah dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.',
        ]));

        // Tanda tangan pejabat berada di tengah halaman, baik di cetak maupun di Word.
        $this->tulisBeberapaBaris($sel, implode("\n", [
            'Pejabat yang memberi perintah',
            '',
            $this->sekolah->kepala_sekolah_nama,
            'NIP. '.($this->sekolah->kepala_sekolah_nip ?: '................................'),
        ]), [], ['alignment' => 'center']);

        $tabel->addRow();
        $sel = $tabel->addCell(Converter::cmToTwip(18), ['gridSpan' => 2]);
        $this->tulisKe($sel, 'VI Catatan lain-lain', ['bold' => true]);
        $this->tulisKe($sel, '', [], ['spaceBefore' => Converter::cmToTwip(2)]);

        $tabel->addRow();
        $sel = $tabel->addCell(Converter::cmToTwip(18), ['gridSpan' => 2]);
        $this->tulisKe($sel, 'VII PERHATIAN :', ['bold' => true]);
        $this->tulisBeberapaBaris(
            $sel,
            $this->sekolah->teks_perhatian_sppd ?: '....................................................................................................',
            ['size' => 11],
        );
    }

    /* ------------------------------------------------------------------ */
    /* Laporan Perjalanan Dinas                                           */
    /* ------------------------------------------------------------------ */

    private function tambahLaporan(SuratTugas $surat): void
    {
        $laporan = $surat->laporanPerjalanan;
        if (! $laporan) {
            return;
        }

        $this->tambahKop();
        $nilai = app(LaporanDataTurunan::class)->nilai($surat, $laporan, $this->sekolah);

        $this->tulis('LAPORAN PERJALANAN DINAS', ['bold' => true, 'underline' => true, 'size' => 13], [
            'alignment' => 'center',
            'spaceAfter' => 180,
        ]);

        $bagian = [
            ['I', 'DASAR SURAT DARI', $nilai['dasar_surat']],
            ['II', 'MAKSUD DAN TUJUAN', $nilai['maksud_tujuan']],
            ['III', 'WAKTU PELAKSANAAN', $nilai['waktu_pelaksanaan']],
            ['V', 'DAERAH TUJUAN / INSTANSI YANG DIKUNJUNGI', $nilai['daerah_tujuan']],
            ['VI', 'HADIR DALAM PERTEMUAN', $nilai['hadir_dalam_pertemuan']],
            ['VII', 'PETUNJUK / ARAH YANG DIBERIKAN', $nilai['petunjuk_arahan']],
            ['VIII', 'MASALAH TEMUAN', $nilai['masalah_temuan']],
            ['IX', 'SARAN TINDAKAN', $nilai['saran_tindakan']],
            ['X', 'LAIN-LAIN', $nilai['lain_lain']],
        ];

        $pegawaiLaporan = $nilai['pegawai'];

        $tabel = $this->bagian->addTable(['borderSize' => 0]);
        foreach ($bagian as [$nomor, $label, $nilaiBaris]) {
            $this->tambahBarisLaporan($tabel, $nomor, $label, $nilaiBaris);

            if ($nomor === 'III') {
                $namaPetugas = [];
                foreach ($pegawaiLaporan as $pegawai) {
                    $namaPetugas[] = ($pegawaiLaporan->search($pegawai, true) + 1).'. '.$pegawai->nama
                        .($pegawai->nip ? ' (NIP. '.$pegawai->nip.')' : '');
                }
                $this->tambahBarisLaporan($tabel, 'IV', 'NAMA PETUGAS', implode("\n", $namaPetugas));
            }
        }

        $this->tulis($this->sekolah->kota_penandatanganan.', '.Terbilang::tanggal($nilai['tanggal_laporan']), [], [
            'alignment' => 'right',
            'spaceBefore' => 240,
        ]);
        $this->tulis('PELAPOR', ['bold' => true], ['alignment' => 'center', 'spaceBefore' => 160, 'spaceAfter' => 160]);

        $tabelPelapor = $this->bagian->addTable(['borderSize' => 0]);
        foreach ($pegawaiLaporan->chunk(2) as $pasangan) {
            $tabelPelapor->addRow();
            foreach ($pasangan as $pegawai) {
                $sel = $tabelPelapor->addCell(Converter::cmToTwip(9));
                $this->tulisKe($sel, mb_strtoupper((string) $pegawai->nama), ['bold' => true, 'underline' => true], ['alignment' => 'center']);
                $this->tulisKe($sel, 'NIP.'.($pegawai->nip ?: '................................'), [], ['alignment' => 'center']);
                $this->tulisKe($sel, '(....................)', [], ['alignment' => 'center', 'spaceBefore' => 200]);
            }
            if ($pasangan->count() === 1) {
                $tabelPelapor->addCell(Converter::cmToTwip(9));
            }
        }
    }

    private function tambahBarisLaporan($tabel, string $nomor, string $label, $nilai): void
    {
        $tabel->addRow();
        $tabel->addCell(Converter::cmToTwip(1.2))->addText($nomor);
        $tabel->addCell(Converter::cmToTwip(7.2))->addText($label, ['bold' => true]);
        $tabel->addCell(Converter::cmToTwip(0.4))->addText(':');
        $this->tulisBeberapaBaris($tabel->addCell(), (string) ($nilai ?: '-'));
    }
}
