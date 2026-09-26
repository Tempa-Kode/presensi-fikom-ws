<?php

namespace App\Services\Siak;

use App\Models\Matakuliah;
use App\Models\Prodi;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MatakuliahSyncService
{
    public function __construct(private readonly SiakApiClient $siakApiClient) {}

    /**
     * @return array{created: int, updated: int}
     */
    public function sync(Prodi $prodi): array
    {
        $response = $this->siakApiClient->get('/matakuliah', ['kd_prodi' => $prodi->kode_prodi]);

        if (($response['status'] ?? null) !== 'success' || ! is_array($response['data'] ?? null)) {
            throw new RuntimeException('Respons data Matakuliah dari SIAK tidak valid.');
        }

        $matakuliah = $this->mapMatakuliah($response['data'], $prodi->kode_prodi);

        return DB::transaction(function () use ($matakuliah, $prodi): array {
            $created = 0;
            $updated = 0;

            foreach ($matakuliah as $item) {
                $model = Matakuliah::query()->updateOrCreate(
                    ['prodi_id' => $prodi->id, 'kode_matkul' => $item['kode_matkul']],
                    [
                        'nama_matkul' => $item['nama_matkul'],
                        'sks' => $item['sks'],
                        'semester' => $item['semester'],
                    ],
                );

                $model->wasRecentlyCreated ? $created++ : $updated++;
            }

            return compact('created', 'updated');
        });
    }

    /**
     * @param array<int, mixed> $data
     * @return array<int, array{kode_matkul: string, nama_matkul: string, sks: int, semester: int}>
     */
    private function mapMatakuliah(array $data, string $kodeProdi): array
    {
        $matakuliah = [];
        $kodeMatakuliah = [];

        foreach ($data as $index => $item) {
            if (! is_array($item)) {
                throw new RuntimeException(sprintf('Data Matakuliah SIAK pada urutan %d tidak valid.', $index + 1));
            }

            $kode = trim((string) ($item['kd_matkul'] ?? ''));
            $nama = trim((string) ($item['nm_matkul'] ?? ''));
            $sks = $item['total_sks'] ?? null;
            $semester = $item['semester'] ?? null;

            if (
                $kode === '' || $nama === '' || (string) ($item['kd_prodi'] ?? '') !== $kodeProdi
                || mb_strlen($kode) > 20 || mb_strlen($nama) > 50
                || filter_var($sks, FILTER_VALIDATE_INT) === false || filter_var($semester, FILTER_VALIDATE_INT) === false
            ) {
                throw new RuntimeException(sprintf('Data Matakuliah SIAK pada urutan %d tidak valid.', $index + 1));
            }

            if (isset($kodeMatakuliah[$kode])) {
                throw new RuntimeException(sprintf('Kode Matakuliah SIAK %s muncul lebih dari satu kali.', $kode));
            }

            $kodeMatakuliah[$kode] = true;
            $matakuliah[] = [
                'kode_matkul' => $kode,
                'nama_matkul' => $nama,
                'sks' => (int) $sks,
                'semester' => (int) $semester,
            ];
        }

        return $matakuliah;
    }
}
