<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PerbaruiAkunRequest extends FormRequest
{
    /**
     * Hanya untuk pengguna yang sudah masuk.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan untuk mengubah nama dan nama pengguna.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,'.$this->user()->id],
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
            'nama' => 'nama',
            'username' => 'nama pengguna',
        ];
    }

    /**
     * Pesan validasi khusus Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.unique' => 'Nama pengguna sudah dipakai. Pilih yang lain.',
        ];
    }
}
