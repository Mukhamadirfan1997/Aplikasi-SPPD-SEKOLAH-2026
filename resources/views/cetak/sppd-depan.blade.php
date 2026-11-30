{{--
    SPPD Halaman Depan (Bagian 8.2). Variabel: $sppd (+ pegawaiBersama, pengikut), $surat, $sekolah.
    Semua nilai turunan dihitung oleh App\Services\SppdDataTurunan (satu sumber).
    Lembar ke/Kode No tampil bila pengaturan tampilkan_lembar_kode hidup.
--}}
@php
    $t = $sppd->nilaiTurunan();
    $daftarPegawai = $t['pegawai']->isNotEmpty()
        ? $t['pegawai']
        : collect(array_filter([$sppd->pegawai]));
    $kolektif = $daftarPegawai->count() > 1;
    $tembusanSppd = $t['tembusan_sppd'];
    $nomorSppd = $t['nomor_sppd'] ?: '....................';
    $lembar = $sekolah->tampilkan_lembar_kode && filled($t['lembar_ke']) ? $t['lembar_ke'] : '........';
    $kode = $sekolah->tampilkan_lembar_kode && filled($sppd->kode_no) ? $sppd->kode_no : '........';
@endphp
<div class="halaman">
    @include('cetak.partials.kop', ['sekolah' => $sekolah])

    <div class="blok-kanan-atas">
        <div>Lembar ke : {{ $lembar }}</div>
        <div>Kode No &nbsp;&nbsp;: {{ $kode }}</div>
        <div>Nomor &nbsp;&nbsp;&nbsp;&nbsp;: {{ $nomorSppd }}</div>
    </div>

    <div class="judul-sppd">SURAT PERINTAH PERJALANAN DINAS</div>

    <table class="tabel-sppd">
        <tr>
            <td class="sppd-nomor">1</td>
            <td class="sppd-label">Pejabat berwenang yang memberi perintah</td>
            <td>{{ $sekolah->kepala_sekolah_nama }}</td>
        </tr>
        <tr>
            <td class="sppd-nomor">2</td>
            <td class="sppd-label">Nama pegawai yang diperintahkan</td>
            <td>
                @foreach ($daftarPegawai as $pegawai)
                    <div>{{ $kolektif ? $loop->iteration.'. ' : '' }}{{ $pegawai->nama }}</div>
                @endforeach
            </td>
        </tr>
        <tr>
            <td class="sppd-nomor">3</td>
            <td class="sppd-label">
                a. Pangkat<br />
                b. Jabatan<br />
                @if ($sekolah->tampilkan_gaji_pokok)
                    c. Gaji Pokok<br />
                @endif
                @if ($sekolah->tampilkan_tingkat_biaya)
                    d. Tingkat menurut perjalanan dinas
                @endif
            </td>
            <td>
                @foreach ($daftarPegawai as $pegawai)
                    @if ($kolektif)
                        <div class="nama-pegawai-sppd">{{ $loop->iteration }}. {{ $pegawai->nama }}</div>
                    @endif
                    <div>a. {{ $pegawai->pangkat_golongan ?: '-' }}</div>
                    <div>b. {{ $pegawai->jabatan ?: '-' }}</div>
                    @if ($sekolah->tampilkan_gaji_pokok)
                        <div>c. {{ $pegawai->gaji_pokok !== null ? 'Rp '.number_format((float) $pegawai->gaji_pokok, 0, ',', '.') : '-' }}</div>
                    @endif
                    @if ($sekolah->tampilkan_tingkat_biaya)
                        <div>d. {{ $pegawai->tingkat_biaya ?: '-' }}</div>
                    @endif
                @endforeach
            </td>
        </tr>
        <tr>
            <td class="sppd-nomor">4</td>
            <td class="sppd-label">Maksud perjalanan</td>
            <td>{{ $t['maksud'] }}</td>
        </tr>
        <tr>
            <td class="sppd-nomor">5</td>
            <td class="sppd-label">Alat angkutan yang dipergunakan</td>
            <td>{{ $sppd->alat_angkut ?: '-' }}</td>
        </tr>
        <tr>
            <td class="sppd-nomor">6</td>
            <td class="sppd-label">
                a. Tempat berangkat<br />
                b. Tempat tujuan
            </td>
            <td>
                <div>a. {{ $t['tempat_berangkat'] }}</div>
                <div>b. {{ $t['tempat_tujuan'] }}</div>
            </td>
        </tr>
        <tr>
            <td class="sppd-nomor">7</td>
            <td class="sppd-label">
                a. Lama perjalanan dinas<br />
                b. Tanggal berangkat<br />
                c. Tanggal harus kembali
            </td>
            <td>
                <div>a. {{ $t['lama_perjalanan_teks'] }}</div>
                <div>b. {{ \App\Support\Terbilang::tanggal($t['tanggal_berangkat']) }}</div>
                <div>c. {{ \App\Support\Terbilang::tanggal($t['tanggal_kembali']) }}</div>
            </td>
        </tr>
        <tr>
            <td class="sppd-nomor">8</td>
            <td class="sppd-label">Pengikut</td>
            <td>
                <table class="tabel-pengikut">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th class="kolom-umur">Umur</th>
                            <th>Hubungan keluarga/keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sppd->pengikut as $pengikut)
                            <tr>
                                <td>{{ $pengikut->nama }}</td>
                                <td class="rata-tengah">{{ $pengikut->umur }}</td>
                                <td>{{ $pengikut->hubungan_keterangan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td>........................</td>
                                <td class="rata-tengah">....</td>
                                <td>........................</td>
                            </tr>
                            <tr>
                                <td>........................</td>
                                <td class="rata-tengah">....</td>
                                <td>........................</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
            <td class="sppd-nomor">9</td>
            <td class="sppd-label">Pembebanan anggaran</td>
            <td>
                <div>1. Instansi &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: a. {{ $sppd->instansi_beban }}</div>
                <div>2. Mata anggaran : b. {{ $sppd->mata_anggaran }}</div>
            </td>
        </tr>
        <tr>
            <td class="sppd-nomor">10</td>
            <td class="sppd-label">Keterangan lain</td>
            <td>{{ $sppd->keterangan_lain ?: '-' }}</td>
        </tr>
    </table>

    <table class="tabel-bawah" style="margin-top: 12px;">
        <tr>
            <td class="kolom-kiri">
                <div>Tembusan Disampaikan kepada Yth.</div>
                @if ($tembusanSppd)
                    @foreach (preg_split('/\r\n|\r|\n/', $tembusanSppd) as $baris)
                        @if (trim($baris) !== '')
                            <div>{{ $loop->iteration }}. {{ trim($baris) }}</div>
                        @endif
                    @endforeach
                @else
                    <div>1. ....................</div>
                    <div>2. ....................</div>
                    <div>3. ....................</div>
                @endif
            </td>
            <td>
                <div>Dikeluarkan di {{ $t['tempat_dikeluarkan'] }}</div>
                <div>Pada tanggal {{ \App\Support\Terbilang::tanggal($t['tanggal_dikeluarkan']) }}</div>
                @include('cetak.partials.ttd-kepala', [
                    'sekolah' => $sekolah,
                    'tanggal' => '',
                    'barisJabatan' => ['Kepala '.$sekolah->nama_sekolah],
                ])
            </td>
        </tr>
    </table>
</div>
