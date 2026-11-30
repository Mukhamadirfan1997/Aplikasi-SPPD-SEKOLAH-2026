<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\SuratTugasTujuan */
class SuratTugasTujuanResource extends JsonResource
{
    /**
     * Transformasi tujuan beserta snapshot-nya.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'surat_tugas_id' => $this->surat_tugas_id,
            'urutan' => $this->urutan,
            'tujuan_id' => $this->tujuan_id,
            'nama_tempat' => $this->nama_tempat,
            'pejabat_nama' => $this->pejabat_nama,
            'pejabat_nip' => $this->pejabat_nip,
            'pejabat_jabatan' => $this->pejabat_jabatan,
        ];
    }
}
