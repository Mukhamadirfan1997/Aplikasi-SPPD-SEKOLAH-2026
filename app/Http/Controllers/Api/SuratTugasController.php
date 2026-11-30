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
use App\Models\SuratTugasTujuan;
use App\Models\Tujuan;
use App\Services\LaporanDataTurunan;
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
            ->withCount(['pegawai', 'sppd', 'laporanPerjalanan', 'tujuanTugas'])
            ->latest('tanggal_surat')
            ->paginate(15);

        return SuratTugasResource::collection($surat)->response();
    }

    /**
     * Detail surat tugas beserta tujuan, pegawai, SPPD, dan laporannya.
     */
    public function show(SuratTugas $suratTugas): JsonResponse
    {
        $suratTugas->load([
            'tujuanTugas',
            'pegawai',
            'sppd.pengikut',
            'sppd.pegawaiBersama',
            'sppd.tujuanTugas',
            'laporanPerjalanan',
        ]);

        return (new SuratTugasResource($suratTugas))->response();
    }

    /**
     * Buat surat tugas baru beserta daftar tujuan dan pegawainya.
     */
    public function store(SuratTugasRequest $request): JsonResponse
    {
        $data = $request->validated();
        $pegawaiData = Arr::pull($data, 'pegawai');
        $tujuanData = Arr::pull($data, 'tujuan', []);
        Arr::forget($data, 'kembalikan_ke_draf');
        $data['status'] ??= 'draf';

        if (empty($data['hari'])) {
            $data['hari'] = Terbilang::rentangHari($data['tanggal_pelaksanaan'], $data['tanggal_selesai'] ?? null);
        }

        // Kolom lama tetap diisi dari tujuan pertama agar data lama tetap terbaca.
        $data['tempat'] = trim((string) ($data['tempat'] ?? '')) ?: ($tujuanData[0]['nama_tempat'] ?? '');

        $suratTugas = DB::transaction(function () use ($data, $pegawaiData, $tujuanData): SuratTugas {
            $suratTugas = SuratTugas::create($data);
            $petaTujuan = $this->syncTujuan($suratTugas, $tujuanData);
            $this->syncPegawai($suratTugas, $pegawaiData, $petaTujuan);

            return $suratTugas;
        });

        $suratTugas->load(['tujuanTugas', 'pegawai']);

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
        $tujuanData = Arr::pull($data, 'tujuan', []);
        $kembalikan = $request->boolean('kembalikan_ke_draf');
        Arr::forget($data, 'kembalikan_ke_draf');

        if (empty($data['hari'])) {
            // bila tanggal selesai tidak dikirim, pakai nilai yang tersimpan agar "Hari" tetap cocok.
            $tanggalSelesai = array_key_exists('tanggal_selesai', $data)
                ? $data['tanggal_selesai']
                : $suratTugas->tanggal_selesai?->toDateString();

            $data['hari'] = Terbilang::rentangHari($data['tanggal_pelaksanaan'], $tanggalSelesai);
        }

        $data['tempat'] = trim((string) ($data['tempat'] ?? '')) ?: ($tujuanData[0]['nama_tempat'] ?? $suratTugas->tempat);

        if ($kembalikan) {
            $data['status'] = 'draf';
        }

        $info = DB::transaction(function () use ($suratTugas, $data, $pegawaiData, $tujuanData): array {
            $suratTugas->update($data);
            $petaTujuan = $this->syncTujuan($suratTugas, $tujuanData);
            $this->syncPegawai($suratTugas, $pegawaiData, $petaTujuan);

            // SPPD yang kehilangan seluruh pegawai diusulkan untuk dihapus (tidak dihapus otomatis).
            $suratTugas->load('tujuanTugas');
            $tanpaPegawai = [];
            foreach ($suratTugas->sppd()->get() as $sppd) {
                if (app(\App\Services\SppdDataTurunan::class)->nilai($sppd)['pegawai']->isEmpty()) {
                    $tanpaPegawai[] = [
                        'id' => $sppd->id,
                        'nomor_sppd' => $sppd->nomor_sppd,
                    ];
                }
            }

            return ['sppd_tanpa_pegawai' => $tanpaPegawai];
        });

        $suratTugas->load(['tujuanTugas', 'pegawai']);

        $respon = (new SuratTugasResource($suratTugas))->response();
        $isi = $respon->getData(true);
        $isi['info'] = $info;

        // SPPD dan Laporan membaca Surat Tugas saat tampil, jadi perubahan
        // otomatis terbawa. Beri peringatan bila dok tersebut sudah ada.
        if ($suratTugas->sppd()->exists() || $suratTugas->laporanPerjalanan()->exists()) {
            $isi['peringatan'][] = 'SPPD/Laporan ikut berubah.';
        }

        if ($info['sppd_tanpa_pegawai'] !== []) {
            $isi['peringatan'][] = 'Ada SPPD yang tidak lagi memiliki pegawai. Silakan periksa dan hapus bila tidak diperlukan.';
        }

        return $respon->setData($isi);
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
     * Buat satu SPPD per tujuan yang memiliki pegawai (Fase 9b).
     *
     * Bila SPPD sudah ada, tombol ini hanya menambah SPPD yang belum ada dan
     * tidak menghapus data pengguna. Nomor/Lembar/tanggal sengaja dibiarkan
     * kosong agar mengikuti Surat Tugas (override opsional).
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

        $suratTugas->load(['tujuanTugas', 'pegawai']);

        if ($suratTugas->tujuanTugas->isEmpty()) {
            return response()->json([
                'pesan' => 'Surat tugas belum memiliki tujuan, sehingga SPPD tidak dapat dibuat.',
                'kesalahan' => [],
            ], 422);
        }

        $pegawaiPerTujuan = $this->pegawaiPerTujuan($suratTugas);

        if ($pegawaiPerTujuan->isEmpty()) {
            return response()->json([
                'pesan' => 'Surat tugas belum memiliki pegawai, sehingga SPPD tidak dapat dibuat.',
                'kesalahan' => [],
            ], 422);
        }

        $sudahAda = Sppd::where('surat_tugas_id', $suratTugas->id)->count();
        $akanDibuat = $pegawaiPerTujuan->filter(function ($anggota, $idTujuan) use ($suratTugas): bool {
            return ! Sppd::where('surat_tugas_id', $suratTugas->id)
                ->where('surat_tugas_tujuan_id', $idTujuan)
                ->exists();
        });

        if ($sudahAda > 0 && $akanDibuat->isEmpty() && ! $request->boolean('perbarui')) {
            return response()->json([
                'pesan' => 'SPPD untuk surat tugas ini sudah ada. Gunakan tombol Perbarui untuk menyegarkan data.',
                'kesalahan' => [],
                'data' => ['sudah_ada' => $sudahAda],
            ], 409);
        }

        $sekolah = SekolahSetting::first();
        $dibuat = 0;
        $diperbarui = 0;

        DB::transaction(function () use ($suratTugas, $pegawaiPerTujuan, $sekolah, &$dibuat, &$diperbarui): void {
            foreach ($pegawaiPerTujuan as $idTujuan => $anggota) {
                $tujuan = $suratTugas->tujuanTugas->firstWhere('id', (int) $idTujuan);
                $sppd = Sppd::firstOrNew([
                    'surat_tugas_id' => $suratTugas->id,
                    'surat_tugas_tujuan_id' => $idTujuan,
                ]);

                if ($sppd->exists) {
                    $diperbarui++;

                    // Segarkan snapshot tempat tujuan tanpa mengubah override pengguna.
                    $sppd->tempat_tujuan = $tujuan?->nama_tempat ?: $sppd->tempat_tujuan;
                    $sppd->save();

                    continue;
                }

                $dibuat++;
                $sppd->fill([
                    'pegawai_id' => $anggota->first()->id,
                    'nomor_sppd' => null,
                    'lembar_ke' => null,
                    'tempat_tujuan' => $tujuan?->nama_tempat ?? '',
                    'tanggal_berangkat' => null,
                    'tanggal_kembali' => null,
                    'lama_perjalanan_hari' => 1,
                    'tempat_berangkat' => null,
                    'alat_angkut' => 'Sepeda Motor',
                    'instansi_beban' => $sppd->instansi_beban ?: ($sekolah?->nama_sekolah),
                    'mata_anggaran' => 'BOSP',
                    'tempat_dikeluarkan' => null,
                    'tanggal_dikeluarkan' => null,
                ]);
                $sppd->save();
            }
        });

        $suratTugas->load('sppd');
        $tanpaPegawai = $suratTugas->sppd->filter(
            fn (Sppd $sppd) => app(\App\Services\SppdDataTurunan::class)->nilai($sppd)['pegawai']->isEmpty()
        )->map(fn (Sppd $sppd) => ['id' => $sppd->id, 'nomor_sppd' => $sppd->nomor_sppd])->values();

        return response()->json([
            'pesan' => $pegawaiPerTujuan->count() > 1
                ? 'SPPD dibuat sesuai jumlah tujuan yang memiliki pegawai.'
                : 'SPPD kolektif berhasil dibuat.',
            'data' => [
                'dibuat' => $dibuat,
                'diperbarui' => $diperbarui,
                'jumlah_pegawai' => $suratTugas->pegawai->count(),
                'jumlah_sppd' => $pegawaiPerTujuan->count(),
                'sppd_tanpa_pegawai' => $tanpaPegawai,
            ],
        ]);
    }

    /**
     * Ambil laporan perjalanan milik surat tugas beserta nilai turunannya.
     */
    public function laporan(SuratTugas $suratTugas): JsonResponse
    {
        $suratTugas->load(['pegawai', 'tujuanTugas']);
        $laporan = $suratTugas->laporanPerjalanan;

        if (! $laporan) {
            return response()->json([
                'pesan' => 'Laporan untuk surat tugas ini belum dibuat.',
                'data' => null,
                'turunan' => app(LaporanDataTurunan::class)->nilai($suratTugas, null),
            ]);
        }

        return (new LaporanPerjalananResource($laporan))->response();
    }

    /**
     * Simpan/perbarui laporan perjalanan (satu per surat tugas).
     * Nilai yang sama dengan turunan disimpan NULL agar tidak menjadi salinan basi.
     */
    public function simpanLaporan(LaporanRequest $request, SuratTugas $suratTugas): JsonResponse
    {
        $data = $request->validated();
        $suratTugas->load(['pegawai', 'tujuanTugas']);

        $turunan = app(LaporanDataTurunan::class)->nilai($suratTugas, null)['turunan'];

        foreach (['dasar_surat', 'maksud_tujuan', 'waktu_pelaksanaan', 'daerah_tujuan'] as $kolom) {
            $nilai = $data[$kolom] ?? null;
            if (filled($nilai) && trim((string) $nilai) === trim((string) ($turunan[$kolom] ?? ''))) {
                $data[$kolom] = null;
            }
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

        $suratTugas->load([
            'tujuanTugas',
            'pegawai',
            'sppd.pengikut',
            'sppd.pegawaiBersama',
            'sppd.tujuanTugas',
            'laporanPerjalanan',
        ]);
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
     * Samakan daftar tujuan surat tugas dengan isian form.
     *
     * @param array<int, array<string, mixed>> $daftar
     * @return array<int, array{id: int, nama: string}>
     */
    private function syncTujuan(SuratTugas $suratTugas, array $daftar): array
    {
        $idLama = $suratTugas->tujuanTugas()->pluck('id')->all();
        $dipakai = [];
        $peta = [];

        foreach (array_values($daftar) as $indeks => $item) {
            $nama = trim((string) ($item['nama_tempat'] ?? ''));
            $tujuanId = ! empty($item['tujuan_id']) ? (int) $item['tujuan_id'] : null;

            if ($tujuanId !== null && ! Tujuan::whereKey($tujuanId)->exists()) {
                $tujuanId = null;
            }

            // Ketik bebas + centang "Simpan ke daftar Tempat Tujuan".
            if (! empty($item['simpan_ke_master'])) {
                $master = $tujuanId ? Tujuan::find($tujuanId) : Tujuan::cariNama($nama);

                if (! $master) {
                    $master = Tujuan::create([
                        'nama_tempat' => $nama,
                        'alamat' => null,
                        'pejabat_nama' => $this->teksNullable($item['pejabat_nama'] ?? null),
                        'pejabat_nip' => $this->teksNullable($item['pejabat_nip'] ?? null),
                        'pejabat_jabatan' => $this->teksNullable($item['pejabat_jabatan'] ?? null) ?: 'Kepala Sekolah',
                        'aktif' => true,
                    ]);
                }

                $tujuanId = $master->id;
            }

            $payload = [
                'urutan' => $indeks + 1,
                'tujuan_id' => $tujuanId,
                'nama_tempat' => $nama,
                'pejabat_nama' => $this->teksNullable($item['pejabat_nama'] ?? null),
                'pejabat_nip' => $this->teksNullable($item['pejabat_nip'] ?? null),
                'pejabat_jabatan' => $this->teksNullable($item['pejabat_jabatan'] ?? null),
            ];

            // Bila hanya memilih master tanpa mengubah snapshot, ambil data master.
            if ($tujuanId && $payload['pejabat_nama'] === null && $payload['pejabat_nip'] === null) {
                $master = Tujuan::find($tujuanId);
                if ($master) {
                    $payload['pejabat_nama'] = $master->pejabat_nama;
                    $payload['pejabat_nip'] = $master->pejabat_nip;
                    $payload['pejabat_jabatan'] = $master->pejabat_jabatan;
                }
            }

            $baris = null;
            if (! empty($item['id'])) {
                $baris = SuratTugasTujuan::query()
                    ->where('surat_tugas_id', $suratTugas->id)
                    ->whereKey($item['id'])
                    ->first();
            }

            if ($baris) {
                $baris->update($payload);
            } else {
                $baris = $suratTugas->tujuanTugas()->create($payload);
            }

            $dipakai[] = $baris->id;
            $peta[$indeks] = ['id' => $baris->id, 'nama' => $baris->nama_tempat];
        }

        // Tujuan yang dihapus: lepaskan tautan SPPD/pivot tanpa menghapus data pengguna.
        $hapus = array_values(array_diff($idLama, $dipakai));
        if ($hapus !== []) {
            DB::table('surat_tugas_pegawai')->whereIn('surat_tugas_tujuan_id', $hapus)->update(['surat_tugas_tujuan_id' => null]);
            DB::table('sppd')->whereIn('surat_tugas_tujuan_id', $hapus)->update(['surat_tugas_tujuan_id' => null]);
            SuratTugasTujuan::whereIn('id', $hapus)->delete();
        }

        return $peta;
    }

    /**
     * Samakan urutan pegawai pada pivot surat tugas beserta tujuan per pegawai.
     *
     * @param array<int, array<string, mixed>> $pegawaiData
     * @param array<int, array{id: int, nama: string}> $petaTujuan
     */
    private function syncPegawai(SuratTugas $suratTugas, array $pegawaiData, array $petaTujuan): void
    {
        $idSah = array_map(fn ($item) => (int) $item['id'], $petaTujuan);
        $namaPerId = [];
        foreach ($petaTujuan as $item) {
            $namaPerId[(int) $item['id']] = $item['nama'];
        }

        $pivot = [];

        foreach (array_values($pegawaiData) as $indeks => $item) {
            $tujuanId = ! empty($item['surat_tugas_tujuan_id']) ? (int) $item['surat_tugas_tujuan_id'] : null;

            // Untuk surat baru, frontend dapat mengirim posisi tujuan (1-based).
            if ($tujuanId === null && ! empty($item['tujuan_urutan'])) {
                $tujuanId = $petaTujuan[((int) $item['tujuan_urutan']) - 1]['id'] ?? null;
            }

            if ($tujuanId !== null && ! in_array($tujuanId, $idSah, true)) {
                $tujuanId = null;
            }

            if ($tujuanId === null && ! empty($item['tujuan_urutan'])) {
                $tujuanId = $petaTujuan[((int) $item['tujuan_urutan']) - 1]['id'] ?? null;
            }

            $pivot[$item['id']] = [
                'tugas' => $item['tugas'] ?? null,
                // Kolom lama diisi snapshot nama agar data lama tetap terbaca.
                'tempat_tujuan' => $tujuanId ? ($namaPerId[$tujuanId] ?? null) : ($item['tempat_tujuan'] ?? null),
                'urutan' => $indeks + 1,
                'surat_tugas_tujuan_id' => $tujuanId,
            ];
        }

        $suratTugas->pegawai()->sync($pivot);
    }

    /**
     * Kelompokkan pegawai per tujuan surat tugas.
     *
     * Pivot tanpa tujuan dianggap tujuan pertama (utama).
     *
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, \App\Models\Pegawai>>
     */
    private function pegawaiPerTujuan(SuratTugas $suratTugas)
    {
        $tujuan = $suratTugas->tujuanTugas->sortBy('urutan')->values();
        $utama = $tujuan->first();
        $hasil = collect();

        foreach ($tujuan as $baris) {
            $anggota = $suratTugas->pegawai->filter(function ($pegawai) use ($baris, $utama): bool {
                $idPivot = $pegawai->pivot->surat_tugas_tujuan_id ?? null;

                if ($idPivot === null) {
                    return (int) $baris->id === (int) $utama?->id;
                }

                return (int) $idPivot === (int) $baris->id;
            })->values();

            if ($anggota->isNotEmpty()) {
                $hasil->put($baris->id, $anggota);
            }
        }

        return $hasil;
    }

    /**
     * Ubah teks kosong menjadi null.
     */
    private function teksNullable(mixed $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        $teks = trim((string) $nilai);

        return $teks === '' ? null : $teks;
    }
}
