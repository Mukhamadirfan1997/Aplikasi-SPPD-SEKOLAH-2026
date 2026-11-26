<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Kumpulan fungsi bantu format teks: terbilang angka, terbilang rupiah,
 * tanggal Indonesia, rentang tanggal, dan lama perjalanan dinas.
 */
class Terbilang
{
    /** @var array<int, string> */
    private const ANGKA = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan',
    ];

    /** @var array<int, string> */
    private const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /** @var array<int, string> */
    private const HARI = [
        'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu',
    ];

    /**
     * Ubah angka bulat menjadi kata-kata Bahasa Indonesia.
     */
    public static function angka(int $angka): string
    {
        $angka = abs($angka);

        if ($angka < 10) {
            return self::ANGKA[$angka];
        }

        if ($angka < 20) {
            return $angka === 11 ? 'sebelas' : self::ANGKA[$angka - 10].' belas';
        }

        if ($angka < 100) {
            $puluh = intdiv($angka, 10);
            $sisa = $angka % 10;

            return self::ANGKA[$puluh].' puluh'.($sisa ? ' '.self::angka($sisa) : '');
        }

        if ($angka < 200) {
            return 'seratus'.($angka % 100 ? ' '.self::angka($angka % 100) : '');
        }

        if ($angka < 1000) {
            $ratus = intdiv($angka, 100);
            $sisa = $angka % 100;

            return self::ANGKA[$ratus].' ratus'.($sisa ? ' '.self::angka($sisa) : '');
        }

        if ($angka < 2000) {
            return 'seribu'.($angka % 1000 ? ' '.self::angka($angka % 1000) : '');
        }

        if ($angka < 1000000) {
            $ribu = intdiv($angka, 1000);
            $sisa = $angka % 1000;

            return self::angka($ribu).' ribu'.($sisa ? ' '.self::angka($sisa) : '');
        }

        if ($angka < 1000000000) {
            $juta = intdiv($angka, 1000000);
            $sisa = $angka % 1000000;

            return self::angka($juta).' juta'.($sisa ? ' '.self::angka($sisa) : '');
        }

        $miliar = intdiv($angka, 1000000000);
        $sisa = $angka % 1000000000;

        return self::angka($miliar).' miliar'.($sisa ? ' '.self::angka($sisa) : '');
    }

    /**
     * Ubah nilai uang menjadi kalimat terbilang rupiah.
     */
    public static function rupiah(float|int $nominal): string
    {
        $bulat = (int) round($nominal);

        if ($bulat === 0) {
            return 'nol rupiah';
        }

        return self::angka($bulat).' rupiah';
    }

    /**
     * Format tanggal gaya Indonesia, misalnya 18 April 2026.
     */
    public static function tanggal(string|Carbon|null $tanggal): string
    {
        if ($tanggal === null || $tanggal === '') {
            return '';
        }

        $tanggal = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);

        return $tanggal->day.' '.self::BULAN[$tanggal->month].' '.$tanggal->year;
    }

    /**
     * Format nama hari, misalnya Sabtu.
     */
    public static function hari(string|Carbon|null $tanggal): string
    {
        if ($tanggal === null || $tanggal === '') {
            return '';
        }

        $tanggal = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);

        return self::HARI[$tanggal->dayOfWeek];
    }

    /**
     * Selisih hari inklusif (tanggal mulai dihitung sebagai hari pertama).
     */
    public static function lamaHari(string|Carbon $mulai, string|Carbon $selesai): int
    {
        $mulai = $mulai instanceof Carbon ? $mulai->copy()->startOfDay() : Carbon::parse($mulai)->startOfDay();
        $selesai = $selesai instanceof Carbon ? $selesai->copy()->startOfDay() : Carbon::parse($selesai)->startOfDay();

        return max(1, $mulai->diffInDays($selesai) + 1);
    }

    /**
     * Tampilan lama perjalanan: 1 (satu) Hari, 3 (tiga) Hari, dan seterusnya.
     */
    public static function lamaPerjalanan(int $hari): string
    {
        return $hari.' ('.self::angka($hari).') Hari';
    }

    /**
     * Rentang tanggal untuk Surat Tugas dan laporan.
     * - 1 hari: 18 April 2026
     * - bulan sama: 18 s/d 20 April 2026
     * - bulan beda: 30 April s/d 2 Mei 2026
     */
    public static function rentangTanggal(string|Carbon $mulai, string|Carbon|null $selesai): string
    {
        $mulai = $mulai instanceof Carbon ? $mulai : Carbon::parse($mulai);
        $selesai = $selesai instanceof Carbon ? $selesai : ($selesai ? Carbon::parse($selesai) : null);

        if ($selesai === null || $selesai->isSameDay($mulai)) {
            return self::tanggal($mulai);
        }

        if ($mulai->month === $selesai->month && $mulai->year === $selesai->year) {
            return $mulai->day.' s/d '.$selesai->day.' '.self::BULAN[$selesai->month].' '.$selesai->year;
        }

        return $mulai->day.' '.self::BULAN[$mulai->month].' s/d '.$selesai->day.' '
            .self::BULAN[$selesai->month].' '.$selesai->year;
    }

    /**
     * Rentang hari untuk kolom Hari pada Surat Tugas.
     */
    public static function rentangHari(string|Carbon $mulai, string|Carbon|null $selesai): string
    {
        $mulai = $mulai instanceof Carbon ? $mulai : Carbon::parse($mulai);
        $selesai = $selesai instanceof Carbon ? $selesai : ($selesai ? Carbon::parse($selesai) : null);

        if ($selesai === null || $selesai->isSameDay($mulai)) {
            return self::hari($mulai);
        }

        return self::hari($mulai).' s/d '.self::hari($selesai);
    }
}
