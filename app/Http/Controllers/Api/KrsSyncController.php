<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Siak\KrsSyncService;
use Illuminate\Http\Request;
use RuntimeException;

class KrsSyncController extends Controller
{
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
