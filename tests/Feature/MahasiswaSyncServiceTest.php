<?php

namespace Tests\Feature;

use App\Jobs\SyncMahasiswaChunk;
use App\Models\Prodi;
use App\Models\MahasiswaSyncRun;
use App\Models\User;
use App\Services\Siak\MahasiswaSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MahasiswaSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_active_mahasiswa_with_a_bcrypt_nim_password_and_mahasiswa_role(): void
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
            'token_cache_key' => 'test.siak.mahasiswa-sync-token',
        ]);

        Http::fake([
            'https://siak.test/login' => Http::response(['status' => 'success', 'token' => 'token-siak']),
            'https://siak.test/mahasiswa?kd_prodi=084' => Http::response([
                'status' => 'success',
                'data' => [
                    ['nim' => '210840001', 'nm_mhs' => 'Marlinus Lahagu', 'kd_prodi' => '084', 'email' => 'marlinus@example.test', 'angkatan' => '2021', 'status_mahasiswa' => 'Aktif'],
                    ['nim' => '210840002', 'nm_mhs' => 'Jepri Siringo', 'kd_prodi' => '084', 'email' => 'marlinus@example.test', 'angkatan' => '2021', 'status_mahasiswa' => 'Aktif'],
                    ['nim' => '190840001', 'nm_mhs' => 'Mahasiswa Cuti', 'kd_prodi' => '084', 'email' => 'cuti@example.test', 'angkatan' => '2019', 'status_mahasiswa' => 'Cuti Akademik'],
                ],
            ]),
        ]);

        $service = app(MahasiswaSyncService::class);
        $mahasiswa = $service->prepare($prodi);
        $syncRun = MahasiswaSyncRun::query()->create([
            'prodi_id' => $prodi->id,
            'total' => count($mahasiswa),
        ]);

        (new SyncMahasiswaChunk($syncRun->id, $mahasiswa))->handle($service);

        $syncRun->refresh();
        $this->assertSame('completed', $syncRun->status);
        $this->assertSame(2, $syncRun->processed);
        $this->assertSame(2, $syncRun->created);
        $this->assertSame(0, $syncRun->updated);
        $this->assertDatabaseHas('users', [
            'npm' => '210840001',
            'nama' => 'Marlinus Lahagu',
            'prodi_id' => $prodi->id,
            'stambuk' => 2021,
            'role' => 'mahasiswa',
            'email' => null,
        ]);
        $this->assertDatabaseHas('users', ['npm' => '210840002', 'email' => null]);
        $this->assertDatabaseMissing('users', ['npm' => '190840001']);
        $this->assertTrue(Hash::check('210840001', User::query()->where('npm', '210840001')->value('password')));
    }
}
