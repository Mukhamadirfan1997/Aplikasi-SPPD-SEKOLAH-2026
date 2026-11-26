<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: surat tugas (satu surat untuk banyak pegawai).
     */
    public function up(): void
    {
        Schema::create('surat_tugas', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_surat_tugas');
            $table->date('tanggal_surat');
            $table->string('maksud');
            $table->string('hari')->nullable();
            $table->date('tanggal_pelaksanaan');
            $table->date('tanggal_selesai')->nullable();
            $table->string('jam')->nullable();
            $table->string('tempat');
            $table->text('tembusan')->nullable();
            $table->string('pejabat_tujuan_nama')->nullable();
            $table->string('pejabat_tujuan_nip', 30)->nullable();
            $table->string('status')->default('draf');
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_tugas');
    }
};
