<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Membaca baris master Tempat Tujuan dari Excel/CSV.
 * Validasi per baris dilakukan di controller agar alasan kegagalan jelas.
 */
class TujuanImport implements ToCollection, WithHeadingRow
{
    /** @var array<int, array<string, mixed>> */
    public array $baris = [];

    /**
     * Simpan hasil baca berkas ke dalam array baris.
     */
    public function collection(Collection $rows): void
    {
        $this->baris = $rows->map(fn ($row) => $row->toArray())->all();
    }
}
