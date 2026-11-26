<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SekolahSetting;
use App\Models\SuratTugas;
use App\Support\EksporWord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

/**
 * Ekspor PDF dan Word (Fase 8). Sumber tata letak tetap template Blade
 * di resources/views/cetak/ agar hasil tidak bercabang dari pratinjau.
 */
class EksporController extends Controller
{
    private const DOKUMEN = ['surat_tugas', 'sppd', 'laporan'];

    private const NAMA_DOKUMEN = [
        'surat_tugas' => 'Surat-Tugas',
        'sppd' => 'SPPD',
        'laporan' => 'Laporan',
    ];

    /** Unduh PDF F4/Folio. */
    public function pdf(Request $request, SuratTugas $suratTugas): Response|JsonResponse
    {
        $siapan = $this->siapkan($request, $suratTugas);
        if ($siapan instanceof JsonResponse) {
            return $siapan;
        }

        [$surat, $sekolah, $dokumen] = $siapan;

        $html = view('cetak.ekspor', [
            'surat' => $surat,
            'sekolah' => $sekolah,
            'dokumenTerpilih' => $dokumen,
        ])->render();

        $html = $this->tandaiHalamanTerakhir($this->gambarLokal($html));

        $temp = storage_path('app/mpdf');
        File::ensureDirectoryExists($temp);

        $mpdf = new Mpdf([
            'format' => [215, 330],
            'marginLeft' => 20,
            'marginRight' => 15,
            'marginTop' => 15,
            'marginBottom' => 15,
            'default_font' => 'times',
            'tempDir' => $temp,
        ]);
        $mpdf->SetTitle('Ekspor '.$surat->nomor_surat_tugas);
        $mpdf->WriteHTML($html);

        $isi = $mpdf->Output('', 'S');

        return response($isi, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$this->namaBerkas($surat, $dokumen, 'pdf').'"')
            ->header('Cache-Control', 'no-store');
    }

    /** Unduh Word .docx yang masih bisa diedit. */
    public function docx(Request $request, SuratTugas $suratTugas): Response|JsonResponse
    {
        $siapan = $this->siapkan($request, $suratTugas);
        if ($siapan instanceof JsonResponse) {
            return $siapan;
        }

        [$surat, $sekolah, $dokumen] = $siapan;

        $penyimpanan = storage_path('app/ekspor');
        File::ensureDirectoryExists($penyimpanan);
        $lokasi = $penyimpanan.'/'.Str::random(16).'.docx';

        try {
            $word = new EksporWord($sekolah);
            $word->buat($surat, $dokumen)->save($lokasi);
            $isi = file_get_contents($lokasi);
        } finally {
            if (is_file($lokasi)) {
                unlink($lokasi);
            }
        }

        return response($isi, 200)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->header('Content-Disposition', 'attachment; filename="'.$this->namaBerkas($surat, $dokumen, 'docx').'"')
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Validasi pilihan dan siapkan data lengkap.
     * Mengembalikan JsonResponse bila validasi gagal, atau [surat, sekolah, dokumen].
     */
    private function siapkan(Request $request, SuratTugas $suratTugas): JsonResponse|array
    {
        $validasi = Validator::make($request->all(), [
            'dokumen' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validasi->fails()) {
            return response()->json([
                'pesan' => 'Pilihan dokumen tidak valid.',
                'kesalahan' => $validasi->errors(),
            ], 422);
        }

        $mentah = trim((string) $request->query('dokumen', ''));
        $pilih = $mentah === ''
            ? self::DOKUMEN
            : array_values(array_filter(array_map('trim', explode(',', $mentah))));

        $tidakDikenal = array_diff($pilih, self::DOKUMEN);
        if ($tidakDikenal) {
            return response()->json([
                'pesan' => 'Pilihan dokumen tidak dikenal: '.implode(', ', $tidakDikenal).'.',
            ], 422);
        }

        $suratTugas->load(['pegawai', 'sppd.pengikut', 'sppd.pegawaiBersama', 'laporanPerjalanan']);
        $sekolah = SekolahSetting::first() ?? new SekolahSetting();

        // Dokumen yang belum dibuat tidak ikut diekspor walau dicentang.
        $tersedia = array_values(array_filter($pilih, function (string $dokumen) use ($suratTugas): bool {
            if ($dokumen === 'sppd') {
                return $suratTugas->sppd->isNotEmpty();
            }
            if ($dokumen === 'laporan') {
                return (bool) $suratTugas->laporanPerjalanan;
            }

            return true;
        }));

        if (! $tersedia) {
            return response()->json([
                'pesan' => 'Dokumen yang dipilih belum tersedia pada surat tugas ini.',
            ], 422);
        }

        return [$suratTugas, $sekolah, $tersedia];
    }

    /**
     * Nama unduhan mengikuti pola panduan 8.6, aman untuk sistem berkas.
     */
    private function namaBerkas(SuratTugas $surat, array $dokumen, string $ekstensi): string
    {
        if ($dokumen === ['sppd'] && $surat->sppd->count() === 1) {
            $sppd = $surat->sppd->first();
            $pegawai = $sppd->pegawaiBersama->isNotEmpty()
                ? $sppd->pegawaiBersama->first()
                : $sppd->pegawai;
            $awal = 'SPPD_'.Str::slug($pegawai->nama ?? 'pegawai');
        } else {
            $awal = implode('_', array_map(fn (string $jenis) => self::NAMA_DOKUMEN[$jenis], $dokumen));
        }

        $maksud = Str::slug($surat->maksud ?: 'perjalanan-dinas');
        $tanggal = optional($surat->tanggal_pelaksanaan)->format('Ymd') ?: now()->format('Ymd');

        return Str::limit($awal.'_'.$maksud.'_'.$tanggal, 140, '').'.'.$ekstensi;
    }

    /**
     * mPDF perlu path lokal untuk gambar; asset() di template diganti sementara.
     */
    private function gambarLokal(string $html): string
    {
        $hasil = preg_replace_callback('/<img\b[^>]*\bsrc="([^"]+)"/i', function (array $cocok): string {
            $sumber = html_entity_decode($cocok[1], ENT_QUOTES, 'UTF-8');
            $lokasiUrl = parse_url($sumber, PHP_URL_PATH);

            if (! is_string($lokasiUrl) || ! preg_match('#/storage/(.+)$#', $lokasiUrl, $cocok2)) {
                return $cocok[0];
            }

            $lokal = Storage::disk('public')->path($cocok2[1]);
            if (! is_file($lokal)) {
                return $cocok[0];
            }

            return str_replace($cocok[1], str_replace('\\', '/', $lokal), $cocok[0]);
        }, $html);

        return $hasil ?? $html;
    }

    /** Halaman terakhir tidak boleh memaksa halaman kosong tambahan. */
    private function tandaiHalamanTerakhir(string $html): string
    {
        $penanda = 'class="halaman"';
        $posisi = strrpos($html, $penanda);

        if ($posisi === false) {
            return $html;
        }

        return substr_replace($html, 'class="halaman halaman-terakhir"', $posisi, strlen($penanda));
    }
}
