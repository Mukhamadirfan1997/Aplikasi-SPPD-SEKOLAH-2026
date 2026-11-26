<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SppdPegawai extends Model
{
    /**
     * Nama tabel sesuai skema (bukan bentuk jamak otomatis Laravel).
     *
     * @var string
     */
    protected $table = 'sppd_pegawai';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'sppd_id',
        'pegawai_id',
        'urutan',
    ];

    /**
     * SPPD yang memuat pegawai ini.
     */
    public function sppd(): BelongsTo
    {
        return $this->belongsTo(Sppd::class);
    }

    /**
     * Pegawai yang tercantum dalam SPPD.
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }
}
