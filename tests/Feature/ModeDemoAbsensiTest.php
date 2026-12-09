<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Mode Demo Absensi (Pengaturan): saat aktif, guru dapat check-in dan menginput
 * absensi siswa di luar hari/jam jadwal dan tanpa check-in harian.
 *
 * Memakai DatabaseTransactions supaya semua data yang dibuat di sini rollback.
 */
class ModeDemoAbsensiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function setModeDemo(bool $aktif): void
    {
        $pengaturan = Pengaturan::first();

        if ($pengaturan) {
            $pengaturan->update(['mode_demo_absensi' => $aktif]);

            return;
        }

        Pengaturan::create([
            'nama_sekolah' => 'Sekolah Test',
            'alamat' => '-',
            'jam_masuk' => '07:00:00',
            'jam_pulang' => '15:00:00',
            'mode_demo_absensi' => $aktif,
        ]);
    }

    /**
     * @return array{0: User, 1: Jadwal, 2: Kelas, 3: Siswa}
     */
    private function buatDataAbsensi(): array
    {
        $uid = uniqid();

        $guru = User::create([
            'name'     => 'Test Guru Demo ' . $uid,
            'email'    => 'testgurudemo' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        Teacher::create([
            'user_id'       => $guru->id,
            'nip'           => 'TST' . $uid,
            'nama'          => 'Test Guru Demo ' . $uid,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir'  => 'Test',
            'alamat'        => 'Test',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . $uid,
            'semester' => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas Test Demo',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = Siswa::create([
            'nis' => 'TST' . $uid,
            'nama' => 'Siswa Test Demo',
            'kelas_id' => $kelas->id,
            'tempat_lahir' => 'Test',
            'tanggal_lahir' => '2015-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp' => '080000000000',
        ]);

        // Jadwal hari Senin, sengaja tidak aktif pada Rabu 10:00 (waktu test).
        $jadwal = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran' => 'Test',
            'hari' => 'Senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:10',
            'ruangan' => 'T01',
            'semester' => '1',
        ]);

        return [$guru, $jadwal, $kelas, $siswa];
    }

    public function test_mode_demo_membuka_input_absensi_di_luar_jadwal_tanpa_check_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));
        $this->setModeDemo(true);

        [$guru, $jadwal, $kelas, $siswa] = $this->buatDataAbsensi();

        $this->actingAs($guru)
            ->get(route('guru.absensi.showByJadwal', $jadwal->id))
            ->assertOk()
            ->assertSee('Mode Demo Absensi');

        $response = $this->actingAs($guru)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'status' => 'Hadir',
        ]);

        $response->assertRedirect(route('guru.absensi.showByJadwal', $jadwal->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('absensi', [
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-07-22',
            'status' => 'Hadir',
        ]);
    }

    public function test_tanpa_mode_demo_input_di_luar_jadwal_tetap_ditolak(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));
        $this->setModeDemo(false);

        [$guru, $jadwal, $kelas, $siswa] = $this->buatDataAbsensi();

        $this->actingAs($guru)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'status' => 'Hadir',
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('absensi', [
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-07-22',
        ]);
    }

    public function test_mode_demo_mengizinkan_check_in_di_luar_window_dan_hari_sekolah(): void
    {
        // Minggu 15:00: di luar window 06:00–09:00 dan hari non-aktif sekolah.
        Carbon::setTestNow(Carbon::parse('2026-07-26 15:00:00', 'Asia/Jakarta'));
        $this->setModeDemo(true);

        [$guru] = $this->buatDataAbsensi();
        $teacher = Teacher::where('user_id', $guru->id)->firstOrFail();

        $this->actingAs($guru)
            ->post(route('guru.absensi.checkInHarian'))
            ->assertRedirect(route('guru.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'tanggal' => '2026-07-26',
        ]);
    }
}
