<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: tautan tujuan pada pivot pegawai dan SPPD (Fase 9b).
     *
     * Kolom dibuat nullable supaya cadangan skema lama tetap dapat dipulihkan
     * sebelum migrasi data dijalankan. Kunci asing pada tabel lama tidak
     * ditambahkan agar SQLite tidak perlu membangun ulang tabel berisi data.
     */
    public function up(): void
    {
        Schema::table('surat_tugas_pegawai', function (Blueprint $table) {
            $table->unsignedBigInteger('surat_tugas_tujuan_id')->nullable()->index();
        });

        Schema::table('sppd', function (Blueprint $table) {
            $table->unsignedBigInteger('surat_tugas_tujuan_id')->nullable()->index();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('sppd', function (Blueprint $table) {
            $table->dropColumn('surat_tugas_tujuan_id');
        });

        Schema::table('surat_tugas_pegawai', function (Blueprint $table) {
            $table->dropColumn('surat_tugas_tujuan_id');
        });
    }
};
