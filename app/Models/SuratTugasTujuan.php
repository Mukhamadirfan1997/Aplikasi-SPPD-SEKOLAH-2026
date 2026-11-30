<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tujuan di dalam satu surat tugas, berisi snapshot agar dokumen tidak
 * bergantung pada master Tempat Tujuan.
 */
class SuratTugasTujuan extends Model
{
    /**
     * Nama tabel sesuai skema.
     *
     * @var string
     */
    protected $table = 'surat_tugas_tujuan';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'surat_tugas_id',
        'urutan',
        'tujuan_id',
        'nama_tempat',
        'pejabat_nama',
        'pejabat_nip',
        'pejabat_jabatan',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * Surat tugas induk.
     */
    public function suratTugas(): BelongsTo
    {
        return $this->belongsTo(SuratTugas::class);
    }

    /**
     * Master asal (boleh kosong untuk tujuan ketik bebas).
     */
    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(Tujuan::class);
    }

    /**
     * SPPD yang menunjuk tujuan ini.
     */
    public function sppd(): HasMany
    {
        return $this->hasMany(Sppd::class, 'surat_tugas_tujuan_id');
    }

    /**
     * Pegawai yang ditugaskan ke tujuan ini.
     */
    public function pegawai(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'surat_tugas_pegawai', 'surat_tugas_tujuan_id', 'pegawai_id')
            ->withPivot(['tugas', 'urutan', 'surat_tugas_id'])
            ->orderByPivot('urutan');
    }
}
