<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Tahap 1E lanjutan — selaraskan Admin\TeacherAttendanceController dengan model
 * check-in harian: tanggal wajib, is_late/status dari Pengaturan.jam_masuk
 * (bukan hardcode 08:00), dan validasi duplicate (teacher_id, tanggal).
 *
 * Memakai DatabaseTransactions (bukan RefreshDatabase) supaya tidak menjalankan
 * migrate dan semua data yang dibuat/diubah di sini otomatis rollback.
 */
class AdminTeacherAttendanceControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    private function makeTeacher(): Teacher
    {
        $guru = User::where('role', 'guru')->firstOrFail();

        return Teacher::create([
            'user_id' => $guru->id,
            'nip' => 'ATC' . uniqid(),
            'nama' => 'Guru Test Admin',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir' => 'Test',
            'alamat' => 'Test',
        ]);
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

    private function expectPdfView(string $view, string $fileName, callable $assertData): void
    {
        Pdf::shouldReceive('loadView')
            ->once()
            ->with($view, \Mockery::on(function (array $data) use ($assertData): bool {
                $assertData($data);

                return true;
            }))
            ->andReturnSelf();

        Pdf::shouldReceive('download')
            ->once()
            ->with($fileName)
            ->andReturn(response('PDF'));
    }

    public function test_admin_dapat_membuka_halaman_create_dan_edit(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        $attendance = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-01',
            'check_in_time' => '2026-12-01 06:45:00',
            'status' => 'hadir',
            'is_late' => false,
            'keterangan' => 'Seed test',
        ]);

        $this->actingAs($admin)
            ->get(route('teacher-attendance.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('teacher-attendance.edit', $attendance))
            ->assertOk();
    }

    public function test_store_menghitung_terlambat_dari_pengaturan_jam_masuk(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();
        $this->setJamMasuk('07:00:00');

        $response = $this->actingAs($admin)->post(route('teacher-attendance.store'), [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-02',
            'check_in_time' => '2026-12-02 08:00',
            'status' => 'hadir',
            'keterangan' => null,
        ]);

        $response->assertRedirect(route('teacher-attendance.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-02',
            'status' => 'terlambat',
            'is_late' => true,
        ]);
    }

    public function test_store_status_izin_mengabaikan_is_late(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();
        $this->setJamMasuk('07:00:00');

        $response = $this->actingAs($admin)->post(route('teacher-attendance.store'), [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-03',
            'check_in_time' => null,
            'status' => 'izin',
            'keterangan' => 'Sakit keluarga',
        ]);

        $response->assertRedirect(route('teacher-attendance.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-03',
            'status' => 'izin',
            'is_late' => false,
        ]);
    }

    public function test_store_ditolak_jika_teacher_id_dan_tanggal_sudah_ada(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-04',
            'check_in_time' => '2026-12-04 06:45:00',
            'status' => 'hadir',
            'is_late' => false,
            'keterangan' => 'Sudah ada',
        ]);

        $response = $this->actingAs($admin)->post(route('teacher-attendance.store'), [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-04',
            'check_in_time' => '2026-12-04 07:30',
            'status' => 'terlambat',
            'keterangan' => null,
        ]);

        $response->assertSessionHasErrors('tanggal');

        $this->assertSame(1, TeacherAttendance::where('teacher_id', $teacher->id)
            ->where('tanggal', '2026-12-04')
            ->count());
    }

    public function test_update_tidak_ditolak_oleh_dirinya_sendiri(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();
        $this->setJamMasuk('07:00:00');

        $attendance = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-05',
            'check_in_time' => '2026-12-05 06:45:00',
            'status' => 'hadir',
            'is_late' => false,
            'keterangan' => 'Awal',
        ]);

        $response = $this->actingAs($admin)->put(route('teacher-attendance.update', $attendance), [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-05',
            'check_in_time' => '2026-12-05 06:50',
            'status' => 'hadir',
            'keterangan' => 'Diperbarui',
        ]);

        $response->assertRedirect(route('teacher-attendance.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'id' => $attendance->id,
            'tanggal' => '2026-12-05',
            'keterangan' => 'Diperbarui',
        ]);
    }

    public function test_update_mengikuti_jam_masuk_terbaru(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        $this->setJamMasuk('06:30:00');

        $attendance = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-06',
            'check_in_time' => '2026-12-06 06:20:00',
            'status' => 'hadir',
            'is_late' => false,
            'keterangan' => 'Awal',
        ]);

        // Jam masuk sekolah diubah admin lewat Pengaturan menjadi lebih pagi —
        // check-in yang tadinya "hadir" seharusnya kini "terlambat" saat diedit ulang.
        $this->setJamMasuk('06:00:00');

        $response = $this->actingAs($admin)->put(route('teacher-attendance.update', $attendance), [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-12-06',
            'check_in_time' => '2026-12-06 06:20',
            'status' => 'hadir',
            'keterangan' => null,
        ]);

        $response->assertRedirect(route('teacher-attendance.index'));

        $this->assertDatabaseHas('teacher_attendances', [
            'id' => $attendance->id,
            'status' => 'terlambat',
            'is_late' => true,
        ]);
    }

    public function test_recap_menampilkan_izin_sakit_dan_alpha_berdasarkan_tanggal_tanpa_check_in(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        foreach (['izin', 'sakit', 'alpha'] as $index => $status) {
            TeacherAttendance::create([
                'teacher_id' => $teacher->id,
                'tanggal' => '2037-07-0' . ($index + 1),
                'check_in_time' => null,
                'check_out_time' => null,
                'status' => $status,
                'is_late' => false,
                'keterangan' => 'Status ' . $status,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.teacher-attendance.recap', [
            'month' => '2037-07',
            'teacher_id' => $teacher->id,
        ]));

        $response->assertOk()
            ->assertViewHas('attendances', fn ($attendances) => $attendances->count() === 3)
            ->assertViewHas('stats', fn (array $stats) => $stats['izin'] === 1
                && $stats['sakit'] === 1
                && $stats['alpha'] === 1)
            ->assertSee('01/07/2037')
            ->assertSee('02/07/2037')
            ->assertSee('03/07/2037');
    }

    public function test_recap_menghitung_bulan_dari_tanggal_bukan_check_in_time(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        $attendance = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-07-15',
            'check_in_time' => '2037-08-15 06:45:00',
            'check_out_time' => null,
            'status' => 'hadir',
            'is_late' => false,
            'keterangan' => 'Tanggal dan check-in berbeda bulan',
        ]);

        $julyResponse = $this->actingAs($admin)->get(route('admin.teacher-attendance.recap', [
            'month' => '2037-07',
            'teacher_id' => $teacher->id,
        ]));

        $julyResponse->assertOk()
            ->assertViewHas('attendances', fn ($attendances) => $attendances->contains('id', $attendance->id))
            ->assertViewHas('stats', fn (array $stats) => $stats['hadir'] === 1);

        $augustResponse = $this->actingAs($admin)->get(route('admin.teacher-attendance.recap', [
            'month' => '2037-08',
            'teacher_id' => $teacher->id,
        ]));

        $augustResponse->assertOk()
            ->assertViewHas('attendances', fn ($attendances) => ! $attendances->contains('id', $attendance->id))
            ->assertViewHas('stats', fn (array $stats) => $stats['hadir'] === 0);
    }

    public function test_recap_menolak_format_bulan_tidak_valid_dengan_validation_error(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.teacher-attendance.recap'))
            ->get(route('admin.teacher-attendance.recap', ['month' => 'bulan-invalid']));

        $response->assertRedirect(route('admin.teacher-attendance.recap'))
            ->assertSessionHasErrors('month');
    }

    public function test_index_memfilter_absensi_dari_tanggal_bukan_check_in_time(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        $included = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-07-20',
            'check_in_time' => '2037-08-20 06:45:00',
            'status' => 'hadir',
            'is_late' => false,
        ]);

        $excluded = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-08-21',
            'check_in_time' => '2037-07-20 06:45:00',
            'status' => 'hadir',
            'is_late' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('teacher-attendance.index', [
            'teacher_id' => $teacher->id,
            'date' => '2037-07-20',
        ]));

        $response->assertOk()
            ->assertViewHas('attendances', fn ($attendances) => $attendances->contains('id', $included->id)
                && ! $attendances->contains('id', $excluded->id));
    }

    public function test_pdf_absensi_guru_bulanan_memakai_tanggal_dan_menyertakan_check_in_null(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        $included = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-07-22',
            'check_in_time' => null,
            'check_out_time' => null,
            'status' => 'izin',
            'is_late' => false,
            'keterangan' => 'Izin tanpa check-in',
        ]);

        $excluded = TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-08-22',
            'check_in_time' => '2037-07-22 06:45:00',
            'status' => 'hadir',
            'is_late' => false,
        ]);

        $this->expectPdfView(
            'pdf.teacher-attendance-monthly',
            'laporan-absensi-guru-2037-07.pdf',
            function (array $data) use ($included, $excluded): void {
                $this->assertTrue($data['attendances']->contains('id', $included->id));
                $this->assertFalse($data['attendances']->contains('id', $excluded->id));
                $this->assertSame(1, $data['stats']['izin']);
                $this->assertSame(1, $data['stats']['total']);

                $html = view('pdf.teacher-attendance-monthly', $data)->render();
                $this->assertStringContainsString('22/07/2037', $html);
            }
        );

        $this->actingAs($admin)
            ->get(route('admin.report.teacher-attendance', [
                'month' => '2037-07',
                'teacher_id' => $teacher->id,
            ]))
            ->assertOk();
    }

    public function test_pdf_disiplin_guru_menghitung_masalah_berdasarkan_tanggal(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeTeacher();

        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-07-23',
            'check_in_time' => '2037-08-23 08:15:00',
            'status' => 'terlambat',
            'is_late' => true,
        ]);

        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-07-24',
            'check_in_time' => null,
            'status' => 'alpha',
            'is_late' => false,
        ]);

        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'tanggal' => '2037-08-25',
            'check_in_time' => '2037-07-25 08:15:00',
            'status' => 'terlambat',
            'is_late' => true,
        ]);

        $this->expectPdfView(
            'pdf.teacher-discipline',
            'laporan-disiplin-guru-2037-07.pdf',
            function (array $data) use ($teacher): void {
                $teacherProblems = collect($data['problemTeachers'])
                    ->first(fn (array $item) => $item['teacher']->is($teacher));

                $this->assertNotNull($teacherProblems);
                $this->assertSame(1, $teacherProblems['alpha_count']);
                $this->assertSame(1, $teacherProblems['late_count']);
                $this->assertSame(2, $teacherProblems['issue_count']);
            }
        );

        $this->actingAs($admin)
            ->get(route('admin.report.teacher-discipline', ['month' => '2037-07']))
            ->assertOk();
    }
}
