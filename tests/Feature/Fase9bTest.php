<?php

namespace Tests\Feature;

use App\Models\LaporanPerjalanan;
use App\Models\Pegawai;
use App\Models\SekolahSetting;
use App\Models\Sppd;
use App\Models\SuratTugas;
use App\Models\Tujuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Bukti otomatis untuk Fase 9b (Master Tempat Tujuan + data turunan).
 */
class Fase9bTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());

        SekolahSetting::create([
            'nama_pemda' => 'Kabupaten Uji',
            'nama_dinas' => 'Dinas Pendidikan',
            'nama_sekolah' => 'SDN UJI',
            'alamat' => 'Jl. Uji',
            'kecamatan' => 'Rejoso',
            'kabupaten' => 'Nganjuk',
            'kota_penandatanganan' => 'Rejoso',
            'tempat_dikeluarkan' => 'Rejoso',
            'kepala_sekolah_nama' => 'KEPALA SEKOLAH',
            'kepala_sekolah_nip' => '196501011990011001',
            'tembusan_default' => "1. Dinas Pendidikan\n2. Arsip",
        ]);

        foreach ([['PEGUJI 1', '198001012005011001'], ['PEGUJI 2', '198101012006012002'], ['PEGUJI 3', '198201012007013003']] as $data) {
            Pegawai::create([
                'nama' => $data[0],
                'nip' => $data[1],
                'pangkat_golongan' => 'Penata Muda, III/a',
                'jabatan' => 'Guru',
                'aktif' => true,
            ]);
        }
    }

    /**
     * Data Surat Tugas dua tujuan; dua pegawai ke tujuan pertama, satu ke kedua.
     *
     * @return array{id: int, nomor: string}
     */
    private function buatSuratDuaTujuan(): array
    {
        $tujuan1 = Tujuan::create([
            'nama_tempat' => 'Kantor Kecamatan Uji',
            'pejabat_nama' => 'CAMAT UJI',
            'pejabat_nip' => '197001011998031002',
            'pejabat_jabatan' => 'Camat',
            'aktif' => true,
        ]);
        $tujuan2 = Tujuan::create([
            'nama_tempat' => 'SMP Negeri Uji',
            'pejabat_nama' => 'KEPALA SMP UJI',
            'pejabat_nip' => null,
            'pejabat_jabatan' => 'Kepala Sekolah',
            'aktif' => true,
        ]);

        $respon = $this->postJson('/api/surat-tugas', [
            'nomor_surat_tugas' => '421.3/021/UJI/2026',
            'tanggal_surat' => '2026-04-18',
            'maksud' => 'Sosialisasi Uji',
            'tanggal_pelaksanaan' => '2026-04-18',
            'jam' => '09.00 selesai',
            'tujuan' => [
                [
                    'tujuan_id' => $tujuan1->id,
                    'nama_tempat' => $tujuan1->nama_tempat,
                    'pejabat_nama' => $tujuan1->pejabat_nama,
                    'pejabat_nip' => $tujuan1->pejabat_nip,
                    'pejabat_jabatan' => $tujuan1->pejabat_jabatan,
                ],
                [
                    'tujuan_id' => $tujuan2->id,
                    'nama_tempat' => $tujuan2->nama_tempat,
                    'pejabat_nama' => $tujuan2->pejabat_nama,
                    'pejabat_jabatan' => $tujuan2->pejabat_jabatan,
                ],
            ],
            'pegawai' => [
                ['id' => 1, 'tugas' => 'Guru Kelas', 'tujuan_urutan' => 1],
                ['id' => 2, 'tugas' => 'Guru PAI', 'tujuan_urutan' => 1],
                ['id' => 3, 'tugas' => 'Guru PJOK', 'tujuan_urutan' => 2],
            ],
        ]);

        $respon->assertCreated();

        return ['id' => $respon->json('data.id'), 'nomor' => '421.3/021/UJI/2026'];
    }

    /** Uji master: nama ganda ditolak, perubahan master tidak mengubah dokumen. */
    public function test_master_tujuan_menolak_nama_ganda_dan_snapshot_tidak_berubah(): void
    {
        $respon = $this->postJson('/api/tujuan', [
            'nama_tempat' => 'Kantor Uji',
            'pejabat_nama' => 'PEJABAT LAMA',
            'pejabat_jabatan' => 'Camat',
            'aktif' => true,
        ]);
        $respon->assertCreated();
        $idMaster = $respon->json('data.id');

        $this->postJson('/api/tujuan', [
            'nama_tempat' => 'kantor uji',
            'aktif' => true,
        ])->assertStatus(422)
            ->assertJsonPath('pesan', 'Data tidak valid.')
            ->assertJsonPath('kesalahan.nama_tempat.0', 'Nama tempat tujuan sudah ada. Gunakan nama yang berbeda.');

        $surat = $this->buatSuratDuaTujuan();

        $this->putJson("/api/tujuan/{$idMaster}", [
            'nama_tempat' => 'Kantor Uji',
            'pejabat_nama' => 'PEJABAT BARU',
            'pejabat_jabatan' => 'Camat',
            'aktif' => true,
        ])->assertOk();

        $detail = $this->getJson("/api/surat-tugas/{$surat['id']}")->assertOk();
        $this->assertSame('Kantor Kecamatan Uji', $detail->json('data.tujuan.0.nama_tempat'));
        $this->assertSame('CAMAT UJI', $detail->json('data.tujuan.0.pejabat_nama'));

        $this->deleteJson("/api/tujuan/{$idMaster}")->assertOk();
        $detailUlang = $this->getJson("/api/surat-tugas/{$surat['id']}")->assertOk();
        $this->assertSame('CAMAT UJI', $detailUlang->json('data.tujuan.0.pejabat_nama'));
    }

    /** Uji Buat SPPD: satu per tujuan, nomor sama, lembar 1 dan 2. */
    public function test_buat_sppd_satu_per_tujuan_dengan_nomor_dan_lembar_turunan(): void
    {
        $surat = $this->buatSuratDuaTujuan();

        $this->postJson("/api/surat-tugas/{$surat['id']}/buat-sppd", [])
            ->assertOk()
            ->assertJsonPath('data.dibuat', 2)
            ->assertJsonPath('data.jumlah_sppd', 2);

        $this->assertSame(2, Sppd::where('surat_tugas_id', $surat['id'])->count());

        $daftar = $this->getJson('/api/sppd')->assertOk()->json('data');
        $this->assertCount(2, $daftar);

        // Daftar API diurutkan terbaru lebih dulu, jadi urutkan menurut Lembar ke.
        usort($daftar, fn ($a, $b) => (int) $a['lembar_ke'] <=> (int) $b['lembar_ke']);

        $nomor = collect($daftar)->pluck('nomor_sppd')->all();
        $lembar = collect($daftar)->pluck('lembar_ke')->all();

        $this->assertSame([$surat['nomor'], $surat['nomor']], $nomor);
        $this->assertSame(['1', '2'], $lembar);

        $pertama = $this->getJson("/api/sppd/{$daftar[0]['id']}")->assertOk()->json('data');
        $kedua = $this->getJson("/api/sppd/{$daftar[1]['id']}")->assertOk()->json('data');

        $this->assertCount(2, $pertama['pegawai_bersama']);
        $this->assertCount(1, $kedua['pegawai_bersama']);
        $this->assertSame('CAMAT UJI', $pertama['pejabat_nama']);
        $this->assertSame('KEPALA SMP UJI', $kedua['pejabat_nama']);
        $this->assertSame('SDN UJI', $pertama['tempat_berangkat']);
        $this->assertSame('2026-04-18', $pertama['tanggal_dikeluarkan']);
        $this->assertSame(1, $pertama['lama_perjalanan_hari']);

        // Tanpa perubahan, tombol yang sama tidak menggandakan SPPD.
        $this->postJson("/api/surat-tugas/{$surat['id']}/buat-sppd", [])
            ->assertStatus(409)
            ->assertJsonPath('data.sudah_ada', 2);
    }

    /** Uji turunan langsung: ubah Surat Tugas -> SPPD ikut berubah; override bisa dikembalikan. */
    public function test_perubahan_surat_tugas_tercermin_dan_override_dapat_dikembalikan(): void
    {
        $surat = $this->buatSuratDuaTujuan();
        $this->postJson("/api/surat-tugas/{$surat['id']}/buat-sppd", [])->assertOk();

        $sppd = Sppd::where('surat_tugas_id', $surat['id'])->orderBy('id')->first();
        $tujuan = $this->getJson("/api/surat-tugas/{$surat['id']}")->json('data.tujuan');
        $idTujuanKedua = $tujuan[1]['id'];

        $this->putJson("/api/surat-tugas/{$surat['id']}", [
            'nomor_surat_tugas' => '421.3/099/UJI/2026',
            'tanggal_surat' => '2026-04-20',
            'maksud' => 'Maksud baru',
            'tanggal_pelaksanaan' => '2026-04-21',
            'tanggal_selesai' => '2026-04-22',
            'jam' => '08.00 selesai',
            'tujuan' => [
                [
                    'id' => $sppd->surat_tugas_tujuan_id,
                    'nama_tempat' => 'Kantor Kecamatan Uji',
                    'pejabat_nama' => 'CAMAT BARU',
                    'pejabat_nip' => '197001011998031002',
                    'pejabat_jabatan' => 'Camat',
                ],
                [
                    'id' => $idTujuanKedua,
                    'nama_tempat' => 'SMP Negeri Uji',
                    'pejabat_nama' => 'KEPALA SMP UJI',
                ],
            ],
            'pegawai' => [
                ['id' => 1, 'tugas' => 'Guru Kelas', 'surat_tugas_tujuan_id' => $sppd->surat_tugas_tujuan_id],
                ['id' => 2, 'tugas' => 'Guru PAI', 'surat_tugas_tujuan_id' => $sppd->surat_tugas_tujuan_id],
            ],
        ])->assertOk()->assertJsonFragment(['peringatan' => [
            'SPPD/Laporan ikut berubah.',
            'Ada SPPD yang tidak lagi memiliki pegawai. Silakan periksa dan hapus bila tidak diperlukan.',
        ]]);

        $detail = $this->getJson("/api/sppd/{$sppd->id}")->assertOk()->json('data');
        $this->assertSame('421.3/099/UJI/2026', $detail['nomor_sppd']);
        $this->assertSame('2026-04-21', $detail['tanggal_berangkat']);
        $this->assertSame('2026-04-22', $detail['tanggal_kembali']);
        $this->assertSame(2, $detail['lama_perjalanan_hari']);
        $this->assertSame('CAMAT BARU', $detail['pejabat_nama']);
        $this->assertSame('Maksud baru', $detail['maksud']);

        $this->putJson("/api/sppd/{$sppd->id}", [
            'surat_tugas_id' => $surat['id'],
            'surat_tugas_tujuan_id' => $sppd->surat_tugas_tujuan_id,
            'nomor_sppd' => 'NOMOR MANUAL',
            'lembar_ke' => '7',
            'kode_no' => 'X',
            'tanggal_berangkat' => '2026-05-01',
        ])->assertOk();

        $override = $this->getJson("/api/sppd/{$sppd->id}")->json('data');
        $this->assertSame('NOMOR MANUAL', $override['nomor_sppd']);
        $this->assertSame('7', $override['lembar_ke']);
        $this->assertSame('X', $override['kode_no']);
        $this->assertTrue($override['override']['nomor_sppd']);
        $this->assertTrue($override['override']['lembar_ke']);

        $this->putJson("/api/sppd/{$sppd->id}", [
            'surat_tugas_id' => $surat['id'],
            'surat_tugas_tujuan_id' => $sppd->surat_tugas_tujuan_id,
            'nomor_sppd' => null,
            'lembar_ke' => null,
            'kode_no' => 'X',
            'tanggal_berangkat' => null,
        ])->assertOk();

        $kembali = $this->getJson("/api/sppd/{$sppd->id}")->json('data');
        $this->assertSame('421.3/099/UJI/2026', $kembali['nomor_sppd']);
        $this->assertSame('1', $kembali['lembar_ke']);
        $this->assertSame('2026-04-21', $kembali['tanggal_berangkat']);
        $this->assertFalse($kembali['override']['nomor_sppd']);
    }

    /** Uji Laporan: I-V turunan, VI-X narasi, override bisa dikembalikan. */
    public function test_laporan_mengambil_nilai_turunan_dan_menyimpan_narasi(): void
    {
        $surat = $this->buatSuratDuaTujuan();

        $kosong = $this->getJson("/api/surat-tugas/{$surat['id']}/laporan")->assertOk();
        $this->assertSame(
            'Surat Tugas Kepala SDN UJI Nomor 421.3/021/UJI/2026 tanggal 18 April 2026',
            $kosong->json('turunan.dasar_surat'),
        );
        $this->assertSame('Kantor Kecamatan Uji, SMP Negeri Uji', $kosong->json('turunan.daerah_tujuan'));
        $this->assertSame('18 April 2026, jam 09.00 selesai', $kosong->json('turunan.waktu_pelaksanaan'));

        $this->putJson("/api/surat-tugas/{$surat['id']}/laporan", [
            'hadir_dalam_pertemuan' => 'Camat dan perangkat',
            'petunjuk_arahan' => ' Arahan uji ',
            'masalah_temuan' => '-',
            'saran_tindakan' => 'Tindak lanjut',
            'lain_lain' => '-',
            'tanggal_laporan' => '2026-04-20',
            'dasar_surat' => null,
            'maksud_tujuan' => null,
            'waktu_pelaksanaan' => null,
            'daerah_tujuan' => null,
        ])->assertOk();

        $laporan = $this->getJson("/api/surat-tugas/{$surat['id']}/laporan")->assertOk()->json('data');
        $this->assertStringContainsString('421.3/021/UJI/2026', $laporan['dasar_surat']);
        $this->assertSame('Sosialisasi Uji', $laporan['maksud_tujuan']);
        $this->assertSame('Kantor Kecamatan Uji, SMP Negeri Uji', $laporan['daerah_tujuan']);
        $this->assertCount(3, $laporan['pegawai']);
        $this->assertSame('Camat dan perangkat', $laporan['hadir_dalam_pertemuan']);
        $this->assertFalse($laporan['override']['dasar_surat']);

        $this->putJson("/api/surat-tugas/{$surat['id']}/laporan", [
            'dasar_surat' => 'DASAR MANUAL',
            'maksud_tujuan' => $laporan['maksud_tujuan'],
            'waktu_pelaksanaan' => $laporan['waktu_pelaksanaan'],
            'daerah_tujuan' => $laporan['daerah_tujuan'],
            'hadir_dalam_pertemuan' => 'Camat dan perangkat',
            'tanggal_laporan' => '2026-04-20',
        ])->assertOk();

        $manual = $this->getJson("/api/surat-tugas/{$surat['id']}/laporan")->json('data');
        $this->assertSame('DASAR MANUAL', $manual['dasar_surat']);
        $this->assertTrue($manual['override']['dasar_surat']);
    }

    /** Uji salinan dasar surat lama yang nomornya tertinggal dibersihkan. */
    public function test_migrasi_membersihkan_dasar_surat_dengan_nomor_lama(): void
    {
        $surat = $this->buatSuratDuaTujuan();

        $laporan = LaporanPerjalanan::create([
            'surat_tugas_id' => $surat['id'],
            'dasar_surat' => 'Surat Tugas Nomor 421.3/ /2026 tanggal 18 April 2026',
            'tanggal_laporan' => '2026-04-20',
        ]);

        $migrasi = require database_path('migrations/2026_11_30_000006_perbaiki_dasar_surat_nomor_lama.php');
        $migrasi->up();
        $migrasi->up();

        $this->assertNull($laporan->fresh()->dasar_surat);

        $data = $this->getJson("/api/surat-tugas/{$surat['id']}/laporan")->assertOk()->json('data');
        $this->assertStringContainsString($surat['nomor'], $data['dasar_surat']);
        $this->assertFalse($data['override']['dasar_surat']);
    }

    /** Uji impor Excel/CSV: valid masuk, ganda diperbarui, tanpa nama gagal. */
    public function test_impor_tujuan_mencatat_valid_ganda_dan_gagal(): void
    {
        $isi = "nama_tempat,alamat,pejabat_nama,pejabat_nip,pejabat_jabatan,aktif\n"
            ."Tempat Baru,Jl. Baru,PEJABAT BARU,123,Camat,1\n"
            .",Jl. Kosong,,,,1\n";

        $berkas = UploadedFile::fake()->createWithContent('tujuan.csv', $isi);

        $respon = $this->post('/api/tujuan/import', ['file' => $berkas])
            ->assertOk()
            ->assertJsonPath('data.ditambahkan', 1)
            ->assertJsonPath('data.digagalkan', 1);

        $this->assertSame(3, $respon->json('data.gagal.0.baris'));

        Tujuan::create([
            'nama_tempat' => 'Tempat Lama',
            'pejabat_nama' => 'LAMA',
            'aktif' => true,
        ]);

        $isiUlang = "nama_tempat,alamat,pejabat_nama,pejabat_nip,pejabat_jabatan,aktif\n"
            ."tempat lama,Jl. Baru,PEJABAT BARU,456,Camat,1\n";

        $this->post('/api/tujuan/import', [
            'file' => UploadedFile::fake()->createWithContent('tujuan.csv', $isiUlang),
        ])->assertOk()
            ->assertJsonPath('data.diperbarui', 1)
            ->assertJsonPath('data.ditambahkan', 0);

        $this->assertSame('PEJABAT BARU', Tujuan::cariNama('Tempat Lama')?->pejabat_nama);
    }

    /** Uji pratinjau cetak: nomor/lembar/kode dan pejabat tujuan sesuai aturan. */
    public function test_pratinjau_cetak_memakai_nilai_efektif(): void
    {
        $surat = $this->buatSuratDuaTujuan();
        $this->postJson("/api/surat-tugas/{$surat['id']}/buat-sppd", [])->assertOk();

        $respon = $this->getJson("/api/surat-tugas/{$surat['id']}/cetak?dokumen=sppd")->assertOk();
        $this->assertNotEmpty($respon->json('data.url_pratinjau'));

        $halaman = $this->get($respon->json('data.url_pratinjau'))->assertOk();
        $isi = $halaman->getContent();

        $this->assertStringContainsString('Nomor', $isi);
        $this->assertStringContainsString('421.3/021/UJI/2026', $isi);
        $this->assertStringContainsString('CAMAT UJI', $isi);
        $this->assertStringContainsString('........', $isi);
        $this->assertStringNotContainsString('Berdasarkan Surat Tugas Nomor', $isi);

        // Pengaturan mati: Lembar ke/Kode No kembali menjadi titik-titik.
        SekolahSetting::query()->first()->update(['tampilkan_lembar_kode' => false]);
        $isiTanpaKode = $this->get($respon->json('data.url_pratinjau'))->assertOk()->getContent();
        $this->assertStringContainsString('Lembar ke : ........', $isiTanpaKode);
        $this->assertStringContainsString('Kode No &nbsp;&nbsp;: ........', $isiTanpaKode);
    }
}
