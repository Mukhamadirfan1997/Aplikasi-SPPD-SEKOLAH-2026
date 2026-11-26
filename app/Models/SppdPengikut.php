<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SppdPengikut extends Model
{
    /**
     * Nama tabel sesuai skema (bukan bentuk jamak otomatis Laravel).
     *
     * @var string
     */
    protected $table = 'sppd_pengikut';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sppd_id',
        'nama',
        'umur',
        'hubungan_keterangan',
    ];

    /**
     * SPPD yang memuat pengikut ini.
     */
    public function sppd(): BelongsTo
    {
        return $this->belongsTo(Sppd::class);
    }
}
