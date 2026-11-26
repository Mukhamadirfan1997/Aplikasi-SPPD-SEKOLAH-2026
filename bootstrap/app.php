<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\UnauthorizedException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // API tidak boleh dialihkan ke halaman login web; kirim JSON 401.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');

        // Aplikasi memakai token Sanctum, bukan session web; tabel sessions
        // memang tidak dibuat, jadi middleware session/CSRF dilepas dari grup web.
        $middleware->web(remove: [
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        ]);

        // Pembatasan laju login didaftarkan di AppServiceProvider.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Format error JSON seragam untuk seluruh endpoint API.
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'pesan' => 'Data tidak valid.',
                    'kesalahan' => $exception->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'pesan' => 'Autentikasi diperlukan. Silakan masuk.',
                    'kesalahan' => [],
                ], 401);
            }
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'pesan' => 'Akses ditolak.',
                    'kesalahan' => [],
                ], 403);
            }
        });

        // Laravel mengubah AuthorizationException menjadi AccessDeniedHttpException.
        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'pesan' => $request->is('api/register')
                        ? 'Akun sudah terdaftar. Silakan masuk.'
                        : 'Akses ditolak.',
                    'kesalahan' => [],
                ], 403);
            }
        });

        $exceptions->render(function (UnauthorizedException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'pesan' => $request->is('api/register')
                        ? 'Akun sudah terdaftar. Silakan masuk.'
                        : 'Akses ditolak.',
                    'kesalahan' => [],
                ], 403);
            }
        });

        // Model yang tidak ditemukan diubah Laravel menjadi NotFoundHttpException
        // sebelum callback render dijalankan, sehingga yang ditangkap di sini.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'pesan' => 'Data yang diminta tidak ditemukan.',
                    'kesalahan' => [],
                ], 404);
            }
        });

        // Tautan pratinjau cetak yang kedaluwarsa/diubah mendapat halaman ramah.
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if ($request->is('cetak/*')) {
                return response()->view('cetak.tautan-kedaluwarsa', [], 403);
            }
        });

        // Kesalahan HTTP lain (mis. metode tidak diizinkan) tetap membalas JSON sesuai kodennya.
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'pesan' => $exception->getMessage() ?: 'Terjadi kesalahan pada permintaan.',
                    'kesalahan' => [],
                ], $exception->getStatusCode());
            }
        });

        // Tangkap kesalahan lain agar API selalu membalas JSON, bukan halaman debug HTML.
        $exceptions->render(function (\Throwable $exception, Request $request) {
            if ($request->is('api/*')) {
                $isi = [
                    'pesan' => 'Terjadi kesalahan pada server.',
                    'kesalahan' => [],
                ];

                if (config('app.debug')) {
                    $isi['detail'] = $exception->getMessage();
                }

                return response()->json($isi, 500);
            }
        });
    })->create();

/*
 * Di PHP built-in server, variabel lingkungan proses tidak selalu masuk ke
 * $_SERVER, padahal Laravel membaca LARAVEL_STORAGE_PATH dari sana. Tanpa
 * baris ini folder storage (cache view, session, log) tetap memakai folder
 * instalasi, bukan AppData. getenv() dipakai agar tetap terbaca di server.
 */
$folderStorage = getenv('LARAVEL_STORAGE_PATH');
if (is_string($folderStorage) && $folderStorage !== '') {
    $app->useStoragePath($folderStorage);
}

return $app;
