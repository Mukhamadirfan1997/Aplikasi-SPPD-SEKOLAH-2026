<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuratTugasRequest extends FormRequest
{
    /**
     * Akses sudah dilindungi middleware autentikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi surat tugas dan daftar pegawainya.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nomor_surat_tugas' => ['required', 'string', 'max:255'],
            'tanggal_surat' => ['required', 'date'],
            'maksud' => ['required', 'string', 'max:255'],
            'hari' => ['nullable', 'string', 'max:50'],
            'tanggal_pelaksanaan' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_pelaksanaan'],
            'jam' => ['nullable', 'string', 'max:100'],
            'tempat' => ['required', 'string', 'max:255'],
            'tembusan' => ['nullable', 'string'],
            'pejabat_tujuan_nama' => ['nullable', 'string', 'max:255'],
            'pejabat_tujuan_nip' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', Rule::in(['draf', 'final'])],
            'kembalikan_ke_draf' => ['sometimes', 'boolean'],
            'pegawai' => ['required', 'array', 'min:1'],
            'pegawai.*.id' => ['required', 'integer', 'exists:pegawai,id'],
            'pegawai.*.tugas' => ['nullable', 'string', 'max:255'],
            'pegawai.*.tempat_tujuan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Cegah pegawai yang sama muncul dua kali dalam satu surat tugas.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $daftar = collect($this->input('pegawai', []))->pluck('id');
            $duplikat = $daftar->duplicates();

            if ($duplikat->isNotEmpty()) {
                $validator->errors()->add('pegawai', 'Satu pegawai tidak boleh ditugaskan dua kali dalam surat tugas yang sama.');
            }
        });
    }

    /**
     * Nama field yang tampil di pesan validasi.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nomor_surat_tugas' => 'nomor surat tugas',
            'tanggal_surat' => 'tanggal surat',
            'maksud' => 'maksud kegiatan',
            'hari' => 'hari',
            'tanggal_pelaksanaan' => 'tanggal pelaksanaan',
            'tanggal_selesai' => 'tanggal selesai',
            'jam' => 'jam',
            'tempat' => 'tempat',
            'tembusan' => 'tembusan',
            'pejabat_tujuan_nama' => 'nama pejabat tujuan',
            'pejabat_tujuan_nip' => 'NIP pejabat tujuan',
            'status' => 'status',
            'pegawai' => 'daftar pegawai',
            'pegawai.*.tempat_tujuan' => 'tempat tujuan pegawai',
        ];
    }
}
