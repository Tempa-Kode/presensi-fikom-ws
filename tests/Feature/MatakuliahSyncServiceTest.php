<?php

namespace Tests\Feature;

use App\Models\Matakuliah;
use App\Models\Prodi;
use App\Services\Siak\MatakuliahSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MatakuliahSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_matakuliah_for_the_selected_prodi(): void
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
            'token_cache_key' => 'test.siak.matakuliah-sync-token',
        ]);

        Http::fake([
            'https://siak.test/login' => Http::response(['status' => 'success', 'token' => 'token-siak']),
            'https://siak.test/matakuliah?kd_prodi=084' => Http::response([
                'status' => 'success',
                'data' => [
                    ['kd_matkul' => '08420010404', 'nm_matkul' => 'Algoritma dan Pemrograman', 'sks_teori' => 3, 'sks_prak' => 1, 'total_sks' => 4, 'semester' => 1, 'kd_prodi' => '084'],
                ],
            ]),
        ]);

        $result = app(MatakuliahSyncService::class)->sync($prodi);

        $this->assertSame(['created' => 1, 'updated' => 0], $result);
        $this->assertDatabaseHas('matakuliah', [
            'prodi_id' => $prodi->id,
            'kode_matkul' => '08420010404',
            'nama_matkul' => 'Algoritma dan Pemrograman',
            'sks' => 4,
            'sks_teori' => 3,
            'sks_prak' => 1,
            'semester' => 1,
        ]);
        $this->assertSame($prodi->id, Matakuliah::query()->firstOrFail()->prodi_id);
    }
}
