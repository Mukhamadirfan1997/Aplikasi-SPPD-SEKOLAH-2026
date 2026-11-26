<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Membuat template impor pegawai (.xlsx dan .csv) di storage/app/templates.
 */
class BuatTemplatePegawai extends Command
{
    /** @var string */
    protected $signature = 'template:pegawai {--force : Timpa template yang sudah ada}';

    /** @var string */
    protected $description = 'Buat template Excel dan CSV untuk impor data pegawai';

    /**
     * Jalankan pembuatan template.
     */
    public function handle(): int
    {
        $folder = storage_path('app/templates');

        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $xlsx = $folder.DIRECTORY_SEPARATOR.'template-pegawai.xlsx';
        $csv = $folder.DIRECTORY_SEPARATOR.'template-pegawai.csv';

        if (! $this->option('force') && (file_exists($xlsx) || file_exists($csv))) {
            $this->warn('Template sudah ada. Gunakan --force untuk menimpanya.');

            return self::SUCCESS;
        }

        $header = ['nama', 'nip', 'pangkat_golongan', 'jabatan', 'gaji_pokok', 'tingkat_biaya', 'aktif'];
        $contoh = [
            'CONTOH NAMA PEGAWAI',
            '197501012003111003',
            'Penata Muda Tk. I, III/b',
            'Guru',
            '3250000',
            'III',
            '1',
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([$header, $contoh], null, 'A1');
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);

        foreach (range('A', 'G') as $kolom) {
            $sheet->getColumnDimension($kolom)->setWidth(28);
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
