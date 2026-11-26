<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RestoreRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    /**
     * Unduh salinan file SQLite saat ini.
     */
    public function backup(): \Symfony\Component\HttpFoundation\BinaryFileResponse|JsonResponse
    {
        $path = database_path('database.sqlite');

        if (! file_exists($path)) {
            return response()->json([
                'pesan' => 'File database tidak ditemukan.',
                'kesalahan' => [],
            ], 404);
        }

        return response()->download($path, 'cadangan-'.date('Ymd-His').'.sqlite');
    }

    /**
     * Pulihkan database dari berkas cadangan SQLite.
     */
    public function restore(RestoreRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $sumber = $file->getRealPath();

        $handle = fopen($sumber, 'rb');
        $header = fread($handle, 16);
        fclose($handle);

        if ($header !== "SQLite format 3\x00") {
            return response()->json([
                'pesan' => 'Berkas bukan database SQLite yang valid.',
                'kesalahan' => ['file' => ['Berkas bukan database SQLite yang valid.']],
            ], 422);
        }

        $tujuan = database_path('database.sqlite');
        DB::purge('sqlite');

        if (! copy($sumber, $tujuan)) {
            return response()->json([
                'pesan' => 'Gagal memulihkan database.',
                'kesalahan' => [],
            ], 500);
        }

        return response()->json(['pesan' => 'Database berhasil dipulihkan. Silakan muat ulang aplikasi.']);
    }
}
