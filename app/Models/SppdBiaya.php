<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model rincian biaya. Disiapkan lebih awal, belum dipakai pada fase awal.
 */
class SppdBiaya extends Model
{
    /**
     * Nama tabel sesuai skema (bukan bentuk jamak otomatis Laravel).
     *
     * @var string
     */
    protected $table = 'sppd_biaya';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sppd_id',
        'uraian',
        'qty',
        'satuan',
        'harga_satuan',
        'jumlah',
        'is_riil',
        'keterangan',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'harga_satuan' => 'decimal:2',
            'jumlah' => 'decimal:2',
            'is_riil' => 'boolean',
        ];
    }

    /**
     * SPPD yang memuat rincian biaya ini.
     */
    public function sppd(): BelongsTo
    {
        return $this->belongsTo(Sppd::class);
    }
}
