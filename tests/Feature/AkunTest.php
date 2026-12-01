<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Bukti otomatis untuk perubahan nama dan nama pengguna akun.
 */
class AkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_dapat_mengubah_nama_dan_nama_pengguna(): void
    {
        $pengguna = User::factory()->create([
            'nama' => 'Ops Sekolah',
            'username' => 'ops.lama',
        ]);
        Sanctum::actingAs($pengguna);

        $respon = $this->putJson('/api/akun', [
            'nama' => 'Staf Tata Usaha',
            'username' => 'ops.baru',
        ])->assertOk();

        $respon->assertJsonPath('pesan', 'Akun berhasil diperbarui.');
        $respon->assertJsonPath('data.pengguna.nama', 'Staf Tata Usaha');
        $respon->assertJsonPath('data.pengguna.username', 'ops.baru');

        $this->assertDatabaseHas('users', [
            'id' => $pengguna->id,
            'nama' => 'Staf Tata Usaha',
            'username' => 'ops.baru',
        ]);
    }

    public function test_nama_pengguna_yang_sudah_dipakai_ditolak(): void
    {
        $pengguna = User::factory()->create(['username' => 'ops.lama']);
        User::factory()->create(['username' => 'ops.pakai']);
        Sanctum::actingAs($pengguna);

        $this->putJson('/api/akun', [
            'nama' => 'Ops Sekolah',
            'username' => 'ops.pakai',
        ])->assertStatus(422)
            ->assertJsonPath('kesalahan.username.0', 'Nama pengguna sudah dipakai. Pilih yang lain.');
    }
}
