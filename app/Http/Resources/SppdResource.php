<?php

namespace App\Http\Resources;

use App\Models\Sppd;
use App\Services\SppdDataTurunan;
use App\Support\Terbilang;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Sppd */
class SppdResource extends JsonResource
{
    /**
     * Transformasi data SPPD dengan nilai efektif dari Surat Tugas.
     *
     * Kolom mentah tetap dikirim sebagai `nilai_override` agar form dapat
     * menampilkan isian override pengguna.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $nilai = $this->resource instanceof Sppd
            ? app(SppdDataTurunan::class)->nilai($this->resource)
            : [];

        $pegawaiEfektif = $nilai['pegawai'] ?? collect();

        return [
            'id' => $this->id,
            'surat_tugas_id' => $this->surat_tugas_id,
            'surat_tugas_tujuan_id' => $this->surat_tugas_tujuan_id,
            'pegawai_id' => $this->pegawai_id,
            'jumlah_pegawai_bersama' => $pegawaiEfektif->isNotEmpty()
                ? $pegawaiEfektif->count()
                : $this->whenCounted('pegawaiBersama'),
            'jumlah_pengikut' => $this->whenCounted('pengikut'),
            // Nilai efektif (override ?? turunan Surat Tugas).
            'nomor_sppd' => $nilai['nomor_sppd'] ?? $this->nomor_sppd,
            'lembar_ke' => $nilai['lembar_ke'] ?? $this->lembar_ke,
            'kode_no' => $this->kode_no,
            'alat_angkut' => $this->alat_angkut,
            'tempat_berangkat' => $nilai['tempat_berangkat'] ?? $this->tempat_berangkat,
            'tempat_tujuan' => $nilai['tempat_tujuan'] ?? $this->tempat_tujuan,
            'pejabat_nama' => $nilai['pejabat_nama'] ?? null,
            'pejabat_nip' => $nilai['pejabat_nip'] ?? null,
            'pejabat_jabatan' => $nilai['pejabat_jabatan'] ?? null,
            'maksud' => $nilai['maksud'] ?? null,
            'tanggal_berangkat' => $this->tgl($nilai['tanggal_berangkat'] ?? $this->tanggal_berangkat),
            'tanggal_kembali' => $this->tgl($nilai['tanggal_kembali'] ?? $this->tanggal_kembali),
            'lama_perjalanan_hari' => $nilai['lama_perjalanan_hari'] ?? $this->lama_perjalanan_hari,
            'lama_perjalanan_teks' => $nilai['lama_perjalanan_teks']
                ?? Terbilang::lamaPerjalanan((int) $this->lama_perjalanan_hari),
            'instansi_beban' => $this->instansi_beban,
            'mata_anggaran' => $this->mata_anggaran,
            'keterangan_lain' => $this->keterangan_lain,
            'tempat_dikeluarkan' => $nilai['tempat_dikeluarkan'] ?? $this->tempat_dikeluarkan,
            'tanggal_dikeluarkan' => $this->tgl($nilai['tanggal_dikeluarkan'] ?? $this->tanggal_dikeluarkan),
            'tembusan_sppd' => $this->tembusan_sppd,
            'pegawai' => new PegawaiResource($this->whenLoaded('pegawai')),
            'pegawai_bersama' => PegawaiResource::collection($pegawaiEfektif),
            'tujuan' => new SuratTugasTujuanResource($this->whenLoaded('tujuanTugas')),
            'surat_tugas' => new SuratTugasResource($this->whenLoaded('suratTugas')),
            'pengikut' => JsonResource::collection($this->whenLoaded('pengikut')),
            'override' => $nilai['override'] ?? [],
            'peringatan' => $nilai['peringatan'] ?? [],
            'nilai_override' => [
                'nomor_sppd' => $this->nomor_sppd,
                'lembar_ke' => $this->lembar_ke,
                'tanggal_berangkat' => $this->tgl($this->tanggal_berangkat),
                'tanggal_kembali' => $this->tgl($this->tanggal_kembali),
                'tempat_berangkat' => $this->tempat_berangkat,
                'tempat_dikeluarkan' => $this->tempat_dikeluarkan,
                'tanggal_dikeluarkan' => $this->tgl($this->tanggal_dikeluarkan),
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
