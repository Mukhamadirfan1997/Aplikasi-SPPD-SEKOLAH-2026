{{--
    Laporan Perjalanan Dinas (Bagian 8.4 + acuan-laporan-perjalanan-dinas.md).
    Variabel: $laporan, $surat (+ pegawai), $sekolah.
    Nilai I-III dan V dihitung App\Services\LaporanDataTurunan (satu sumber).
    Butir IV berisi pegawai yang ditugaskan (bukan kepala sekolah).
    Blok pelapor: satu per pegawai, dua kolom, nama kapital sesuai acuan.
--}}
@php
    $t = app(\App\Services\LaporanDataTurunan::class)->nilai($surat, $laporan, $sekolah);
    $bagian = [
        ['I', 'DASAR SURAT DARI', $t['dasar_surat']],
        ['II', 'MAKSUD DAN TUJUAN', $t['maksud_tujuan']],
        ['III', 'WAKTU PELAKSANAAN', $t['waktu_pelaksanaan']],
        ['V', 'DAERAH TUJUAN / INSTANSI YANG DIKUNJUNGI', $t['daerah_tujuan']],
        ['VI', 'HADIR DALAM PERTEMUAN', $t['hadir_dalam_pertemuan']],
        ['VII', 'PETUNJUK / ARAH YANG DIBERIKAN', $t['petunjuk_arahan']],
        ['VIII', 'MASALAH TEMUAN', $t['masalah_temuan']],
        ['IX', 'SARAN TINDAKAN', $t['saran_tindakan']],
        ['X', 'LAIN-LAIN', $t['lain_lain']],
    ];
    $pegawaiLaporan = $t['pegawai'];
@endphp
<div class="halaman">
    @include('cetak.partials.kop', ['sekolah' => $sekolah])

    <div class="judul-laporan">LAPORAN PERJALANAN DINAS</div>

    <table class="tabel-laporan">
        @foreach ($bagian as [$nomor, $label, $nilai])
            <tr>
                <td class="laporan-nomor">{{ $nomor }}</td>
                <td class="laporan-label">{{ $label }}</td>
                <td class="laporan-titik">:</td>
                <td>{!! nl2br(e($nilai ?: '-')) !!}</td>
            </tr>
            @if ($nomor === 'III')
                <tr>
                    <td class="laporan-nomor">IV</td>
                    <td class="laporan-label">NAMA PETUGAS</td>
                    <td class="laporan-titik">:</td>
                    <td>
                        @foreach ($pegawaiLaporan as $pegawai)
                            <div>{{ $loop->iteration }}. {{ $pegawai->nama }}{{ $pegawai->nip ? ' (NIP. '.$pegawai->nip.')' : '' }}</div>
                        @endforeach
                    </td>
                </tr>
            @endif
        @endforeach
    </table>

    <div style="text-align: right; margin-top: 18px;">
        {{ $sekolah->kota_penandatanganan }}, {{ \App\Support\Terbilang::tanggal($t['tanggal_laporan']) }}
    </div>
    <div class="pelapor-judul">PELAPOR</div>

    <table class="tabel-pelapor">
        @foreach ($pegawaiLaporan->chunk(2) as $pasangan)
            <tr>
                @foreach ($pasangan as $pegawai)
                    <td>
                        <div class="nama-ttd">{{ mb_strtoupper($pegawai->nama) }}</div>
                        <div>NIP.{{ $pegawai->nip ?: '................................' }}</div>
                        <div class="tanda-tangan-kurung">(....................)</div>
                    </td>
                @endforeach
                @if ($pasangan->count() === 1)
                    <td></td>
                @endif
            </tr>
        @endforeach
    </table>
</div>
