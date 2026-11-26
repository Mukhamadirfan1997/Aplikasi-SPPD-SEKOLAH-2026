<?php

namespace App\Http\Resources;

use App\Support\Terbilang;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\SuratTugas */
class SuratTugasResource extends JsonResource
{
    /**
     * Transformasi data surat tugas beserta daftar pegawainya.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor_surat_tugas' => $this->nomor_surat_tugas,
            'tanggal_surat' => $this->tanggal_surat?->toDateString(),
            'maksud' => $this->maksud,
            'hari' => $this->hari,
            'tanggal_pelaksanaan' => $this->tanggal_pelaksanaan?->toDateString(),
            'tanggal_selesai' => $this->tanggal_selesai?->toDateString(),
            'tanggal_pelaksanaan_teks' => Terbilang::rentangTanggal($this->tanggal_pelaksanaan, $this->tanggal_selesai),
            'jam' => $this->jam,
            'tempat' => $this->tempat,
            'tembusan' => $this->tembusan,
            'pejabat_tujuan_nama' => $this->pejabat_tujuan_nama,
            'pejabat_tujuan_nip' => $this->pejabat_tujuan_nip,
            'status' => $this->status,
            'jumlah_pegawai' => $this->whenCounted('pegawai'),
            'jumlah_sppd' => $this->whenCounted('sppd'),
            'jumlah_laporan' => $this->whenCounted('laporanPerjalanan'),
            'pegawai' => PegawaiResource::collection($this->whenLoaded('pegawai')),
            'sppd' => SppdResource::collection($this->whenLoaded('sppd')),
            'laporan' => new LaporanPerjalananResource($this->whenLoaded('laporanPerjalanan')),
        ];
    }
}
