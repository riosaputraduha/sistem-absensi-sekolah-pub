<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rentang tanggal aktif satu tahun ajaran (mis. 2026-07-13 s/d 2026-12-18).
     *
     * Tanpa kolom ini SPK tidak bisa membedakan hari sekolah dengan hari
     * kalender biasa: periode yang dipilih dihitung penuh dari tanggal 1
     * sampai akhir bulan, sehingga bulan sebelum tahun ajaran dimulai
     * (Juli 2026 dibuka 13 Juli) ikut menjadi penyebut C1/C3.
     *
     * Nullable agar baris lama tetap valid; baris tanpa tanggal diperlakukan
     * sebagai "rentang tidak diketahui" dan perilakunya sama seperti sebelum
     * migrasi ini ada.
     */
    public function up(): void
    {
        Schema::table('tahun_ajaran', function (Blueprint $table) {
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tahun_ajaran', function (Blueprint $table) {
            $table->dropColumn(['tanggal_mulai', 'tanggal_selesai']);
        });
    }
};
