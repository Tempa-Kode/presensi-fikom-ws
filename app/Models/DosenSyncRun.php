<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DosenSyncRun extends Model
{
    protected $fillable = [
        'fakultas_id',
        'total',
        'processed',
        'created',
        'updated',
        'status',
        'error_message',
    ];

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class);
    }
}
