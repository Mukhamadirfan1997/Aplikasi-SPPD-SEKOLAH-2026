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
     * Aturan validasi berkas cadangan SQLite.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:51200'],
        ];
    }

    /**
     * Validasi tambahan: ekstensi berkas harus .sqlite atau .db.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $file = $this->file('file');

            if ($file && ! in_array(strtolower($file->getClientOriginalExtension()), ['sqlite', 'db'], true)) {
                $validator->errors()->add('file', 'Berkas cadangan harus berekstensi .sqlite atau .db.');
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
