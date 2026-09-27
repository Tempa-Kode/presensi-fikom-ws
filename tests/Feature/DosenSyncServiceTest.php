<?php

namespace Tests\Feature;

use App\Jobs\SyncDosenChunk;
use App\Models\DosenSyncRun;
use App\Models\Prodi;
use App\Models\Fakultas;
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
        $fakultas = Fakultas::query()->create([
            'kode_fakultas' => '08',
            'nama_fakultas' => 'ILMU KOMPUTER',
        ]);
        $prodi = Prodi::query()->create([
            'fakultas_id' => $fakultas->id,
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

        $service = app(DosenSyncService::class);
        $dosen = $service->prepare($fakultas);
        $syncRun = DosenSyncRun::query()->create([
            'fakultas_id' => $fakultas->id,
            'total' => count($dosen),
        ]);

        (new SyncDosenChunk($syncRun->id, $dosen))->handle($service);
        $syncRun->refresh();

        $this->assertSame('completed', $syncRun->status);
        $this->assertSame(2, $syncRun->processed);
        $this->assertSame(2, $syncRun->created);
        $this->assertSame(0, $syncRun->updated);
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
