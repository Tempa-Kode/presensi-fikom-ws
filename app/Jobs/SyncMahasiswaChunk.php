<?php

namespace App\Jobs;

use App\Models\MahasiswaSyncRun;
use App\Services\Siak\MahasiswaSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

class SyncMahasiswaChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;

    public int $tries = 1;

    /**
     * @param array<int, array{npm: string, nama: string, email: string|null, stambuk: string}> $mahasiswa
     */
    public function __construct(
        public readonly int $syncRunId,
        public readonly array $mahasiswa,
    ) {}

    public function handle(MahasiswaSyncService $mahasiswaSyncService): void
    {
        $syncRun = MahasiswaSyncRun::query()->with('prodi')->find($this->syncRunId);

        if ($syncRun === null || in_array($syncRun->status, ['completed', 'failed'], true)) {
            return;
        }

        if ($syncRun->status === 'queued') {
            $syncRun->update(['status' => 'running']);
        }

        $result = $mahasiswaSyncService->syncChunk($syncRun->prodi, $this->mahasiswa);

        $syncRun->increment('processed', count($this->mahasiswa));
        $syncRun->increment('created', $result['created']);
        $syncRun->increment('updated', $result['updated']);
        $syncRun->refresh();

        if ($syncRun->processed >= $syncRun->total) {
            $syncRun->update(['status' => 'completed']);
        }
    }

    public function failed(Throwable $exception): void
    {
        MahasiswaSyncRun::query()
            ->whereKey($this->syncRunId)
            ->update([
                'status' => 'failed',
                'error_message' => Str::limit($exception->getMessage(), 1000),
            ]);
    }
}
