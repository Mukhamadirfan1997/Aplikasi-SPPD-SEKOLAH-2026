<?php

namespace App\Http\Resources;

use App\Models\SuratTugas;
use App\Support\Terbilang;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\SuratTugas */
class SuratTugasResource extends JsonResource
{
    /**
     * Transformasi data surat tugas beserta daftar tujuan dan pegawainya.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $peringatan = [];

        if (filled($this->nomor_surat_tugas)) {
            $nomorGanda = SuratTugas::query()
                ->where('nomor_surat_tugas', $this->nomor_surat_tugas)
                ->where('id', '!=', $this->id)
                ->exists();

            if ($nomorGanda) {
                $peringatan[] = 'Nomor surat tugas ini sama dengan surat tugas lain.';
            }
        } else {
            $peringatan[] = 'Nomor Surat Tugas belum diisi.';
        }

        return [
            'id' => $this->id,
            'nomor_surat_tugas' => $this->nomor_surat_tugas,
            'tanggal_surat' => $this->tanggal_surat?->toDateString(),
            'tanggal_surat_teks' => $this->tanggal_surat ? Terbilang::tanggal($this->tanggal_surat) : '',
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
            'jumlah_tujuan' => $this->whenCounted('tujuanTugas'),
            'tujuan' => SuratTugasTujuanResource::collection($this->whenLoaded('tujuanTugas')),
            'pegawai' => PegawaiResource::collection($this->whenLoaded('pegawai')),
            'sppd' => SppdResource::collection($this->whenLoaded('sppd')),
            'laporan' => new LaporanPerjalananResource($this->whenLoaded('laporanPerjalanan')),
            'peringatan' => $peringatan,
        ];
    }
}
