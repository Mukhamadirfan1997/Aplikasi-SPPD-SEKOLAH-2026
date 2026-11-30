<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Membuat template impor master Tempat Tujuan (.xlsx dan .csv).
 */
class BuatTemplateTujuan extends Command
{
    /** @var string */
    protected $signature = 'template:tujuan {--force : Timpa template yang sudah ada}';

    /** @var string */
    protected $description = 'Buat template Excel dan CSV untuk impor master Tempat Tujuan';

    /**
     * Jalankan pembuatan template.
     */
    public function handle(): int
    {
        $folder = storage_path('app/templates');

        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $xlsx = $folder.DIRECTORY_SEPARATOR.'template-tujuan.xlsx';
        $csv = $folder.DIRECTORY_SEPARATOR.'template-tujuan.csv';

        if (! $this->option('force') && (file_exists($xlsx) || file_exists($csv))) {
            $this->warn('Template sudah ada. Gunakan --force untuk menimpanya.');

            return self::SUCCESS;
        }

        $header = ['nama_tempat', 'alamat', 'pejabat_nama', 'pejabat_nip', 'pejabat_jabatan', 'aktif'];
        $contoh = [
            'Kantor Kecamatan Rejoso',
            'Jl. Raya Rejoso No. 1',
            'CAMAT REJOSO',
            '197001011998031002',
            'Kepala Sekolah',
            '1',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([$header, $contoh], null, 'A1');
        $sheet->getStyle('A1:F1')->getFont()->setBold(true);

        foreach (range('A', 'F') as $kolom) {
            $sheet->getColumnDimension($kolom)->setWidth(30);
        }

        (new Xlsx($spreadsheet))->save($xlsx);

        $handle = fopen($csv, 'w');
        // Byte Order Mark agar Excel membaca UTF-8 dengan benar.
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $header);
        fputcsv($handle, $contoh);
        fclose($handle);

        $this->info('Template berhasil dibuat:');
        $this->line($xlsx);
        $this->line($csv);

        return self::SUCCESS;
    }
}
