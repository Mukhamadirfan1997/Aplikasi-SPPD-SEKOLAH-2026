<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pesan Validasi Bahasa Indonesia
    |--------------------------------------------------------------------------
    |
    | Pesan-pesan berikut dipakai oleh seluruh FormRequest. Nama field diambil
    | dari method attributes() pada masing-masing FormRequest.
    |
    */

    'accepted' => 'Kolom :attribute harus diterima.',
    'accepted_if' => 'Kolom :attribute harus diterima ketika :other bernilai :value.',
    'active_url' => 'Kolom :attribute bukan alamat URL yang valid.',
    'after' => 'Kolom :attribute harus berupa tanggal setelah :date.',
    'after_or_equal' => 'Kolom :attribute harus berupa tanggal setelah atau sama dengan :date.',
    'alpha' => 'Kolom :attribute hanya boleh berisi huruf.',
    'alpha_dash' => 'Kolom :attribute hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
    'alpha_num' => 'Kolom :attribute hanya boleh berisi huruf dan angka.',
    'array' => 'Kolom :attribute harus berupa daftar.',
    'before' => 'Kolom :attribute harus berupa tanggal sebelum :date.',
    'before_or_equal' => 'Kolom :attribute harus berupa tanggal sebelum atau sama dengan :date.',
    'boolean' => 'Kolom :attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak sesuai.',
    'current_password' => 'Kata sandi tidak sesuai.',
    'date' => 'Kolom :attribute bukan tanggal yang valid.',
    'date_equals' => 'Kolom :attribute harus berupa tanggal yang sama dengan :date.',
    'date_format' => 'Kolom :attribute tidak sesuai format :format.',
    'different' => 'Kolom :attribute dan :other harus berbeda.',
    'digits' => 'Kolom :attribute harus terdiri dari :digits angka.',
    'digits_between' => 'Kolom :attribute harus terdiri dari :min sampai :max angka.',
    'dimensions' => 'Ukuran gambar :attribute tidak sesuai.',
    'distinct' => 'Kolom :attribute mengandung nilai yang duplikat.',
    'email' => 'Format :attribute tidak valid.',
    'ends_with' => 'Kolom :attribute harus diakhiri salah satu dari: :values.',
    'exists' => 'Nilai :attribute tidak ditemukan.',
    'file' => 'Kolom :attribute harus berupa berkas.',
    'filled' => 'Kolom :attribute wajib diisi.',
    'gt' => [
        'numeric' => 'Kolom :attribute harus lebih besar dari :value.',
        'file' => 'Ukuran :attribute harus lebih besar dari :value kilobita.',
        'string' => 'Kolom :attribute harus lebih dari :value karakter.',
        'array' => 'Kolom :attribute harus lebih dari :value item.',
    ],
    'gte' => [
        'numeric' => 'Kolom :attribute harus lebih besar atau sama dengan :value.',
        'file' => 'Ukuran :attribute harus lebih besar atau sama dengan :value kilobita.',
        'string' => 'Kolom :attribute harus paling sedikit :value karakter.',
        'array' => 'Kolom :attribute harus paling sedikit :value item.',
    ],
    'image' => 'Kolom :attribute harus berupa gambar.',
    'in' => 'Nilai :attribute tidak valid.',
    'in_array' => 'Kolom :attribute harus ada di dalam :other.',
    'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
    'ip' => 'Kolom :attribute harus berupa alamat IP yang valid.',
    'json' => 'Kolom :attribute harus berupa teks JSON yang valid.',
    'lt' => [
        'numeric' => 'Kolom :attribute harus lebih kecil dari :value.',
        'file' => 'Ukuran :attribute harus lebih kecil dari :value kilobita.',
        'string' => 'Kolom :attribute harus kurang dari :value karakter.',
        'array' => 'Kolom :attribute harus kurang dari :value item.',
    ],
    'lte' => [
        'numeric' => 'Kolom :attribute harus lebih kecil atau sama dengan :value.',
        'file' => 'Ukuran :attribute harus paling besar :value kilobita.',
        'string' => 'Kolom :attribute harus paling banyak :value karakter.',
        'array' => 'Kolom :attribute harus paling banyak :value item.',
    ],
    'mimes' => 'Jenis berkas :attribute harus :values.',
    'mimetypes' => 'Jenis berkas :attribute harus :values.',
    'min' => [
        'numeric' => 'Kolom :attribute paling sedikit :min.',
        'file' => 'Ukuran :attribute paling sedikit :min kilobita.',
        'string' => 'Kolom :attribute paling sedikit :min karakter.',
        'array' => 'Kolom :attribute paling sedikit :min item.',
    ],
    'not_in' => 'Nilai :attribute tidak boleh dipilih.',
    'not_regex' => 'Format :attribute tidak valid.',
    'numeric' => 'Kolom :attribute harus berupa angka.',
    'present' => 'Kolom :attribute harus ada.',
    'regex' => 'Format :attribute tidak valid.',
    'required' => 'Kolom :attribute wajib diisi.',
    'required_if' => 'Kolom :attribute wajib diisi ketika :other bernilai :value.',
    'required_unless' => 'Kolom :attribute wajib diisi kecuali :other bernilai :values.',
    'required_with' => 'Kolom :attribute wajib diisi ketika :values diisi.',
    'required_with_all' => 'Kolom :attribute wajib diisi ketika semua :values diisi.',
    'required_without' => 'Kolom :attribute wajib diisi ketika :values tidak diisi.',
    'required_without_all' => 'Kolom :attribute wajib diisi ketika semua :values tidak diisi.',
    'same' => 'Kolom :attribute dan :other harus sama.',
    'size' => [
        'numeric' => 'Kolom :attribute harus bernilai :size.',
        'file' => 'Ukuran :attribute harus :size kilobita.',
        'string' => 'Kolom :attribute harus :size karakter.',
        'array' => 'Kolom :attribute harus :size item.',
    ],
    'starts_with' => 'Kolom :attribute harus diawali salah satu dari: :values.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'timezone' => 'Kolom :attribute harus berupa zona waktu yang valid.',
    'unique' => 'Nilai :attribute sudah digunakan.',
    'uploaded' => 'Gagal mengunggah :attribute.',
    'url' => 'Format :attribute tidak valid.',
    'uuid' => 'Kolom :attribute harus berupa UUID yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Pesan Kustom
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nama Atribut Kustom
    |--------------------------------------------------------------------------
    */

    'attributes' => [],

];
