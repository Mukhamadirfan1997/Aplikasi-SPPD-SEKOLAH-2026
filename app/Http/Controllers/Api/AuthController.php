<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GantiPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\PerbaruiAkunRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\SekolahSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Cek apakah pendaftaran akun pertama masih tersedia.
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'tersedia' => User::count() === 0,
        ]);
    }

    /**
     * Daftarkan akun pertama sekaligus isi data sekolah (first-run setup).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        if (User::count() > 0) {
            return response()->json([
                'pesan' => 'Akun sudah terdaftar. Silakan masuk.',
                'kesalahan' => [],
            ], 403);
        }

        $dataSekolah = $request->only([
            'nama_pemda',
            'nama_dinas',
            'nama_sekolah',
            'alamat',
            'email',
            'telepon',
            'kecamatan',
            'kabupaten',
            'kota_penandatanganan',
            'tempat_dikeluarkan',
            'kepala_sekolah_nama',
            'kepala_sekolah_nip',
            'bendahara_nama',
            'bendahara_nip',
            'tembusan_default',
            'teks_perhatian_sppd',
        ]);

        // Lembar ke/Kode No kini default hidup (Fase 9b).
        $dataSekolah['tampilkan_lembar_kode'] = true;

        $user = DB::transaction(function () use ($request, $dataSekolah): User {
            $user = User::create($request->only(['nama', 'username', 'password']));

            SekolahSetting::firstOrCreate(
                ['nama_sekolah' => $dataSekolah['nama_sekolah']],
                $dataSekolah
            );

            return $user;
        });

        $token = $user->createToken('sppd-app')->plainTextToken;

        return response()->json([
            'pesan' => 'Registrasi berhasil. Data sekolah sudah tersimpan.',
            'data' => [
                'pengguna' => new UserResource($user),
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * Masuk dengan akun tunggal dan terbitkan token Sanctum.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Autentikasi memakai token Sanctum, bukan sesi web.
        $user = User::where('username', $request->input('username'))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return response()->json([
                'pesan' => 'Nama pengguna atau kata sandi salah.',
                'kesalahan' => [],
            ], 401);
        }

        // Satu akun -> satu token aktif; token lama dicabut saat login baru.
        $user->tokens()->delete();
        $token = $user->createToken('sppd-app')->plainTextToken;

        return response()->json([
            'pesan' => 'Berhasil masuk.',
            'data' => [
                'pengguna' => new UserResource($user),
                'token' => $token,
            ],
        ]);
    }

    /**
     * Keluar dengan mencabut token yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['pesan' => 'Berhasil keluar.']);
    }

    /**
     * Ganti kata sandi akun setelah verifikasi kata sandi lama.
     */
    public function gantiPassword(GantiPasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check($request->password_lama, $user->password)) {
            return response()->json([
                'pesan' => 'Kata sandi lama tidak sesuai.',
                'kesalahan' => ['password_lama' => ['Kata sandi lama tidak sesuai.']],
            ], 422);
        }

        $user->update(['password' => $request->password]);

        return response()->json(['pesan' => 'Kata sandi berhasil diubah.']);
    }

    /**
     * Perbarui nama dan nama pengguna akun yang sedang dipakai.
     */
    public function perbaruiAkun(PerbaruiAkunRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->only(['nama', 'username']));

        return response()->json([
            'pesan' => 'Akun berhasil diperbarui.',
            'data' => ['pengguna' => new UserResource($user)],
        ]);
    }
}
