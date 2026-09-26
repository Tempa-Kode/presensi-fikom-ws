<?php

namespace Tests\Feature;

use App\Models\Prodi;
use App\Models\Fakultas;
use App\Services\Siak\ProdiSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProdiSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_only_active_prodi_using_the_siak_code(): void
    {
        $fakultas = Fakultas::query()->create([
            'kode_fakultas' => '08',
            'nama_fakultas' => 'ILMU KOMPUTER',
        ]);

        Prodi::query()->create([
            'kode_prodi' => '081',
            'nama_prodi' => 'Sistem Informasi Lama',
        ]);

        config()->set('services.siak', [
            'url' => 'https://siak.test',
            'username' => 'sync-user',
            'password' => 'sync-password',
            'login_path' => '/login',
            'timeout' => 15,
            'token_cache_key' => 'test.siak.prodi-sync-token',
        ]);

        Http::fake([
            'https://siak.test/login' => Http::response(['status' => 'success', 'token' => 'token-siak']),
            'https://siak.test/prodi?kd_fakultas=08' => Http::response([
                'status' => 'success',
                'data' => [
                    ['kd_prodi' => '081', 'nm_prodi' => 'Sistem Informasi', 'status' => 'A'],
                    ['kd_prodi' => '013', 'nm_prodi' => 'Administrasi Perkantoran (D3)', 'status' => 'N'],
                    ['kd_prodi' => '087', 'nm_prodi' => 'Sains Data', 'status' => 'A'],
                ],
            ]),
        ]);

        $result = app(ProdiSyncService::class)->sync();

        $this->assertSame(['created' => 1, 'updated' => 1, 'skipped' => 1], $result);
        $this->assertDatabaseHas('prodi', ['kode_prodi' => '081', 'nama_prodi' => 'Sistem Informasi', 'fakultas_id' => $fakultas->id]);
        $this->assertDatabaseHas('prodi', ['kode_prodi' => '087', 'nama_prodi' => 'Sains Data', 'fakultas_id' => $fakultas->id]);
        $this->assertDatabaseMissing('prodi', ['kode_prodi' => '013']);
    }
}
