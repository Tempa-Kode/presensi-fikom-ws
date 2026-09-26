<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('matakuliah', function (Blueprint $table) {
            $table->dropUnique('matakuliah_kode_matkul_unique');
            $table->foreignId('prodi_id')->nullable()->after('id')->constrained('prodi')->nullOnDelete();
            $table->unique(['prodi_id', 'kode_matkul']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('matakuliah', function (Blueprint $table) {
            $table->dropUnique('matakuliah_prodi_id_kode_matkul_unique');
            $table->dropForeign(['prodi_id']);
            $table->dropColumn('prodi_id');
            $table->unique('kode_matkul');
        });
    }
};
