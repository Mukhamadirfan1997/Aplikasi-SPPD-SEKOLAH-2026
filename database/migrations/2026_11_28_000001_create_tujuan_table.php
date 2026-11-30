<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: master Tempat Tujuan (Fase 9b).
     *
     * Tabel ini hanya menjadi daftar pilihan. Dokumen menyimpan snapshot
     * sendiri sehingga mengubah/menghapus master tidak mengubah dokumen lama.
     */
    public function up(): void
    {
        Schema::create('tujuan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tempat');
            $table->string('alamat')->nullable();
            $table->string('pejabat_nama')->nullable();
            $table->string('pejabat_nip', 30)->nullable();
            $table->string('pejabat_jabatan')->default('Kepala Sekolah');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        // Nama tempat unik tanpa membedakan huruf besar/kecil (SQLite).
        DB::statement('CREATE UNIQUE INDEX tujuan_nama_tempat_unik ON tujuan (lower(nama_tempat))');
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('tujuan');
    }
};
