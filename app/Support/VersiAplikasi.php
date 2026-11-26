<?php

namespace App\Support;

/**
 * Informasi versi aplikasi dan skema database.
 *
 * Versi skema diambil dari nama berkas migrasi terakhir. Nama migrasi Laravel
 * selalu diawali tanggal sehingga bisa dibandingkan secara leksikografis:
 * cadangan dengan versi skema lebih besar berarti dibuat oleh aplikasi yang
 * lebih baru dan tidak boleh dipulihkan ke aplikasi lama.
 */
class VersiAplikasi
{
    /** Versi aplikasi yang ditampilkan dan disimpan di info.json cadangan. */
    public static function aplikasi(): string
    {
        return (string) config('app.version', '1.0.0');
    }

    /** Nama migrasi terakhir yang tersedia di aplikasi ini. */
    public static function skema(): string
    {
        $berkas = glob(database_path('migrations/*.php')) ?: [];
        sort($berkas);

        if ($berkas === []) {
            return '0';
        }

        return pathinfo(end($berkas), PATHINFO_FILENAME);
    }

    /** Jumlah berkas migrasi yang tersedia. */
    public static function jumlahMigrasi(): int
    {
        return count(glob(database_path('migrations/*.php')) ?: []);
    }
}
