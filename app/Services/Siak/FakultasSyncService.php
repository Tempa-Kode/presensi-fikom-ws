<?php

namespace App\Services\Siak;

use App\Models\Fakultas;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FakultasSyncService
{
    public function __construct(private readonly SiakApiClient $siakApiClient) {}

    /**
     * @return array{created: int, updated: int}
     */
    public function sync(): array
    {
        $response = $this->siakApiClient->get('/fakultas');

        if (($response['status'] ?? null) !== 'success' || ! is_array($response['data'] ?? null)) {
            throw new RuntimeException('Respons data Fakultas dari SIAK tidak valid.');
        }

        $fakultas = $this->mapFakultas($response['data']);

        return DB::transaction(function () use ($fakultas): array {
            $created = 0;
            $updated = 0;

            foreach ($fakultas as $item) {
                $model = Fakultas::query()->updateOrCreate(
                    ['kode_fakultas' => $item['kode_fakultas']],
                    ['nama_fakultas' => $item['nama_fakultas']],
                );

                $model->wasRecentlyCreated ? $created++ : $updated++;
            }

            return compact('created', 'updated');
        });
    }

    /**
     * @param array<int, mixed> $data
     * @return array<int, array{kode_fakultas: string, nama_fakultas: string}>
     */
    private function mapFakultas(array $data): array
    {
        $fakultas = [];
        $kodeFakultas = [];

        foreach ($data as $index => $item) {
            if (! is_array($item)) {
                throw new RuntimeException(sprintf('Data Fakultas SIAK pada urutan %d tidak valid.', $index + 1));
            }

            $kode = trim((string) ($item['kode_fakultas'] ?? ''));
            $nama = trim((string) ($item['nama_fakultas'] ?? ''));

            if ($kode === '' || $nama === '' || mb_strlen($kode) > 10 || mb_strlen($nama) > 255) {
                throw new RuntimeException(sprintf('Data Fakultas SIAK pada urutan %d tidak valid.', $index + 1));
            }

            if (isset($kodeFakultas[$kode])) {
                throw new RuntimeException(sprintf('Kode Fakultas SIAK %s muncul lebih dari satu kali.', $kode));
            }

            $kodeFakultas[$kode] = true;
            $fakultas[] = ['kode_fakultas' => $kode, 'nama_fakultas' => $nama];
        }

        return $fakultas;
    }
}
