<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Services\Siak\FakultasSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FakultasSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_fakultas_using_its_siak_code(): void
    {
        Fakultas::query()->create([
            'kode_fakultas' => '08',
            'nama_fakultas' => 'ILMU KOMPUTER LAMA',
        ]);

        config()->set('services.siak', [
            'url' => 'https://siak.test',
            'username' => 'sync-user',
            'password' => 'sync-password',
            'login_path' => '/login',
            'timeout' => 15,
            'token_cache_key' => 'test.siak.fakultas-sync-token',
        ]);

        Http::fake([
            'https://siak.test/login' => Http::response(['status' => 'success', 'token' => 'token-siak']),
            'https://siak.test/fakultas' => Http::response([
                'status' => 'success',
                'data' => [
                    ['kode_fakultas' => '01', 'nama_fakultas' => 'EKONOMI DAN BISNIS'],
                    ['kode_fakultas' => '08', 'nama_fakultas' => 'ILMU KOMPUTER'],
                ],
            ]),
        ]);

        $result = app(FakultasSyncService::class)->sync();

        $this->assertSame(['created' => 1, 'updated' => 1], $result);
        $this->assertDatabaseHas('fakultas', ['kode_fakultas' => '08', 'nama_fakultas' => 'ILMU KOMPUTER']);
        $this->assertDatabaseHas('fakultas', ['kode_fakultas' => '01', 'nama_fakultas' => 'EKONOMI DAN BISNIS']);
    }
}
