<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: daftar tujuan di dalam satu surat tugas (Fase 9b).
     *
     * `tujuan_id` hanya penanda asal dari master dan boleh kosong (ketik bebas).
     * Nilai dokumen disimpan sebagai snapshot agar tidak bergantung pada master.
     */
    public function up(): void
    {
        Schema::create('surat_tugas_tujuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('surat_tugas_id')->constrained('surat_tugas')->cascadeOnDelete();
            $table->unsignedInteger('urutan')->default(1);
            $table->foreignId('tujuan_id')->nullable()->constrained('tujuan')->nullOnDelete();
            $table->string('nama_tempat');
            $table->string('pejabat_nama')->nullable();
            $table->string('pejabat_nip', 30)->nullable();
            $table->string('pejabat_jabatan')->nullable();
            $table->timestamps();

            $table->index(['surat_tugas_id', 'urutan']);
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('surat_tugas_tujuan');
    }
};
