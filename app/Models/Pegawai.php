<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pegawai extends Model
{
    /**
     * Nama tabel sesuai skema (bukan bentuk jamak otomatis Laravel).
     *
     * @var string
     */
    protected $table = 'pegawai';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'nip',
        'pangkat_golongan',
        'jabatan',
        'gaji_pokok',
        'tingkat_biaya',
        'aktif',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gaji_pokok' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    /**
     * SPPD yang dimiliki pegawai ini.
     */
    public function sppd(): HasMany
    {
        return $this->hasMany(Sppd::class);
    }

    /**
     * Surat tugas yang menugaskan pegawai ini, lengkap dengan tugas per surat.
     */
    public function suratTugas(): BelongsToMany
    {
        return $this->belongsToMany(SuratTugas::class, 'surat_tugas_pegawai')
            ->withPivot(['tugas', 'tempat_tujuan', 'urutan', 'surat_tugas_tujuan_id'])
            ->withTimestamps()
            ->orderByPivot('urutan');
    }
}
