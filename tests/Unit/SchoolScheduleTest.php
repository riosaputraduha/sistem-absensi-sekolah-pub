<?php

namespace Tests\Unit;

use App\Models\Jadwal;
use App\Support\SchoolSchedule;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * Unit test helper SchoolSchedule::isActive (Milestone 2 — unifikasi "jadwal aktif").
 *
 * Aturan kanonik yang diuji:
 * - Jendela waktu inklusif (jam_mulai <= now <= jam_selesai), tanpa toleransi.
 * - Hari cocok via peta hardcoded dayOfWeekIso → nama hari Indonesia.
 *
 * Tanggal acuan (2027):
 *   2027-01-11 = Senin | 2027-01-12 = Selasa
 *
 * Murni in-memory: Jadwal dibuat via mass-assignment tanpa DB, waktu diinjeksi
 * lewat parameter $now — tidak perlu Carbon::setTestNow maupun transaksi DB.
 */
class SchoolScheduleTest extends TestCase
{
    private function jadwalSenin(): Jadwal
    {
        return new Jadwal([
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
        ]);
    }

    private function at(string $datetime): Carbon
    {
        return Carbon::parse($datetime, 'Asia/Jakarta');
    }

    public function test_tepat_jam_mulai_aktif(): void
    {
        $this->assertTrue(
            SchoolSchedule::isActive($this->jadwalSenin(), $this->at('2027-01-11 08:00:00'))
        );
    }

    public function test_tepat_jam_selesai_aktif(): void
    {
        $this->assertTrue(
            SchoolSchedule::isActive($this->jadwalSenin(), $this->at('2027-01-11 10:00:00'))
        );
    }

    public function test_satu_menit_sebelum_mulai_tidak_aktif(): void
    {
        $this->assertFalse(
            SchoolSchedule::isActive($this->jadwalSenin(), $this->at('2027-01-11 07:59:00'))
        );
    }

    public function test_satu_menit_setelah_selesai_tidak_aktif(): void
    {
        $this->assertFalse(
            SchoolSchedule::isActive($this->jadwalSenin(), $this->at('2027-01-11 10:01:00'))
        );
    }

    public function test_hari_salah_tidak_aktif(): void
    {
        // Selasa, berada di dalam jendela waktu tapi bukan hari jadwal (Senin).
        $this->assertFalse(
            SchoolSchedule::isActive($this->jadwalSenin(), $this->at('2027-01-12 09:00:00'))
        );
    }

    public function test_hari_dan_jam_benar_aktif(): void
    {
        $this->assertTrue(
            SchoolSchedule::isActive($this->jadwalSenin(), $this->at('2027-01-11 09:00:00'))
        );
    }
}
