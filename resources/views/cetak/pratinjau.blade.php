{{--
    Halaman pratinjau/cetak (Fase 7). Dokumen dirender server-side dari
    template Blade yang sama dengan ekspor PDF nanti (Bagian 8.6).
    Variabel: $surat (+ pegawai, sppd, laporanPerjalanan), $sekolah, $dokumenTerpilih.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Pratinjau Cetak — {{ $surat->nomor_surat_tugas }}</title>
    @include('cetak.partials.gaya')
    <style>
        /*
         * Cetak dari WebView2/browser: margin 0 pada @page menghilangkan
         * header/footer bawaan browser (tanggal, judul, nomor halaman) yang
         * tidak boleh ikut tercetak pada dokumen resmi. Margin dokumen asli
         * dipindahkan ke padding .halaman saat mencetak.
         */
        @page { size: 215mm 330mm; margin: 0; }

        /* Gaya layar (tidak ikut tercetak) */
        body { background: #e5e7eb; margin: 0; }
        .toolbar {
            position: sticky; top: 0; z-index: 10;
            background: #111827; color: #f9fafb;
            padding: 10px 16px;
            font-family: system-ui, sans-serif; font-size: 13px;
            display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
        }
        .toolbar label { display: inline-flex; align-items: center; gap: 5px; cursor: pointer; }
        .toolbar button {
            background: #0f766e; color: #fff; border: none; border-radius: 6px;
            padding: 7px 16px; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .toolbar button:hover { background: #115e59; }
        .toolbar .tombol-tutup { background: #374151; }
        .toolbar .catatan { color: #9ca3af; }
        .pratinjau { padding: 16px 0; }
        .halaman {
            width: 215mm; min-height: 330mm;
            margin: 0 auto 16px; padding: 15mm 15mm 15mm 20mm;
            background: #fff; box-shadow: 0 1px 5px rgba(0, 0, 0, 0.35);
            box-sizing: border-box;
        }
        @media print {
            body { background: #fff; }
            .tanpa-cetak { display: none !important; }
            .pratinjau { padding: 0; }
            .halaman {
                width: auto; min-height: 0; margin: 0;
                padding: 15mm 15mm 15mm 20mm;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar tanpa-cetak">
        <strong>Pratinjau Cetak</strong>
        <span>{{ $surat->nomor_surat_tugas }} — {{ $surat->maksud }}</span>
        <label>
            <input type="checkbox" id="pilih-surat-tugas" {{ in_array('surat_tugas', $dokumenTerpilih, true) ? 'checked' : '' }} />
            Surat Tugas
        </label>
        <label>
            <input type="checkbox" id="pilih-sppd"
                {{ $surat->sppd->isEmpty() ? 'disabled' : (in_array('sppd', $dokumenTerpilih, true) ? 'checked' : '') }} />
            SPPD ({{ $surat->sppd->count() }})
        </label>
        <label>
            <input type="checkbox" id="pilih-laporan"
                {{ $surat->laporanPerjalanan ? (in_array('laporan', $dokumenTerpilih, true) ? 'checked' : '') : 'disabled' }} />
            Laporan
        </label>
        <button type="button" onclick="window.print()">Cetak</button>
        <button type="button" class="tombol-tutup" onclick="window.close()">Tutup</button>
        <span class="catatan">
            Pilih kertas F4/Folio (215 × 330 mm) pada dialog cetak.
            @if ($surat->sppd->isEmpty()) SPPD belum dibuat. @endif
            @if (! $surat->laporanPerjalanan) Laporan belum dibuat. @endif
        </span>
    </div>

    <div class="pratinjau">
        <section id="dokumen-surat-tugas" class="dokumen">
            @include('cetak.surat-tugas', ['surat' => $surat, 'sekolah' => $sekolah])
        </section>

        <section id="dokumen-sppd" class="dokumen">
            @foreach ($surat->sppd as $sppd)
                @include('cetak.sppd-depan', ['sppd' => $sppd, 'surat' => $surat, 'sekolah' => $sekolah])
                @include('cetak.sppd-belakang', ['sppd' => $sppd, 'surat' => $surat, 'sekolah' => $sekolah])
            @endforeach
        </section>

        @if ($surat->laporanPerjalanan)
            <section id="dokumen-laporan" class="dokumen">
                @include('cetak.laporan', ['laporan' => $surat->laporanPerjalanan, 'surat' => $surat, 'sekolah' => $sekolah])
            </section>
        @endif
    </div>

    <script>
        // Pilihan dokumen: sembunyikan bagian yang tidak dicentang.
        const pasangan = [
            ['pilih-surat-tugas', 'dokumen-surat-tugas'],
            ['pilih-sppd', 'dokumen-sppd'],
            ['pilih-laporan', 'dokumen-laporan'],
        ];

        function terapkanPilihan() {
            for (const [idKotak, idDokumen] of pasangan) {
                const kotak = document.getElementById(idKotak);
                const dokumen = document.getElementById(idDokumen);
                if (!kotak || !dokumen) continue;
                dokumen.style.display = kotak.checked && !kotak.disabled ? '' : 'none';
            }
        }

        for (const [idKotak] of pasangan) {
            document.getElementById(idKotak)?.addEventListener('change', terapkanPilihan);
        }
        terapkanPilihan();

        /*
         * Dibuka lewat tombol Cetak (parameter langsung=1): buka dialog
         * cetak/simpan PDF otomatis setelah font dan gambar selesai dimuat.
         */
        if ({{ request()->boolean('langsung') ? 'true' : 'false' }}) {
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 400);
            });
        }

        // Halaman terakhir yang terlihat tidak boleh memaksa halaman kosong tambahan.
        window.addEventListener('beforeprint', () => {
            const terlihat = Array.from(document.querySelectorAll('.halaman'))
                .filter((halaman) => halaman.offsetParent !== null);
            if (terlihat.length) {
                terlihat[terlihat.length - 1].classList.add('halaman-terakhir');
            }
        });
        window.addEventListener('afterprint', () => {
            document.querySelectorAll('.halaman-terakhir')
                .forEach((halaman) => halaman.classList.remove('halaman-terakhir'));
        });
    </script>
</body>
</html>
