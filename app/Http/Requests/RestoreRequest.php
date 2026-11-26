<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RestoreRequest extends FormRequest
{
    /**
     * Akses sudah dilindungi middleware autentikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi berkas cadangan .zip.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:204800'],
        ];
    }

    /**
     * Validasi tambahan: berkas harus berupa .zip.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $file = $this->file('file');

            if ($file && strtolower($file->getClientOriginalExtension()) !== 'zip') {
                $validator->errors()->add('file', 'Berkas cadangan harus berekstensi .zip.');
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
            'file' => 'berkas cadangan',
        ];
    }
}
