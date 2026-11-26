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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'surat_tugas_id' => ['required', 'integer', 'exists:surat_tugas,id'],
            'pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'pegawai' => ['required', 'array', 'min:1'],
            'pegawai.*.id' => ['required', 'integer', 'exists:pegawai,id'],
            'nomor_sppd' => ['required', 'string', 'max:255'],
            'lembar_ke' => ['nullable', 'string', 'max:50'],
            'kode_no' => ['nullable', 'string', 'max:50'],
            'alat_angkut' => ['nullable', 'string', 'max:100'],
            'tempat_berangkat' => ['required', 'string', 'max:255'],
            'tempat_tujuan' => ['required', 'string', 'max:255'],
            'tanggal_berangkat' => ['required', 'date'],
            'tanggal_kembali' => ['required', 'date', 'after_or_equal:tanggal_berangkat'],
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
     * Cegah pegawai ganda dan pastikan pegawai utama ikut tercantum.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $daftar = collect($this->input('pegawai', []))->pluck('id');

            if ($daftar->duplicates()->isNotEmpty()) {
                $validator->errors()->add('pegawai', 'Satu pegawai tidak boleh dicantumkan dua kali dalam SPPD yang sama.');
            }

            if ($daftar->isNotEmpty() && ! $daftar->contains((int) $this->input('pegawai_id'))) {
                $validator->errors()->add('pegawai', 'Pegawai utama harus tercantum dalam daftar pegawai SPPD.');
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
