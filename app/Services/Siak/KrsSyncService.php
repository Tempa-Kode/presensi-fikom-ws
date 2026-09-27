<?php

namespace App\Services\Siak;

use App\Models\Jam;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KelasMatakuliahMahasiswa;
use App\Models\KrsSyncStatus;
use App\Models\Matakuliah;
use App\Models\MatakuliahKelas;
use App\Models\Prodi;
use App\Models\Ruangan;
use App\Models\Setting;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class KrsSyncService
{
    public function __construct(private readonly SiakApiClient $siakApiClient) {}

    /**
     * @return array{kelas_created: int, kelas_updated: int, jadwal_created: int, jadwal_updated: int, enrolled: int, removed: int, jam_created: int, ruangan_created: int}
     */
    public function sync(User $mahasiswa): array
    {
        if ($mahasiswa->role !== 'mahasiswa' || $mahasiswa->npm === null || $mahasiswa->prodi_id === null) {
            throw new RuntimeException('Akun login bukan Mahasiswa yang memiliki NPM dan Prodi.');
        }

        $prodi = Prodi::query()->find($mahasiswa->prodi_id);
        $tahunAkademik = TahunAkademik::query()->find(Setting::activeTahunAkademikId());

        if ($prodi === null || $tahunAkademik === null || $tahunAkademik->kode === null) {
            throw new RuntimeException('Prodi atau kode Tahun Akademik aktif belum diatur.');
        }

        $response = $this->siakApiClient->get('/krs', [
            'thn_ajaran' => (string) $tahunAkademik->kode,
            'prodi' => $prodi->kode_prodi,
            'nim' => $mahasiswa->npm,
        ]);

        if (($response['status'] ?? null) !== 'success' || ! is_array($response['data'] ?? null)) {
            throw new RuntimeException('Respons data KRS dari SIAK tidak valid.');
        }

        $krs = $this->mapKrs($response['data'], (string) $tahunAkademik->kode, $mahasiswa->npm);
        return DB::transaction(function () use ($krs, $mahasiswa, $prodi, $tahunAkademik): array {
            $resolvedKrs = $this->resolveMasters($krs, $prodi);
            $result = [
                'kelas_created' => 0,
                'kelas_updated' => 0,
                'jadwal_created' => 0,
                'jadwal_updated' => 0,
                'enrolled' => 0,
                'removed' => 0,
                'jam_created' => $resolvedKrs['jam_created'],
                'ruangan_created' => $resolvedKrs['ruangan_created'],
            ];
            $kelasTersinkron = [];

            foreach (collect($resolvedKrs['items'])->groupBy(fn (array $item): string => $item['kelas_key']) as $items) {
                $first = $items->first();
                $siakKey = hash('sha256', implode('|', [
                    $tahunAkademik->kode,
                    $prodi->kode_prodi,
                    $first['kode_matkul'],
                    $first['kelas'],
                ]));

                $kelas = Kelas::query()->firstOrNew(['siak_key' => $siakKey]);
                $isNew = ! $kelas->exists;

                if ($isNew) {
                    $kelas->kode_kelas = Str::upper(Str::random(6));
                }

                $kelas->fill([
                    'matkul_id' => $first['matkul_id'],
                    'dosen_id' => $first['dosen_id'],
                    'prodi_id' => $prodi->id,
                    'tahun_akademik_id' => $tahunAkademik->id,
                    'nama_kelas' => $first['kelas'],
                ]);
                $kelas->save();
                $isNew ? $result['kelas_created']++ : $result['kelas_updated']++;
                $kelasTersinkron[] = $kelas->id;

                MatakuliahKelas::query()->firstOrCreate([
                    'matkul_id' => $first['matkul_id'],
                    'kelas_id' => $kelas->id,
                ]);

                foreach ($items as $item) {
                    $jadwal = Jadwal::query()->updateOrCreate(
                        [
                            'kelas_id' => $kelas->id,
                            'hari' => $item['hari'],
                            'jam_id' => $item['jam_id'],
                        ],
                        [
                            'ruangan_id' => $item['ruangan_id'],
                            'tipe_pertemuan' => $item['tipe_pertemuan'],
                        ],
                    );
                    $jadwal->wasRecentlyCreated ? $result['jadwal_created']++ : $result['jadwal_updated']++;
                }

                $enrollment = KelasMatakuliahMahasiswa::query()->firstOrCreate(
                    ['kelas_id' => $kelas->id, 'mahasiswa_id' => $mahasiswa->id],
                    ['source' => 'siak'],
                );
                $result['enrolled'] += $enrollment->wasRecentlyCreated ? 1 : 0;
            }

            $query = KelasMatakuliahMahasiswa::query()
                ->where('mahasiswa_id', $mahasiswa->id)
                ->where('source', 'siak')
                ->whereHas('kelas', fn ($kelas) => $kelas
                    ->where('tahun_akademik_id', $tahunAkademik->id)
                    ->where('prodi_id', $prodi->id));

            if ($kelasTersinkron === []) {
                $result['removed'] = $query->delete();
            } else {
                $result['removed'] = $query->whereNotIn('kelas_id', $kelasTersinkron)->delete();
            }

            KrsSyncStatus::query()->updateOrCreate(
                [
                    'mahasiswa_id' => $mahasiswa->id,
                    'tahun_akademik_id' => $tahunAkademik->id,
                ],
                ['synced_at' => now()],
            );

            return $result;
        });
    }

    /**
     * @param array<int, mixed> $data
     * @return array<int, array{kode_matkul: string, kelas: string, nidn: string, hari: string, kode_jam: string, ruang: string}>
     */
    private function mapKrs(array $data, string $tahunAjaran, string $npm): array
    {
        $krs = [];
        $jadwalKeys = [];
        $kelasDosen = [];
        $hariValid = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

        foreach ($data as $index => $item) {
            if (! is_array($item)) {
                throw new RuntimeException(sprintf('Data KRS SIAK pada urutan %d tidak valid.', $index + 1));
            }

            $nim = trim((string) ($item['nim'] ?? ''));
            $kodeMatkul = trim((string) ($item['kd_matkul'] ?? ''));
            $kelas = trim((string) ($item['kelas'] ?? ''));
            $nidn = trim((string) ($item['dosen'] ?? ''));
            $hari = strtolower(trim((string) ($item['hari'] ?? '')));
            $kodeJam = trim((string) ($item['kd_jam'] ?? ''));
            $ruang = trim((string) ($item['ruang'] ?? ''));

            if (
                $nim !== $npm || (string) ($item['thn_ajaran'] ?? '') !== $tahunAjaran
                || $kodeMatkul === '' || $kelas === '' || $nidn === '' || ! in_array($hari, $hariValid, true)
                || $kodeJam === '' || $ruang === ''
            ) {
                throw new RuntimeException(sprintf('Data KRS SIAK pada urutan %d tidak valid.', $index + 1));
            }

            $jadwalKey = implode('|', [$kodeMatkul, $kelas, $hari, $kodeJam]);
            if (isset($jadwalKeys[$jadwalKey]) && $jadwalKeys[$jadwalKey] !== $ruang) {
                throw new RuntimeException(sprintf('Jadwal KRS %s memiliki ruangan yang tidak konsisten.', $jadwalKey));
            }

            $kelasKey = implode('|', [$kodeMatkul, $kelas]);
            if (isset($kelasDosen[$kelasKey]) && $kelasDosen[$kelasKey] !== $nidn) {
                throw new RuntimeException(sprintf('Kelas KRS %s memiliki dosen yang tidak konsisten.', $kelasKey));
            }

            $jadwalKeys[$jadwalKey] = $ruang;
            $kelasDosen[$kelasKey] = $nidn;
            $krs[] = compact('kodeMatkul', 'kelas', 'nidn', 'hari', 'kodeJam', 'ruang');
        }

        return array_map(static fn (array $item): array => [
            'kode_matkul' => $item['kodeMatkul'],
            'kelas' => $item['kelas'],
            'nidn' => $item['nidn'],
            'hari' => $item['hari'],
            'kode_jam' => $item['kodeJam'],
            'ruang' => $item['ruang'],
        ], $krs);
    }

    /**
     * @param array<int, array{kode_matkul: string, kelas: string, nidn: string, hari: string, kode_jam: string, ruang: string}> $krs
     * @return array{items: array<int, array{kelas_key: string, kode_matkul: string, kelas: string, matkul_id: int, dosen_id: int, hari: string, jam_id: int, ruangan_id: int, tipe_pertemuan: string}>, jam_created: int, ruangan_created: int}
     */
    private function resolveMasters(array $krs, Prodi $prodi): array
    {
        $matakuliah = Matakuliah::query()
            ->where('prodi_id', $prodi->id)
            ->whereIn('kode_matkul', array_column($krs, 'kode_matkul'))
            ->get()
            ->keyBy('kode_matkul');
        $dosen = User::query()
            ->where('role', 'dosen')
            ->whereIn('nidn', array_column($krs, 'nidn'))
            ->get()
            ->keyBy('nidn');
        $errors = [];

        foreach ($krs as $item) {
            $matkul = $matakuliah->get($item['kode_matkul']);
            $dosenItem = $dosen->get($item['nidn']);

            if ($matkul === null) {
                $errors[] = "Matakuliah {$item['kode_matkul']}";
            }
            if ($dosenItem === null) {
                $errors[] = "Dosen {$item['nidn']}";
            }
        }

        if ($errors !== []) {
            throw new RuntimeException('Master data belum tersedia: '.implode(', ', array_values(array_unique($errors))).'.');
        }

        $jam = Jam::query()
            ->whereIn('kode_jam', array_column($krs, 'kode_jam'))
            ->get()
            ->keyBy('kode_jam');
        $ruangan = Ruangan::query()
            ->whereIn('nama_ruang', array_column($krs, 'ruang'))
            ->get()
            ->keyBy('nama_ruang');
        $jamCreated = 0;
        $ruanganCreated = 0;
        $resolved = [];

        foreach ($krs as $item) {
            $matkul = $matakuliah->get($item['kode_matkul']);
            $dosenItem = $dosen->get($item['nidn']);
            $jamItem = $jam->get($item['kode_jam']);
            $ruanganItem = $ruangan->get($item['ruang']);

            if ($jamItem === null) {
                $jamItem = Jam::query()->firstOrCreate(
                    ['kode_jam' => $item['kode_jam']],
                    ['jam_mulai' => '08:00:00', 'jam_selesai' => '09:00:00'],
                );
                $jamCreated += $jamItem->wasRecentlyCreated ? 1 : 0;
                $jam->put($item['kode_jam'], $jamItem);
            }

            if ($ruanganItem === null) {
                $ruanganItem = Ruangan::query()->firstOrCreate(
                    ['nama_ruang' => $item['ruang']],
                    [
                        'latitude' => '3.5444681876384814',
                        'longitude' => '98.62166011669878',
                    ],
                );
                $ruanganCreated += $ruanganItem->wasRecentlyCreated ? 1 : 0;
                $ruangan->put($item['ruang'], $ruanganItem);
            }

            $resolved[] = [
                'kelas_key' => implode('|', [$item['kode_matkul'], $item['kelas']]),
                'kode_matkul' => $item['kode_matkul'],
                'kelas' => $item['kelas'],
                'matkul_id' => $matkul->id,
                'dosen_id' => $dosenItem->id,
                'hari' => $item['hari'],
                'jam_id' => $jamItem->id,
                'ruangan_id' => $ruanganItem->id,
                'tipe_pertemuan' => (int) $matkul->sks_prak > 0 && (int) $matkul->sks_teori === 0
                    ? 'praktek'
                    : 'teori',
            ];
        }

        return [
            'items' => $resolved,
            'jam_created' => $jamCreated,
            'ruangan_created' => $ruanganCreated,
        ];
    }
}
