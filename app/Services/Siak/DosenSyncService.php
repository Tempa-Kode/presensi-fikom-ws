<?php

namespace App\Services\Siak;

use App\Models\Prodi;
use App\Models\Fakultas;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DosenSyncService
{
    public function __construct(private readonly SiakApiClient $siakApiClient) {}

    /** @return array<int, array{nidn: string, nama: string, email: string|null, prodi_id: int|null}> */
    public function prepare(Fakultas $fakultas): array
    {
        $response = $this->siakApiClient->get('/dosen', ['kd_fakultas' => $fakultas->kode_fakultas]);

        if (($response['status'] ?? null) !== 'success' || ! is_array($response['data'] ?? null)) {
            throw new RuntimeException('Respons data Dosen dari SIAK tidak valid.');
        }

        $dosenAktif = $this->safeEmails($this->activeDosen($response['data']));
        $prodiIds = $this->prodiIds($dosenAktif, $fakultas);

        return array_map(fn (array $dosen): array => [
            'nidn' => $dosen['nidn'],
            'nama' => $dosen['nama'],
            'email' => $dosen['email'],
            'prodi_id' => $dosen['kode_prodi'] === '' ? null : $prodiIds[$dosen['kode_prodi']],
        ], $dosenAktif);
    }

    /**
     * @param array<int, array{nidn: string, nama: string, email: string|null, prodi_id: int|null}> $dosen
     * @return array{created: int, updated: int}
     */
    public function syncChunk(array $dosen): array
    {
        return DB::transaction(function () use ($dosen): array {
            $created = 0;
            $updated = 0;

            foreach ($dosen as $dosen) {
                $user = User::query()->firstOrNew(['nidn' => $dosen['nidn']]);
                $isNew = ! $user->exists;

                $user->fill([
                    'nama' => $dosen['nama'],
                    'email' => $dosen['email'],
                    'prodi_id' => $dosen['prodi_id'],
                    'role' => 'dosen',
                ]);

                if ($isNew) {
                    $user->password = bcrypt($dosen['nidn']);
                }

                $user->save();
                $isNew ? $created++ : $updated++;
            }

            return compact('created', 'updated');
        });
    }

    /**
     * @param array<int, mixed> $data
     * @return array<int, array{nidn: string, nama: string, email: string|null, kode_prodi: string}>
     */
    private function activeDosen(array $data): array
    {
        $dosenAktif = [];
        $nidnDosen = [];

        foreach ($data as $index => $item) {
            if (! is_array($item) || ($item['status'] ?? null) !== 'A') {
                continue;
            }

            $nidn = trim((string) ($item['nidn'] ?? ''));
            $nama = trim((string) ($item['nmdos'] ?? ''));
            $email = trim((string) ($item['email'] ?? ''));
            $kodeProdi = trim((string) ($item['kd_prodi'] ?? ''));

            if ($nidn === '' || $nama === '' || mb_strlen($nidn) > 20 || mb_strlen($nama) > 100) {
                throw new RuntimeException(sprintf('Data Dosen aktif SIAK pada urutan %d tidak valid.', $index + 1));
            }

            if (isset($nidnDosen[$nidn])) {
                throw new RuntimeException(sprintf('NIDN SIAK %s muncul lebih dari satu kali.', $nidn));
            }

            if ($kodeProdi !== '' && mb_strlen($kodeProdi) > 10) {
                throw new RuntimeException(sprintf('Kode Prodi Dosen SIAK pada urutan %d tidak valid.', $index + 1));
            }

            if ($email === '' || $email === '-') {
                $email = null;
            } elseif (mb_strlen($email) > 50) {
                throw new RuntimeException(sprintf('Email Dosen SIAK pada urutan %d terlalu panjang.', $index + 1));
            }

            $nidnDosen[$nidn] = true;
            $dosenAktif[] = compact('nidn', 'nama', 'email', 'kodeProdi');
        }

        return array_map(
            fn (array $dosen): array => [
                'nidn' => $dosen['nidn'],
                'nama' => $dosen['nama'],
                'email' => $dosen['email'],
                'kode_prodi' => $dosen['kodeProdi'],
            ],
            $dosenAktif,
        );
    }

    /**
     * @param array<int, array{nidn: string, nama: string, email: string|null, kode_prodi: string}> $dosenAktif
     * @return array<string, int>
     */
    private function prodiIds(array $dosenAktif, Fakultas $fakultas): array
    {
        $kodeProdi = array_values(array_unique(array_filter(array_column($dosenAktif, 'kode_prodi'))));
        $prodiIds = Prodi::query()
            ->where('fakultas_id', $fakultas->id)
            ->whereIn('kode_prodi', $kodeProdi)
            ->pluck('id', 'kode_prodi')
            ->all();
        $tidakDitemukan = array_values(array_diff($kodeProdi, array_keys($prodiIds)));

        if ($tidakDitemukan !== []) {
            throw new RuntimeException('Prodi Fakultas '.$fakultas->kode_fakultas.' belum tersinkron: '.implode(', ', $tidakDitemukan).'.');
        }

        return $prodiIds;
    }

    /**
     * @param array<int, array{nidn: string, nama: string, email: string|null, kode_prodi: string}> $dosen
     * @return array<int, array{nidn: string, nama: string, email: string|null, kode_prodi: string}>
     */
    private function safeEmails(array $dosen): array
    {
        $emails = array_values(array_filter(array_column($dosen, 'email')));
        $emailCount = array_count_values($emails);
        $emailPemilik = User::query()
            ->whereIn('email', array_keys($emailCount))
            ->get(['nidn', 'email'])
            ->groupBy('email');

        foreach ($dosen as &$item) {
            $email = $item['email'];

            if ($email === null || $emailCount[$email] > 1) {
                $item['email'] = null;
                continue;
            }

            $pemilikLain = $emailPemilik->get($email, collect())
                ->contains(fn (User $user): bool => $user->nidn !== $item['nidn']);

            if ($pemilikLain) {
                $item['email'] = null;
            }
        }
        unset($item);

        return $dosen;
    }
}
