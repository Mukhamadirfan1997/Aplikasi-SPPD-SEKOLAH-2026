{{--
    Laporan Perjalanan Dinas (Bagian 8.4 + acuan-laporan-perjalanan-dinas.md).
    Variabel: $laporan, $surat (+ pegawai), $sekolah.
    Butir IV berisi pegawai yang ditugaskan (bukan kepala sekolah).
    Blok pelapor: satu per pegawai, dua kolom, nama kapital sesuai acuan.
--}}
@php
    $bagian = [
        ['I', 'DASAR SURAT DARI', $laporan->dasar_surat],
        ['II', 'MAKSUD DAN TUJUAN', $laporan->maksud_tujuan],
        ['III', 'WAKTU PELAKSANAAN', $laporan->waktu_pelaksanaan],
        ['V', 'DAERAH TUJUAN / INSTANSI YANG DIKUNJUNGI', $laporan->daerah_tujuan],
        ['VI', 'HADIR DALAM PERTEMUAN', $laporan->hadir_dalam_pertemuan],
        ['VII', 'PETUNJUK / ARAH YANG DIBERIKAN', $laporan->petunjuk_arahan],
        ['VIII', 'MASALAH TEMUAN', $laporan->masalah_temuan],
        ['IX', 'SARAN TINDAKAN', $laporan->saran_tindakan],
        ['X', 'LAIN-LAIN', $laporan->lain_lain],
    ];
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
                        @foreach ($surat->pegawai as $pegawai)
                            <div>{{ $loop->iteration }}. {{ $pegawai->nama }}{{ $pegawai->nip ? ' (NIP. '.$pegawai->nip.')' : '' }}</div>
                        @endforeach
                    </td>
                </tr>
            @endif
        @endforeach
    </table>

    <div style="text-align: right; margin-top: 18px;">
        {{ $sekolah->kota_penandatanganan }}, {{ \App\Support\Terbilang::tanggal($laporan->tanggal_laporan) }}
    </div>
    <div class="pelapor-judul">PELAPOR</div>

    <table class="tabel-pelapor">
        @foreach ($surat->pegawai->chunk(2) as $pasangan)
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
