<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportTujuanRequest;
use App\Http\Requests\TujuanRequest;
use App\Http\Resources\TujuanResource;
use App\Imports\TujuanImport;
use App\Models\Tujuan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TujuanController extends Controller
{
    /**
     * Daftar master Tempat Tujuan dengan pencarian dan filter aktif.
     */
    public function index(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('q', ''));
        $aktif = $request->query('aktif');

        $tujuan = Tujuan::query()
            ->when($cari !== '', function ($query) use ($cari): void {
                $query->where('nama_tempat', 'like', '%'.$cari.'%')
                    ->orWhere('alamat', 'like', '%'.$cari.'%')
                    ->orWhere('pejabat_nama', 'like', '%'.$cari.'%');
            })
            ->when($aktif !== null && $aktif !== '', fn ($query) => $query->where('aktif', filter_var($aktif, FILTER_VALIDATE_BOOLEAN)))
            ->orderBy('nama_tempat')
            ->paginate(20);

        return TujuanResource::collection($tujuan)->response();
    }

    /**
     * Simpan master Tempat Tujuan baru.
     */
    public function store(TujuanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['pejabat_jabatan'] = filled($data['pejabat_jabatan'] ?? null)
            ? $data['pejabat_jabatan']
            : 'Kepala Sekolah';
        $data['aktif'] = $request->boolean('aktif', true);

        $tujuan = Tujuan::create($data);

        return (new TujuanResource($tujuan))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail satu master Tempat Tujuan.
     */
    public function show(Tujuan $tujuan): JsonResponse
    {
        return (new TujuanResource($tujuan))->response();
    }

    /**
     * Perbarui master Tempat Tujuan. Dokumen lama tidak ikut berubah
     * karena menyimpan snapshot sendiri.
     */
    public function update(TujuanRequest $request, Tujuan $tujuan): JsonResponse
    {
        $data = $request->validated();
        $data['pejabat_jabatan'] = filled($data['pejabat_jabatan'] ?? null)
            ? $data['pejabat_jabatan']
            : 'Kepala Sekolah';

        if ($request->has('aktif')) {
            $data['aktif'] = $request->boolean('aktif');
        }

        $tujuan->update($data);

        return (new TujuanResource($tujuan))->response();
    }

    /**
     * Hapus master Tempat Tujuan. Baris tujuan pada dokumen tetap ada
     * (snapshot) dan hanya tautan `tujuan_id` yang dikosongkan.
     */
    public function destroy(Tujuan $tujuan): JsonResponse
    {
        DB::transaction(function () use ($tujuan): void {
            $tujuan->suratTugasTujuan()->update(['tujuan_id' => null]);
            $tujuan->delete();
        });

        return response()->json(['pesan' => 'Tempat tujuan berhasil dihapus.']);
    }

    /**
     * Unduh template impor (.xlsx atau .csv).
     */
    public function template(Request $request): BinaryFileResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $namaBerkas = 'template-tujuan.'.$format;
        $path = storage_path('app'.DIRECTORY_SEPARATOR.'templates'.DIRECTORY_SEPARATOR.$namaBerkas);

        if (! file_exists($path)) {
            Artisan::call('template:tujuan');
        }

        return response()->download($path, $namaBerkas, [
            'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Impor master Tempat Tujuan dengan upsert berdasarkan nama (tanpa
     * membedakan huruf besar/kecil).
     */
    public function import(ImportTujuanRequest $request): JsonResponse
    {
        $import = new TujuanImport();
        Excel::import($import, $request->file('file'));

        $ditambahkan = 0;
        $diperbarui = 0;
        $gagal = [];

        DB::transaction(function () use ($import, &$ditambahkan, &$diperbarui, &$gagal): void {
            foreach ($import->baris as $indeks => $baris) {
                $nomorBaris = $indeks + 2; // baris 1 adalah header

                if ($this->barisKosong($baris)) {
                    continue;
                }

                $data = [
                    'nama_tempat' => trim((string) ($baris['nama_tempat'] ?? '')),
                    'alamat' => $this->teksNullable($baris['alamat'] ?? null),
                    'pejabat_nama' => $this->teksNullable($baris['pejabat_nama'] ?? null),
                    'pejabat_nip' => $this->teksNullable($baris['pejabat_nip'] ?? null),
                    'pejabat_jabatan' => $this->teksNullable($baris['pejabat_jabatan'] ?? null) ?: 'Kepala Sekolah',
                    'aktif' => $this->nilaiAktif($baris['aktif'] ?? null),
                ];

                $validator = Validator::make($data, [
                    'nama_tempat' => ['required', 'string', 'max:255'],
                    'alamat' => ['nullable', 'string', 'max:255'],
                    'pejabat_nama' => ['nullable', 'string', 'max:255'],
                    'pejabat_nip' => ['nullable', 'string', 'max:30'],
                    'pejabat_jabatan' => ['nullable', 'string', 'max:255'],
                ]);

                if ($validator->fails()) {
                    $gagal[] = [
                        'baris' => $nomorBaris,
                        'alasan' => implode(' ', $validator->errors()->all()),
                    ];

                    continue;
                }

                $tujuan = Tujuan::cariNama($data['nama_tempat']);

                if ($tujuan) {
                    $tujuan->update($data);
                    $diperbarui++;
                } else {
                    Tujuan::create($data);
                    $ditambahkan++;
                }
            }
        });

        return response()->json([
            'pesan' => 'Impor tempat tujuan selesai.',
            'data' => [
                'ditambahkan' => $ditambahkan,
                'diperbarui' => $diperbarui,
                'digagalkan' => count($gagal),
                'gagal' => $gagal,
            ],
        ]);
    }

    /**
     * Cek apakah semua sel baris kosong.
     */
    private function barisKosong(array $baris): bool
    {
        foreach ($baris as $nilai) {
            if (trim((string) $nilai) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Ubah sel kosong menjadi null.
     */
    private function teksNullable(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }

    /**
     * Artikan kolom aktif; kosong dianggap aktif.
     */
    private function nilaiAktif(mixed $nilai): bool
    {
        if ($nilai === null || trim((string) $nilai) === '') {
            return true;
        }

        $teks = strtolower(trim((string) $nilai));

        return ! in_array($teks, ['0', '0.0', 'tidak', 'n', 'false', 'nonaktif'], true);
    }
}
