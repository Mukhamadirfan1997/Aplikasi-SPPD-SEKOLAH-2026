{{--
    Surat Tugas (Bagian 8.1). Variabel: $surat (SuratTugas + pegawai), $sekolah.
    Tempat/tujuan khusus per pegawai (Bagian 14.9) ditampilkan bila berbeda dari tempat umum.
--}}
@php
    $tembusan = $surat->tembusan ?: $sekolah->tembusan_default;
    $tujuanKhusus = $surat->pegawai->filter(fn ($pegawai) => trim((string) $pegawai->pivot->tempat_tujuan) !== '');
@endphp
<div class="halaman">
    @include('cetak.partials.kop', ['sekolah' => $sekolah])

    <div class="judul-surat">S U R A T &nbsp;&nbsp; T U G A S</div>
    <div class="nomor-surat">Nomor : {{ $surat->nomor_surat_tugas }}</div>

    <table class="tabel-butir">
        <tr>
            <td class="butir-nomor">I.</td>
            <td>
                <div class="butir-judul">DARI</div>
                <div class="butir-isi">
                    Kepala Sekolah {{ $sekolah->nama_sekolah }} Kecamatan {{ $sekolah->kecamatan }}
                    Kabupaten {{ $sekolah->kabupaten }}.
                </div>
            </td>
        </tr>
        <tr>
            <td class="butir-nomor">II.</td>
            <td>
                <div class="butir-judul">MENUGASKAN</div>
                <div class="butir-isi">Kepada</div>
                <table class="tabel-berbingkai tabel-pegawai">
                    <thead>
                        <tr>
                            <th class="kolom-no">NO</th>
                            <th>NAMA</th>
                            <th class="kolom-nip">NIP</th>
                            <th class="kolom-tugas">TUGAS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($surat->pegawai as $pegawai)
                            <tr>
                                <td class="rata-tengah">{{ $loop->iteration }}</td>
                                <td>{{ $pegawai->nama }}</td>
                                <td>{{ $pegawai->nip ?: '-' }}</td>
                                <td>{{ $pegawai->pivot->tugas ?: $pegawai->jabatan }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
        <tr>
            <td class="butir-nomor">III.</td>
            <td>
                <div class="butir-judul">ISI TUGAS :</div>
                <div class="butir-isi">{{ $surat->maksud }} pada :</div>
                <table class="tabel-rincian">
                    <tr>
                        <td class="rincian-label">Hari</td>
                        <td>: {{ $surat->hari ?: \App\Support\Terbilang::rentangHari($surat->tanggal_pelaksanaan, $surat->tanggal_selesai) }}</td>
                    </tr>
                    <tr>
                        <td class="rincian-label">Tanggal</td>
                        <td>: {{ \App\Support\Terbilang::rentangTanggal($surat->tanggal_pelaksanaan, $surat->tanggal_selesai) }}</td>
                    </tr>
                    <tr>
                        <td class="rincian-label">Jam</td>
                        <td>: {{ $surat->jam ?: '................................' }}</td>
                    </tr>
                    <tr>
                        <td class="rincian-label">Tempat</td>
                        <td>: {{ $surat->tempat }}</td>
                    </tr>
                </table>
                @if ($tujuanKhusus->isNotEmpty())
                    <div class="butir-isi" style="margin-top: 4px;">
                        Tempat/tujuan khusus per pegawai :
                        @foreach ($tujuanKhusus as $pegawai)
                            <div style="margin-left: 22mm;">
                                {{ $pegawai->nama }} : {{ $pegawai->pivot->tempat_tujuan }}
                            </div>
                        @endforeach
                    </div>
                @endif
            </td>
        </tr>
        <tr>
            <td class="butir-nomor">IV.</td>
            <td>Demikian Surat Tugas ini dibuat agar dilaksanakan dengan sebaik-baiknya.</td>
        </tr>
    </table>

    @include('cetak.partials.ttd-kepala', [
        'sekolah' => $sekolah,
        'tanggal' => \App\Support\Terbilang::tanggal($surat->tanggal_surat),
        'barisJabatan' => array_filter([
            'Kepala '.$sekolah->nama_sekolah,
            $sekolah->kecamatan ? 'Kecamatan '.$sekolah->kecamatan : null,
        ]),
    ])

    @if ($tembusan)
        <div class="tembusan">
            <div>Tembusan disampaikan kepada :</div>
            @foreach (preg_split('/\r\n|\r|\n/', $tembusan) as $baris)
                @if (trim($baris) !== '')
                    <div>{{ $loop->iteration }}. {{ trim($baris) }}</div>
                @endif
            @endforeach
        </div>
    @endif
</div>
