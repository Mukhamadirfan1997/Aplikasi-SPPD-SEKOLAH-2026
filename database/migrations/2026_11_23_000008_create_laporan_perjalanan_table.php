<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: laporan perjalanan (satu per surat tugas).
     */
    public function up(): void
    {
        Schema::create('laporan_perjalanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_tugas_id')->unique()->constrained('surat_tugas')->cascadeOnDelete();
            $table->text('dasar_surat');
            $table->text('maksud_tujuan')->nullable();
            $table->string('waktu_pelaksanaan')->nullable();
            $table->text('daerah_tujuan')->nullable();
            $table->text('hadir_dalam_pertemuan')->nullable();
            $table->text('petunjuk_arahan')->nullable();
            $table->text('masalah_temuan')->nullable();
            $table->text('saran_tindakan')->nullable();
            $table->text('lain_lain')->nullable();
            $table->date('tanggal_laporan');
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_perjalanan');
    }
};
