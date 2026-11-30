<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Master Tempat Tujuan. Hanya daftar pilihan; dokumen menyimpan snapshot.
 */
class Tujuan extends Model
{
    /**
     * Nama tabel sesuai skema.
     *
     * @var string
     */
    protected $table = 'tujuan';

    /**
     * Atribut yang boleh diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama_tempat',
        'alamat',
        'pejabat_nama',
        'pejabat_nip',
        'pejabat_jabatan',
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
            'aktif' => 'boolean',
        ];
    }

    /**
     * Baris tujuan pada surat tugas yang menunjuk master ini.
     */
    public function suratTugasTujuan(): HasMany
    {
        return $this->hasMany(SuratTugasTujuan::class);
    }

    /**
     * Cari master berdasarkan nama tanpa membedakan huruf besar/kecil.
     */
    public static function cariNama(string $nama): ?self
    {
        $nama = trim($nama);

        if ($nama === '') {
            return null;
        }

        return static::whereRaw('lower(nama_tempat) = ?', [mb_strtolower($nama)])->first();
    }
}
