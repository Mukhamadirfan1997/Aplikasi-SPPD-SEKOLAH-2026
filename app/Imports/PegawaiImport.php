<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Membaca baris pegawai dari Excel/CSV. Validasi per baris dilakukan di controller
 * supaya pesan kesalahan bisa dikembalikan per nomor baris.
 */
class PegawaiImport implements ToCollection, WithHeadingRow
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
