{{--
    HTML yang dikirim ke mPDF (Fase 8). Partial dokumen dipakai ulang dari
    pratinjau browser, sehingga tata letak PDF tidak ditulis dua kali.
    Variabel: $surat, $sekolah, $dokumenTerpilih.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <title>Ekspor {{ $surat->nomor_surat_tugas }}</title>
    @include('cetak.partials.gaya')
</head>
<body>
    @if (in_array('surat_tugas', $dokumenTerpilih, true))
        @include('cetak.surat-tugas', ['surat' => $surat, 'sekolah' => $sekolah])
    @endif

    @if (in_array('sppd', $dokumenTerpilih, true))
        @foreach ($surat->sppd as $sppd)
            @include('cetak.sppd-depan', ['sppd' => $sppd, 'surat' => $surat, 'sekolah' => $sekolah])
            @include('cetak.sppd-belakang', ['sppd' => $sppd, 'surat' => $surat, 'sekolah' => $sekolah])
        @endforeach
    @endif

    @if (in_array('laporan', $dokumenTerpilih, true) && $surat->laporanPerjalanan)
        @include('cetak.laporan', ['laporan' => $surat->laporanPerjalanan, 'surat' => $surat, 'sekolah' => $sekolah])
    @endif
</body>
</html>
