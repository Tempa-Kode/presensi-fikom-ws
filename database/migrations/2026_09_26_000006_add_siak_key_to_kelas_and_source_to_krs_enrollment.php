<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->string('siak_key', 64)->nullable()->unique()->after('kode_kelas');
        });

        Schema::table('kelas_matakuliah_mahasiswa', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('mahasiswa_id');
            $table->index(['mahasiswa_id', 'source'], 'kmm_mahasiswa_source_index');
        });
    }

    public function down(): void
    {
        Schema::table('kelas_matakuliah_mahasiswa', function (Blueprint $table) {
            $table->dropIndex('kmm_mahasiswa_source_index');
            $table->dropColumn('source');
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->dropUnique('kelas_siak_key_unique');
            $table->dropColumn('siak_key');
        });
    }
};
