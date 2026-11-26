<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\LaporanPerjalanan */
class LaporanPerjalananResource extends JsonResource
{
    /**
     * Transformasi data laporan perjalanan untuk response API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'surat_tugas_id' => $this->surat_tugas_id,
            'dasar_surat' => $this->dasar_surat,
            'maksud_tujuan' => $this->maksud_tujuan,
            'waktu_pelaksanaan' => $this->waktu_pelaksanaan,
            'daerah_tujuan' => $this->daerah_tujuan,
            'hadir_dalam_pertemuan' => $this->hadir_dalam_pertemuan,
            'petunjuk_arahan' => $this->petunjuk_arahan,
            'masalah_temuan' => $this->masalah_temuan,
            'saran_tindakan' => $this->saran_tindakan,
            'lain_lain' => $this->lain_lain,
            'tanggal_laporan' => $this->tanggal_laporan?->toDateString(),
        ];
    }
}
