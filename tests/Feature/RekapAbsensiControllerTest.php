<?php

namespace Tests\Feature;

use App\Models\AcademicCalendar;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Correctness + validation tests untuk Admin RekapKehadiranController::showRekap.
 *
 * M3 Slice 4:
 *   - Verifikasi bahwa count per-siswa dan grand totals dihitung benar
 *     untuk data yang diketahui (test A — lulus sebelum dan sesudah fix).
 *   - Verifikasi bahwa bulan/tahun kosong atau di luar range menyebabkan
 *     redirect + session errors, bukan silent zero table
 *     (test B+C — GAGAL sebelum fix, LULUS sesudah fix).
 *
 * Memakai User::where('role','admin')->firstOrFail() (admin dari seeder, sama dengan
 * AdminTeacherAttendanceControllerTest) sehingga hasRole('admin') pasti terpenuhi.
 */
class RekapAbsensiControllerTest extends TestCase
{
    use DatabaseTransactions;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /** Ambil admin yang di-seed; sudah punya hasRole('admin') untuk AdminMiddleware. */
    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    /**
     * Buat TahunAjaran + Kelas + 2 Siswa terisolasi.
     * jam_masuk nullable di migration, tidak perlu diisi di fixture absensi.
     *
     * @return array{kelas: Kelas, siswaA: Siswa, siswaB: Siswa}
     */
    private function createKelasWithDuaSiswa(): array
    {
        $uid = uniqid();

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'REKAP-' . $uid,
            'semester'     => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas'      => 'Kelas Rekap ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswaA = Siswa::create([
            'nis'            => 'RA' . $uid,
            'nama'           => 'Siswa A ' . $uid,
            'kelas_id'       => $kelas->id,
            'tempat_lahir'   => 'Test',
            'tanggal_lahir'  => '2015-01-01',
            'jenis_kelamin'  => 'Laki-laki',
            'alamat'         => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp'          => '08000000001',
        ]);

        $siswaB = Siswa::create([
            'nis'            => 'RB' . $uid,
            'nama'           => 'Siswa B ' . $uid,
            'kelas_id'       => $kelas->id,
            'tempat_lahir'   => 'Test',
            'tanggal_lahir'  => '2015-01-02',
            'jenis_kelamin'  => 'Perempuan',
            'alamat'         => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp'          => '08000000002',
        ]);

        return compact('kelas', 'siswaA', 'siswaB');
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * Test A: count per-siswa dan grand totals benar untuk data yang diketahui.
     *
     * Siswa A Juli 2024 : 3 × Hadir, 1 × Sakit
     * Siswa B Juli 2024 : 2 × Izin,  1 × Alfa
     * Grand totals      : Hadir=3, Sakit=1, Izin=2, Alfa=1
     *
     * Lulus sebelum dan sesudah fix validasi karena logika query tidak berubah.
     */
    public function test_showRekap_counts_correct_for_known_data(): void
    {
        $f     = $this->createKelasWithDuaSiswa();
        $kelas = $f['kelas'];
        $a     = $f['siswaA'];
        $b     = $f['siswaB'];

        // Siswa A: 3 Hadir, 1 Sakit
        foreach (['2024-07-01', '2024-07-02', '2024-07-03'] as $tgl) {
            Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => $tgl, 'status' => 'Hadir']);
        }
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2024-07-04', 'status' => 'Sakit']);

        // Siswa B: 2 Izin, 1 Alfa
        foreach (['2024-07-01', '2024-07-02'] as $tgl) {
            Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $b->id, 'tanggal' => $tgl, 'status' => 'Izin']);
        }
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $b->id, 'tanggal' => '2024-07-03', 'status' => 'Alfa']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 7, 'tahun' => 2024]));

        $response->assertStatus(200);

        // --- per-siswa A ---
        $rekap = $response->viewData('rekap');
        $this->assertEquals(3, (int)($rekap[$a->id]['Hadir'] ?? 0), 'A Hadir');
        $this->assertEquals(1, (int)($rekap[$a->id]['Sakit'] ?? 0), 'A Sakit');
        $this->assertEquals(0, (int)($rekap[$a->id]['Izin']  ?? 0), 'A Izin');
        $this->assertEquals(0, (int)($rekap[$a->id]['Alfa']  ?? 0), 'A Alfa');

        // --- per-siswa B ---
        $this->assertEquals(0, (int)($rekap[$b->id]['Hadir'] ?? 0), 'B Hadir');
        $this->assertEquals(0, (int)($rekap[$b->id]['Sakit'] ?? 0), 'B Sakit');
        $this->assertEquals(2, (int)($rekap[$b->id]['Izin']  ?? 0), 'B Izin');
        $this->assertEquals(1, (int)($rekap[$b->id]['Alfa']  ?? 0), 'B Alfa');

        // --- grand totals ---
        $totals = $response->viewData('totals');
        $this->assertEquals(3, (int) $totals['Hadir'], 'Total Hadir');
        $this->assertEquals(1, (int) $totals['Sakit'], 'Total Sakit');
        $this->assertEquals(2, (int) $totals['Izin'],  'Total Izin');
        $this->assertEquals(1, (int) $totals['Alfa'],  'Total Alfa');
    }

    /**
     * Test B: tanpa parameter bulan/tahun harus redirect + session errors.
     *
     * Sebelum fix : controller diam-diam merender zero table (HTTP 200) → GAGAL.
     * Setelah fix  : Laravel $request->validate() redirect + errors bag → LULUS.
     */
    public function test_showRekap_redirects_on_missing_bulan(): void
    {
        $f = $this->createKelasWithDuaSiswa();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.rekap-absensi.show', $f['kelas']->id));

        $response->assertRedirect();
        $response->assertSessionHasErrors(['bulan']);
    }

    /**
     * Test C: bulan=13 (di luar 1–12) harus redirect + session errors.
     *
     * Sebelum fix : whereMonth(13) menghasilkan 0 baris → zero table, status 200 → GAGAL.
     * Setelah fix  : validate between:1,12 gagal → redirect + errors → LULUS.
     */
    public function test_showRekap_redirects_on_invalid_bulan(): void
    {
        $f = $this->createKelasWithDuaSiswa();

        $response = $this->actingAs($this->admin())
            ->get(route('admin.rekap-absensi.show', ['id' => $f['kelas']->id, 'bulan' => 13, 'tahun' => 2024]));

        $response->assertRedirect();
        $response->assertSessionHasErrors(['bulan']);
    }

    // =========================================================================
    // M5.2A: Active-day filtering — admin student recap
    //
    // Bulan uji: Maret 2025
    //   2025-03-01 = Sabtu  (aktif)
    //   2025-03-02 = Minggu (non-aktif → harus difilter)
    //   2025-03-03 = Senin  (aktif)
    //   2025-03-05 = Rabu   (dijadikan libur AcademicCalendar dalam test D2)
    // =========================================================================

    /**
     * Test D1: admin rekap MENGECUALIKAN baris Minggu.
     *
     * Satu absensi Hadir pada 2025-03-02 (Minggu) tidak boleh muncul di rekap.
     * Dua absensi Hadir pada hari aktif (Senin 03, Senin 10) harus tetap dihitung.
     *
     * SEBELUM fix: Minggu ikut terhitung → Hadir=3.
     * SETELAH fix: Minggu dikecualikan   → Hadir=2.
     */
    public function test_admin_rekap_excludes_sunday_rows(): void
    {
        $f     = $this->createKelasWithDuaSiswa();
        $kelas = $f['kelas'];
        $a     = $f['siswaA'];

        // Dua hari aktif (Senin) + satu Minggu
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-03', 'status' => 'Hadir']); // Senin
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-10', 'status' => 'Hadir']); // Senin
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-02', 'status' => 'Hadir']); // Minggu — harus dibuang

        $response = $this->actingAs($this->admin())
            ->get(route('admin.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $response->assertStatus(200);
        $rekap = $response->viewData('rekap');

        $this->assertSame(2, (int) ($rekap[$a->id]['Hadir'] ?? 0), 'Minggu harus dikecualikan dari Hadir');
    }

    /**
     * Test D2: admin rekap MENGECUALIKAN baris pada hari libur AcademicCalendar.
     *
     * AcademicCalendar libur 2025-03-05 (Rabu) → absensi pada hari itu tidak terhitung.
     * Absensi pada 2025-03-03 (Senin) tetap masuk.
     *
     * SEBELUM fix: libur ikut terhitung → Hadir=2.
     * SETELAH fix: libur dikecualikan   → Hadir=1.
     */
    public function test_admin_rekap_excludes_academic_libur_rows(): void
    {
        $f     = $this->createKelasWithDuaSiswa();
        $kelas = $f['kelas'];
        $a     = $f['siswaA'];

        // Buat event libur yang mencakup 2025-03-05
        AcademicCalendar::create([
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nama_event'      => 'Libur Uji D2',
            'tipe'            => 'libur',
            'tanggal_mulai'   => '2025-03-05',
            'tanggal_selesai' => '2025-03-05',
        ]);

        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-03', 'status' => 'Hadir']); // Senin aktif
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-05', 'status' => 'Hadir']); // Rabu libur → harus dibuang

        $response = $this->actingAs($this->admin())
            ->get(route('admin.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $response->assertStatus(200);
        $rekap = $response->viewData('rekap');

        $this->assertSame(1, (int) ($rekap[$a->id]['Hadir'] ?? 0), 'Hari libur harus dikecualikan dari Hadir');
    }

    /**
     * Test D3: admin rekap TETAP MENYERTAKAN baris pada hari Sabtu.
     *
     * Sabtu = hari aktif sekolah; tidak boleh difilter.
     * Absensi Hadir pada 2025-03-01 (Sabtu) harus terhitung.
     *
     * SEBELUM dan SETELAH fix: Hadir=1.  Test ini memverifikasi tidak ada regresi.
     */
    public function test_admin_rekap_includes_saturday_rows(): void
    {
        $f     = $this->createKelasWithDuaSiswa();
        $kelas = $f['kelas'];
        $a     = $f['siswaA'];

        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-01', 'status' => 'Hadir']); // Sabtu aktif

        $response = $this->actingAs($this->admin())
            ->get(route('admin.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $response->assertStatus(200);
        $rekap = $response->viewData('rekap');

        $this->assertSame(1, (int) ($rekap[$a->id]['Hadir'] ?? 0), 'Sabtu harus tetap dihitung');
    }
}
