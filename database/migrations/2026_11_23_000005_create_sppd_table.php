<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: SPPD, satu baris per pegawai per surat tugas.
     */
    public function up(): void
    {
        Schema::create('sppd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_tugas_id')->constrained('surat_tugas')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->string('nomor_sppd');
            $table->string('lembar_ke')->nullable();
            $table->string('kode_no')->nullable();
            $table->string('alat_angkut')->nullable();
            $table->string('tempat_berangkat');
            $table->string('tempat_tujuan');
            $table->date('tanggal_berangkat');
            $table->date('tanggal_kembali');
            $table->unsignedInteger('lama_perjalanan_hari')->default(1);
            $table->string('instansi_beban')->nullable();
            $table->string('mata_anggaran')->nullable();
            $table->text('keterangan_lain')->nullable();
            $table->string('tempat_dikeluarkan')->nullable();
            $table->date('tanggal_dikeluarkan')->nullable();
            $table->text('tembusan_sppd')->nullable();
            $table->timestamps();

            $table->unique(['surat_tugas_id', 'pegawai_id']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('sppd');
    }
};
