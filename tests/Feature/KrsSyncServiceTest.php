<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasMatakuliahMahasiswa;
use App\Models\Matakuliah;
use App\Models\Prodi;
use App\Models\Setting;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\Siak\KrsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KrsSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_an_authenticated_mahasiswa_krs_using_local_masters(): void
    {
        $prodi = Prodi::query()->create(['kode_prodi' => '081', 'nama_prodi' => 'Sistem Informasi']);
        $tahunAkademik = TahunAkademik::query()->create(['kode' => 20252, 'nama_tahun' => '2025/2026 Genap', 'is_active' => true]);
        Setting::setValue('tahun_akademik_aktif_id', $tahunAkademik->id);

        $mahasiswa = User::query()->create([
            'prodi_id' => $prodi->id,
            'npm' => '240810035',
            'nama' => 'Mahasiswa KRS',
            'password' => 'rahasia',
            'role' => 'mahasiswa',
        ]);
        User::query()->create([
            'prodi_id' => $prodi->id,
            'nidn' => '0108117501',
            'nama' => 'Dosen KRS',
            'password' => 'rahasia',
            'role' => 'dosen',
        ]);
        Matakuliah::query()->create([
            'prodi_id' => $prodi->id,
            'kode_matkul' => '08120180403',
            'nama_matkul' => 'Mata Kuliah Teori',
            'sks' => 2,
            'sks_teori' => 2,
            'sks_prak' => 0,
            'semester' => 2,
        ]);
        config()->set('services.siak', [
            'url' => 'https://siak.test',
            'username' => 'sync-user',
            'password' => 'sync-password',
            'login_path' => '/login',
            'timeout' => 15,
            'token_cache_key' => 'test.siak.krs-sync-token',
        ]);

        Http::fake([
            'https://siak.test/login' => Http::response(['status' => 'success', 'token' => 'token-siak']),
            'https://siak.test/krs?thn_ajaran=20252&prodi=081&nim=240810035' => Http::response([
                'status' => 'success',
                'data' => [[
                    'nim' => '240810035',
                    'kd_matkul' => '08120180403',
                    'thn_ajaran' => '20252',
                    'kelas' => 'C',
                    'dosen' => '0108117501',
                    'hari' => 'Rabu',
                    'kd_jam' => 'CD',
                    'ruang' => 'Fikom 1/2',
                ]],
            ]),
        ]);

        $result = app(KrsSyncService::class)->sync($mahasiswa);

        $this->assertSame([
            'kelas_created' => 1,
            'kelas_updated' => 0,
            'jadwal_created' => 1,
            'jadwal_updated' => 0,
            'enrolled' => 1,
            'removed' => 0,
            'jam_created' => 1,
            'ruangan_created' => 1,
        ], $result);
        $kelas = Kelas::query()->firstOrFail();
        $this->assertSame('C', $kelas->nama_kelas);
        $this->assertNotNull($kelas->siak_key);
        $this->assertDatabaseHas('jadwal', ['kelas_id' => $kelas->id, 'hari' => 'rabu', 'tipe_pertemuan' => 'teori']);
        $this->assertDatabaseHas('jam', ['kode_jam' => 'CD', 'jam_mulai' => '08:00:00', 'jam_selesai' => '09:00:00']);
        $this->assertDatabaseHas('ruangan', ['nama_ruang' => 'Fikom 1/2']);
        $this->assertDatabaseHas('kelas_matakuliah_mahasiswa', [
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mahasiswa->id,
            'source' => 'siak',
        ]);
        $this->assertDatabaseHas('krs_sync_statuses', [
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $tahunAkademik->id,
        ]);
        $this->assertSame(1, KelasMatakuliahMahasiswa::query()->count());
    }
}
