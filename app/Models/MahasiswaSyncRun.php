<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MahasiswaSyncRun extends Model
{
    protected $fillable = [
        'prodi_id',
        'total',
        'processed',
        'created',
        'updated',
        'status',
        'error_message',
    ];

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }
}
