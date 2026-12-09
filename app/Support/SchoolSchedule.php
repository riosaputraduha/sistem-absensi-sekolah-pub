<?php

namespace App\Support;

use App\Models\Jadwal;
use Carbon\Carbon;

class SchoolSchedule
{
    /**
     * Peta hari ISO (1=Senin … 7=Minggu) → nama hari Indonesia.
     *
     * Sengaja hardcoded (bukan Carbon translatedFormat('l')) agar deterministik
     * dan tidak bergantung pada locale runtime.
     */
    private const HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Apakah suatu jadwal sedang aktif pada waktu acuan tertentu.
     *
     * Aturan kanonik (mengikuti jalur tulis absensi siswa yang sudah ada):
     * - Zona waktu Asia/Jakarta.
     * - Hari cocok: nama hari (ISO) === $jadwal->hari (case-insensitive), via peta hardcoded.
     * - Jendela waktu inklusif: jam_mulai <= now <= jam_selesai.
     * - Tanpa toleransi -10/+15 menit.
     *
     * @param  Jadwal       $jadwal  Jadwal yang diperiksa (butuh atribut hari/jam_mulai/jam_selesai).
     * @param  Carbon|null  $now     Waktu acuan; default Carbon::now('Asia/Jakarta').
     */
    public static function isActive(Jadwal $jadwal, ?Carbon $now = null): bool
    {
        $now = $now
            ? $now->copy()->setTimezone('Asia/Jakarta')
            : Carbon::now('Asia/Jakarta');

        $hariIni = self::HARI[$now->dayOfWeekIso];

        if (strtolower($jadwal->hari) !== strtolower($hariIni)) {
            return false;
        }

        $tanggal = $now->toDateString();
        $jamMulai = Carbon::parse($tanggal . ' ' . $jadwal->jam_mulai, 'Asia/Jakarta');
        $jamSelesai = Carbon::parse($tanggal . ' ' . $jadwal->jam_selesai, 'Asia/Jakarta');

        return $now->betweenIncluded($jamMulai, $jamSelesai);
    }
}
