<?php

namespace App\Services\Siak;

use App\Models\Prodi;
use App\Models\Fakultas;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProdiSyncService
{
    public function __construct(private readonly SiakApiClient $siakApiClient) {}

    /**
     * @return array{created: int, updated: int, skipped: int}
     */
    public function sync(): array
    {
        $response = $this->siakApiClient->get('/prodi', ['kd_fakultas' => '08']);

        if (($response['status'] ?? null) !== 'success' || ! is_array($response['data'] ?? null)) {
            throw new RuntimeException('Respons data Prodi dari SIAK tidak valid.');
        }

        $prodiAktif = $this->activeProdi($response['data']);
        $skipped = count($response['data']) - count($prodiAktif);

        return DB::transaction(function () use ($prodiAktif, $skipped): array {
            $fakultas = Fakultas::query()->where('kode_fakultas', '08')->first();

            if ($fakultas === null) {
                throw new RuntimeException('Fakultas dengan kode 08 belum disinkronkan. Sinkronkan Data Fakultas terlebih dahulu.');
            }

            $created = 0;
            $updated = 0;

            foreach ($prodiAktif as $prodi) {
                $model = Prodi::query()->updateOrCreate(
                    ['kode_prodi' => $prodi['kode_prodi']],
                    [
                        'fakultas_id' => $fakultas->id,
                        'nama_prodi' => $prodi['nama_prodi'],
                    ],
                );

                $model->wasRecentlyCreated ? $created++ : $updated++;
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * @param array<int, mixed> $data
     * @return array<int, array{kode_prodi: string, nama_prodi: string}>
     */
    private function activeProdi(array $data): array
    {
        $prodiAktif = [];
        $kodeProdi = [];

        foreach ($data as $index => $item) {
            if (! is_array($item) || ($item['status'] ?? null) !== 'A') {
                continue;
            }

            $kode = trim((string) ($item['kd_prodi'] ?? ''));
            $nama = trim((string) ($item['nm_prodi'] ?? ''));

            if ($kode === '' || $nama === '' || mb_strlen($kode) > 10 || mb_strlen($nama) > 255) {
                throw new RuntimeException(sprintf('Data Prodi aktif SIAK pada urutan %d tidak valid.', $index + 1));
            }

            if (isset($kodeProdi[$kode])) {
                throw new RuntimeException(sprintf('Kode Prodi SIAK %s muncul lebih dari satu kali.', $kode));
            }

            $kodeProdi[$kode] = true;
            $prodiAktif[] = ['kode_prodi' => $kode, 'nama_prodi' => $nama];
        }

        return $prodiAktif;
    }
}
