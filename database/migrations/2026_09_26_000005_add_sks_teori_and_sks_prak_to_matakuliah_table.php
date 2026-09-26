<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matakuliah', function (Blueprint $table) {
            $table->unsignedInteger('sks_teori')->default(0)->after('sks');
            $table->unsignedInteger('sks_prak')->default(0)->after('sks_teori');
        });
    }

    public function down(): void
    {
        Schema::table('matakuliah', function (Blueprint $table) {
            $table->dropColumn(['sks_teori', 'sks_prak']);
        });
    }
};
