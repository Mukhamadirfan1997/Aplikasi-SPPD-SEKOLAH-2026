<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hapus salinan lama "DASAR SURAT DARI" yang nomornya tidak lagi cocok
     * dengan Surat Tugas, supaya nilainya kembali dihitung dari sumber tunggal
     * (LaporanDataTurunan). Aman dijalankan ulang.
     */
    public function up(): void
    {
        $nomorSurat = DB::table('surat_tugas')->pluck('nomor_surat_tugas', 'id');
        if ($nomorSurat->isEmpty()) {
            return;
        }

        $daftar = DB::table('laporan_perjalanan')
            ->whereNotNull('dasar_surat')
            ->where(function ($query) {
                $query->where('dasar_surat', 'like', 'Surat Tugas Nomor %')
                    ->orWhere('dasar_surat', 'like', 'Surat Tugas Kepala %');
            })
            ->get(['id', 'surat_tugas_id', 'dasar_surat']);

        foreach ($daftar as $baris) {
            $nomor = trim((string) ($nomorSurat[$baris->surat_tugas_id] ?? ''));
            $dasar = trim((string) $baris->dasar_surat);

            if ($nomor === '' || str_contains($dasar, $nomor)) {
                continue;
            }

            DB::table('laporan_perjalanan')->where('id', $baris->id)->update(['dasar_surat' => null]);
        }
    }

    public function down(): void
    {
        // Salinan lama sengaja tidak dikembalikan; nilai turunan yang berlaku.
    }
};
