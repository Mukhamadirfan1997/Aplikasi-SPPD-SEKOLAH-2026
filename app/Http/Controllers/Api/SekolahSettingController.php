<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LogoRequest;
use App\Http\Requests\SekolahSettingRequest;
use App\Http\Resources\SekolahSettingResource;
use App\Models\SekolahSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class SekolahSettingController extends Controller
{
    /**
     * Ambil baris pengaturan sekolah (bisa kosong sebelum registrasi).
     */
    public function index(): JsonResponse
    {
        $pengaturan = SekolahSetting::first() ?? new SekolahSetting();

        return (new SekolahSettingResource($pengaturan))->response();
    }

    /**
     * Simpan/perbarui pengaturan sekolah.
     */
    public function update(SekolahSettingRequest $request): JsonResponse
    {
        $pengaturan = SekolahSetting::firstOrNew([]);
        $pengaturan->fill($request->validated());
        $pengaturan->save();

        return response()->json([
            'pesan' => 'Pengaturan sekolah berhasil disimpan.',
            'data' => new SekolahSettingResource($pengaturan),
        ]);
    }

    /**
     * Unggah logo atau stempel ke storage/public.
     */
    public function unggahGambar(LogoRequest $request): JsonResponse
    {
        $pengaturan = SekolahSetting::firstOrFail();
        $path = Storage::disk('public')->putFile('gambar', $request->file('file'));

        $kolom = $request->input('jenis') === 'stempel' ? 'stempel_path' : 'logo_path';
        $pengaturan->update([$kolom => $path]);

        return response()->json([
            'pesan' => 'Gambar berhasil diunggah.',
            'data' => ['path' => $path, 'url' => Storage::disk('public')->url($path)],
        ]);
    }
}
