{{--
    SPPD Halaman Belakang (Bagian 8.3). Variabel: $sppd, $surat, $sekolah.
    Butir III dan IV sengaja kosong untuk diisi tangan; teks PERHATIAN
    diambil dari pengaturan (teks_perhatian_sppd), tidak ditulis tetap.
    Semua nilai turunan dihitung App\Services\SppdDataTurunan.
--}}
@php
    $t = $sppd->nilaiTurunan();
    $pejabatNama = $t['pejabat_nama'] ?: '................................';
    $pejabatNip = $t['pejabat_nip'] ?: '................................';
@endphp
<div class="halaman">
    <table class="tabel-belakang">
        <tr>
            <td>
                <div class="baris-belakang"><span class="romawi">I</span> Berangkat dari : {{ $t['tempat_berangkat'] }} (tempat kedudukan)</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Pada tanggal : {{ \App\Support\Terbilang::tanggal($t['tanggal_berangkat']) }}</div>
                <div class="baris-belakang" style="margin-left: 8mm; margin-top: 6px;">
                    Kepala Sekolah / Pejabat yang memberi perintah
                </div>
                <div class="ruang-ttd-kecil"></div>
                <div class="baris-belakang" style="margin-left: 8mm;"><span class="nama-ttd">{{ $sekolah->kepala_sekolah_nama }}</span></div>
                <div class="baris-belakang" style="margin-left: 8mm;">NIP. {{ $sekolah->kepala_sekolah_nip ?: '................................' }}</div>
            </td>
            <td>
                <div class="baris-belakang"><span class="romawi">&nbsp;</span> Ke : {{ $t['tempat_tujuan'] }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="baris-belakang"><span class="romawi">II</span> Tiba di : {{ $t['tempat_tujuan'] }}</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Pada tanggal : {{ \App\Support\Terbilang::tanggal($t['tanggal_berangkat']) }}</div>
                <div class="baris-belakang" style="margin-left: 8mm; margin-top: 6px;">{{ $t['pejabat_jabatan'] ?: 'Pejabat tujuan' }}</div>
                <div class="ruang-ttd-kecil"></div>
                <div class="baris-belakang" style="margin-left: 8mm;">
                    <span class="nama-ttd">{{ $pejabatNama }}</span>
                </div>
                <div class="baris-belakang" style="margin-left: 8mm;">NIP. {{ $pejabatNip }}</div>
            </td>
            <td>
                <div class="baris-belakang"><span class="romawi">&nbsp;</span> Berangkat dari : {{ $t['tempat_tujuan'] }}</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Ke : {{ $t['tempat_berangkat'] }}</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Pada tanggal : {{ \App\Support\Terbilang::tanggal($t['tanggal_kembali']) }}</div>
                <div class="ruang-ttd-kecil"></div>
                <div class="baris-belakang" style="margin-left: 8mm;"><span class="nama-ttd">{{ $sekolah->kepala_sekolah_nama }}</span></div>
                <div class="baris-belakang" style="margin-left: 8mm;">NIP. {{ $sekolah->kepala_sekolah_nip ?: '................................' }}</div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="baris-belakang"><span class="romawi">III</span> Tiba di : ................................................</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Berangkat dari : ....................................</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Ke : ....................................................</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Pada tanggal : ....................................</div>
                <div class="ruang-ttd-kecil"></div>
            </td>
            <td>
                <div class="baris-belakang"><span class="romawi">IV</span> Tiba di : ................................................</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Berangkat dari : ....................................</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Ke : ....................................................</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Pada tanggal : ....................................</div>
                <div class="ruang-ttd-kecil"></div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="baris-belakang"><span class="romawi">V</span> Tiba kembali di : {{ $t['tempat_berangkat'] }} (tempat kedudukan)</div>
                <div class="baris-belakang" style="margin-left: 8mm;">Pada tanggal : {{ \App\Support\Terbilang::tanggal($t['tanggal_kembali']) }}</div>
                <div class="baris-belakang" style="margin-left: 8mm; margin-top: 4px;">
                    Telah diperiksa dengan keterangan bahwa perjalanan tersebut di atas benar dilakukan
                    atas perintah dan semata-mata untuk kepentingan jabatan dalam waktu yang sesingkat-singkatnya.
                </div>
                <div class="blok-ttd-tengah">
                    <div class="baris-belakang" style="margin-top: 6px;">Pejabat yang memberi perintah</div>
                    <div class="ruang-ttd-kecil"></div>
                    <div class="baris-belakang"><span class="nama-ttd">{{ $sekolah->kepala_sekolah_nama }}</span></div>
                    <div class="baris-belakang">NIP. {{ $sekolah->kepala_sekolah_nip ?: '................................' }}</div>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="baris-belakang"><span class="romawi">VI</span> Catatan lain-lain</div>
                <div style="height: 20mm;"></div>
            </td>
        </tr>
        <tr>
            <td colspan="2" class="blok-perhatian">
                <div class="baris-belakang"><span class="romawi">VII</span> <strong>PERHATIAN :</strong></div>
                <div style="margin-left: 8mm;">
                    @if ($sekolah->teks_perhatian_sppd)
                        {!! nl2br(e($sekolah->teks_perhatian_sppd)) !!}
                    @else
                        ....................................................................................................
                    @endif
                </div>
            </td>
        </tr>
    </table>
</div>
