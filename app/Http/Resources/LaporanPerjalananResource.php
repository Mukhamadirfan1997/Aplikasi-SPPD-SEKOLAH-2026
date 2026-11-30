<?php

namespace App\Http\Resources;

use App\Models\LaporanPerjalanan;
use App\Services\LaporanDataTurunan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\LaporanPerjalanan */
class LaporanPerjalananResource extends JsonResource
{
    /**
     * Transformasi data laporan dengan nilai efektif dari Surat Tugas.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (! $this->resource instanceof LaporanPerjalanan) {
            return [];
        }

        $laporan = $this->resource;
        $laporan->loadMissing('suratTugas.tujuanTugas', 'suratTugas.pegawai');

        $nilai = app(LaporanDataTurunan::class)->nilai($laporan->suratTugas, $laporan);

        return [
            'id' => $laporan->id,
            'surat_tugas_id' => $laporan->surat_tugas_id,
            'dasar_surat' => $nilai['dasar_surat'],
            'maksud_tujuan' => $nilai['maksud_tujuan'],
            'waktu_pelaksanaan' => $nilai['waktu_pelaksanaan'],
            'daerah_tujuan' => $nilai['daerah_tujuan'],
            'hadir_dalam_pertemuan' => $nilai['hadir_dalam_pertemuan'],
            'petunjuk_arahan' => $nilai['petunjuk_arahan'],
            'masalah_temuan' => $nilai['masalah_temuan'],
            'saran_tindakan' => $nilai['saran_tindakan'],
            'lain_lain' => $nilai['lain_lain'],
            'tanggal_laporan' => $this->tgl($nilai['tanggal_laporan']),
            'pegawai' => PegawaiResource::collection($nilai['pegawai']),
            'kota_penandatanganan' => $nilai['kota_penandatanganan'],
            'override' => $nilai['override'],
            'turunan' => $nilai['turunan'],
            'peringatan' => $nilai['peringatan'],
            'nilai_override' => [
                'dasar_surat' => $laporan->dasar_surat,
                'maksud_tujuan' => $laporan->maksud_tujuan,
                'waktu_pelaksanaan' => $laporan->waktu_pelaksanaan,
                'daerah_tujuan' => $laporan->daerah_tujuan,
            ],
        ];
    }

    /**
     * Ubah Carbon/string menjadi tanggal ISO atau null.
     */
    private function tgl(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if ($nilai instanceof Carbon) {
            return $nilai->toDateString();
        }

        try {
            return Carbon::parse($nilai)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
