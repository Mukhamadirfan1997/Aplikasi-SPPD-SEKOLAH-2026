<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: pengikut SPPD (keluarga/pendamping).
     */
    public function up(): void
    {
        Schema::create('sppd_pengikut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sppd_id')->constrained('sppd')->cascadeOnDelete();
            $table->string('nama');
            $table->unsignedTinyInteger('umur')->nullable();
            $table->string('hubungan_keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('sppd_pengikut');
    }
};
