<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: pengaturan instansi (satu baris).
     */
    public function up(): void
    {
        Schema::create('sekolah_settings', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pemda');
            $table->string('nama_dinas');
            $table->string('nama_sekolah');
            $table->string('alamat')->nullable();
            $table->string('email')->nullable();
            $table->string('telepon')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kabupaten')->nullable();
            $table->string('kota_penandatanganan')->nullable();
            $table->string('tempat_dikeluarkan')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('stempel_path')->nullable();
            $table->boolean('tampilkan_stempel')->default(false);
            $table->boolean('tampilkan_paraf')->default(false);
            $table->boolean('tampilkan_lembar_kode')->default(false);
            $table->string('kepala_sekolah_nama');
            $table->string('kepala_sekolah_nip')->nullable();
            $table->string('bendahara_nama')->nullable();
            $table->string('bendahara_nip')->nullable();
            $table->text('tembusan_default')->nullable();
            $table->text('teks_perhatian_sppd')->nullable();
            $table->boolean('tampilkan_gaji_pokok')->default(false);
            $table->boolean('tampilkan_tingkat_biaya')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::dropIfExists('sekolah_settings');
    }
};
