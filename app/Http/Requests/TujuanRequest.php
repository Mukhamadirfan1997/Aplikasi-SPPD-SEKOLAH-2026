<?php

namespace App\Http\Requests;

use App\Models\Tujuan;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class TujuanRequest extends FormRequest
{
    /**
     * Akses sudah dilindungi middleware autentikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi master Tempat Tujuan.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $parameter = $this->route('tujuan');
        $idSendiri = is_object($parameter) ? $parameter->id : (is_numeric($parameter) ? (int) $parameter : null);

        return [
            'nama_tempat' => [
                'required', 'string', 'max:255',
                function (string $atribut, mixed $nilai, Closure $gagal) use ($idSendiri): void {
                    $nama = mb_strtolower(trim((string) $nilai));
                    if ($nama === '') {
                        return;
                    }

                    $sudahAda = Tujuan::query()
                        ->whereRaw('lower(nama_tempat) = ?', [$nama])
                        ->when($idSendiri, fn ($query) => $query->where('id', '!=', $idSendiri))
                        ->exists();

                    if ($sudahAda) {
                        $gagal('Nama tempat tujuan sudah ada. Gunakan nama yang berbeda.');
                    }
                },
            ],
            'alamat' => ['nullable', 'string', 'max:255'],
            'pejabat_nama' => ['nullable', 'string', 'max:255'],
            'pejabat_nip' => ['nullable', 'string', 'max:30'],
            'pejabat_jabatan' => ['nullable', 'string', 'max:255'],
            'aktif' => ['sometimes', 'boolean'],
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
            'nama_tempat' => 'nama tempat',
            'alamat' => 'alamat',
            'pejabat_nama' => 'nama pejabat',
            'pejabat_nip' => 'NIP pejabat',
            'pejabat_jabatan' => 'jabatan pejabat',
            'aktif' => 'status aktif',
        ];
    }
}
