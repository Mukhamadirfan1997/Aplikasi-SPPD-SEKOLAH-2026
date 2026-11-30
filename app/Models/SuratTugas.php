<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SuratTugas extends Model
{
    /**
     * Nama tabel sesuai skema (bukan bentuk jamak otomatis Laravel).
     *
     * @var string
     */
    protected $table = 'surat_tugas';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nomor_surat_tugas',
        'tanggal_surat',
        'maksud',
        'hari',
        'tanggal_pelaksanaan',
        'tanggal_selesai',
        'jam',
        'tempat',
        'tembusan',
        'pejabat_tujuan_nama',
        'pejabat_tujuan_nip',
        'status',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
            'tanggal_pelaksanaan' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    /**
     * Daftar SPPD hasil penugasan ini (bisa kolektif per kelompok tujuan).
     */
    public function sppd(): HasMany
    {
        return $this->hasMany(Sppd::class);
    }

    /**
     * Daftar tujuan pada surat tugas ini (Fase 9b).
     */
    public function tujuanTugas(): HasMany
    {
        return $this->hasMany(SuratTugasTujuan::class)->orderBy('urutan')->orderBy('id');
    }

    /**
     * Tujuan pertama (utama) pada surat tugas ini.
     */
    public function tujuanUtama(): HasOne
    {
        return $this->hasOne(SuratTugasTujuan::class)->orderBy('urutan')->orderBy('id');
    }

    /**
     * Pegawai yang ditugaskan, lengkap dengan tugas per orang.
     */
    public function pegawai(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'surat_tugas_pegawai')
            ->withPivot(['tugas', 'tempat_tujuan', 'urutan', 'surat_tugas_tujuan_id'])
            ->withTimestamps()
            ->orderByPivot('urutan');
    }

    /**
     * Laporan perjalanan untuk surat tugas ini.
     */
    public function laporanPerjalanan(): HasOne
    {
        return $this->hasOne(LaporanPerjalanan::class);
    }
}
