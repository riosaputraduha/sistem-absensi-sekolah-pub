<?php

namespace App\Support;

use App\Models\AcademicCalendar;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class SchoolCalendar
{
    /**
     * Tentukan apakah tanggal adalah hari aktif sekolah.
     *
     * Aturan MVP:
     * - Minggu (ISO weekday 7) = non-aktif otomatis.
     * - Senin–Sabtu = aktif default.
     * - AcademicCalendar bertipe 'libur' yang mencakup tanggal → non-aktif.
     * - AcademicCalendar bertipe 'ujian' atau 'kegiatan' → tetap aktif (tidak memblokir).
     * - Jika tabel academic_calendars kosong, fallback ke Senin–Sabtu aktif.
     */
    public static function isActiveDay(Carbon $date): bool
    {
        // Minggu = non-aktif otomatis (dayOfWeekIso: 1=Senin … 7=Minggu)
        if ($date->dayOfWeekIso === 7) {
            return false;
        }

        // Senin–Sabtu aktif default; non-aktif hanya bila ada event libur yang mencakup tanggal ini.
        return !AcademicCalendar::where('tipe', 'libur')
            ->where('tanggal_mulai', '<=', $date->toDateString())
            ->where('tanggal_selesai', '>=', $date->toDateString())
            ->exists();
    }

    /**
     * Kembalikan daftar tanggal (Y-m-d) libur dalam periode [$start, $end].
     *
     * Semua event AcademicCalendar bertipe 'libur' yang overlap dengan periode
     * diambil dalam satu query, lalu tiap event di-expand menjadi tanggal
     * individual (diclamped ke batas periode). Hasilnya dimaksudkan untuk
     * diteruskan ke metode-metode yang menghitung penyebut hari kerja,
     * menghindari query-per-tanggal (N+1).
     *
     * Catatan: Sunday (ISO 7) TIDAK disertakan — Sunday sudah dikecualikan
     * secara implisit oleh pengecekan `jadwals.hari` (tidak ada jadwal Minggu)
     * maupun oleh `isActiveDay()`. Metode ini hanya menangani libur eksplisit.
     *
     * @return string[]  Array tanggal dalam format 'Y-m-d', unik, tidak terurut.
     */
    public static function liburDatesInPeriod(Carbon $start, Carbon $end): array
    {
        $events = AcademicCalendar::where('tipe', 'libur')
            ->where('tanggal_mulai', '<=', $end->toDateString())
            ->where('tanggal_selesai', '>=', $start->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        if ($events->isEmpty()) {
            return [];
        }

        $dates = [];

        foreach ($events as $event) {
            // Clamp event range to the requested period to avoid out-of-range dates.
            $effectiveStart = max($start->toDateString(), $event->tanggal_mulai->toDateString());
            $effectiveEnd   = min($end->toDateString(), $event->tanggal_selesai->toDateString());

            foreach (CarbonPeriod::create($effectiveStart, $effectiveEnd) as $date) {
                $dates[] = $date->toDateString();
            }
        }

        return array_values(array_unique($dates));
    }

    /**
     * Kembalikan daftar tanggal (Y-m-d) yang TIDAK aktif dalam periode [$start, $end].
     *
     * Non-aktif = Minggu (ISO 7) ATAU AcademicCalendar bertipe 'libur'.
     * Sabtu, ujian, dan kegiatan tetap aktif — tidak dimasukkan.
     *
     * Implementasi:
     * 1. Iterate semua hari dalam periode via CarbonPeriod untuk menemukan Minggu.
     * 2. Panggil liburDatesInPeriod() — 1 DB query — untuk libur eksplisit.
     * 3. Gabung + deduplikasi, lalu return.
     *
     * Dirancang untuk whereNotIn('tanggal', $inactive) di query absensi siswa,
     * menghindari N+1 tanpa memerlukan JOIN atau subquery.
     *
     * @return string[]  Array tanggal dalam format 'Y-m-d', unik.
     */
    public static function inactiveDatesInPeriod(Carbon $start, Carbon $end): array
    {
        $inactive = [];

        // 1. Semua Minggu dalam periode (CarbonPeriod, tidak ada DB hit)
        foreach (CarbonPeriod::create($start->toDateString(), $end->toDateString()) as $date) {
            if ($date->dayOfWeekIso === 7) {
                $inactive[] = $date->toDateString();
            }
        }

        // 2. Libur eksplisit dari AcademicCalendar (1 query)
        $libur = self::liburDatesInPeriod($start, $end);

        return array_values(array_unique(array_merge($inactive, $libur)));
    }

    /**
     * Kembalikan pesan penolakan yang sesuai untuk hari non-aktif.
     */
    public static function inactiveDayMessage(Carbon $date): string
    {
        if ($date->dayOfWeekIso === 7) {
            return 'Check-in tidak tersedia pada hari Minggu.';
        }

        return 'Check-in tidak tersedia karena hari ini adalah hari libur sekolah.';
    }
}
