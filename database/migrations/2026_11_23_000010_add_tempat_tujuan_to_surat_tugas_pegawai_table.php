<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: tempat/tujuan khusus per pegawai dalam satu surat tugas.
     * Kosong berarti memakai tempat yang berlaku untuk seluruh surat tugas.
     */
    public function up(): void
    {
        Schema::table('surat_tugas_pegawai', function (Blueprint $table): void {
            $table->string('tempat_tujuan', 255)->nullable()->after('tugas');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('surat_tugas_pegawai', function (Blueprint $table): void {
            $table->dropColumn('tempat_tujuan');
        });
    }
};
