{{--
    Kop surat (Bagian 8): logo di kiri, tiga baris identitas rata tengah,
    baris alamat/email, lalu garis ganda tebal-tipis.
    Variabel: $sekolah (SekolahSetting).
--}}
@php
    $urlLogo = null;
    if ($sekolah->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($sekolah->logo_path)) {
        // asset() mengikuti host permintaan aktif, bukan APP_URL, supaya logo
        // tetap termuat saat aplikasi berjalan di port/IP lain (mis. sidecar Tauri).
        $urlLogo = asset('storage/'.$sekolah->logo_path);
    }
@endphp
<table class="kop">
    <tr>
        <td class="kop-logo">
            @if ($urlLogo)
                <img src="{{ $urlLogo }}" alt="Logo" class="gambar-logo" />
            @endif
        </td>
        <td class="kop-teks">
            <div class="kop-baris">{{ $sekolah->nama_pemda }}</div>
            <div class="kop-baris">{{ $sekolah->nama_dinas }}</div>
            <div class="kop-baris kop-sekolah">{{ $sekolah->nama_sekolah }}</div>
            <div class="kop-alamat">
                Alamat : {{ $sekolah->alamat ?: '........................................................' }}
                @if ($sekolah->email)
                    &nbsp;&nbsp;Email : {{ $sekolah->email }}
                @endif
                @if ($sekolah->telepon)
                    &nbsp;&nbsp;Telp. {{ $sekolah->telepon }}
                @endif
            </div>
        </td>
        <td class="kop-logo"></td>
    </tr>
</table>
<div class="kop-garis"></div>
