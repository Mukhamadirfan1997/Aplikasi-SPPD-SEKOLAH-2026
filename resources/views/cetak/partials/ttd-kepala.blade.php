{{--
    Blok tanda tangan kepala sekolah.
    Variabel: $sekolah, $tanggal (teks sudah diformat), $barisJabatan (larik baris jabatan).
    Stempel tampil bila diaktifkan; paraf berupa kotak kecil bila diaktifkan.
--}}
@php
    $urlStempel = null;
    if ($sekolah->tampilkan_stempel && $sekolah->stempel_path
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($sekolah->stempel_path)) {
        // asset() mengikuti host permintaan aktif, bukan APP_URL (lihat kop).
        $urlStempel = asset('storage/'.$sekolah->stempel_path);
    }
@endphp
<table class="tabel-ttd">
    <tr>
        @if ($sekolah->tampilkan_paraf)
            <td style="width: 18mm; vertical-align: bottom;">
                <div class="kotak-paraf">Paraf</div>
            </td>
        @endif
        <td>
            @if ($tanggal !== '')
                <div>{{ $sekolah->kota_penandatanganan }}, {{ $tanggal }}</div>
            @endif
            @foreach ($barisJabatan as $baris)
                <div>{{ $baris }}</div>
            @endforeach
            <div class="ruang-ttd">
                @if ($urlStempel)
                    <img src="{{ $urlStempel }}" alt="Stempel" class="gambar-stempel" />
                @endif
            </div>
            <div class="nama-ttd">{{ $sekolah->kepala_sekolah_nama }}</div>
            <div>NIP. {{ $sekolah->kepala_sekolah_nip ?: '................................' }}</div>
        </td>
    </tr>
</table>
