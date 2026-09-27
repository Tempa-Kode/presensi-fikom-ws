<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('krs_sync_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->cascadeOnDelete();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'tahun_akademik_id'], 'krs_sync_status_mahasiswa_tahun_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('krs_sync_statuses');
    }
};
