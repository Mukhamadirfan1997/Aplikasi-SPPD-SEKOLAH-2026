<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SppdRequest;
use App\Http\Resources\SppdResource;
use App\Models\Sppd;
use App\Models\SuratTugas;
use App\Models\SuratTugasTujuan;
use App\Services\SppdDataTurunan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class SppdController extends Controller
{
    /**
     * Daftar SPPD, dapat difilter berdasarkan surat tugas.
     */
    public function index(Request $request): JsonResponse
    {
        $suratTugasId = $request->query('surat_tugas_id');

        $sppd = Sppd::query()
            ->when($suratTugasId, fn ($query) => $query->where('surat_tugas_id', $suratTugasId))
            ->with(['pegawai', 'pegawaiBersama', 'suratTugas', 'tujuanTugas'])
            ->withCount(['pengikut', 'pegawaiBersama'])
            ->latest('id')
            ->paginate(15);

        return SppdResource::collection($sppd)->response();
    }

    /**
     * Detail satu SPPD beserta pegawai (dari Surat Tugas) dan pengikutnya.
     */
    public function show(Sppd $sppd): JsonResponse
    {
        $sppd->load(['pegawai', 'pegawaiBersama', 'suratTugas', 'tujuanTugas', 'pengikut']);

        return (new SppdResource($sppd))->response();
    }

    /**
     * Tambah SPPD manual untuk satu tujuan surat tugas.
     */
    public function store(SppdRequest $request): JsonResponse
    {
        $data = $request->validated();
        $pengikut = Arr::pull($data, 'pengikut', []);
        Arr::forget($data, 'pegawai');

        $surat = SuratTugas::with(['pegawai', 'tujuanTugas'])->findOrFail($data['surat_tugas_id']);
        $tujuan = $this->tentukanTujuan($surat, $data['surat_tugas_tujuan_id'] ?? null);

        if (! $tujuan) {
            return response()->json([
                'pesan' => 'Surat tugas belum memiliki tujuan, sehingga SPPD tidak dapat dibuat.',
                'kesalahan' => [],
            ], 422);
        }

        $sudahAda = Sppd::where('surat_tugas_id', $surat->id)
            ->where('surat_tugas_tujuan_id', $tujuan->id)
            ->exists();

        if ($sudahAda) {
            return response()->json([
                'pesan' => 'SPPD untuk tujuan ini sudah ada. Ubah SPPD yang ada untuk menyesuaikan isian.',
                'kesalahan' => [],
            ], 409);
        }

        $data['surat_tugas_tujuan_id'] = $tujuan->id;
        $data['tempat_tujuan'] = $tujuan->nama_tempat;
        $data['pegawai_id'] = ($data['pegawai_id'] ?? null) ?: $this->pegawaiPertama($surat, $tujuan)?->id;
        $data['lama_perjalanan_hari'] = 1;

        if (! $data['pegawai_id']) {
            return response()->json([
                'pesan' => 'Tujuan ini belum memiliki pegawai pada Surat Tugas.',
                'kesalahan' => [],
            ], 422);
        }

        $sppd = DB::transaction(function () use ($data, $pengikut): Sppd {
            $sppd = Sppd::create($data);
            $this->syncPengikut($sppd, $pengikut);

            return $sppd;
        });

        $sppd->load(['pegawai', 'pegawaiBersama', 'suratTugas', 'tujuanTugas', 'pengikut']);

        return (new SppdResource($sppd))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui isian SPPD dan override. Nilai turunan tetap dihitung service.
     */
    public function update(SppdRequest $request, Sppd $sppd): JsonResponse
    {
        $data = $request->validated();
        $pengikut = Arr::pull($data, 'pengikut', []);
        Arr::forget($data, 'pegawai');

        if (! empty($data['surat_tugas_id']) && (int) $data['surat_tugas_id'] !== (int) $sppd->surat_tugas_id) {
            $surat = SuratTugas::with(['pegawai', 'tujuanTugas'])->findOrFail($data['surat_tugas_id']);
            $tujuan = $this->tentukanTujuan($surat, $data['surat_tugas_tujuan_id'] ?? null);
            $data['surat_tugas_tujuan_id'] = $tujuan?->id;
            $data['tempat_tujuan'] = $tujuan?->nama_tempat;
        } elseif (array_key_exists('surat_tugas_tujuan_id', $data)) {
            $tujuan = $sppd->suratTugas
                ? $this->tentukanTujuan($sppd->suratTugas, $data['surat_tugas_tujuan_id'])
                : null;
            if ($tujuan) {
                $data['surat_tugas_tujuan_id'] = $tujuan->id;
                $data['tempat_tujuan'] = $tujuan->nama_tempat;
            }
        }

        DB::transaction(function () use ($sppd, $data, $pengikut): void {
            $sppd->update($data);
            $this->syncPengikut($sppd, $pengikut);
        });

        $sppd->load(['pegawai', 'pegawaiBersama', 'suratTugas', 'tujuanTugas', 'pengikut']);

        return (new SppdResource($sppd))->response();
    }

    /**
     * Hapus SPPD beserta pengikut dan rincian biayanya.
     */
    public function destroy(Sppd $sppd): JsonResponse
    {
        $sppd->delete();

        return response()->json(['pesan' => 'SPPD berhasil dihapus.']);
    }

    /**
     * Tentukan tujuan SPPD; kosong berarti tujuan pertama.
     */
    private function tentukanTujuan(SuratTugas $surat, mixed $idTujuan): ?SuratTugasTujuan
    {
        $tujuan = $surat->tujuanTugas->sortBy('urutan')->values();

        if ($idTujuan) {
            return $tujuan->firstWhere('id', (int) $idTujuan);
        }

        return $tujuan->first();
    }

    /**
     * Pegawai pertama pada tujuan tertentu (pivot tanpa tujuan = tujuan utama).
     */
    private function pegawaiPertama(SuratTugas $surat, SuratTugasTujuan $tujuan)
    {
        $utama = $surat->tujuanTugas->sortBy('urutan')->first();

        return $surat->pegawai->first(function ($pegawai) use ($tujuan, $utama): bool {
            $idPivot = $pegawai->pivot->surat_tugas_tujuan_id ?? null;

            if ($idPivot === null) {
                return (int) $tujuan->id === (int) $utama?->id;
            }

            return (int) $idPivot === (int) $tujuan->id;
        });
    }

    /**
     * Samakan daftar pengikut dengan isian form.
     */
    private function syncPengikut(Sppd $sppd, array $pengikut): void
    {
        $sppd->pengikut()->delete();

        foreach ($pengikut as $item) {
            if (empty($item['nama'])) {
                continue;
            }

            $sppd->pengikut()->create([
                'nama' => $item['nama'],
                'umur' => $item['umur'] ?? null,
                'hubungan_keterangan' => $item['hubungan_keterangan'] ?? null,
            ]);
        }
    }
}
