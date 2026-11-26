<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestoreRequest;
use App\Support\CadanganData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(private readonly CadanganData $cadangan)
    {
    }

    /**
     * Buat cadangan .zip.
     *
     * Tanpa parameter folder, berkas langsung diunduh (dipakai browser LAN).
     * Dengan parameter folder (dipilih lewat dialog Tauri), berkas disimpan ke
     * folder tersebut dan respons berisi lokasinya.
     */
    public function backup(Request $request): BinaryFileResponse|JsonResponse
    {
        $folder = $request->input('folder');
        $simpan = $request->boolean('simpan') || filled($folder);

        try {
            if ($simpan) {
                $folder = $this->folderTujuan($folder);
                $hasil = $this->cadangan->buatZip($folder);

                return response()->json([
                    'pesan' => 'Cadangan berhasil dibuat.',
                    'data' => [
                        'nama' => $hasil['nama'],
                        'path' => $hasil['path'],
                        'ukuran' => $hasil['ukuran'],
                        'info' => $hasil['info'],
                    ],
                ], 201);
            }

            $hasil = $this->cadangan->buatZip();

            return response()
                ->download($hasil['path'], $hasil['nama'], ['Content-Type' => 'application/zip'])
                ->deleteFileAfterSend(true);
        } catch (RuntimeException $galat) {
            return response()->json([
                'pesan' => $galat->getMessage(),
                'kesalahan' => [],
            ], 500);
        }
    }

    /**
     * Daftar cadangan terakhir beserta pengingat bila sudah lebih dari 7 hari.
     */
    public function daftar(Request $request): JsonResponse
    {
        $folder = $request->filled('folder') ? $this->folderTujuan($request->input('folder')) : null;
        $daftar = $this->cadangan->daftar($folder);
        $terakhir = $daftar[0]['diubah_pada'] ?? null;
        $hariSejak = $terakhir ? now()->diffInDays(\Carbon\Carbon::parse($terakhir)) : null;

        return response()->json([
            'data' => $daftar,
            'folder_bawaan' => $this->cadangan->folderBawaan(),
            'terakhir' => $terakhir,
            'hari_sejak_terakhir' => $hariSejak,
            'perlu_pengingat' => $hariSejak === null || $hariSejak >= 7,
        ]);
    }

    /**
     * Pulihkan database dan gambar dari cadangan .zip.
     */
    public function restore(RestoreRequest $request): JsonResponse
    {
        try {
            $hasil = $this->cadangan->pulihkan($request->file('file')->getRealPath());

            return response()->json([
                'pesan' => 'Data berhasil dipulihkan. Aplikasi akan dimulai ulang agar perubahan dipakai.',
                'data' => $hasil,
            ]);
        } catch (RuntimeException $galat) {
            return response()->json([
                'pesan' => $galat->getMessage(),
                'kesalahan' => ['file' => [$galat->getMessage()]],
            ], 422);
        }
    }

    /** Folder tujuan yang valid dan dapat ditulisi. */
    private function folderTujuan(?string $folder): string
    {
        $folder = trim((string) $folder);

        if ($folder === '' || str_contains($folder, "\0")) {
            return $this->cadangan->folderBawaan();
        }

        if (! preg_match('#^([A-Za-z]:[\\\\/]|/)#', $folder)) {
            throw new RuntimeException('Folder tujuan cadangan harus berupa jalur lengkap.');
        }

        $folder = rtrim($folder, '\\/');

        try {
            File::ensureDirectoryExists($folder);
        } catch (\Throwable) {
            throw new RuntimeException('Folder tujuan cadangan tidak dapat dibuat. Pilih folder lain.');
        }

        if (! is_writable($folder)) {
            throw new RuntimeException('Folder tujuan cadangan tidak dapat ditulisi. Pilih folder lain.');
        }

        return $folder;
    }
}
