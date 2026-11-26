<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: satu SPPD dapat memuat beberapa pegawai secara kolektif.
     */
    public function up(): void
    {
        Schema::create('sppd_pegawai', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sppd_id')->constrained('sppd')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->unique(['sppd_id', 'pegawai_id']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('sppd_pegawai');
    }
};
