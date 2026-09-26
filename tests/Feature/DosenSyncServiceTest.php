<?php

namespace Tests\Feature;

use App\Models\Prodi;
use App\Models\User;
use App\Services\Siak\DosenSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DosenSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_active_dosen_with_a_bcrypt_nidn_password_and_prodi(): void
    {
        $prodi = Prodi::query()->create([
            'kode_prodi' => '084',
            'nama_prodi' => 'Teknik Informatika',
        ]);

        config()->set('services.siak', [
            'url' => 'https://siak.test',
            'username' => 'sync-user',
            'password' => 'sync-password',
            'login_path' => '/login',
            'timeout' => 15,
            'token_cache_key' => 'test.siak.dosen-sync-token',
        ]);

        Http::fake([
            'https://siak.test/login' => Http::response(['status' => 'success', 'token' => 'token-siak']),
            'https://siak.test/dosen?kd_fakultas=08' => Http::response([
                'status' => 'success',
                'data' => [
                    ['nidn' => '0124118502', 'nmdos' => 'Alex Rikki', 'email' => 'alex_rikki@ust.ac.id', 'kd_prodi' => '084', 'status' => 'A'],
                    ['nidn' => '0124037904', 'nmdos' => 'Akim Pardede', 'email' => '-', 'kd_prodi' => '', 'status' => 'A'],
                    ['nidn' => '0000000000', 'nmdos' => 'Dosen Nonaktif', 'email' => '', 'kd_prodi' => '', 'status' => 'N'],
                ],
            ]),
        ]);

        $result = app(DosenSyncService::class)->sync();

        $this->assertSame(['created' => 2, 'updated' => 0], $result);
        $this->assertDatabaseHas('users', [
            'nidn' => '0124118502',
            'nama' => 'Alex Rikki',
            'prodi_id' => $prodi->id,
            'role' => 'dosen',
        ]);
        $this->assertDatabaseHas('users', ['nidn' => '0124037904', 'email' => null]);
        $this->assertDatabaseMissing('users', ['nidn' => '0000000000']);
        $this->assertTrue(Hash::check('0124118502', User::query()->where('nidn', '0124118502')->value('password')));
    }
}
