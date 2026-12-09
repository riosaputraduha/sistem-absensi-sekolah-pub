<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Characterization tests untuk legacy StudentAttendanceController::edit dan update.
 *
 * M3 Slice 2: kedua action di-stub ke redirect dengan flash 'error' agar
 * AbsensiController::storeManual menjadi satu-satunya jalur tulis absensi siswa.
 *
 * Kronologi yang diharapkan:
 *   - Sebelum stub : kedua test GAGAL (edit → 200 view; update → 'success' redirect).
 *   - Setelah stub  : kedua test LULUS (keduanya → redirect + 'error').
 *
 * history() tidak disentuh (read-only, concern terpisah — M3 Slice 3 atau lebih lanjut).
 */
class LegacyStudentAttendanceTest extends TestCase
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

    /**
     * Buat User(guru) + TahunAjaran + Kelas + Siswa secukupnya untuk memanggil
     * legacy edit/update. Tidak perlu Teacher, TeacherAttendance, atau Jadwal
     * karena stub tidak menjalankan logika bisnis tersebut.
     *
     * @return array{guru: User, kelas: Kelas, siswa: Siswa}
     */
    private function createMinimalFixture(): array
    {
        $uid = uniqid();

        $guru = User::create([
            'name'     => 'Legacy Guru ' . $uid,
            'email'    => 'legacyguru' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . $uid,
            'semester'     => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas'      => 'Kelas Legacy ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = Siswa::create([
            'nis'            => 'TST' . $uid,
            'nama'           => 'Siswa Legacy ' . $uid,
            'kelas_id'       => $kelas->id,
            'tempat_lahir'   => 'Test',
            'tanggal_lahir'  => '2015-01-01',
            'jenis_kelamin'  => 'Laki-laki',
            'alamat'         => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp'          => '080000000000',
        ]);

        return compact('guru', 'kelas', 'siswa');
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * GET guru.attendance.edit harus redirect ke guru.attendance.index dengan flash 'error'.
     *
     * Sebelum stub : controller mengembalikan view HTTP 200 → assertRedirect gagal.
     * Setelah stub : redirect + 'error' → test lulus.
     */
    public function test_edit_returns_redirect_with_error(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $f       = $this->createMinimalFixture();
        $tanggal = now()->toDateString();

        $response = $this->actingAs($f['guru'])
            ->get(route('guru.attendance.edit', [$f['kelas']->id, $tanggal]));

        $response->assertRedirect(route('guru.attendance.index'));
        $response->assertSessionHas('error');
    }

    /**
     * PUT guru.attendance.update harus redirect ke guru.attendance.index dengan flash 'error'
     * dan tidak menyimpan baris absensi apa pun.
     *
     * Sebelum stub : controller menulis baris absensi dan redirect dengan 'success' → gagal.
     * Setelah stub : redirect + 'error', tidak ada baris tersimpan → lulus.
     */
    public function test_update_returns_redirect_with_error(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $f       = $this->createMinimalFixture();
        $tanggal = now()->toDateString();

        $response = $this->actingAs($f['guru'])
            ->put(route('guru.attendance.update', [$f['kelas']->id, $tanggal]), [
                'attendance' => [
                    [
                        'siswa_id' => $f['siswa']->id,
                        'status'   => 'Hadir',
                    ],
                ],
            ]);

        $response->assertRedirect(route('guru.attendance.index'));
        $response->assertSessionHas('error');

        // Tidak boleh ada baris absensi yang tersimpan setelah penolakan stub.
        $this->assertDatabaseMissing('absensi', [
            'kelas_id' => $f['kelas']->id,
            'siswa_id' => $f['siswa']->id,
            'tanggal'  => $tanggal,
        ]);
    }

    // -------------------------------------------------------------------------
    // M3 Slice 4 — active-state alignment: helper + boundary tests
    // -------------------------------------------------------------------------

    /**
     * Buat User(guru) + TahunAjaran + Kelas + Jadwal dengan hari/jam yang diberikan.
     * Dipakai untuk menguji batas is_active_now pada attendance.index.
     *
     * @return array{guru: User, kelas: Kelas}
     */
    private function createGuruWithActiveJadwal(string $hari, string $jamMulai, string $jamSelesai): array
    {
        $uid = uniqid();

        $guru = User::create([
            'name'     => 'Active Guru ' . $uid,
            'email'    => 'activeguru' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . $uid,
            'semester'     => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas'      => 'Kelas Active ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        Jadwal::create([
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

        return compact('guru', 'kelas');
    }

    /**
     * 1 menit sebelum jam_mulai → tombol disabled ("Belum Waktu Absensi").
     *
     * Sebelum fix: toleransi -10 menit membuat 07:59 masuk jendela aktif
     *              → assertSee('Belum Waktu Absensi') GAGAL.
     * Setelah fix: SchoolSchedule::isActive (batas tepat) → 07:59 tidak aktif → LULUS.
     */
    public function test_index_inactive_one_minute_before_start(): void
    {
        // Jumat 2026-07-24 07:59 WIB — 1 menit sebelum jam_mulai 08:00
        Carbon::setTestNow(Carbon::parse('2026-07-24 07:59:00', 'Asia/Jakarta'));

        $f = $this->createGuruWithActiveJadwal('Jumat', '08:00', '09:00');

        $this->actingAs($f['guru'])
            ->get(route('guru.attendance.index'))
            ->assertStatus(200)
            ->assertSee('Belum Waktu Absensi');
    }

    /**
     * Tepat di jam_mulai → tombol aktif (link "Input Absensi" muncul, bukan disabled button).
     *
     * SchoolSchedule::isActive menggunakan betweenIncluded sehingga batas inklusif.
     * Memastikan 08:00 tepat dihitung aktif (regresi: jangan berubah jadi eksklusif).
     */
    public function test_index_active_at_exact_start(): void
    {
        // Jumat 2026-07-24 08:00 WIB — tepat di jam_mulai
        Carbon::setTestNow(Carbon::parse('2026-07-24 08:00:00', 'Asia/Jakarta'));

        $f = $this->createGuruWithActiveJadwal('Jumat', '08:00', '09:00');

        $this->actingAs($f['guru'])
            ->get(route('guru.attendance.index'))
            ->assertStatus(200)
            ->assertDontSee('Belum Waktu Absensi');
    }

    /**
     * 1 menit setelah jam_selesai → tombol disabled ("Belum Waktu Absensi").
     *
     * Sebelum fix: toleransi +15 menit membuat 09:01 masih masuk jendela aktif
     *              → assertSee('Belum Waktu Absensi') GAGAL.
     * Setelah fix: SchoolSchedule::isActive (batas tepat) → 09:01 tidak aktif → LULUS.
     */
    public function test_index_inactive_one_minute_after_end(): void
    {
        // Jumat 2026-07-24 09:01 WIB — 1 menit setelah jam_selesai 09:00
        Carbon::setTestNow(Carbon::parse('2026-07-24 09:01:00', 'Asia/Jakarta'));

        $f = $this->createGuruWithActiveJadwal('Jumat', '08:00', '09:00');

        $this->actingAs($f['guru'])
            ->get(route('guru.attendance.index'))
            ->assertStatus(200)
            ->assertSee('Belum Waktu Absensi');
    }

    // -------------------------------------------------------------------------
    // M3 Slice 3 — helper
    // -------------------------------------------------------------------------

    /**
     * Buat User(guru) + TahunAjaran + Kelas + Jadwal yang menghubungkan guru ke kelas.
     * Jadwal wajib ada agar ownership check via jadwals pada history() berjalan benar.
     *
     * @return array{guru: User, kelas: Kelas}
     */
    private function createGuruWithJadwal(): array
    {
        $uid = uniqid();

        $guru = User::create([
            'name'     => 'Hist Guru ' . $uid,
            'email'    => 'histguru' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . $uid,
            'semester'     => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas'      => 'Kelas Hist ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        // Jadwal inilah yang mendirikan kepemilikan guru atas kelas.
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id'        => $kelas->id,
            'guru_id'         => $guru->id,
            'mata_pelajaran'  => 'Test Mapel',
            'hari'            => 'Rabu',
            'jam_mulai'       => '08:00',
            'jam_selesai'     => '09:00',
            'ruangan'         => 'T01',
            'semester'        => '1',
        ]);

        return compact('guru', 'kelas');
    }

    // -------------------------------------------------------------------------
    // M3 Slice 3 — tests
    // -------------------------------------------------------------------------

    /**
     * GET guru.attendance.history untuk kelas yang tidak diajar oleh guru yang login → 403.
     *
     * Sebelum ownership gate : controller mengembalikan HTTP 200 → assertStatus(403) GAGAL.
     * Setelah ownership gate : abort(403) → test LULUS.
     */
    public function test_history_returns_403_for_kelas_not_owned_by_guru(): void
    {
        // guruA memiliki jadwal untuk kelasA; guruB tidak punya jadwal untuk kelas mana pun.
        $fA    = $this->createGuruWithJadwal();
        $uidB  = uniqid();
        $guruB = User::create([
            'name'     => 'Guru B ' . $uidB,
            'email'    => 'gurub' . $uidB . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        // guruB mencoba membaca riwayat absensi kelas milik guruA.
        $response = $this->actingAs($guruB)
            ->get(route('guru.attendance.history', $fA['kelas']->id));

        $response->assertStatus(403);
    }

    /**
     * GET guru.attendance.history untuk kelas yang diajar oleh guru yang login → 200.
     *
     * Tes positif: ownership gate harus mengizinkan guru pemilik kelas.
     * Lulus sebelum dan sesudah ownership gate ditambahkan.
     */
    public function test_history_accessible_for_owned_kelas(): void
    {
        $f = $this->createGuruWithJadwal();

        $response = $this->actingAs($f['guru'])
            ->get(route('guru.attendance.history', $f['kelas']->id));

        $response->assertStatus(200);
    }
}
