<?php

namespace Tests\Feature;

use App\Models\AcademicCalendar;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Correctness + authorization tests untuk Guru RekapAbsensiController::show.
 *
 * M3 Slice 5 — tests only, no production code changes.
 *
 * Controller sudah punya validasi dan ownership gate (abort_unless) sejak sebelum M3.
 * Slice ini memverifikasi bahwa:
 *   A. count per-siswa dan grand totals dihitung benar untuk data yang diketahui.
 *   B. guru tanpa jadwal untuk kelas mendapat 403.
 *   C. bulan di luar range 1–12 menyebabkan redirect + session errors.
 *
 * Catatan struktur $rekap vs admin rekap:
 *   Guru  → Collection of (object){siswa, hadir, sakit, izin, alfa}; $totals lowercase.
 *   Admin → array $rekap[siswa_id][Status]; $totals capitalized.
 */
class GuruRekapAbsensiControllerTest extends TestCase
{
    use DatabaseTransactions;

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    /**
     * Buat User(guru) + TahunAjaran + Kelas + Jadwal + 2 Siswa terisolasi.
     * Jadwal wajib ada agar abort_unless(Jadwal::where(guru_id,kelas_id)->exists())
     * di show() tidak menembakkan 403 untuk guru pemilik.
     *
     * @return array{guru: User, kelas: Kelas, siswaA: Siswa, siswaB: Siswa}
     */
    private function createGuruWithKelasAndSiswa(): array
    {
        $uid = uniqid();

        $guru = User::create([
            'name'     => 'Guru Rekap ' . $uid,
            'email'    => 'gururekapg' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TREK-' . $uid,
            'semester'     => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas'      => 'Kelas GRekap ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        // Jadwal inilah yang mendirikan kepemilikan guru atas kelas.
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id'        => $kelas->id,
            'guru_id'         => $guru->id,
            'mata_pelajaran'  => 'Test Mapel',
            'hari'            => 'Senin',
            'jam_mulai'       => '08:00',
            'jam_selesai'     => '09:00',
            'ruangan'         => 'R01',
            'semester'        => '1',
        ]);

        $siswaA = Siswa::create([
            'nis'            => 'GRA' . $uid,
            'nama'           => 'Siswa GA ' . $uid,
            'kelas_id'       => $kelas->id,
            'tempat_lahir'   => 'Test',
            'tanggal_lahir'  => '2015-01-01',
            'jenis_kelamin'  => 'Laki-laki',
            'alamat'         => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp'          => '08000000003',
        ]);

        $siswaB = Siswa::create([
            'nis'            => 'GRB' . $uid,
            'nama'           => 'Siswa GB ' . $uid,
            'kelas_id'       => $kelas->id,
            'tempat_lahir'   => 'Test',
            'tanggal_lahir'  => '2015-01-02',
            'jenis_kelamin'  => 'Perempuan',
            'alamat'         => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp'          => '08000000004',
        ]);

        return compact('guru', 'kelas', 'siswaA', 'siswaB');
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * Test A: count per-siswa dan grand totals dihitung benar untuk data yang diketahui.
     *
     * Siswa A Juli 2024 : 3 × Hadir, 1 × Sakit
     * Siswa B Juli 2024 : 2 × Izin,  1 × Alfa
     * Grand totals      : hadir=3, sakit=1, izin=2, alfa=1
     *
     * $rekap adalah Collection of (object){siswa:Siswa, hadir:int, sakit:int, izin:int, alfa:int}.
     * $totals menggunakan lowercase keys (guru rekap, berbeda dari admin rekap).
     * Semua count sudah di-cast ke (int) di controller, sehingga tidak perlu cast di sini.
     */
    public function test_guru_showRekap_counts_correct_for_owned_kelas(): void
    {
        $f     = $this->createGuruWithKelasAndSiswa();
        $guru  = $f['guru'];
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

        $response = $this->actingAs($guru)
            ->get(route('guru.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 7, 'tahun' => 2024]));

        $response->assertStatus(200);

        // $rekap adalah Collection — cari baris per siswa lewat closure
        $rekap = $response->viewData('rekap');

        $rowA = $rekap->first(fn($r) => $r->siswa->id === $a->id);
        $this->assertNotNull($rowA, 'Baris rekap untuk siswa A tidak ditemukan');
        $this->assertEquals(3, $rowA->hadir, 'A hadir');
        $this->assertEquals(1, $rowA->sakit,  'A sakit');
        $this->assertEquals(0, $rowA->izin,   'A izin');
        $this->assertEquals(0, $rowA->alfa,   'A alfa');

        $rowB = $rekap->first(fn($r) => $r->siswa->id === $b->id);
        $this->assertNotNull($rowB, 'Baris rekap untuk siswa B tidak ditemukan');
        $this->assertEquals(0, $rowB->hadir, 'B hadir');
        $this->assertEquals(0, $rowB->sakit,  'B sakit');
        $this->assertEquals(2, $rowB->izin,   'B izin');
        $this->assertEquals(1, $rowB->alfa,   'B alfa');

        // Grand totals — lowercase keys, nilai sudah integer
        $totals = $response->viewData('totals');
        $this->assertEquals(3, $totals['hadir'], 'Total hadir');
        $this->assertEquals(1, $totals['sakit'],  'Total sakit');
        $this->assertEquals(2, $totals['izin'],   'Total izin');
        $this->assertEquals(1, $totals['alfa'],   'Total alfa');
    }

    /**
     * Test B: guru yang tidak punya jadwal untuk kelas harus mendapat 403.
     *
     * abort_unless memeriksa Jadwal::where(guru_id=auth, kelas_id=$id)->exists().
     * guruA tidak punya jadwal untuk kelas milik guruB → abort(403).
     *
     * Catatan: bulan/tahun valid (7/2024) disertakan agar validasi awal lewat
     * sebelum abort_unless sempat dievaluasi.
     */
    public function test_guru_showRekap_403_for_kelas_not_owned(): void
    {
        // Kelas + jadwal milik guruB; guruA tidak punya jadwal untuk kelas ini.
        $fB   = $this->createGuruWithKelasAndSiswa();
        $uid  = uniqid();
        $guruA = User::create([
            'name'     => 'Guru A ' . $uid,
            'email'    => 'gurua' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);

        $response = $this->actingAs($guruA)
            ->get(route('guru.rekap-absensi.show', ['id' => $fB['kelas']->id, 'bulan' => 7, 'tahun' => 2024]));

        $response->assertStatus(403);
    }

    /**
     * Test C: bulan=13 (di luar 1–12) harus redirect + session errors.
     *
     * Memverifikasi rule 'bulan' => 'between:1,12' di validate() controller.
     * Lulus tanpa perubahan production code — validasi sudah ada sejak sebelum M3.
     */
    public function test_guru_showRekap_rejects_invalid_bulan(): void
    {
        $f = $this->createGuruWithKelasAndSiswa();

        $response = $this->actingAs($f['guru'])
            ->get(route('guru.rekap-absensi.show', ['id' => $f['kelas']->id, 'bulan' => 13, 'tahun' => 2024]));

        $response->assertRedirect();
        $response->assertSessionHasErrors(['bulan']);
    }

    // =========================================================================
    // M5.2A: Active-day filtering — guru student recap
    //
    // Bulan uji: Maret 2025
    //   2025-03-01 = Sabtu  (aktif)
    //   2025-03-02 = Minggu (non-aktif → harus difilter)
    //   2025-03-03 = Senin  (aktif)
    //   2025-03-05 = Rabu   (dijadikan libur AcademicCalendar dalam test E2)
    // =========================================================================

    /**
     * Test E1: guru rekap MENGECUALIKAN baris Minggu.
     *
     * Satu absensi Hadir pada 2025-03-02 (Minggu) tidak boleh muncul di rekap.
     * Dua absensi Hadir pada hari aktif (Senin 03, Senin 10) harus tetap dihitung.
     *
     * SEBELUM fix: Minggu ikut terhitung → hadir=3.
     * SETELAH fix: Minggu dikecualikan   → hadir=2.
     */
    public function test_guru_rekap_excludes_sunday_rows(): void
    {
        $f     = $this->createGuruWithKelasAndSiswa();
        $guru  = $f['guru'];
        $kelas = $f['kelas'];
        $a     = $f['siswaA'];

        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-03', 'status' => 'Hadir']); // Senin
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-10', 'status' => 'Hadir']); // Senin
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-02', 'status' => 'Hadir']); // Minggu — harus dibuang

        $response = $this->actingAs($guru)
            ->get(route('guru.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $response->assertStatus(200);
        $rekap = $response->viewData('rekap');
        $rowA  = $rekap->first(fn($r) => $r->siswa->id === $a->id);

        $this->assertNotNull($rowA, 'Baris rekap siswa A tidak ditemukan');
        $this->assertSame(2, $rowA->hadir, 'Minggu harus dikecualikan dari hadir');
    }

    /**
     * Test E2: guru rekap MENGECUALIKAN baris pada hari libur AcademicCalendar.
     *
     * AcademicCalendar libur 2025-03-05 (Rabu) → absensi pada hari itu tidak terhitung.
     * Absensi pada 2025-03-03 (Senin) tetap masuk.
     *
     * SEBELUM fix: libur ikut terhitung → hadir=2.
     * SETELAH fix: libur dikecualikan   → hadir=1.
     */
    public function test_guru_rekap_excludes_academic_libur_rows(): void
    {
        $f     = $this->createGuruWithKelasAndSiswa();
        $guru  = $f['guru'];
        $kelas = $f['kelas'];
        $a     = $f['siswaA'];

        AcademicCalendar::create([
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nama_event'      => 'Libur Uji E2',
            'tipe'            => 'libur',
            'tanggal_mulai'   => '2025-03-05',
            'tanggal_selesai' => '2025-03-05',
        ]);

        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-03', 'status' => 'Hadir']); // Senin aktif
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-05', 'status' => 'Hadir']); // Rabu libur → harus dibuang

        $response = $this->actingAs($guru)
            ->get(route('guru.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $response->assertStatus(200);
        $rekap = $response->viewData('rekap');
        $rowA  = $rekap->first(fn($r) => $r->siswa->id === $a->id);

        $this->assertNotNull($rowA, 'Baris rekap siswa A tidak ditemukan');
        $this->assertSame(1, $rowA->hadir, 'Hari libur harus dikecualikan dari hadir');
    }

    /**
     * Test E3: guru rekap TETAP MENYERTAKAN baris pada hari Sabtu.
     *
     * Sabtu = hari aktif sekolah; tidak boleh difilter.
     *
     * SEBELUM dan SETELAH fix: hadir=1.  Test ini memverifikasi tidak ada regresi.
     */
    public function test_guru_rekap_includes_saturday_rows(): void
    {
        $f     = $this->createGuruWithKelasAndSiswa();
        $guru  = $f['guru'];
        $kelas = $f['kelas'];
        $a     = $f['siswaA'];

        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-01', 'status' => 'Hadir']); // Sabtu aktif

        $response = $this->actingAs($guru)
            ->get(route('guru.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $response->assertStatus(200);
        $rekap = $response->viewData('rekap');
        $rowA  = $rekap->first(fn($r) => $r->siswa->id === $a->id);

        $this->assertNotNull($rowA, 'Baris rekap siswa A tidak ditemukan');
        $this->assertSame(1, $rowA->hadir, 'Sabtu harus tetap dihitung');
    }

    /**
     * Test F: admin dan guru rekap menghasilkan total yang sama untuk fixture identik.
     *
     * Fixture: 1 Siswa, Maret 2025
     *   2025-03-03 Hadir (Senin aktif)   → terhitung
     *   2025-03-10 Hadir (Senin aktif)   → terhitung
     *   2025-03-02 Sakit (Minggu)        → dikecualikan
     *   2025-03-05 Alfa  (Rabu libur)    → dikecualikan
     *   2025-03-01 Izin  (Sabtu aktif)   → terhitung
     *
     * Expected: hadir=2, sakit=0, izin=1, alfa=0
     *
     * Admin dan guru harus menghasilkan angka identik untuk fixture yang sama.
     */
    public function test_admin_and_guru_rekap_produce_matching_totals(): void
    {
        // --- Setup shared fixture ---
        $guruFixture = $this->createGuruWithKelasAndSiswa();
        $guru        = $guruFixture['guru'];
        $kelas       = $guruFixture['kelas'];
        $a           = $guruFixture['siswaA'];

        AcademicCalendar::create([
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nama_event'      => 'Libur Uji F',
            'tipe'            => 'libur',
            'tanggal_mulai'   => '2025-03-05',
            'tanggal_selesai' => '2025-03-05',
        ]);

        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-03', 'status' => 'Hadir']); // aktif
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-10', 'status' => 'Hadir']); // aktif
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-02', 'status' => 'Sakit']); // Minggu
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-05', 'status' => 'Alfa']);  // libur
        Absensi::create(['kelas_id' => $kelas->id, 'siswa_id' => $a->id, 'tanggal' => '2025-03-01', 'status' => 'Izin']); // Sabtu aktif

        // --- Admin rekap ---
        $admin         = User::where('role', 'admin')->firstOrFail();
        $adminResponse = $this->actingAs($admin)
            ->get(route('admin.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $adminResponse->assertStatus(200);
        $adminRekap = $adminResponse->viewData('rekap');
        $adminRow   = $adminRekap[$a->id] ?? [];

        $adminHadir = (int) ($adminRow['Hadir'] ?? 0);
        $adminSakit = (int) ($adminRow['Sakit'] ?? 0);
        $adminIzin  = (int) ($adminRow['Izin']  ?? 0);
        $adminAlfa  = (int) ($adminRow['Alfa']  ?? 0);

        // --- Guru rekap ---
        $guruResponse = $this->actingAs($guru)
            ->get(route('guru.rekap-absensi.show', ['id' => $kelas->id, 'bulan' => 3, 'tahun' => 2025]));

        $guruResponse->assertStatus(200);
        $guruRekap = $guruResponse->viewData('rekap');
        $guruRow   = $guruRekap->first(fn($r) => $r->siswa->id === $a->id);

        $this->assertNotNull($guruRow, 'Baris rekap guru untuk siswa A tidak ditemukan');

        // --- Matching totals ---
        $this->assertSame($adminHadir, $guruRow->hadir, 'hadir admin vs guru harus sama');
        $this->assertSame($adminSakit, $guruRow->sakit, 'sakit admin vs guru harus sama');
        $this->assertSame($adminIzin,  $guruRow->izin,  'izin admin vs guru harus sama');
        $this->assertSame($adminAlfa,  $guruRow->alfa,  'alfa admin vs guru harus sama');

        // --- Nilai absolut ---
        $this->assertSame(2, $adminHadir, 'hadir: 2 hari aktif');
        $this->assertSame(0, $adminSakit, 'sakit: Minggu dikecualikan');
        $this->assertSame(1, $adminIzin,  'izin: Sabtu aktif');
        $this->assertSame(0, $adminAlfa,  'alfa: libur dikecualikan');
    }
}
