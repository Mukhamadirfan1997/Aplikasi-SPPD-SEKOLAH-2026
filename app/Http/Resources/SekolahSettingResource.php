<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\SekolahSetting */
class SekolahSettingResource extends JsonResource
{
    /**
     * Transformasi pengaturan sekolah untuk response API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_pemda' => $this->nama_pemda,
            'nama_dinas' => $this->nama_dinas,
            'nama_sekolah' => $this->nama_sekolah,
            'alamat' => $this->alamat,
            'email' => $this->email,
            'telepon' => $this->telepon,
            'kecamatan' => $this->kecamatan,
            'kabupaten' => $this->kabupaten,
            'kota_penandatanganan' => $this->kota_penandatanganan,
            'tempat_dikeluarkan' => $this->tempat_dikeluarkan,
            'logo_path' => $this->logo_path,
            'stempel_path' => $this->stempel_path,
            'tampilkan_stempel' => (bool) $this->tampilkan_stempel,
            'tampilkan_paraf' => (bool) $this->tampilkan_paraf,
            'tampilkan_lembar_kode' => (bool) $this->tampilkan_lembar_kode,
            'kepala_sekolah_nama' => $this->kepala_sekolah_nama,
            'kepala_sekolah_nip' => $this->kepala_sekolah_nip,
            'bendahara_nama' => $this->bendahara_nama,
            'bendahara_nip' => $this->bendahara_nip,
            'tembusan_default' => $this->tembusan_default,
            'teks_perhatian_sppd' => $this->teks_perhatian_sppd,
            'tampilkan_gaji_pokok' => (bool) $this->tampilkan_gaji_pokok,
            'tampilkan_tingkat_biaya' => (bool) $this->tampilkan_tingkat_biaya,
        ];
    }
}
