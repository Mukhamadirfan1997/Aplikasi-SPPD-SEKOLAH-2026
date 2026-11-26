<?php

namespace App\Http\Resources;

use App\Support\Terbilang;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Sppd */
class SppdResource extends JsonResource
{
    /**
     * Transformasi data SPPD untuk response API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'surat_tugas_id' => $this->surat_tugas_id,
            'pegawai_id' => $this->pegawai_id,
            'jumlah_pegawai_bersama' => $this->whenCounted('pegawaiBersama'),
            'jumlah_pengikut' => $this->whenCounted('pengikut'),
            'nomor_sppd' => $this->nomor_sppd,
            'lembar_ke' => $this->lembar_ke,
            'kode_no' => $this->kode_no,
            'alat_angkut' => $this->alat_angkut,
            'tempat_berangkat' => $this->tempat_berangkat,
            'tempat_tujuan' => $this->tempat_tujuan,
            'tanggal_berangkat' => $this->tanggal_berangkat?->toDateString(),
            'tanggal_kembali' => $this->tanggal_kembali?->toDateString(),
            'lama_perjalanan_hari' => $this->lama_perjalanan_hari,
            'lama_perjalanan_teks' => Terbilang::lamaPerjalanan((int) $this->lama_perjalanan_hari),
            'instansi_beban' => $this->instansi_beban,
            'mata_anggaran' => $this->mata_anggaran,
            'keterangan_lain' => $this->keterangan_lain,
            'tempat_dikeluarkan' => $this->tempat_dikeluarkan,
            'tanggal_dikeluarkan' => $this->tanggal_dikeluarkan?->toDateString(),
            'tembusan_sppd' => $this->tembusan_sppd,
            'pegawai' => new PegawaiResource($this->whenLoaded('pegawai')),
            'pegawai_bersama' => PegawaiResource::collection($this->whenLoaded('pegawaiBersama')),
            'surat_tugas' => new SuratTugasResource($this->whenLoaded('suratTugas')),
            'pengikut' => JsonResource::collection($this->whenLoaded('pengikut')),
        ];
    }
}
