<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Pegawai */
class PegawaiResource extends JsonResource
{
    /**
     * Transformasi data pegawai untuk response API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'nip' => $this->nip,
            'pangkat_golongan' => $this->pangkat_golongan,
            'jabatan' => $this->jabatan,
            'gaji_pokok' => $this->gaji_pokok,
            'tingkat_biaya' => $this->tingkat_biaya,
            'aktif' => (bool) $this->aktif,
            // Tugas per pegawai hanya muncul saat resource dipakai dari pivot surat tugas.
            'tugas' => $this->whenPivotLoaded('surat_tugas_pegawai', fn () => $this->pivot->tugas),
            'surat_tugas_tujuan_id' => $this->whenPivotLoaded('surat_tugas_pegawai', fn () => $this->pivot->surat_tugas_tujuan_id),
            'tempat_tujuan' => $this->whenPivotLoaded('surat_tugas_pegawai', fn () => $this->pivot->tempat_tujuan),
            'urutan' => $this->whenPivotLoaded('surat_tugas_pegawai', fn () => $this->pivot->urutan),
        ];
    }
}
