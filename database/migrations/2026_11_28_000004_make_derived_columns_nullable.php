<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: kolom turunan menjadi override opsional (Fase 9b).
     *
     * NULL berarti ikuti Surat Tugas. Nilai lama tetap dibiarkan; pembersihan
     * nilai yang sama dengan turunan dilakukan di migrasi data berikutnya.
     */
    public function up(): void
    {
        Schema::table('sppd', function (Blueprint $table) {
            $table->string('nomor_sppd')->nullable()->change();
            $table->string('tempat_berangkat')->nullable()->change();
            $table->date('tanggal_berangkat')->nullable()->change();
            $table->date('tanggal_kembali')->nullable()->change();
        });

        Schema::table('laporan_perjalanan', function (Blueprint $table) {
            $table->text('dasar_surat')->nullable()->change();
        });

        // Lembar ke/Kode No kini tampil secara default untuk instalasi baru
        // maupun yang sudah ada (sebelumnya default mati).
        Schema::table('sekolah_settings', function (Blueprint $table) {
            $table->boolean('tampilkan_lembar_kode')->default(true)->change();
        });

        DB::table('sekolah_settings')->update(['tampilkan_lembar_kode' => true]);
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('sekolah_settings', function (Blueprint $table) {
            $table->boolean('tampilkan_lembar_kode')->default(false)->change();
        });

        Schema::table('laporan_perjalanan', function (Blueprint $table) {
            $table->text('dasar_surat')->nullable(false)->change();
        });

        Schema::table('sppd', function (Blueprint $table) {
            $table->string('nomor_sppd')->nullable(false)->change();
            $table->string('tempat_berangkat')->nullable(false)->change();
            $table->date('tanggal_berangkat')->nullable(false)->change();
            $table->date('tanggal_kembali')->nullable(false)->change();
        });
    }
};
