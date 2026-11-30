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
     * Aturan validasi surat tugas, daftar tujuan, dan daftar pegawainya.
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
            // Kolom lama; boleh kosong karena Tempat kini diambil dari daftar tujuan.
            'tempat' => ['nullable', 'string', 'max:255'],
            'tembusan' => ['nullable', 'string'],
            'pejabat_tujuan_nama' => ['nullable', 'string', 'max:255'],
            'pejabat_tujuan_nip' => ['nullable', 'string', 'max:30'],
            'status' => ['sometimes', Rule::in(['draf', 'final'])],
            'kembalikan_ke_draf' => ['sometimes', 'boolean'],

            'tujuan' => ['required', 'array', 'min:1'],
            'tujuan.*.id' => ['nullable', 'integer'],
            'tujuan.*.tujuan_id' => ['nullable', 'integer', 'exists:tujuan,id'],
            'tujuan.*.nama_tempat' => ['required', 'string', 'max:255'],
            'tujuan.*.pejabat_nama' => ['nullable', 'string', 'max:255'],
            'tujuan.*.pejabat_nip' => ['nullable', 'string', 'max:30'],
            'tujuan.*.pejabat_jabatan' => ['nullable', 'string', 'max:255'],
            'tujuan.*.simpan_ke_master' => ['sometimes', 'boolean'],

            'pegawai' => ['required', 'array', 'min:1'],
            'pegawai.*.id' => ['required', 'integer', 'exists:pegawai,id'],
            'pegawai.*.tugas' => ['nullable', 'string', 'max:255'],
            'pegawai.*.surat_tugas_tujuan_id' => ['nullable', 'integer'],
            // Penanda sementara untuk tujuan baru yang belum punya id.
            'pegawai.*.tujuan_urutan' => ['nullable', 'integer', 'min:1'],
            // Kolom lama, tetap diterima agar data lama tidak gagal.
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
            'tujuan' => 'daftar tujuan',
            'tujuan.*.nama_tempat' => 'nama tempat tujuan',
            'pegawai' => 'daftar pegawai',
            'pegawai.*.surat_tugas_tujuan_id' => 'tujuan pegawai',
        ];
    }
}
