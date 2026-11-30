<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Tujuan */
class TujuanResource extends JsonResource
{
    /**
     * Transformasi data master Tempat Tujuan.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_tempat' => $this->nama_tempat,
            'alamat' => $this->alamat,
            'pejabat_nama' => $this->pejabat_nama,
            'pejabat_nip' => $this->pejabat_nip,
            'pejabat_jabatan' => $this->pejabat_jabatan,
            'aktif' => (bool) $this->aktif,
        ];
    }
}
