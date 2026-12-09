<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Normalisasi data lama teacher_attendances (model per-sesi) ke model harian
     * dan pasang unique constraint (teacher_id, tanggal).
     *
     * Untuk setiap grup (teacher_id, tanggal) dengan >1 baris:
     * - Survivor = baris dengan check_in_time paling awal (tie-break: id terkecil).
     * - check_out_time survivor diisi MAX(check_out_time) dari seluruh grup.
     * - status/is_late dihitung ulang dari Pengaturan.jam_masuk, HANYA jika status
     *   survivor semula hadir/terlambat. izin/sakit/alpha dipertahankan apa adanya.
     * - jadwal_id & kelas_id survivor diset null (model harian).
     * - keterangan lama survivor dipertahankan (append), diberi flag jejak audit.
     * - Baris lain dalam grup dihapus.
     *
     * tanggal TIDAK dijadikan NOT NULL di migration ini (masih ada insert tanggal=NULL
     * dari Admin controller). Unique index MySQL mengizinkan banyak NULL sekaligus.
     */
    public function up(): void
    {
        DB::transaction(function () {
            $jamMasuk = DB::table('pengaturan')->value('jam_masuk') ?: '07:00:00';

            $duplicateGroups = DB::table('teacher_attendances')
                ->select('teacher_id', 'tanggal')
                ->whereNotNull('tanggal')
                ->groupBy('teacher_id', 'tanggal')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicateGroups as $group) {
                $rows = DB::table('teacher_attendances')
                    ->where('teacher_id', $group->teacher_id)
                    ->where('tanggal', $group->tanggal)
                    ->orderBy('check_in_time')
                    ->orderBy('id')
                    ->get();

                $survivor = $rows->first();
                $others = $rows->slice(1)->pluck('id');

                $checkOutMax = $rows->pluck('check_out_time')
                    ->filter()
                    ->map(fn ($t) => Carbon::parse($t))
                    ->max();

                $status = $survivor->status;
                $isLate = false;

                if (in_array($survivor->status, ['hadir', 'terlambat'], true) && $survivor->check_in_time) {
                    $tanggalStr = Carbon::parse($survivor->tanggal)->toDateString();
                    $batasHadir = Carbon::parse($tanggalStr . ' ' . $jamMasuk, 'Asia/Jakarta');
                    $checkIn = Carbon::parse($survivor->check_in_time, 'Asia/Jakarta');

                    $isLate = $checkIn->gt($batasHadir);
                    $status = $isLate ? 'terlambat' : 'hadir';
                }

                $flag = '[Konsolidasi otomatis dari data per-sesi lama pada ' . now()->toDateTimeString() . ']';
                $keterangan = $survivor->keterangan
                    ? $survivor->keterangan . ' ' . $flag
                    : $flag;

                DB::table('teacher_attendances')
                    ->where('id', $survivor->id)
                    ->update([
                        'jadwal_id' => null,
                        'kelas_id' => null,
                        'check_out_time' => $checkOutMax,
                        'status' => $status,
                        'is_late' => $isLate,
                        'keterangan' => $keterangan,
                        'updated_at' => now(),
                    ]);

                if ($others->isNotEmpty()) {
                    DB::table('teacher_attendances')->whereIn('id', $others)->delete();
                }
            }
        });

        Schema::table('teacher_attendances', function (Blueprint $table) {
            $table->unique(['teacher_id', 'tanggal'], 'teacher_attendances_teacher_id_tanggal_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * CATATAN: baris yang dihapus saat konsolidasi TIDAK dapat dikembalikan oleh down().
     * Bila perlu mengembalikan data asli, restore dari
     * backups/teacher_attendances_20260723_pre_normalize.sql secara manual.
     */
    public function down(): void
    {
        Schema::table('teacher_attendances', function (Blueprint $table) {
            $table->dropUnique('teacher_attendances_teacher_id_tanggal_unique');
        });
    }
};
