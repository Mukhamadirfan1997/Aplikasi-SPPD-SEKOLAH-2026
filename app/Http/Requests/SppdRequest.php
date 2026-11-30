<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SppdRequest extends FormRequest
{
    /**
     * Akses sudah dilindungi middleware autentikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi SPPD dan daftar pengikutnya.
     *
     * Nilai turunan Surat Tugas boleh dikirim kosong (NULL) atau diisi sebagai
     * override. Pegawai tidak lagi wajib dikirim karena dibaca dari Surat Tugas.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'surat_tugas_id' => ['required', 'integer', 'exists:surat_tugas,id'],
            'surat_tugas_tujuan_id' => ['nullable', 'integer', 'exists:surat_tugas_tujuan,id'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawai,id'],
            'pegawai' => ['sometimes', 'array'],
            'pegawai.*.id' => ['required_with:pegawai', 'integer', 'exists:pegawai,id'],
            'nomor_sppd' => ['nullable', 'string', 'max:255'],
            'lembar_ke' => ['nullable', 'string', 'max:50'],
            'kode_no' => ['nullable', 'string', 'max:50'],
            'alat_angkut' => ['nullable', 'string', 'max:100'],
            'tempat_berangkat' => ['nullable', 'string', 'max:255'],
            'tempat_tujuan' => ['nullable', 'string', 'max:255'],
            'tanggal_berangkat' => ['nullable', 'date'],
            'tanggal_kembali' => ['nullable', 'date', 'after_or_equal:tanggal_berangkat'],
            'instansi_beban' => ['nullable', 'string', 'max:255'],
            'mata_anggaran' => ['nullable', 'string', 'max:255'],
            'keterangan_lain' => ['nullable', 'string'],
            'tempat_dikeluarkan' => ['nullable', 'string', 'max:255'],
            'tanggal_dikeluarkan' => ['nullable', 'date'],
            'tembusan_sppd' => ['nullable', 'string'],
            'pengikut' => ['sometimes', 'array'],
            'pengikut.*.nama' => ['required_with:pengikut', 'string', 'max:255'],
            'pengikut.*.umur' => ['nullable', 'integer', 'min:0', 'max:120'],
            'pengikut.*.hubungan_keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Cegah pegawai ganda bila daftar pegawai manual masih dikirim.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $daftar = collect($this->input('pegawai', []))->pluck('id');

            if ($daftar->duplicates()->isNotEmpty()) {
                $validator->errors()->add('pegawai', 'Satu pegawai tidak boleh dicantumkan dua kali dalam SPPD yang sama.');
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
            'surat_tugas_id' => 'surat tugas',
            'surat_tugas_tujuan_id' => 'tujuan',
            'pegawai_id' => 'pegawai utama',
            'pegawai' => 'daftar pegawai',
            'nomor_sppd' => 'nomor SPPD',
            'lembar_ke' => 'lembar ke',
            'kode_no' => 'kode nomor',
            'alat_angkut' => 'alat angkut',
            'tempat_berangkat' => 'tempat berangkat',
            'tempat_tujuan' => 'tempat tujuan',
            'tanggal_berangkat' => 'tanggal berangkat',
            'tanggal_kembali' => 'tanggal kembali',
            'instansi_beban' => 'instansi beban',
            'mata_anggaran' => 'mata anggaran',
            'keterangan_lain' => 'keterangan lain',
            'tempat_dikeluarkan' => 'tempat dikeluarkan',
            'tanggal_dikeluarkan' => 'tanggal dikeluarkan',
            'tembusan_sppd' => 'tembusan SPPD',
            'pengikut' => 'daftar pengikut',
        ];
    }
}
