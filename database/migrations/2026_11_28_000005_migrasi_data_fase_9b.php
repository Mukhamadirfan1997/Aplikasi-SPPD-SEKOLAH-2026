<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Jalankan migrasi data lama ke skema Fase 9b.
     *
     * Aman dijalankan ulang: baris tujuan hanya dibuat bila surat tugas belum
     * punya daftar tujuan, dan tautan yang sudah terisi tidak diubah.
     * Tidak membuat master `tujuan` otomatis dari data lama (Bagian 8 butir 4).
     */
    public function up(): void
    {
        $sekolah = DB::table('sekolah_settings')->first();
        $namaSekolah = $sekolah->nama_sekolah ?? '';
        $tempatDikeluarkan = $sekolah->tempat_dikeluarkan ?? '';

        $suratSemua = DB::table('surat_tugas')->orderBy('id')->get();

        foreach ($suratSemua as $surat) {
            $this->siapkanTujuan($surat);
        }

        // Hubungkan pivot pegawai dan SPPD ke tujuan yang sesuai.
        foreach ($suratSemua as $surat) {
            $tujuan = DB::table('surat_tugas_tujuan')
                ->where('surat_tugas_id', $surat->id)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();

            if ($tujuan->isEmpty()) {
                continue;
            }

            $utama = $tujuan->first();

            $pivot = DB::table('surat_tugas_pegawai')
                ->where('surat_tugas_id', $surat->id)
                ->get();

            foreach ($pivot as $baris) {
                if ($baris->surat_tugas_tujuan_id !== null) {
                    continue;
                }

                $cocok = $this->cocokkanTujuan($baris->tempat_tujuan ?? null, $tujuan) ?? $utama;
                DB::table('surat_tugas_pegawai')
                    ->where('id', $baris->id)
                    ->update(['surat_tugas_tujuan_id' => $cocok->id]);
            }

            $sppdSemua = DB::table('sppd')->where('surat_tugas_id', $surat->id)->get();

            foreach ($sppdSemua as $sppd) {
                if ($sppd->surat_tugas_tujuan_id === null) {
                    $cocok = $this->cocokkanTujuan($sppd->tempat_tujuan ?? null, $tujuan)
                        ?? ($tujuan->count() === 1 ? $utama : null);

                    if ($cocok) {
                        DB::table('sppd')->where('id', $sppd->id)->update([
                            'surat_tugas_tujuan_id' => $cocok->id,
                        ]);
                    }
                }
            }

            $this->bersihkanOverride($surat, $tujuan, $namaSekolah, $tempatDikeluarkan);
        }
    }

    /**
     * Buat daftar tujuan surat tugas dari kolom lama bila belum ada.
     */
    private function siapkanTujuan(object $surat): void
    {
        if (DB::table('surat_tugas_tujuan')->where('surat_tugas_id', $surat->id)->exists()) {
            return;
        }

        $utama = trim((string) ($surat->tempat ?? ''));
        if ($utama === '') {
            $utama = 'Tempat belum diisi';
        }

        $pejabatNama = $surat->pejabat_tujuan_nama ?? null;
        $pejabatNip = $surat->pejabat_tujuan_nip ?? null;

        $utamaId = DB::table('surat_tugas_tujuan')->insertGetId([
            'surat_tugas_id' => $surat->id,
            'urutan' => 1,
            'tujuan_id' => null,
            'nama_tempat' => $utama,
            'pejabat_nama' => $pejabatNama,
            'pejabat_nip' => $pejabatNip,
            'pejabat_jabatan' => 'Kepala Sekolah',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Tujuan tambahan dari pivot pegawai (Bagian 8 butir 1).
        $tempatTambahan = DB::table('surat_tugas_pegawai')
            ->where('surat_tugas_id', $surat->id)
            ->whereNotNull('tempat_tujuan')
            ->pluck('tempat_tujuan')
            ->map(fn ($nilai) => trim((string) $nilai))
            ->filter()
            ->unique(fn ($nilai) => mb_strtolower($nilai))
            ->values();

        $urutan = 1;
        foreach ($tempatTambahan as $nama) {
            if (mb_strtolower($nama) === mb_strtolower($utama)) {
                continue;
            }

            $urutan++;
            DB::table('surat_tugas_tujuan')->insert([
                'surat_tugas_id' => $surat->id,
                'urutan' => $urutan,
                'tujuan_id' => null,
                'nama_tempat' => $nama,
                'pejabat_nama' => $pejabatNama,
                'pejabat_nip' => $pejabatNip,
                'pejabat_jabatan' => 'Kepala Sekolah',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Pastikan pivot tujuan utama tertaut (pivot tanpa tempat_tujuan).
        DB::table('surat_tugas_pegawai')
            ->where('surat_tugas_id', $surat->id)
            ->whereNull('surat_tugas_tujuan_id')
            ->where(function ($query) use ($utama): void {
                $query->whereNull('tempat_tujuan')->orWhere('tempat_tujuan', '');
            })
            ->update(['surat_tugas_tujuan_id' => $utamaId]);
    }

    /**
     * Cari baris tujuan berdasarkan nama tempat (tanpa membedakan huruf besar/kecil).
     */
    private function cocokkanTujuan(?string $nama, $tujuan): ?object
    {
        $nama = trim((string) $nama);
        if ($nama === '') {
            return null;
        }

        return $tujuan->first(
            fn ($baris) => mb_strtolower(trim((string) $baris->nama_tempat)) === mb_strtolower($nama)
        );
    }

    /**
     * Kosongkan override yang nilainya sama dengan nilai turunan (Bagian 8 butir 3).
     * Nilai yang berbeda dibiarkan karena dianggap sengaja diketik pengguna.
     */
    private function bersihkanOverride(object $surat, $tujuan, string $namaSekolah, string $tempatDikeluarkan): void
    {
        $tanggalPelaksanaan = $surat->tanggal_pelaksanaan;
        $tanggalSelesai = $surat->tanggal_selesai ?: $tanggalPelaksanaan;

        $petaUrutan = [];
        foreach ($tujuan as $indeks => $baris) {
            $petaUrutan[$baris->id] = $indeks + 1;
        }

        $sppdSemua = DB::table('sppd')->where('surat_tugas_id', $surat->id)->get();

        foreach ($sppdSemua as $sppd) {
            $ubah = [];

            $nomor = trim((string) ($surat->nomor_surat_tugas ?? ''));
            $nomorSppd = trim((string) ($sppd->nomor_sppd ?? ''));

            if ($nomor !== '' && $nomorSppd !== '') {
                $samaPersis = $nomorSppd === $nomor;
                $akhiranLama = (bool) preg_match('/^'.preg_quote($nomor, '/').'-\d+$/', $nomorSppd);

                if ($samaPersis || $akhiranLama) {
                    $ubah['nomor_sppd'] = null;
                }
            }

            $autoLembar = $petaUrutan[$sppd->surat_tugas_tujuan_id] ?? null;
            if ($autoLembar !== null && trim((string) $sppd->lembar_ke) === (string) $autoLembar) {
                $ubah['lembar_ke'] = null;
            }

            if ($sppd->tanggal_berangkat && $this->tanggalSama($sppd->tanggal_berangkat, $tanggalPelaksanaan)) {
                $ubah['tanggal_berangkat'] = null;
            }

            if ($sppd->tanggal_kembali && $this->tanggalSama($sppd->tanggal_kembali, $tanggalSelesai)) {
                $ubah['tanggal_kembali'] = null;
            }

            if ($namaSekolah !== '' && trim((string) $sppd->tempat_berangkat) === $namaSekolah) {
                $ubah['tempat_berangkat'] = null;
            }

            if ($tempatDikeluarkan !== '' && trim((string) $sppd->tempat_dikeluarkan) === $tempatDikeluarkan) {
                $ubah['tempat_dikeluarkan'] = null;
            }

            if ($sppd->tanggal_dikeluarkan && $this->tanggalSama($sppd->tanggal_dikeluarkan, $surat->tanggal_surat)) {
                $ubah['tanggal_dikeluarkan'] = null;
            }

            if ($ubah !== []) {
                DB::table('sppd')->where('id', $sppd->id)->update($ubah);
            }
        }

        $laporan = DB::table('laporan_perjalanan')->where('surat_tugas_id', $surat->id)->first();
        if (! $laporan) {
            return;
        }

        $ubah = [];
        $nomor = trim((string) ($surat->nomor_surat_tugas ?? ''));
        $tanggalSurat = $this->tanggalTeks($surat->tanggal_surat);
        $maksud = $surat->maksud ?? '';

        $dasarBaru = 'Surat Tugas Kepala '.$namaSekolah.' Nomor '.$nomor.' tanggal '.$tanggalSurat;
        $dasarLama = [
            'Surat Tugas Kepala '.$namaSekolah,
            'Surat Tugas Nomor '.$nomor.' tanggal '.$tanggalSurat.' perihal '.$maksud,
            $dasarBaru,
        ];

        if (in_array(trim((string) $laporan->dasar_surat), array_map('trim', $dasarLama), true)) {
            $ubah['dasar_surat'] = null;
        }

        if (trim((string) $laporan->maksud_tujuan) === trim((string) $maksud)) {
            $ubah['maksud_tujuan'] = null;
        }

        // Nilai waktu lama dari UI Fase 6 dan dari seeder.
        $waktuTurunan = $this->rentangTanggal($surat->tanggal_pelaksanaan, $surat->tanggal_selesai);
        $jam = trim((string) ($surat->jam ?? ''));
        $waktuLama = [
            $waktuTurunan,
            trim($waktuTurunan.($jam !== '' ? ', jam '.$jam : '')),
            $this->tanggalTeks($surat->tanggal_pelaksanaan),
        ];

        if (in_array(trim((string) $laporan->waktu_pelaksanaan), array_map('trim', $waktuLama), true)) {
            $ubah['waktu_pelaksanaan'] = null;
        }

        $daerahTurunan = $tujuan->pluck('nama_tempat')->map(fn ($nilai) => trim((string) $nilai))->filter()->implode(', ');
        if (trim((string) $laporan->daerah_tujuan) === $daerahTurunan) {
            $ubah['daerah_tujuan'] = null;
        }

        if ($ubah !== []) {
            DB::table('laporan_perjalanan')->where('id', $laporan->id)->update($ubah);
        }
    }

    /**
     * Cocokkan tanggal dari database (string atau Carbon) dengan tanggal acuan.
     */
    private function tanggalSama(mixed $nilai, mixed $acuan): bool
    {
        return $this->tanggalIso($nilai) !== '' && $this->tanggalIso($nilai) === $this->tanggalIso($acuan);
    }

    /**
     * Ubah nilai tanggal menjadi Y-m-d.
     */
    private function tanggalIso(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '';
        }

        try {
            return Carbon::parse($nilai)->toDateString();
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Format tanggal Indonesia tanpa nol di depan hari.
     */
    private function tanggalTeks(mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '';
        }

        $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        try {
            $tanggal = Carbon::parse($nilai);

            return $tanggal->day.' '.$bulan[$tanggal->month - 1].' '.$tanggal->year;
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Rentang tanggal seperti Terbilang::rentangTanggal.
     */
    private function rentangTanggal(mixed $mulai, mixed $selesai): string
    {
        if ($mulai === null || $mulai === '') {
            return '';
        }

        $awal = Carbon::parse($mulai);
        $akhir = $selesai ? Carbon::parse($selesai) : $awal;

        if ($akhir->lt($awal)) {
            $akhir = $awal;
        }

        if ($awal->isSameDay($akhir)) {
            return $this->tanggalTeks($awal);
        }

        $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if ($awal->month === $akhir->month && $awal->year === $akhir->year) {
            return $awal->day.' s/d '.$akhir->day.' '.$bulan[$akhir->month - 1].' '.$akhir->year;
        }

        return $awal->day.' '.$bulan[$awal->month - 1].' s/d '.$akhir->day.' '.$bulan[$akhir->month - 1].' '.$akhir->year;
    }

    /**
     * Migrasi data tidak membatalkan perubahan; kolom/tabel baru dibiarkan
     * sesuai ketentuan Bagian 8 butir 6.
     */
    public function down(): void
    {
        //
    }
};
