<?php

namespace Tests\Feature;

use App\Models\AcademicCalendar;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Tahap 2 (DecisionSupportController) — verifikasi rumus SAW harian:
 *
 *   C1 = attendedDays / scheduledWorkDays × 100
 *   C2 = onTimeDays  / attendedDays       × 100
 *
 * scheduledWorkDays = jumlah tanggal distinct dalam periode di mana guru
 * punya jadwal mengajar (bukan jumlah sesi per jadwal per hari).
 *
 * Memakai DatabaseTransactions supaya tidak perlu migrate dan semua
 * data uji rollback otomatis setelah tiap test.
 *
 * Bulan uji: Desember 2027 (1 Des = Rabu → Senin: 6, 13, 20, 27 = 4 Senin).
 * Data bersih dari seeder (seeder hanya isi 60 hari ke belakang dari Juli 2026).
 */
class DecisionSupportTest extends TestCase
{
    use DatabaseTransactions;

    private const TEST_MONTH = 12;
    private const TEST_YEAR  = 2027;

    /** 4 Senin di Desember 2027 (1 Des 2027 = Rabu). */
    private const SENIN_DES_2027 = [
        '2027-12-06',
        '2027-12-13',
        '2027-12-20',
        '2027-12-27',
    ];

    /** 4 Sabtu di Desember 2027. */
    private const SABTU_DES_2027 = [
        '2027-12-04',
        '2027-12-11',
        '2027-12-18',
        '2027-12-25',
    ];

    private function principal(): User
    {
        return User::where('role', 'principal')->firstOrFail();
    }

    /**
     * Buat user guru baru + Teacher tanpa jadwal seeder, agar perhitungan
     * DSC untuk test ini terisolasi dari data guru lain.
     *
     * @return array{0: User, 1: Teacher}
     */
    private function makeIsolatedTeacher(): array
    {
        $user = User::create([
            'name'              => 'Guru DSC Test',
            'email'             => 'gurudsctest' . uniqid() . '@test.local',
            'password'          => Hash::make('password'),
            'role'              => 'guru',
            'email_verified_at' => now(),
        ]);

        $teacher = Teacher::create([
            'user_id'       => $user->id,
            'nip'           => 'DSCTEST' . uniqid(),
            'nama'          => 'Guru DSC Test',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir'  => 'Kota Test',
            'alamat'        => 'Jalan Test',
        ]);

        return [$user, $teacher];
    }

    /**
     * Buat jadwal untuk guru. jam_selesai dihitung otomatis = jam_mulai + 1 jam.
     *
     * Unique constraint jadwals: (tahun_ajaran_id, kelas_id, guru_id, hari, jam_mulai).
     * Dua jadwal di hari sama cukup dibedakan jam_mulai-nya.
     *
     * $tahunAjaranId opsional: dipakai test yang memeriksa penyaringan jadwal
     * berdasarkan tahun ajaran aktif.
     */
    private function createJadwal(int $guruUserId, string $hari, string $jamMulai = '07:00:00', ?int $tahunAjaranId = null): Jadwal
    {
        [$h, $m, $s] = explode(':', $jamMulai);
        $jamSelesai  = sprintf('%02d:%02d:%02d', (int) $h + 1, $m, $s);

        return Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaranId ?? TahunAjaran::firstOrFail()->id,
            'kelas_id'        => Kelas::firstOrFail()->id,
            'guru_id'         => $guruUserId,
            'mata_pelajaran'  => 'Test',
            'hari'            => $hari,
            'jam_mulai'       => $jamMulai,
            'jam_selesai'     => $jamSelesai,
            'ruangan'         => 'R1',
            'semester'        => '1',
        ]);
    }

    private function createAttendance(int $teacherId, string $tanggal, string $status = 'hadir'): TeacherAttendance
    {
        return TeacherAttendance::create([
            'teacher_id'    => $teacherId,
            'tanggal'       => $tanggal,
            'check_in_time' => $tanggal . ' 06:45:00',
            'status'        => $status,
            'is_late'       => $status === 'terlambat',
        ]);
    }

    // -----------------------------------------------------------------------
    // Tests
    // -----------------------------------------------------------------------

    /** Test 1 — Halaman dapat diakses oleh principal. */
    public function test_principal_dapat_akses_halaman_decision_support(): void
    {
        $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index'))
            ->assertOk();
    }

    /**
     * Test 2 — scheduledWorkDays tidak dobel untuk guru dengan banyak jadwal
     * di hari yang sama (regresi bug unit mismatch per-sesi vs per-hari).
     *
     * Setup:
     *   - Guru dengan 2 jadwal Senin (jam berbeda → lolos unique constraint).
     *   - Hadir di semua 4 Senin Desember 2027.
     *
     * Bug lama: scheduledSessions = 2 jadwal × 4 Senin = 8 → C1 = 4/8 = 50.
     * Perilaku baru: scheduledWorkDays = 4 hari → C1 = 4/4 = 100.
     *
     * Kunci: view menampilkan "4/4 hari" (bukan "4/8 ...").
     */
    public function test_scheduled_work_days_tidak_dobel_untuk_guru_dengan_banyak_jadwal_di_hari_sama(): void
    {
        [$user, $teacher] = $this->makeIsolatedTeacher();

        // 2 jadwal di hari Senin yang sama; jam berbeda agar lolos unique index.
        $this->createJadwal($user->id, 'Senin', '07:00:00');
        $this->createJadwal($user->id, 'Senin', '09:00:00');

        // Hadir di semua 4 Senin → attendedDays = 4, scheduledWorkDays = 4.
        foreach (self::SENIN_DES_2027 as $tanggal) {
            $this->createAttendance($teacher->id, $tanggal, 'hadir');
        }

        $response = $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]));

        $response->assertOk();

        // Kunci: attended / scheduled = 4/4 hari (bukan 4/8 dari bug lama).
        $response->assertSee('4/4 hari');

        // Regression guard: penyebut 8 tidak boleh muncul untuk kasus ini.
        $response->assertDontSee('4/8');
    }

    /**
     * Test 3 — C1 = 0 dan tidak crash jika guru tidak punya jadwal.
     *
     * scheduledWorkDays = 0 → attendancePercentage = 0 (bukan division by zero).
     */
    public function test_c1_nol_dan_tidak_crash_jika_guru_tidak_punya_jadwal(): void
    {
        $this->makeIsolatedTeacher(); // guru + teacher tanpa jadwal

        $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]))
            ->assertOk();
    }

    /**
     * Test 4 — C2 = 0 dan tidak crash jika guru punya jadwal tapi tidak pernah hadir.
     *
     * attendedDays = 0 → punctualityPercentage = 0 (bukan division by zero).
     */
    public function test_c2_nol_dan_tidak_crash_jika_tidak_ada_kehadiran(): void
    {
        [$user] = $this->makeIsolatedTeacher();
        $this->createJadwal($user->id, 'Senin'); // jadwal ada, attendance tidak ada

        $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]))
            ->assertOk();
    }

    // -----------------------------------------------------------------------
    // Stage C helpers
    // -----------------------------------------------------------------------

    private function tahunAjaran(): TahunAjaran
    {
        return TahunAjaran::first() ?? TahunAjaran::create([
            'tahun_ajaran' => '2026/2027',
            'semester'     => 1,
        ]);
    }

    private function createAcademicCalendar(string $tipe, string $mulai, string $selesai): AcademicCalendar
    {
        return AcademicCalendar::create([
            'tahun_ajaran_id' => $this->tahunAjaran()->id,
            'nama_event'      => 'Test ' . ucfirst($tipe),
            'tipe'            => $tipe,
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
        ]);
    }

    // -----------------------------------------------------------------------
    // Stage C tests — AcademicCalendar libur dikecualikan dari penyebut C1/C3
    // -----------------------------------------------------------------------

    /**
     * Test 5 — Tanggal libur dikecualikan dari penyebut C1 (scheduledWorkDays).
     *
     * Setup:
     *   - Guru jadwal Senin (4 Senin Des 2027: 6, 13, 20, 27).
     *   - AcademicCalendar libur pada 2027-12-06 (Senin pertama).
     *   - Hadir hanya pada 3 Senin aktif: 13, 20, 27.
     *
     * Perilaku yang benar: scheduledWorkDays = 3 (libur dikurangi) →
     *   3/3 hari → C1 = 100.
     * Bug lama (tanpa libur exclusion): scheduledWorkDays = 4 →
     *   penyebut salah, view menampilkan "3/4 hari".
     */
    public function test_libur_date_dikecualikan_dari_denominator_c1(): void
    {
        [$user, $teacher] = $this->makeIsolatedTeacher();
        $this->createJadwal($user->id, 'Senin');
        $this->createAcademicCalendar('libur', '2027-12-06', '2027-12-06');

        // Hadir pada 3 Senin aktif; tidak hadir pada tanggal libur (Dec 06).
        foreach (['2027-12-13', '2027-12-20', '2027-12-27'] as $tanggal) {
            $this->createAttendance($teacher->id, $tanggal, 'hadir');
        }

        $response = $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]));

        $response->assertOk();

        // scheduledWorkDays = 3 (Dec 06 libur dikurangi); attendedDays = 3.
        $response->assertSee('3/3 hari');

        // Regression guard: penyebut 4 tidak boleh muncul untuk kasus ini.
        $response->assertDontSee('3/4 hari');
    }

    /**
     * Test 6 — Tanggal libur dikecualikan dari penyebut C3 (expectedStudentAttendance).
     *
     * Setup:
     *   - Guru jadwal Senin (4 Senin Des 2027).
     *   - Libur pada 2027-12-06 (Senin pertama).
     *   - $studentCount = jumlah siswa di kelas jadwal guru.
     *
     * Perilaku yang benar: expected = studentCount × 3 (bukan × 4).
     * View menampilkan "0/{studentCount × 3} data" (actual = 0 karena
     * tidak ada absensi siswa Des 2027 dari seeder).
     *
     * Test menggunakan conditional guard: jika kelas tidak memiliki siswa
     * (studentCount = 0) maka expected selalu 0 dan tidak ada yang dibedakan.
     */
    public function test_libur_date_dikecualikan_dari_expected_c3(): void
    {
        [$user] = $this->makeIsolatedTeacher();
        $jadwal = $this->createJadwal($user->id, 'Senin');
        $this->createAcademicCalendar('libur', '2027-12-06', '2027-12-06');

        $studentCount = Siswa::where('kelas_id', $jadwal->kelas_id)->count();

        $response = $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]));

        $response->assertOk();

        if ($studentCount > 0) {
            // expected = studentCount × 3 Senin aktif (Dec 06 libur dikurangi).
            // actual = 0 karena seeder tidak mengisi absensi siswa Des 2027.
            $response->assertSee('0/' . ($studentCount * 3) . ' data');
        }
    }

    /**
     * Test 7 — Sabtu tetap dihitung aktif meski ada libur di hari lain (Senin).
     *
     * Setup:
     *   - Libur pada 2027-12-06 (Senin) — tidak mempengaruhi Sabtu.
     *   - Guru jadwal Sabtu (4 Sabtu Des 2027: 4, 11, 18, 25).
     *   - Hadir di semua 4 Sabtu.
     *
     * Regression guard: Sabtu tidak boleh ikut terkena dampak libur Senin.
     * scheduledWorkDays Sabtu harus tetap 4, view menampilkan "4/4 hari".
     */
    public function test_sabtu_tetap_dihitung_aktif_meski_ada_libur_di_hari_lain(): void
    {
        [$user, $teacher] = $this->makeIsolatedTeacher();
        $this->createJadwal($user->id, 'Sabtu');
        $this->createAcademicCalendar('libur', '2027-12-06', '2027-12-06');

        foreach (self::SABTU_DES_2027 as $tanggal) {
            $this->createAttendance($teacher->id, $tanggal, 'hadir');
        }

        $response = $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]));

        $response->assertOk();

        // scheduledWorkDays = 4 Sabtu (tidak berkurang karena libur ada di Senin).
        $response->assertSee('4/4 hari');

        // Regression guard: libur Senin tidak boleh memotong Sabtu.
        $response->assertDontSee('4/3 hari');
    }

    /**
     * Test 8 — Event bertipe 'ujian' tidak mengurangi penyebut C1.
     *
     * Setup:
     *   - AcademicCalendar tipe 'ujian' pada 2027-12-06 (Senin pertama).
     *   - Guru jadwal Senin, hadir di semua 4 Senin.
     *
     * Aturan: hanya 'libur' yang memblokir hari aktif; 'ujian'/'kegiatan'
     * tetap aktif. scheduledWorkDays harus tetap 4, bukan 3.
     */
    public function test_ujian_tidak_mengurangi_denominator_c1(): void
    {
        [$user, $teacher] = $this->makeIsolatedTeacher();
        $this->createJadwal($user->id, 'Senin');
        $this->createAcademicCalendar('ujian', '2027-12-06', '2027-12-06');

        foreach (self::SENIN_DES_2027 as $tanggal) {
            $this->createAttendance($teacher->id, $tanggal, 'hadir');
        }

        $response = $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]));

        $response->assertOk();

        // scheduledWorkDays = 4 (ujian tidak mengurangi); attendedDays = 4.
        $response->assertSee('4/4 hari');
    }

    // -----------------------------------------------------------------------
    // Stage D tests — periode SPK dipangkas ke masa aktif tahun ajaran,
    // dan jadwal di luar tahun ajaran aktif tidak ikut dihitung
    // -----------------------------------------------------------------------

    /**
     * Test 9 — Penyebut C1 dipangkas ke rentang tanggal tahun ajaran aktif.
     *
     * Setup:
     *   - Tahun ajaran aktif hanya mencakup 2027-12-11 s/d 2027-12-31,
     *     sehingga Senin 6 Desember berada DI LUAR masa aktif sekolah.
     *   - Guru jadwal Senin, hadir di semua 4 Senin Desember 2027.
     *
     * Perilaku yang benar: periode dipangkas → Senin aktif tinggal
     *   13, 20, 27 (3 hari), dan kehadiran 6 Des ikut terbuang karena
     *   berada di luar rentang → "3/3 hari".
     * Tanpa pangkasan: periode 1–31 Des → "4/4 hari" (penyebut salah,
     * hari sebelum tahun ajaran dibuka ikut dihitung).
     */
    public function test_periode_spk_dipangkas_ke_rentang_tahun_ajaran_aktif(): void
    {
        $tahunAktif = TahunAjaran::create([
            'tahun_ajaran'    => '2027/2028',
            'semester'        => 'Ganjil',
            'tanggal_mulai'   => '2027-12-11',
            'tanggal_selesai' => '2027-12-31',
        ]);

        [$user, $teacher] = $this->makeIsolatedTeacher();
        // Jadwal harus berada di tahun ajaran yang bertanggal, karena controller
        // hanya memakai jadwal milik tahun ajaran aktif.
        $this->createJadwal($user->id, 'Senin', '07:00:00', $tahunAktif->id);

        foreach (self::SENIN_DES_2027 as $tanggal) {
            $this->createAttendance($teacher->id, $tanggal, 'hadir');
        }

        $response = $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]));

        $response->assertOk();

        // Senin 6 Des di luar masa aktif → 3 hari sekolah, 3 kehadiran.
        $response->assertSee('3/3 hari');

        // Regression guard: tanpa pangkasan penyebutnya 4 (1–31 Des).
        $response->assertDontSee('4/4 hari');
    }

    /**
     * Test 10 — Jadwal milik tahun ajaran lain tidak ikut dihitung.
     *
     * Setup:
     *   - Tahun ajaran aktif mencakup seluruh Desember 2027.
     *   - Guru hanya punya jadwal di tahun ajaran LAIN (2099/2100),
     *     sehingga jadwalnya tidak termasuk tahun ajaran aktif.
     *   - Kehadiran tetap tercatat di 4 Senin Desember 2027.
     *
     * Perilaku yang benar: penyebut 0 (tidak ada jadwal pada tahun ajaran
     * aktif) → "4/0 hari". Tanpa penyaringan tahun ajaran penyebutnya 4
     * → "4/4 hari", dan guru yang sebenarnya tidak mengajar di periode
     * itu justru mendapat C1 = 100.
     */
    public function test_jadwal_di_luar_tahun_ajaran_aktif_tidak_dihitung(): void
    {
        TahunAjaran::create([
            'tahun_ajaran'    => '2027/2028',
            'semester'        => 'Ganjil',
            'tanggal_mulai'   => '2027-12-01',
            'tanggal_selesai' => '2027-12-31',
        ]);

        $tahunLain = TahunAjaran::create([
            'tahun_ajaran' => '2099/2100',
            'semester'     => 'Ganjil',
        ]);

        [$user, $teacher] = $this->makeIsolatedTeacher();
        $this->createJadwal($user->id, 'Senin', '07:00:00', $tahunLain->id);

        foreach (self::SENIN_DES_2027 as $tanggal) {
            $this->createAttendance($teacher->id, $tanggal, 'hadir');
        }

        $response = $this->actingAs($this->principal())
            ->get(route('principal.decision-support.index', [
                'month' => self::TEST_MONTH,
                'year'  => self::TEST_YEAR,
            ]));

        $response->assertOk();

        // Kehadiran tercatat 4, penyebut 0 karena jadwal bukan tahun ajaran aktif.
        $response->assertSee('4/0 hari');

        // Regression guard: jadwal tahun ajaran lain tidak boleh jadi penyebut 4.
        $response->assertDontSee('4/4 hari');
    }
}
