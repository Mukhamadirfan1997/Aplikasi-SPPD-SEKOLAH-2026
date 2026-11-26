<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GantiPasswordRequest extends FormRequest
{
    /**
     * Hanya untuk pengguna yang sudah masuk.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi ganti kata sandi.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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
            'password_lama' => 'kata sandi lama',
            'password' => 'kata sandi baru',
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
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sesuai.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ];
    }
}
