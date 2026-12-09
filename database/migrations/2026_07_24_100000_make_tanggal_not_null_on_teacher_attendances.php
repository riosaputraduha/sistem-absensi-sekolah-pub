<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jadikan teacher_attendances.tanggal NOT NULL.
     *
     * Prasyarat: semua write path aktif (checkInHarian guru, Admin store/update,
     * DemoSchoolSeeder) sudah mengisi tanggal; migration normalisasi 1E memasang
     * unique (teacher_id, tanggal). Kolom tanggal dibiarkan nullable dulu karena
     * dahulu Admin controller sempat insert tanggal=NULL — itu sudah diperbaiki.
     *
     * Guard: hitung ulang baris tanggal=NULL sebelum ALTER. Bila > 0, abort —
     * ini mencegah silent coercion ke '0000-00-00' pada MySQL/MariaDB dengan
     * sql_mode non-strict, dan melindungi environment lain (mesin teammate,
     * DB fresh) yang datanya mungkin berbeda dari lokal.
     *
     * Unique index (teacher_id, tanggal) TIDAK perlu di-drop: MySQL/MariaDB
     * mengizinkan MODIFY kolom terindeks menjadi NOT NULL selama tak ada NULL.
     */
    public function up(): void
    {
        $nullCount = DB::table('teacher_attendances')->whereNull('tanggal')->count();

        if ($nullCount > 0) {
            throw new RuntimeException(
                "Aborting: {$nullCount} baris teacher_attendances masih tanggal=NULL. "
                . 'Backfill (UPDATE ... SET tanggal = DATE(check_in_time)) atau hapus '
                . 'baris tersebut lebih dulu sebelum menjadikan kolom NOT NULL.'
            );
        }

        Schema::table('teacher_attendances', function (Blueprint $table) {
            $table->date('tanggal')->nullable(false)->change();
        });
    }

    /**
     * Kembalikan tanggal menjadi nullable. Tidak ada kehilangan data:
     * hanya melebarkan kembali constraint kolom; unique index tetap.
     */
    public function down(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            $table->date('tanggal')->nullable()->change();
        });
    }
};
