<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Matakuliah extends Model
{
    protected $table = 'matakuliah';

    protected $fillable = [
        'prodi_id',
        'kode_matkul',
        'nama_matkul',
        'sks',
        'sks_teori',
        'sks_prak',
        'semester',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'sks_teori' => 'integer',
            'sks_prak' => 'integer',
            'semester' => 'integer',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function kelas() : BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'matakuliah_kelas', 'matkul_id', 'kelas_id');
    }
}
