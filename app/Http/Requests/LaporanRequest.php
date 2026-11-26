<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LaporanRequest extends FormRequest
{
    /**
     * Akses sudah dilindungi middleware autentikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi laporan perjalanan dinas.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dasar_surat' => ['nullable', 'string'],
            'maksud_tujuan' => ['nullable', 'string'],
            'waktu_pelaksanaan' => ['nullable', 'string', 'max:255'],
            'daerah_tujuan' => ['nullable', 'string'],
            'hadir_dalam_pertemuan' => ['nullable', 'string'],
            'petunjuk_arahan' => ['nullable', 'string'],
            'masalah_temuan' => ['nullable', 'string'],
            'saran_tindakan' => ['nullable', 'string'],
            'lain_lain' => ['nullable', 'string'],
            'tanggal_laporan' => ['required', 'date'],
        ];
    }

    /**
     * Nama field yang tampil di pesan validasi.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'dasar_surat' => 'dasar surat',
            'maksud_tujuan' => 'maksud dan tujuan',
            'waktu_pelaksanaan' => 'waktu pelaksanaan',
            'daerah_tujuan' => 'daerah tujuan',
            'hadir_dalam_pertemuan' => 'hadir dalam pertemuan',
            'petunjuk_arahan' => 'petunjuk/arahan',
            'masalah_temuan' => 'masalah temuan',
            'saran_tindakan' => 'saran tindakan',
            'lain_lain' => 'lain-lain',
            'tanggal_laporan' => 'tanggal laporan',
        ];
    }
}
