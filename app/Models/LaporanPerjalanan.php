<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanPerjalanan extends Model
{
    /**
     * Nama tabel sesuai skema (bukan bentuk jamak otomatis Laravel).
     *
     * @var string
     */
    protected $table = 'laporan_perjalanan';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'surat_tugas_id',
        'dasar_surat',
        'maksud_tujuan',
        'waktu_pelaksanaan',
        'daerah_tujuan',
        'hadir_dalam_pertemuan',
        'petunjuk_arahan',
        'masalah_temuan',
        'saran_tindakan',
        'lain_lain',
        'tanggal_laporan',
    ];

    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_laporan' => 'date',
        ];
    }

    /**
     * Surat tugas yang dilaporkan.
     */
    public function suratTugas(): BelongsTo
    {
        return $this->belongsTo(SuratTugas::class);
    }

    /**
     * Nilai efektif (override ?? turunan Surat Tugas) dari service terpusat.
     *
     * @return array<string, mixed>
     */
    public function nilaiTurunan(): array
    {
        return app(\App\Services\LaporanDataTurunan::class)->nilai(
            $this->suratTugas,
            $this,
            \App\Models\SekolahSetting::first(),
        );
    }
}
