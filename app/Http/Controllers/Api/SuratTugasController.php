<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanRequest;
use App\Http\Requests\SuratTugasRequest;
use App\Http\Resources\LaporanPerjalananResource;
use App\Http\Resources\SekolahSettingResource;
use App\Http\Resources\SuratTugasResource;
use App\Models\LaporanPerjalanan;
use App\Models\SekolahSetting;
use App\Models\Sppd;
use App\Models\SuratTugas;
use App\Support\Terbilang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;

class SuratTugasController extends Controller
{
    /**
     * Daftar surat tugas terbaru dengan pencarian nomor/maksud.
     */
    public function index(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('q', ''));

        $surat = SuratTugas::query()
            ->when($cari !== '', function ($query) use ($cari): void {
                $query->where('nomor_surat_tugas', 'like', '%'.$cari.'%')
                    ->orWhere('maksud', 'like', '%'.$cari.'%');
            })
            ->withCount(['pegawai', 'sppd', 'laporanPerjalanan'])
            ->latest('tanggal_surat')
            ->paginate(15);

        return SuratTugasResource::collection($surat)->response();
    }

    /**
     * Detail surat tugas beserta pegawai, SPPD, dan laporannya.
     */
    public function show(SuratTugas $suratTugas): JsonResponse
    {
        $suratTugas->load(['pegawai', 'sppd.pengikut', 'sppd.pegawaiBersama', 'laporanPerjalanan']);

        return (new SuratTugasResource($suratTugas))->response();
    }

    /**
     * Buat surat tugas baru beserta daftar pegawai dan tugas masing-masing.
     */
    public function store(SuratTugasRequest $request): JsonResponse
    {
        $data = $request->validated();
        $pegawaiData = Arr::pull($data, 'pegawai');
        Arr::forget($data, 'kembalikan_ke_draf');
        $data['status'] ??= 'draf';

        if (empty($data['hari'])) {
            $data['hari'] = Terbilang::rentangHari($data['tanggal_pelaksanaan'], $data['tanggal_selesai'] ?? null);
        }

        $suratTugas = DB::transaction(function () use ($data, $pegawaiData): SuratTugas {
            $suratTugas = SuratTugas::create($data);
            $this->syncPegawai($suratTugas, $pegawaiData);

            return $suratTugas;
        });

        $suratTugas->load('pegawai');

        return (new SuratTugasResource($suratTugas))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Perbarui surat tugas. Surat final hanya bisa diubah jika dikembalikan ke draf.
     */
    public function update(SuratTugasRequest $request, SuratTugas $suratTugas): JsonResponse
    {
        if ($suratTugas->status === 'final' && ! $request->boolean('kembalikan_ke_draf')) {
            return response()->json([
                'pesan' => 'Surat tugas berstatus final tidak dapat diubah. Kembalikan ke draf terlebih dahulu.',
                'kesalahan' => [],
            ], 403);
        }

        $data = $request->validated();
        $pegawaiData = Arr::pull($data, 'pegawai');
        $kembalikan = $request->boolean('kembalikan_ke_draf');
        Arr::forget($data, 'kembalikan_ke_draf');

        if (empty($data['hari'])) {
            // bila tanggal selesai tidak dikirim, pakai nilai yang tersimpan agar "Hari" tetap cocok.
            $tanggalSelesai = array_key_exists('tanggal_selesai', $data)
                ? $data['tanggal_selesai']
                : $suratTugas->tanggal_selesai?->toDateString();

            $data['hari'] = Terbilang::rentangHari($data['tanggal_pelaksanaan'], $tanggalSelesai);
        }

        if ($kembalikan) {
            $data['status'] = 'draf';
        }

        DB::transaction(function () use ($suratTugas, $data, $pegawaiData): void {
            $suratTugas->update($data);
            $this->syncPegawai($suratTugas, $pegawaiData);
        });

        $suratTugas->load('pegawai');

        return (new SuratTugasResource($suratTugas))->response();
    }

    /**
     * Hapus surat tugas beserta SPPD, pengikut, biaya, dan laporannya.
     */
    public function destroy(SuratTugas $suratTugas): JsonResponse
    {
        $suratTugas->delete();

        return response()->json(['pesan' => 'Surat tugas beserta dokumen terkait berhasil dihapus.']);
    }

    /**
     * Buat SPPD kolektif per kelompok tujuan yang sama (1 pegawai per SPPD jika tujuan berbeda).
     */
    public function buatSppd(Request $request, SuratTugas $suratTugas): JsonResponse
    {
        $validasi = Validator::make($request->all(), [
            'perbarui' => ['sometimes', 'boolean'],
        ]);

        if ($validasi->fails()) {
            return response()->json([
                'pesan' => 'Data tidak valid.',
                'kesalahan' => $validasi->errors(),
            ], 422);
        }

        $suratTugas->load('pegawai');
        $pegawai = $suratTugas->pegawai;

        if ($pegawai->isEmpty()) {
            return response()->json([
                'pesan' => 'Surat tugas belum memiliki pegawai, sehingga SPPD tidak dapat dibuat.',
                'kesalahan' => [],
            ], 422);
        }

        /*
         * Kolektif hanya untuk pegawai dengan tempat/tujuan yang sama.
         * Kosong pada pivot berarti memakai tempat umum surat tugas (misalnya undangan rapat yang sama).
         */
        $berkelompok = $pegawai->map(function ($pegawai) use ($suratTugas): array {
            $tujuan = trim((string) ($pegawai->pivot->tempat_tujuan ?: $suratTugas->tempat));

            return [
                'pegawai' => $pegawai,
                'tujuan' => $tujuan !== '' ? $tujuan : 'Tempat belum diisi',
            ];
        })->groupBy('tujuan');

        $sudahAda = Sppd::where('surat_tugas_id', $suratTugas->id)->count();

        if ($sudahAda > 0 && ! $request->boolean('perbarui')) {
            return response()->json([
                'pesan' => 'SPPD untuk surat tugas ini sudah ada. Gunakan tombol Perbarui untuk menyegarkan data.',
                'kesalahan' => [],
                'data' => ['sudah_ada' => $sudahAda],
            ], 409);
        }

        $dibuat = 0;
        $diperbarui = 0;
        $daftarTujuan = [];
        $totalGrup = $berkelompok->count();

        DB::transaction(function () use ($suratTugas, $berkelompok, $totalGrup, &$dibuat, &$diperbarui, &$daftarTujuan): void {
            $grupKe = 0;

            foreach ($berkelompok as $tujuan => $anggota) {
                $grupKe++;
                $daftarTujuan[] = $tujuan;

                $sppd = Sppd::firstOrNew([
                    'surat_tugas_id' => $suratTugas->id,
                    'tempat_tujuan' => $tujuan,
                ]);

                if (! $sppd->exists) {
                    $sppd->nomor_sppd = $totalGrup > 1
                        ? $suratTugas->nomor_surat_tugas.'-'.$grupKe
                        : $suratTugas->nomor_surat_tugas;
                    $dibuat++;
                } else {
                    $diperbarui++;
                }

                $tanggalKembali = $suratTugas->tanggal_selesai ?? $suratTugas->tanggal_pelaksanaan;

                $sppd->fill([
                    'pegawai_id' => $anggota->first()['pegawai']->id,
                    'tempat_berangkat' => $sppd->tempat_berangkat ?: SekolahSetting::first()?->nama_sekolah,
                    'tempat_tujuan' => $tujuan,
                    'tanggal_berangkat' => $suratTugas->tanggal_pelaksanaan,
                    'tanggal_kembali' => $tanggalKembali,
                    'lama_perjalanan_hari' => Terbilang::lamaHari($suratTugas->tanggal_pelaksanaan, $tanggalKembali),
                    'alat_angkut' => $sppd->alat_angkut ?: 'Sepeda Motor',
                    'instansi_beban' => $sppd->instansi_beban ?: SekolahSetting::first()?->nama_sekolah,
                    'mata_anggaran' => $sppd->mata_anggaran ?: 'BOSP',
                    'tempat_dikeluarkan' => $sppd->tempat_dikeluarkan ?: SekolahSetting::first()?->tempat_dikeluarkan,
                    'tanggal_dikeluarkan' => $sppd->tanggal_dikeluarkan ?: $suratTugas->tanggal_surat,
                ]);
                $sppd->save();

                $sppd->pegawaiBersama()->sync(
                    $anggota->values()->mapWithKeys(fn ($item, $indeks) => [
                        $item['pegawai']->id => ['urutan' => $indeks + 1],
                    ])->all()
                );
            }

            // Tujuan lama yang sudah tidak dipakai dihapus saat data disegarkan.
            Sppd::where('surat_tugas_id', $suratTugas->id)
                ->whereNotIn('tempat_tujuan', $daftarTujuan)
                ->delete();
        });

        return response()->json([
            'pesan' => $totalGrup > 1
                ? 'SPPD dibuat terpisah per tempat/tujuan yang berbeda.'
                : 'SPPD kolektif berhasil dibuat.',
            'data' => [
                'dibuat' => $dibuat,
                'diperbarui' => $diperbarui,
                'jumlah_pegawai' => $pegawai->count(),
                'jumlah_sppd' => $totalGrup,
            ],
        ]);
    }

    /**
     * Ambil laporan perjalanan milik surat tugas.
     */
    public function laporan(SuratTugas $suratTugas): JsonResponse
    {
        $laporan = $suratTugas->laporanPerjalanan;

        if (! $laporan) {
            return response()->json([
                'pesan' => 'Laporan untuk surat tugas ini belum dibuat.',
                'data' => null,
            ]);
        }

        return (new LaporanPerjalananResource($laporan))->response();
    }

    /**
     * Simpan/perbarui laporan perjalanan (satu per surat tugas).
     */
    public function simpanLaporan(LaporanRequest $request, SuratTugas $suratTugas): JsonResponse
    {
        $data = $request->validated();

        if (empty($data['dasar_surat'])) {
            $data['dasar_surat'] = 'Surat Tugas Kepala '.SekolahSetting::first()?->nama_sekolah;
        }

        $laporan = LaporanPerjalanan::updateOrCreate(
            ['surat_tugas_id' => $suratTugas->id],
            $data
        );

        return response()->json([
            'pesan' => 'Laporan perjalanan berhasil disimpan.',
            'data' => new LaporanPerjalananResource($laporan),
        ]);
    }

    /**
     * Data lengkap untuk halaman pratinjau/cetak, termasuk URL pratinjau
     * bertanda tangan sementara (berlaku 30 menit) yang dibuka di browser.
     */
    public function cetak(Request $request, SuratTugas $suratTugas): JsonResponse
    {
        $validasi = Validator::make($request->all(), [
            'dokumen' => ['nullable', 'string', 'max:100'],
            // Nilai boleh "1", "0", "true", atau "false"; dioleh lewat boolean().
            'langsung' => ['sometimes'],
        ]);

        if ($validasi->fails()) {
            return response()->json([
                'pesan' => 'Data tidak valid.',
                'kesalahan' => $validasi->errors(),
            ], 422);
        }

        $suratTugas->load(['pegawai', 'sppd.pengikut', 'sppd.pegawaiBersama', 'laporanPerjalanan']);
        $sekolah = SekolahSetting::first() ?? new SekolahSetting();

        // Pilihan dokumen awal untuk pratinjau, mis. ?dokumen=sppd atau ?dokumen=laporan.
        $parameter = ['suratTugas' => $suratTugas->id];
        $dokumen = trim((string) $request->query('dokumen', ''));

        if ($dokumen !== '') {
            $parameter['dokumen'] = $dokumen;
        }

        /*
         * Saat tombol Cetak ditekan, sertakan penanda agar halaman pratinjau
         * langsung membuka dialog cetak/simpan PDF di browser. Bila pengguna
         * hanya ingin melihat pratinjau, penanda ini tidak dikirim.
         */
        if ($request->boolean('langsung')) {
            $parameter['langsung'] = 1;
        }

        return response()->json([
            'data' => [
                'pengaturan' => new SekolahSettingResource($sekolah),
                'surat_tugas' => new SuratTugasResource($suratTugas),
                'url_pratinjau' => URL::temporarySignedRoute('cetak.pratinjau', now()->addMinutes(30), $parameter),
            ],
        ]);
    }

    /**
     * Samakan urutan pegawai pada pivot surat tugas.
     */
    private function syncPegawai(SuratTugas $suratTugas, array $pegawaiData): void
    {
        $pivot = [];

        foreach (array_values($pegawaiData) as $indeks => $item) {
            $pivot[$item['id']] = [
                'tugas' => $item['tugas'] ?? null,
                'tempat_tujuan' => $item['tempat_tujuan'] ?? null,
                'urutan' => $indeks + 1,
            ];
        }

        $suratTugas->pegawai()->sync($pivot);
    }
}
