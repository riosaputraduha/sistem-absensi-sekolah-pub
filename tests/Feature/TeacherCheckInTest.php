<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Tahap 1A — Check-in kerja harian guru (model harian, key teacher_id + tanggal).
 *
 * Memakai DatabaseTransactions (bukan RefreshDatabase) supaya tidak menjalankan
 * migrate dan semua data yang dibuat/diubah di sini otomatis rollback.
 *
 * Waktu dikunci via Carbon::setTestNow ke tanggal masa depan (2026-12-16) yang
 * pasti bersih dari data seeder demo (seeder hanya mengisi 60 hari ke belakang).
 */
class TeacherCheckInTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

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

    private function setJamMasuk(string $jamMasuk): void
    {
        $pengaturan = Pengaturan::first();

        if ($pengaturan) {
            $pengaturan->update(['jam_masuk' => $jamMasuk]);
        } else {
            Pengaturan::create([
                'nama_sekolah' => 'Sekolah Test',
                'jam_masuk' => $jamMasuk,
                'jam_pulang' => '13:00:00',
            ]);
        }
    }

    public function test_checkin_sebelum_jam_masuk_berstatus_hadir_dengan_jadwal_null(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 06:45:00', 'Asia/Jakarta'));
        $this->setJamMasuk('07:00:00');

        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'jadwal_id' => null,
            'kelas_id' => null,
            'tanggal' => '2026-12-16',
            'status' => 'hadir',
            'is_late' => false,
        ]);
    }

    public function test_checkin_setelah_jam_masuk_berstatus_terlambat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00:00', 'Asia/Jakarta'));
        $this->setJamMasuk('07:00:00');

        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-16',
            'status' => 'terlambat',
            'is_late' => true,
        ]);
    }

    public function test_checkin_kedua_di_hari_sama_idempotent_tidak_membuat_row_baru(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 06:45:00', 'Asia/Jakarta'));
        $this->setJamMasuk('07:00:00');

        [$guru, $teacher] = $this->guruWithTeacher();

        // Check-in pertama.
        $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'))
            ->assertSessionHas('success');

        // Check-in kedua (masih dalam window) tidak boleh membuat row baru.
        Carbon::setTestNow(Carbon::parse('2026-12-16 06:50:00', 'Asia/Jakarta'));

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));
        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('info');

        $count = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('tanggal', '2026-12-16')
            ->count();

        $this->assertSame(1, $count);
    }

    public function test_checkin_sebelum_window_ditolak(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 05:30:00', 'Asia/Jakarta'));
        $this->setJamMasuk('07:00:00');

        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-16',
        ]);
    }

    public function test_checkin_setelah_window_ditolak(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:30:00', 'Asia/Jakarta'));
        $this->setJamMasuk('07:00:00');

        [$guru, $teacher] = $this->guruWithTeacher();

        $response = $this->actingAs($guru)->post(route('guru.absensi.checkInHarian'));

        $response->assertRedirect(route('guru.dashboard'));
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-16',
        ]);
    }
}
