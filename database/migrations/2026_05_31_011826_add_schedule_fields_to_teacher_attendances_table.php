<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('teacher_attendances', 'jadwal_id')) {
                $table->foreignId('jadwal_id')
                    ->nullable()
                    ->after('teacher_id')
                    ->constrained('jadwals')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('teacher_attendances', 'kelas_id')) {
                $table->foreignId('kelas_id')
                    ->nullable()
                    ->after('jadwal_id')
                    ->constrained('kelas')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('teacher_attendances', 'tanggal')) {
                $table->date('tanggal')
                    ->nullable()
                    ->after('kelas_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('jadwal_id');
            $table->dropConstrainedForeignId('kelas_id');
            $table->dropColumn('tanggal');
        });
    }
};