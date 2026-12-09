<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Menggantikan verifikasi manual UI absensi siswa (Milestone 0, bug 4):
 * guru login -> buka jadwal aktif -> submit status siswa -> tersimpan di tabel absensi.
 *
 * Memakai DatabaseTransactions (bukan RefreshDatabase) supaya tidak menjalankan
 * migrate dan semua data yang dibuat di sini otomatis rollback setelah test.
 */
class AbsensiManualTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guru_storeManual_saves_status_alfa_to_absensi_table(): void
    {
        // Waktu dikunci ke Rabu 10:00 WIB agar test tidak bergantung pada hari
        // saat dijalankan (gating jadwal aktif di AbsensiController berbasis hari & jam nyata).
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        // Buat user+teacher baru setiap test agar tidak bertabrakan dengan data
        // seeder yang mungkin sudah punya baris teacher_attendances untuk tanggal
        // yang sama (2026-07-22 masuk dalam window subDays(60)→subDays(1)).
        $uid = uniqid();
        $guru = User::create([
            'name'     => 'Test Guru ' . $uid,
            'email'    => 'testguru' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);
        $teacher = Teacher::create([
            'user_id'       => $guru->id,
            'nip'           => 'TST' . $uid,
            'nama'          => 'Test Guru ' . $uid,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir'  => 'Test',
            'alamat'        => 'Test',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . uniqid(),
            'semester' => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas Test Absensi',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = Siswa::create([
            'nis' => 'TST' . uniqid(),
            'nama' => 'Siswa Test',
            'kelas_id' => $kelas->id,
            'tempat_lahir' => 'Test',
            'tanggal_lahir' => '2015-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp' => '080000000000',
        ]);

        // Jadwal dibuat mencakup seluruh hari Rabu supaya gating "jadwal aktif" pasti lolos.
        $jadwal = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran' => 'Test',
            'hari' => 'Rabu',
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'ruangan' => 'T01',
            'semester' => '1',
        ]);

        // Tahap 1B: storeManual sekarang mewajibkan check-in harian (jadwal_id & kelas_id null).
        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'jadwal_id' => null,
            'kelas_id' => null,
            'tanggal' => now()->toDateString(),
            'check_in_time' => now(),
            'status' => 'hadir',
            'keterangan' => 'Check-in kerja harian via test.',
        ]);

        // Langkah 1: guru mengakses halaman absensi jadwal aktif.
        $this->actingAs($guru)
            ->get(route('guru.absensi.showByJadwal', $jadwal->id))
            ->assertStatus(200);

        // Langkah 2: guru submit status siswa via storeManual.
        $response = $this->actingAs($guru)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'status' => 'Alfa',
        ]);

        $response->assertRedirect(route('guru.absensi.showByJadwal', $jadwal->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('absensi', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'tanggal' => now()->toDateString(),
            'status' => 'Alfa',
        ]);
    }

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    /**
     * Buat fixture lengkap: User(guru) + Teacher + TahunAjaran + Kelas + Siswa + Jadwal.
     * Semua data terisolasi via uniqid() sehingga aman dijalankan paralel / berulang.
     *
     * @return array{guru: User, teacher: Teacher, tahunAjaran: TahunAjaran, kelas: Kelas, siswa: Siswa, jadwal: Jadwal}
     */
    private function createFixture(
        string $hari = 'Rabu',
        string $jamMulai = '00:00',
        string $jamSelesai = '23:59'
    ): array {
        $uid = uniqid();

        $guru = User::create([
            'name'     => 'Test Guru ' . $uid,
            'email'    => 'testguru' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        $teacher = Teacher::create([
            'user_id'       => $guru->id,
            'nip'           => 'TST' . $uid,
            'nama'          => 'Test Guru ' . $uid,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir'  => 'Test',
            'alamat'        => 'Test',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . $uid,
            'semester'     => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas'     => 'Kelas Test ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = Siswa::create([
            'nis'           => 'TST' . $uid,
            'nama'          => 'Siswa Test ' . $uid,
            'kelas_id'      => $kelas->id,
            'tempat_lahir'  => 'Test',
            'tanggal_lahir' => '2015-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat'        => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp'         => '080000000000',
        ]);

        $jadwal = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id'        => $kelas->id,
            'guru_id'         => $guru->id,
            'mata_pelajaran'  => 'Test Mapel',
            'hari'            => $hari,
            'jam_mulai'       => $jamMulai,
            'jam_selesai'     => $jamSelesai,
            'ruangan'         => 'T01',
            'semester'        => '1',
        ]);

        return compact('guru', 'teacher', 'tahunAjaran', 'kelas', 'siswa', 'jadwal');
    }

    // -------------------------------------------------------------------------
    // Characterization tests — M3 slice 1
    // -------------------------------------------------------------------------

    /**
     * Submit Hadir lalu Alfa untuk (kelas_id, siswa_id, tanggal) yang sama:
     * harus menghasilkan tepat 1 baris absensi dengan status akhir Alfa.
     *
     * Memverifikasi bahwa updateOrCreate benar-benar meng-update bukan insert duplikat.
     */
    public function test_storeManual_updateOrCreate_upserts_existing_row(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $f = $this->createFixture(); // Rabu, 00:00–23:59 → jadwal aktif
        $guru   = $f['guru'];
        $kelas  = $f['kelas'];
        $siswa  = $f['siswa'];
        $jadwal = $f['jadwal'];

        // Check-in harian ada — gating hadir dipenuhi.
        TeacherAttendance::create([
            'teacher_id'    => $f['teacher']->id,
            'jadwal_id'     => null,
            'kelas_id'      => null,
            'tanggal'       => now()->toDateString(),
            'check_in_time' => now(),
            'status'        => 'hadir',
            'keterangan'    => 'Test upsert — check-in harian.',
        ]);

        // Submit pertama: Hadir.
        $this->actingAs($guru)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id'  => $kelas->id,
            'siswa_id'  => $siswa->id,
            'status'    => 'Hadir',
        ])->assertRedirect(route('guru.absensi.showByJadwal', $jadwal->id));

        // Submit kedua: Alfa — harus mengoverwrite baris pertama.
        $this->actingAs($guru)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id'  => $kelas->id,
            'siswa_id'  => $siswa->id,
            'status'    => 'Alfa',
        ])->assertRedirect(route('guru.absensi.showByJadwal', $jadwal->id))
          ->assertSessionHas('success');

        // Harus tepat 1 baris (updateOrCreate, bukan insert ganda).
        $this->assertEquals(
            1,
            Absensi::where([
                'kelas_id' => $kelas->id,
                'siswa_id' => $siswa->id,
                'tanggal'  => now()->toDateString(),
            ])->count(),
            'updateOrCreate harus menghasilkan tepat 1 baris, bukan insert duplikat.'
        );

        // Status akhir harus Alfa (bukan Hadir dari submit pertama).
        $this->assertDatabaseHas('absensi', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'tanggal'  => now()->toDateString(),
            'status'   => 'Alfa',
        ]);
    }

    /**
     * storeManual harus menolak (redirect + flash 'error') dan tidak menyimpan baris
     * absensi ketika jadwal tidak aktif pada saat submit.
     *
     * Setup: clock = Rabu 10:00, jadwal hari = Kamis → SchoolSchedule::isActive() false.
     * Check-in harian ada supaya satu-satunya gate yang gagal adalah jadwal tidak aktif.
     */
    public function test_storeManual_ditolak_ketika_jadwal_tidak_aktif(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        // Jadwal hari Kamis, clock Rabu → isActive() langsung false (hari tidak cocok).
        $f = $this->createFixture('Kamis', '00:00', '23:59');
        $guru   = $f['guru'];
        $kelas  = $f['kelas'];
        $siswa  = $f['siswa'];
        $jadwal = $f['jadwal'];

        // Check-in harian ada — gate yang gagal hanya jadwal, bukan check-in.
        TeacherAttendance::create([
            'teacher_id'    => $f['teacher']->id,
            'jadwal_id'     => null,
            'kelas_id'      => null,
            'tanggal'       => now()->toDateString(),
            'check_in_time' => now(),
            'status'        => 'hadir',
            'keterangan'    => 'Test jadwal tidak aktif.',
        ]);

        $response = $this->actingAs($guru)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id'  => $kelas->id,
            'siswa_id'  => $siswa->id,
            'status'    => 'Hadir',
        ]);

        $response->assertRedirect(route('guru.absensi.showByJadwal', $jadwal->id));
        $response->assertSessionHas('error');

        // Tidak boleh ada baris absensi yang tersimpan.
        $this->assertDatabaseMissing('absensi', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'tanggal'  => now()->toDateString(),
        ]);
    }

    /**
     * storeManual harus mengembalikan HTTP 403 ketika jadwal milik guru lain.
     *
     * Ownership check ($jadwal->guru_id !== $user->id) terjadi sebelum gate jadwal
     * maupun check-in, sehingga tidak ada baris absensi yang boleh tersimpan.
     */
    public function test_storeManual_403_ketika_jadwal_milik_guru_lain(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        // Guru pemilik jadwal — jadwal aktif Rabu seharian.
        $fPemilik = $this->createFixture();
        $jadwal   = $fPemilik['jadwal'];
        $kelas    = $fPemilik['kelas'];
        $siswa    = $fPemilik['siswa'];

        // Guru lain yang tidak memiliki hak atas jadwal tersebut.
        $uidLain  = uniqid();
        $guruLain = User::create([
            'name'     => 'Guru Lain ' . $uidLain,
            'email'    => 'gurulain' . $uidLain . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);
        // Teacher record dibuat agar konteks autentikasi lengkap; ownership check
        // terjadi sebelum Teacher::firstOrFail() sehingga tidak menentukan hasil 403.
        Teacher::create([
            'user_id'       => $guruLain->id,
            'nip'           => 'LAIN' . $uidLain,
            'nama'          => 'Guru Lain ' . $uidLain,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir'  => 'Test',
            'alamat'        => 'Test',
        ]);

        // guruLain mencoba submit absensi untuk jadwal milik guruPemilik.
        $response = $this->actingAs($guruLain)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id'  => $kelas->id,
            'siswa_id'  => $siswa->id,
            'status'    => 'Hadir',
        ]);

        $response->assertStatus(403);

        // Tidak boleh ada baris absensi tersimpan setelah penolakan kepemilikan.
        $this->assertDatabaseMissing('absensi', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'tanggal'  => now()->toDateString(),
        ]);
    }

    /**
     * Tahap 1B: tanpa check-in harian, storeManual harus menolak dan tidak menyimpan absensi.
     */
    public function test_storeManual_ditolak_tanpa_check_in_harian(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        // Buat user+teacher baru setiap test agar tidak bertabrakan dengan data
        // seeder yang mungkin sudah punya baris teacher_attendances untuk tanggal
        // yang sama (2026-07-22 masuk dalam window subDays(60)→subDays(1)).
        $uid = uniqid();
        $guru = User::create([
            'name'     => 'Test Guru ' . $uid,
            'email'    => 'testguru' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);
        $teacher = Teacher::create([
            'user_id'       => $guru->id,
            'nip'           => 'TST' . $uid,
            'nama'          => 'Test Guru ' . $uid,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir'  => 'Test',
            'alamat'        => 'Test',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . uniqid(),
            'semester' => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas Test Tolak',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = Siswa::create([
            'nis' => 'TST' . uniqid(),
            'nama' => 'Siswa Test Tolak',
            'kelas_id' => $kelas->id,
            'tempat_lahir' => 'Test',
            'tanggal_lahir' => '2015-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp' => '080000000000',
        ]);

        // Jadwal aktif sepanjang hari Rabu — gating jadwal pasti lolos.
        $jadwal = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran' => 'Test Tolak',
            'hari' => 'Rabu',
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'ruangan' => 'T02',
            'semester' => '1',
        ]);

        // Tidak ada TeacherAttendance hari ini — check-in harian belum dilakukan.

        $response = $this->actingAs($guru)->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'status' => 'Hadir',
        ]);

        $response->assertRedirect(route('guru.absensi.showByJadwal', $jadwal->id));
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('absensi', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $siswa->id,
            'tanggal' => now()->toDateString(),
        ]);
    }
}
