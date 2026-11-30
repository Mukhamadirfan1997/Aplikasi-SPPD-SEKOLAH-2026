<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sppd extends Model
{
    /**
     * Nama tabel sesuai skema (bukan bentuk jamak otomatis Laravel).
     *
     * @var string
     */
    protected $table = 'sppd';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'surat_tugas_id',
        'surat_tugas_tujuan_id',
        'pegawai_id',
        'nomor_sppd',
        'lembar_ke',
        'kode_no',
        'alat_angkut',
        'tempat_berangkat',
        'tempat_tujuan',
        'tanggal_berangkat',
        'tanggal_kembali',
        'lama_perjalanan_hari',
        'instansi_beban',
        'mata_anggaran',
        'keterangan_lain',
        'tempat_dikeluarkan',
        'tanggal_dikeluarkan',
        'tembusan_sppd',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_berangkat' => 'date',
            'tanggal_kembali' => 'date',
            'tanggal_dikeluarkan' => 'date',
            'lama_perjalanan_hari' => 'integer',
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
     * Tujuan surat tugas yang menjadi dasar SPPD ini (Fase 9b).
     */
    public function tujuanTugas(): BelongsTo
    {
        return $this->belongsTo(SuratTugasTujuan::class, 'surat_tugas_tujuan_id');
    }

    /**
     * Nilai efektif (override ?? turunan Surat Tugas) dari service terpusat.
     *
     * @return array<string, mixed>
     */
    public function nilaiTurunan(): array
    {
        return app(\App\Services\SppdDataTurunan::class)->nilai($this);
    }

    /**
     * Pegawai utama (kompatibel dengan kolom lama).
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    /**
     * Semua pegawai yang ditugaskan dalam satu SPPD kolektif.
     */
    public function pegawaiBersama(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'sppd_pegawai', 'sppd_id', 'pegawai_id')
            ->withPivot('urutan')
            ->orderBy('urutan');
    }

    /**
     * Pengikut SPPD (keluarga/pendamping).
     */
    public function pengikut(): HasMany
    {
        return $this->hasMany(SppdPengikut::class);
    }

    /**
     * Rincian biaya (disiapkan untuk pengembangan lanjutan).
     */
    public function biaya(): HasMany
    {
        return $this->hasMany(SppdBiaya::class);
    }
}
