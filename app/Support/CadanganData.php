<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Membuat dan memulihkan cadangan aplikasi dalam satu berkas .zip.
 *
 * Isi cadangan: database SQLite (disalin aman dengan VACUUM INTO),
 * folder storage/app/public (logo & stempel), dan info.json.
 */
class CadanganData
{
    /** Folder cadangan bawaan di Dokumen pengguna. */
    public function folderBawaan(): string
    {
        $home = getenv('USERPROFILE') ?: getenv('HOME') ?: storage_path('app');

        return rtrim($home, '\\/').DIRECTORY_SEPARATOR.'Documents'.DIRECTORY_SEPARATOR.'SPPD-Cadangan';
    }

    /** Nama berkas cadangan sesuai format yang disepakati. */
    public function namaBerkas(string $awalan = 'cadangan-sppd'): string
    {
        return $awalan.'_'.date('Y-m-d_Hi').'.zip';
    }

    /**
     * Buat cadangan. Bila $folder diisi, berkas disalin ke folder tersebut.
     * Bila tidak, berkas sementara dikembalikan dan pemanggil wajib menghapusnya.
     *
     * @return array{nama: string, path: string, ukuran: int, info: array<string, mixed>}
     */
    public function buatZip(?string $folder = null, ?string $nama = null): array
    {
        $kerja = storage_path('app/cadangan-kerja/'.bin2hex(random_bytes(6)));
        $sementara = storage_path('app/cadangan-kerja/'.bin2hex(random_bytes(6)).'.zip');

        File::ensureDirectoryExists(dirname($sementara));
        File::ensureDirectoryExists($kerja);

        try {
            $databaseKerja = $kerja.DIRECTORY_SEPARATOR.'database.sqlite';
            $this->salinDatabaseAman($databaseKerja);

            $info = [
                'aplikasi' => (string) config('app.name', 'SPPD Sekolah'),
                'versi_aplikasi' => VersiAplikasi::aplikasi(),
                'versi_skema' => VersiAplikasi::skema(),
                'jumlah_migrasi' => VersiAplikasi::jumlahMigrasi(),
                'dibuat_pada' => now()->toIso8601String(),
                'database' => 'database.sqlite',
            ];

            $zip = new ZipArchive();
            $hasilBuka = $zip->open($sementara, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($hasilBuka !== true) {
                throw new RuntimeException('Berkas cadangan tidak dapat dibuat. Periksa ruang disk dan izin folder data.');
            }

            $zip->addFile($databaseKerja, 'database.sqlite');
            $zip->addFromString('info.json', json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            $this->tambahkanFolderStorage($zip, storage_path('app/public'), 'storage/public');
            $zip->close();

            $nama = $nama ?: $this->namaBerkas();
            $path = $sementara;

            if ($folder !== null) {
                $folder = rtrim($folder, '\\/');
                File::ensureDirectoryExists($folder);
                $tujuan = $folder.DIRECTORY_SEPARATOR.$nama;

                // Hindari menimpa cadangan pada menit yang sama.
                $tujuan = $this->namaUnik($tujuan);
                $nama = basename($tujuan);

                if (! @copy($sementara, $tujuan)) {
                    throw new RuntimeException('Cadangan gagal disimpan ke folder tujuan. Periksa izin tulis folder tersebut.');
                }
                @unlink($sementara);
                $path = $tujuan;
            }

            return [
                'nama' => $nama,
                'path' => $path,
                'ukuran' => (int) @filesize($path),
                'info' => $info,
            ];
        } finally {
            File::deleteDirectory($kerja);
        }
    }

    /**
     * Daftar berkas cadangan terakhir dari folder Dokumen dan folder aplikasi.
     *
     * @return array<int, array{nama: string, path: string, ukuran: int, diubah_pada: string}>
     */
    public function daftar(?string $folder = null): array
    {
        $folder = $folder ?: $this->folderBawaan();
        $lokasi = [$folder, storage_path('app/cadangan')];
        $hasil = [];

        foreach ($lokasi as $direktori) {
            if (! is_dir($direktori)) {
                continue;
            }

            foreach (glob($direktori.DIRECTORY_SEPARATOR.'*.zip') ?: [] as $berkas) {
                $hasil[] = [
                    'nama' => basename($berkas),
                    'path' => $berkas,
                    'ukuran' => (int) @filesize($berkas),
                    'diubah_pada' => date('c', (int) @filemtime($berkas)),
                ];
            }
        }

        usort($hasil, fn (array $a, array $b): int => strcmp($b['diubah_pada'], $a['diubah_pada']));

        return $hasil;
    }

    /**
     * Salin database dengan aman memakai VACUUM INTO (bukan salin berkas mentah).
     */
    public function salinDatabaseAman(string $tujuan): void
    {
        File::ensureDirectoryExists(dirname($tujuan));
        @unlink($tujuan);

        $koneksi = DB::connection();
        $quoted = $koneksi->getPdo()->quote(str_replace('\\', '/', $tujuan));

        try {
            $koneksi->statement('PRAGMA wal_checkpoint(TRUNCATE)');
        } catch (Throwable) {
            // Bukan mode WAL; abaikan.
        }

        try {
            $koneksi->statement("VACUUM INTO {$quoted}");
        } catch (Throwable $galat) {
            throw new RuntimeException(
                'Database tidak dapat disalin dengan aman. Pastikan tidak ada proses lain yang mengunci berkas database. '.$galat->getMessage()
            );
        }

        if (! is_file($tujuan) || filesize($tujuan) === 0) {
            throw new RuntimeException('Salinan database kosong atau gagal dibuat.');
        }
    }

    /**
     * Pulihkan cadangan .zip. Cadangan kondisi saat ini dibuat lebih dulu dan
     * seluruh langkah dibatalkan (rollback) bila ada yang gagal.
     *
     * @return array{cadangan_otomatis: string, versi_skema: string, perlu_mulai_ulang: bool}
     */
    public function pulihkan(string $berkasZip): array
    {
        $kerja = storage_path('app/restore/'.bin2hex(random_bytes(6)));
        File::ensureDirectoryExists($kerja);

        try {
            $this->ekstrakZipAman($berkasZip, $kerja);

            $databaseBaru = $kerja.DIRECTORY_SEPARATOR.'database.sqlite';
            $infoPath = $kerja.DIRECTORY_SEPARATOR.'info.json';

            if (! is_file($databaseBaru)) {
                throw new RuntimeException('Berkas cadangan tidak memuat database.sqlite.');
            }
            if (! is_file($infoPath)) {
                throw new RuntimeException('Berkas cadangan tidak memuat info.json sehingga tidak dapat diverifikasi.');
            }

            $info = json_decode((string) file_get_contents($infoPath), true);
            if (! is_array($info) || empty($info['versi_skema'])) {
                throw new RuntimeException('info.json pada cadangan tidak valid.');
            }

            $versiCadangan = (string) $info['versi_skema'];
            $versiAplikasi = VersiAplikasi::skema();

            if (strcmp($versiCadangan, $versiAplikasi) > 0) {
                throw new RuntimeException(
                    'Cadangan dibuat oleh versi aplikasi yang lebih baru (skema '.$versiCadangan.'). '.
                    'Perbarui aplikasi terlebih dahulu sebelum memulihkan cadangan ini.'
                );
            }

            if ($this->headerSqlite($databaseBaru) === false) {
                throw new RuntimeException('Berkas database di dalam cadangan bukan SQLite yang valid atau rusak.');
            }

            // 1. Cadangkan kondisi saat ini lebih dulu.
            $otomatis = $this->buatZip($this->folderBawaan(), 'cadangan-otomatis-sebelum-restore_'.date('Y-m-d_Hi').'.zip');

            // 2. Tutup koneksi database sebelum mengganti berkas.
            $dbTujuan = (string) config('database.connections.sqlite.database');
            $dbLama = $dbTujuan.'.sebelum-restore';
            $publicTujuan = storage_path('app/public');
            $publicLama = storage_path('app/public.sebelum-restore');

            DB::purge('sqlite');
            gc_collect_cycles();

            @unlink($dbLama);
            @unlink($dbTujuan.'-wal');
            @unlink($dbTujuan.'-shm');

            $databaseTerganti = false;
            $storageTerganti = false;

            try {
                if (is_file($dbTujuan) && ! @rename($dbTujuan, $dbLama)) {
                    if (! @copy($dbTujuan, $dbLama)) {
                        throw new RuntimeException('Database saat ini tidak dapat disalin untuk pengamanan restore.');
                    }
                    @unlink($dbTujuan);
                }

                if (! @copy($databaseBaru, $dbTujuan)) {
                    throw new RuntimeException('Berkas database tidak dapat diganti. Periksa izin tulis folder data.');
                }
                $databaseTerganti = true;

                File::deleteDirectory($publicLama);
                if (is_dir($publicTujuan) && ! @rename($publicTujuan, $publicLama)) {
                    throw new RuntimeException('Folder gambar (storage) tidak dapat diganti saat restore.');
                }
                File::ensureDirectoryExists($publicTujuan);
                $sumberStorage = $kerja.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'public';
                if (is_dir($sumberStorage)) {
                    $this->salinFolder($sumberStorage, $publicTujuan);
                }
                $storageTerganti = true;

                // 3. Jalankan migrasi bila cadangan lebih lama dari aplikasi.
                Artisan::call('migrate', ['--force' => true]);

                try {
                    Artisan::call('optimize:clear');
                } catch (Throwable) {
                    // Pembersihan cache bukan syarat keberhasilan restore.
                }
            } catch (Throwable $galat) {
                // 4. Kembalikan kondisi semula.
                DB::purge('sqlite');
                @unlink($dbTujuan.'-wal');
                @unlink($dbTujuan.'-shm');

                if ($databaseTerganti || is_file($dbLama)) {
                    @unlink($dbTujuan);
                    @rename($dbLama, $dbTujuan);
                }

                if ($storageTerganti) {
                    File::deleteDirectory($publicTujuan);
                    if (is_dir($publicLama)) {
                        @rename($publicLama, $publicTujuan);
                    }
                }

                throw new RuntimeException('Pemulihan gagal dan data lama sudah dikembalikan. '.$galat->getMessage());
            }

            @unlink($dbLama);
            File::deleteDirectory($publicLama);

            return [
                'cadangan_otomatis' => $otomatis['path'],
                'versi_skema' => $versiCadangan,
                'perlu_mulai_ulang' => true,
            ];
        } finally {
            File::deleteDirectory($kerja);
        }
    }

    /** Periksa tanda tangan berkas SQLite. */
    public function headerSqlite(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }
        $header = fread($handle, 16);
        fclose($handle);

        return $header === "SQLite format 3\x00";
    }

    /** Tambahkan isi folder storage ke zip dengan awalan tertentu. */
    private function tambahkanFolderStorage(ZipArchive $zip, string $sumber, string $awalan): void
    {
        if (! is_dir($sumber)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sumber, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $berkas) {
            if (! $berkas->isFile()) {
                continue;
            }
            $relatif = str_replace('\\', '/', substr($berkas->getPathname(), strlen($sumber) + 1));
            $zip->addFile($berkas->getPathname(), $awalan.'/'.$relatif);
        }
    }

    /** Ekstrak zip dengan menolak entri yang keluar dari folder kerja (zip slip). */
    private function ekstrakZipAman(string $berkasZip, string $tujuan): void
    {
        $zip = new ZipArchive();
        if ($zip->open($berkasZip) !== true) {
            throw new RuntimeException('Berkas cadangan bukan .zip yang valid atau rusak.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nama = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($nama === '' || str_starts_with($nama, '/') || preg_match('#(^|/)\.\.(/|$)#', $nama)) {
                    throw new RuntimeException('Isi berkas cadangan tidak aman (jalur tidak valid).');
                }
            }

            if (! $zip->extractTo($tujuan)) {
                throw new RuntimeException('Isi cadangan tidak dapat diekstrak. Periksa ruang disk.');
            }
        } finally {
            $zip->close();
        }
    }

    /** Salin isi folder secara rekursif. */
    private function salinFolder(string $sumber, string $tujuan): void
    {
        File::ensureDirectoryExists($tujuan);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sumber, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relatif = substr($item->getPathname(), strlen($sumber) + 1);
            $target = $tujuan.DIRECTORY_SEPARATOR.$relatif;

            if ($item->isDir()) {
                File::ensureDirectoryExists($target);
            } elseif (! @copy($item->getPathname(), $target)) {
                throw new RuntimeException('Gambar tidak dapat disalin saat restore: '.$relatif);
            }
        }
    }

    /** Pastikan nama berkas tidak menimpa cadangan lain pada menit yang sama. */
    private function namaUnik(string $path): string
    {
        if (! file_exists($path)) {
            return $path;
        }

        $info = pathinfo($path);
        $awalan = $info['filename'];
        $ekstensi = $info['extension'] ?? 'zip';

        for ($i = 2; $i < 100; $i++) {
            $calon = $info['dirname'].DIRECTORY_SEPARATOR.$awalan.'-'.$i.'.'.$ekstensi;
            if (! file_exists($calon)) {
                return $calon;
            }
        }

        return $info['dirname'].DIRECTORY_SEPARATOR.$awalan.'-'.time().'.'.$ekstensi;
    }
}
