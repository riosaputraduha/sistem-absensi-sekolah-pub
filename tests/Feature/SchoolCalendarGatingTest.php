<?php

namespace Tests\Feature;

use App\Models\AcademicCalendar;
use App\Models\Pengaturan;
use App\Models\Teacher;
use App\Models\TahunAjaran;
use App\Models\TeacherAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * AcademicCalendar Stage A — gating check-in harian guru.
 *
 * Aturan yang diuji:
 * - Minggu (ISO 7) → non-aktif otomatis, ditolak.
 * - Senin–Sabtu → aktif default, diterima.
 * - AcademicCalendar tipe 'libur' yang mencakup tanggal → non-aktif, ditolak.
 * - AcademicCalendar tipe 'ujian' atau 'kegiatan' → tetap aktif, diterima.
 *
 * Tanggal uji memakai 2027 (jauh di luar jangkauan seeder ~60 hari ke belakang).
 * Hari-hari yang dipakai (2027-01-01 = Jumat):
 *   2027-01-03 = Minggu | 2027-01-09 = Sabtu | 2027-01-11 = Senin
 *   2027-01-12 = Selasa | 2027-01-13 = Rabu
 *
 * Pakai DatabaseTransactions agar auto-rollback tanpa migrate.
 */
class SchoolCalendarGatingTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    private function guruWithTeacher(): array
    {
        $guru = User::where('role', 'guru')->firstOrFail();

        $teacher = Teacher::where('user_id', $guru->id)->first();

        if (!$teacher) {
            $teacher = Teacher::create([
                'user_id' => $guru->id,
                'nip' => 'TST' . $guru->id . 'NIP',
                'nama' => $guru->name,
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1990-01-01',
                'tempat_lahir' => 'Test',
                'alamat' => 'Test',
            ]);
        }

        return [$guru, $teacher];
    }

    private function ensurePengaturan(): void
    {
        if (!Pengaturan::first()) {
            Pengaturan::create([
                'nama_sekolah' => 'Sekolah Test',
                'jam_masuk' => '07:00:00',
                'jam_pulang' => '13:00:00',
            ]);
        }
    }

    private function tahunAjaran(): TahunAjaran
    {
        return TahunAjaran::first() ?? TahunAjaran::create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 1,
        ]);
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * 2027-01-03 = Minggu — check-in harus ditolak (error) tanpa membuat record.
     */
    public function test_checkin_hari_minggu_ditolak(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-03 07:00:00', 'Asia/Jakarta'));
        $this->ensurePengaturan();
        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2027-01-03',
        ]);
    }

    /**
     * 2027-01-09 = Sabtu — check-in harus diterima (Senin–Sabtu aktif default).
     */
    public function test_checkin_hari_sabtu_diterima(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-09 07:00:00', 'Asia/Jakarta'));
        $this->ensurePengaturan();
        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2027-01-09',
        ]);
    }

    /**
     * 2027-01-11 = Senin, ditandai libur di AcademicCalendar — harus ditolak.
     */
    public function test_checkin_tanggal_libur_akademik_ditolak(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-11 07:00:00', 'Asia/Jakarta'));
        $this->ensurePengaturan();

        AcademicCalendar::create([
            'tahun_ajaran_id' => $this->tahunAjaran()->id,
            'nama_event' => 'Libur Nasional Test',
            'tipe' => 'libur',
            'tanggal_mulai' => '2027-01-11',
            'tanggal_selesai' => '2027-01-11',
        ]);

        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2027-01-11',
        ]);
    }

    /**
     * 2027-01-12 = Selasa, ada event ujian di AcademicCalendar — tetap aktif, diterima.
     */
    public function test_checkin_tanggal_ujian_akademik_diterima(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-12 07:00:00', 'Asia/Jakarta'));
        $this->ensurePengaturan();

        AcademicCalendar::create([
            'tahun_ajaran_id' => $this->tahunAjaran()->id,
            'nama_event' => 'UAS Semester 1 Test',
            'tipe' => 'ujian',
            'tanggal_mulai' => '2027-01-12',
            'tanggal_selesai' => '2027-01-12',
        ]);

        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2027-01-12',
        ]);
    }

    /**
     * 2027-01-13 = Rabu, ada event kegiatan di AcademicCalendar — tetap aktif, diterima.
     */
    public function test_checkin_tanggal_kegiatan_akademik_diterima(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-13 07:00:00', 'Asia/Jakarta'));
        $this->ensurePengaturan();

        AcademicCalendar::create([
            'tahun_ajaran_id' => $this->tahunAjaran()->id,
            'nama_event' => 'Class Meeting Test',
            'tipe' => 'kegiatan',
            'tanggal_mulai' => '2027-01-13',
            'tanggal_selesai' => '2027-01-13',
        ]);

        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2027-01-13',
        ]);
    }
}
