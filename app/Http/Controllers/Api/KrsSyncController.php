<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KrsSyncStatus;
use App\Models\Setting;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\Siak\KrsSyncService;
use Illuminate\Http\Request;
use RuntimeException;

class KrsSyncController extends Controller
{
    public function status(Request $request)
    {
        /** @var User $mahasiswa */
        $mahasiswa = $request->user();

        if ($mahasiswa->role !== 'mahasiswa') {
            return response()->json([
                'status' => false,
                'message' => 'Endpoint status KRS hanya dapat diakses oleh Mahasiswa.',
            ], 403);
        }

        $tahunAkademik = TahunAkademik::query()->find(Setting::activeTahunAkademikId());

        if ($tahunAkademik === null || $tahunAkademik->kode === null) {
            return response()->json([
                'status' => false,
                'message' => 'Tahun Akademik aktif belum diatur.',
            ], 422);
        }

        $syncStatus = KrsSyncStatus::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('tahun_akademik_id', $tahunAkademik->id)
            ->first();

        return response()->json([
            'status' => true,
            'data' => [
                'is_synced' => $syncStatus !== null,
                'synced_at' => $syncStatus?->synced_at?->toIso8601String(),
                'tahun_akademik' => [
                    'id' => $tahunAkademik->id,
                    'kode' => $tahunAkademik->kode,
                    'nama_tahun' => $tahunAkademik->nama_tahun,
                ],
            ],
        ]);
    }

    public function __invoke(Request $request, KrsSyncService $krsSyncService)
    {
        /** @var User $mahasiswa */
        $mahasiswa = $request->user();

        try {
            $result = $krsSyncService->sync($mahasiswa);

            return response()->json([
                'status' => true,
                'message' => 'KRS berhasil disinkronkan.',
                'data' => $result,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 422);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Sinkronisasi KRS gagal. Silakan coba kembali.',
            ], 500);
        }
    }
}
