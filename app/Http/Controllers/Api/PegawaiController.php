<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportPegawaiRequest;
use App\Http\Requests\PegawaiRequest;
use App\Http\Resources\PegawaiResource;
use App\Imports\PegawaiImport;
use App\Models\Pegawai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class PegawaiController extends Controller
{
    /**
     * Daftar pegawai dengan pencarian nama/NIP dan paginasi.
     */
    public function index(Request $request): JsonResponse
    {
        $cari = trim((string) $request->query('q', ''));

        $pegawai = Pegawai::query()
            ->when($cari !== '', function ($query) use ($cari): void {
                $query->where('nama', 'like', '%'.$cari.'%')
                    ->orWhere('nip', 'like', '%'.$cari.'%');
            })
            ->orderBy('nama')
            ->paginate(15);

        return PegawaiResource::collection($pegawai)->response();
    }

    /**
     * Simpan pegawai baru.
     */
    public function store(PegawaiRequest $request): JsonResponse
    {
        $pegawai = Pegawai::create($request->validated());

        return (new PegawaiResource($pegawai))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail satu pegawai.
     */
    public function show(Pegawai $pegawai): JsonResponse
    {
        return (new PegawaiResource($pegawai))->response();
    }

    /**
     * Perbarui data pegawai.
     */
    public function update(PegawaiRequest $request, Pegawai $pegawai): JsonResponse
    {
        $pegawai->update($request->validated());

        return (new PegawaiResource($pegawai))->response();
    }

    /**
     * Hapus pegawai (SPPD terkait ikut terhapus karena kunci asing).
     */
    public function destroy(Pegawai $pegawai): JsonResponse
    {
        $pegawai->delete();

        return response()->json(['pesan' => 'Pegawai berhasil dihapus.']);
    }

    /**
     * Unduh template impor pegawai (.xlsx atau .csv).
     */
    public function template(Request $request): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $namaBerkas = 'template-pegawai.'.$format;
        $path = storage_path('app'.DIRECTORY_SEPARATOR.'templates'.DIRECTORY_SEPARATOR.$namaBerkas);

        if (! file_exists($path)) {
            Artisan::call('template:pegawai');
        }

        return response()->download($path, $namaBerkas, [
            'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Impor pegawai dari Excel/CSV dengan aturan upsert berdasarkan NIP.
     */
    public function import(ImportPegawaiRequest $request): JsonResponse
    {
        $import = new PegawaiImport();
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
                    'nama' => trim((string) ($baris['nama'] ?? '')),
                    'nip' => trim((string) ($baris['nip'] ?? '')),
                    'pangkat_golongan' => $this->teksNullable($baris['pangkat_golongan'] ?? null),
                    'jabatan' => $this->teksNullable($baris['jabatan'] ?? null),
                    'gaji_pokok' => $this->angkaNullable($baris['gaji_pokok'] ?? null),
                    'tingkat_biaya' => $this->teksNullable($baris['tingkat_biaya'] ?? null),
                    'aktif' => $this->nilaiAktif($baris['aktif'] ?? null),
                ];

                $validator = Validator::make($data, [
                    'nama' => ['required', 'string', 'max:255'],
                    'nip' => ['required', 'string', 'max:30'],
                    'pangkat_golongan' => ['nullable', 'string', 'max:255'],
                    'jabatan' => ['nullable', 'string', 'max:255'],
                    'gaji_pokok' => ['nullable', 'numeric', 'min:0'],
                    'tingkat_biaya' => ['nullable', 'string', 'max:50'],
                ]);

                if ($validator->fails()) {
                    $gagal[] = [
                        'baris' => $nomorBaris,
                        'alasan' => implode(' ', $validator->errors()->all()),
                    ];

                    continue;
                }

                $pegawai = Pegawai::updateOrCreate(['nip' => $data['nip']], $data);

                if ($pegawai->wasRecentlyCreated) {
                    $ditambahkan++;
                } else {
                    $diperbarui++;
                }
            }
        });

        return response()->json([
            'pesan' => 'Impor pegawai selesai.',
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
     * Ubah sel angka menjadi nilai numerik atau null.
     */
    private function angkaNullable(mixed $nilai): ?float
    {
        $teks = $this->teksNullable($nilai);

        if ($teks === null) {
            return null;
        }

        $teks = str_replace(['.', ' '], '', $teks);
        $teks = str_replace(',', '.', $teks);

        return is_numeric($teks) ? (float) $teks : null;
    }

    /**
     * Artikan nilai kolom aktif dari berbagai tulisan umum.
     */
    private function nilaiAktif(mixed $nilai): bool
    {
        if (is_bool($nilai)) {
            return $nilai;
        }

        $teks = strtolower(trim((string) $nilai));

        return in_array($teks, ['1', '1.0', 'ya', 'y', 'true', 'aktif'], true);
    }
}
