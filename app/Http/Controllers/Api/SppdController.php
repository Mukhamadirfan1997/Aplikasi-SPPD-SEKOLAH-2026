<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SppdRequest;
use App\Http\Resources\SppdResource;
use App\Models\Sppd;
use App\Support\Terbilang;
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
            ->with(['pegawai', 'pegawaiBersama', 'suratTugas'])
            ->withCount(['pengikut', 'pegawaiBersama'])
            ->latest('id')
            ->paginate(15);

        return SppdResource::collection($sppd)->response();
    }

    /**
     * Detail satu SPPD beserta pegawai dan pengikutnya.
     */
    public function show(Sppd $sppd): JsonResponse
    {
        $sppd->load(['pegawai', 'pegawaiBersama', 'suratTugas', 'pengikut']);

        return (new SppdResource($sppd))->response();
    }

    /**
     * Buat SPPD secara manual (selain lewat tombol "Buat SPPD" pada surat tugas).
     */
    public function store(SppdRequest $request): JsonResponse
    {
        $data = $request->validated();
        $pegawaiData = Arr::pull($data, 'pegawai', []);
        $pengikut = Arr::pull($data, 'pengikut', []);

        // Satu surat tugas boleh memiliki beberapa SPPD selama tempat/tujuannya berbeda.
        $sudahAda = Sppd::where('surat_tugas_id', $data['surat_tugas_id'])
            ->where('tempat_tujuan', $data['tempat_tujuan'])
            ->exists();

        if ($sudahAda) {
            return response()->json([
                'pesan' => 'SPPD untuk surat tugas dan tujuan ini sudah ada. Ubah SPPD yang ada untuk menambah pegawai.',
                'kesalahan' => [],
            ], 409);
        }

        $sppd = DB::transaction(function () use ($data, $pegawaiData, $pengikut): Sppd {
            $sppd = Sppd::create($this->dataLengkap($data));
            $this->syncPegawaiBersama($sppd, $pegawaiData);
            $this->syncPengikut($sppd, $pengikut);

            return $sppd;
        });

        $sppd->load(['pegawai', 'pegawaiBersama', 'pengikut']);

        return (new SppdResource($sppd))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui SPPD; lama perjalanan dihitung ulang di backend.
     */
    public function update(SppdRequest $request, Sppd $sppd): JsonResponse
    {
        $data = $request->validated();
        $pegawaiData = Arr::pull($data, 'pegawai', []);
        $pengikut = Arr::pull($data, 'pengikut', []);

        DB::transaction(function () use ($sppd, $data, $pegawaiData, $pengikut): void {
            $sppd->update($this->dataLengkap($data));
            $this->syncPegawaiBersama($sppd, $pegawaiData);
            $this->syncPengikut($sppd, $pengikut);
        });

        $sppd->load(['pegawai', 'pegawaiBersama', 'pengikut']);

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
     * Lengkapi data dengan lama perjalanan yang dihitung backend.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function dataLengkap(array $data): array
    {
        $data['lama_perjalanan_hari'] = Terbilang::lamaHari($data['tanggal_berangkat'], $data['tanggal_kembali']);

        return $data;
    }

    /**
     * Samakan daftar pegawai kolektif dengan isian form.
     *
     * @param array<string, mixed> $pegawai
     */
    private function syncPegawaiBersama(Sppd $sppd, array $pegawai): void
    {
        $data = collect($pegawai)
            ->filter(fn ($item) => ! empty($item['id']))
            ->values()
            ->mapWithKeys(fn ($item, $indeks) => [(int) $item['id'] => ['urutan' => $indeks + 1]])
            ->all();

        $sppd->pegawaiBersama()->sync($data);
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
