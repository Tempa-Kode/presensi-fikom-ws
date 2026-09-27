<?php

namespace App\Jobs;

use App\Models\DosenSyncRun;
use App\Services\Siak\DosenSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Throwable;

class SyncDosenChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;

    public int $tries = 1;

    /** @param array<int, array{nidn: string, nama: string, email: string|null, prodi_id: int|null}> $dosen */
    public function __construct(
        public readonly int $syncRunId,
        public readonly array $dosen,
    ) {}

    public function handle(DosenSyncService $dosenSyncService): void
    {
        $syncRun = DosenSyncRun::query()->find($this->syncRunId);

        if ($syncRun === null || in_array($syncRun->status, ['completed', 'failed'], true)) {
            return;
        }

        if ($syncRun->status === 'queued') {
            $syncRun->update(['status' => 'running']);
        }

        $result = $dosenSyncService->syncChunk($this->dosen);
        $syncRun->increment('processed', count($this->dosen));
        $syncRun->increment('created', $result['created']);
        $syncRun->increment('updated', $result['updated']);
        $syncRun->refresh();

        if ($syncRun->processed >= $syncRun->total) {
            $syncRun->update(['status' => 'completed']);
        }
    }

    public function failed(Throwable $exception): void
    {
        DosenSyncRun::query()->whereKey($this->syncRunId)->update([
            'status' => 'failed',
            'error_message' => Str::limit($exception->getMessage(), 1000),
        ]);
    }
}
