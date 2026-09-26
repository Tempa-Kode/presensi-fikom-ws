<?php

namespace App\Services\Siak;

use App\Models\Prodi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MahasiswaSyncService
{
    public function __construct(private readonly SiakApiClient $siakApiClient) {}

    /**
     * Mengambil dan memvalidasi data sebelum dibagi menjadi job background.
     *
     * @return array<int, array{npm: string, nama: string, email: string|null, stambuk: string}>
     */
    public function prepare(Prodi $prodi): array
    {
        $response = $this->siakApiClient->get('/mahasiswa', ['kd_prodi' => $prodi->kode_prodi]);

        if (($response['status'] ?? null) !== 'success' || ! is_array($response['data'] ?? null)) {
            throw new RuntimeException('Respons data Mahasiswa dari SIAK tidak valid.');
        }

        return $this->safeEmails($this->activeMahasiswa($response['data'], $prodi->kode_prodi));
    }

    /**
     * @param array<int, array{npm: string, nama: string, email: string|null, stambuk: string}> $mahasiswa
     * @return array{created: int, updated: int}
     */
    public function syncChunk(Prodi $prodi, array $mahasiswa): array
    {
        return DB::transaction(function () use ($mahasiswa, $prodi): array {
            $created = 0;
            $updated = 0;

            foreach ($mahasiswa as $item) {
                $user = User::query()->firstOrNew(['npm' => $item['npm']]);
                $isNew = ! $user->exists;

                $user->fill([
                    'prodi_id' => $prodi->id,
                    'nama' => $item['nama'],
                    'email' => $item['email'],
                    'stambuk' => $item['stambuk'],
                    'role' => 'mahasiswa',
                ]);

                if ($isNew) {
                    $user->password = bcrypt($item['npm']);
                }

                $user->save();
                $isNew ? $created++ : $updated++;
            }

            return compact('created', 'updated');
        });
    }

    /**
     * @param array<int, mixed> $data
     * @return array<int, array{npm: string, nama: string, email: string|null, stambuk: string}>
     */
    private function activeMahasiswa(array $data, string $kodeProdi): array
    {
        $mahasiswaAktif = [];
        $npmMahasiswa = [];

        foreach ($data as $index => $item) {
            if (! is_array($item) || ($item['status_mahasiswa'] ?? null) !== 'Aktif') {
                continue;
            }

            $npm = trim((string) ($item['nim'] ?? ''));
            $nama = trim((string) ($item['nm_mhs'] ?? ''));
            $email = trim((string) ($item['email'] ?? ''));
            $stambuk = trim((string) ($item['angkatan'] ?? ''));

            if (
                $npm === '' || $nama === '' || $stambuk === '' || (string) ($item['kd_prodi'] ?? '') !== $kodeProdi
                || mb_strlen($npm) > 20 || mb_strlen($nama) > 100 || mb_strlen($stambuk) !== 4
            ) {
                throw new RuntimeException(sprintf('Data Mahasiswa aktif SIAK pada urutan %d tidak valid.', $index + 1));
            }

            if (isset($npmMahasiswa[$npm])) {
                throw new RuntimeException(sprintf('NPM SIAK %s muncul lebih dari satu kali.', $npm));
            }

            if ($email === '' || $email === '-' || mb_strlen($email) > 50) {
                $email = null;
            }

            $npmMahasiswa[$npm] = true;
            $mahasiswaAktif[] = compact('npm', 'nama', 'email', 'stambuk');
        }

        return $mahasiswaAktif;
    }

    /**
     * Menghindari pelanggaran unique constraint email tanpa mengubah email pengguna lain.
     *
     * @param array<int, array{npm: string, nama: string, email: string|null, stambuk: string}> $mahasiswa
     * @return array<int, array{npm: string, nama: string, email: string|null, stambuk: string}>
     */
    private function safeEmails(array $mahasiswa): array
    {
        $emails = array_values(array_filter(array_column($mahasiswa, 'email')));
        $emailCount = array_count_values($emails);
        $emailPemilik = User::query()
            ->whereIn('email', array_keys($emailCount))
            ->get(['npm', 'email'])
            ->groupBy('email');

        foreach ($mahasiswa as &$item) {
            $email = $item['email'];

            if ($email === null || $emailCount[$email] > 1) {
                $item['email'] = null;
                continue;
            }

            $pemilikLain = $emailPemilik->get($email, collect())
                ->contains(fn (User $user): bool => $user->npm !== $item['npm']);

            if ($pemilikLain) {
                $item['email'] = null;
            }
        }
        unset($item);

        return $mahasiswa;
    }
}
