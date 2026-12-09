<?php

namespace Tests\Feature;

use App\Models\AcademicCalendar;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * M5.2B — active-school-day filtering untuk PDF export absensi siswa
 * (Admin\ReportExportController::studentAttendanceReport).
 *
 * Aturan yang diuji identik dengan M5.2A (rekap HTML admin + guru):
 *   - Minggu (ISO 7)                  → dikecualikan
 *   - AcademicCalendar tipe 'libur'   → dikecualikan
 *   - Sabtu                           → tetap dihitung
 *   - AcademicCalendar 'ujian'/'kegiatan' → tetap dihitung
 *
 * Bulan uji: Maret 2025
 *   2025-03-01 = Sabtu  (aktif)
 *   2025-03-02 = Minggu (non-aktif)
 *   2025-03-03 = Senin  (aktif)
 *   2025-03-04 = Selasa (dijadikan 'ujian' di test D4)
 *   2025-03-05 = Rabu   (dijadikan 'libur' di test D2)
 *   2025-03-06 = Kamis  (dijadikan 'kegiatan' di test D4)
 *   2025-03-10 = Senin  (aktif)
 *
 * PDF tidak benar-benar dirender: facade Pdf di-mock sehingga assertion
 * dilakukan terhadap view data (studentStats/classStats) yang dikirim
 * controller — pola yang sama dipakai AdminTeacherAttendanceControllerTest.
 */
class StudentReportExportTest extends TestCase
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
     * Buat TahunAjaran + Kelas + 1 Siswa terisolasi.
     *
     * @return array{kelas: Kelas, siswa: Siswa}
     */
    private function createKelasWithSiswa(): array
    {
        $uid = uniqid();

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'PDF-' . $uid,
            'semester'     => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas'      => 'Kelas PDF ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = Siswa::create([
            'nis'            => 'PS' . $uid,
            'nama'           => 'Siswa PDF ' . $uid,
            'kelas_id'       => $kelas->id,
            'tempat_lahir'   => 'Test',
            'tanggal_lahir'  => '2015-01-01',
            'jenis_kelamin'  => 'Laki-laki',
            'alamat'         => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp'          => '08000000001',
        ]);

        return compact('kelas', 'siswa');
    }

    /** Mock facade Pdf; $assertData menerima view data yang dikirim controller. */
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

    /** Buat absensi Hadir untuk siswa pada tanggal-tanggal yang diberikan. */
    private function hadirPada(Kelas $kelas, Siswa $siswa, array $tanggals): void
    {
        foreach ($tanggals as $tanggal) {
            Absensi::create([
                'kelas_id' => $kelas->id,
                'siswa_id' => $siswa->id,
                'tanggal'  => $tanggal,
                'status'   => 'Hadir',
            ]);
        }
    }

    /**
     * Panggil endpoint export PDF siswa untuk Maret 2025 dan jalankan assertion
     * terhadap baris studentStats milik $siswa serta classStats.
     */
    private function assertMaret2025(Kelas $kelas, Siswa $siswa, callable $assert): void
    {
        $this->expectPdfView(
            'pdf.student-attendance-monthly',
            'laporan-absensi-siswa-2025-03.pdf',
            function (array $data) use ($siswa, $assert): void {
                $row = collect($data['studentStats'])
                    ->first(fn (array $item) => $item['siswa']->is($siswa));

                $this->assertNotNull($row, 'Baris studentStats untuk siswa uji tidak ditemukan');

                $assert($row, $data['classStats']);
            }
        );

        $this->actingAs($this->admin())
            ->get(route('admin.report.student-attendance', [
                'month'    => '2025-03',
                'kelas_id' => $kelas->id,
            ]))
            ->assertOk();
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * Test D1: PDF siswa MENGECUALIKAN baris Minggu.
     *
     * SEBELUM fix: Minggu ikut terhitung → hadir=3, total=3.
     * SETELAH fix: Minggu dikecualikan   → hadir=2, total=2.
     */
    public function test_pdf_siswa_excludes_sunday_rows(): void
    {
        $f = $this->createKelasWithSiswa();

        // Senin 03, Senin 10 (aktif) + Minggu 02 (harus dibuang)
        $this->hadirPada($f['kelas'], $f['siswa'], ['2025-03-03', '2025-03-10', '2025-03-02']);

        $this->assertMaret2025(
            $f['kelas'],
            $f['siswa'],
            function (array $row, array $classStats): void {
                $this->assertSame(2, $row['hadir'], 'Minggu harus dikecualikan dari hadir');
                $this->assertSame(2, $row['total'], 'Minggu harus dikecualikan dari total');
                $this->assertSame(2, $classStats['hadir'], 'classStats hadir harus mengecualikan Minggu');
                $this->assertSame(2, $classStats['total'], 'classStats total harus mengecualikan Minggu');
            }
        );
    }

    /**
     * Test D2: PDF siswa MENGECUALIKAN baris pada hari libur AcademicCalendar.
     *
     * SEBELUM fix: libur ikut terhitung → hadir=2.
     * SETELAH fix: libur dikecualikan   → hadir=1.
     */
    public function test_pdf_siswa_excludes_academic_libur_rows(): void
    {
        $f = $this->createKelasWithSiswa();

        AcademicCalendar::create([
            'tahun_ajaran_id' => $f['kelas']->tahun_ajaran_id,
            'nama_event'      => 'Libur Uji PDF D2',
            'tipe'            => 'libur',
            'tanggal_mulai'   => '2025-03-05',
            'tanggal_selesai' => '2025-03-05',
        ]);

        // Senin 03 (aktif) + Rabu 05 (libur → harus dibuang)
        $this->hadirPada($f['kelas'], $f['siswa'], ['2025-03-03', '2025-03-05']);

        $this->assertMaret2025(
            $f['kelas'],
            $f['siswa'],
            function (array $row, array $classStats): void {
                $this->assertSame(1, $row['hadir'], 'Hari libur harus dikecualikan dari hadir');
                $this->assertSame(1, $row['total'], 'Hari libur harus dikecualikan dari total');
                $this->assertSame(1, $classStats['hadir'], 'classStats hadir harus mengecualikan libur');
            }
        );
    }

    /**
     * Test D3: PDF siswa TETAP MENYERTAKAN baris hari Sabtu.
     *
     * Sabtu = hari aktif sekolah. Lulus sebelum dan sesudah fix (guard regresi).
     */
    public function test_pdf_siswa_includes_saturday_rows(): void
    {
        $f = $this->createKelasWithSiswa();

        // Sabtu 01 (aktif)
        $this->hadirPada($f['kelas'], $f['siswa'], ['2025-03-01']);

        $this->assertMaret2025(
            $f['kelas'],
            $f['siswa'],
            function (array $row, array $classStats): void {
                $this->assertSame(1, $row['hadir'], 'Sabtu harus tetap dihitung');
                $this->assertSame(1, $row['total'], 'Sabtu harus tetap masuk total');
                $this->assertSame(1, $classStats['hadir'], 'classStats hadir harus menyertakan Sabtu');
            }
        );
    }

    /**
     * Test D4: PDF siswa TETAP MENYERTAKAN baris pada hari 'ujian' dan 'kegiatan'.
     *
     * Hanya tipe 'libur' yang memblokir; ujian/kegiatan adalah hari aktif.
     * Lulus sebelum dan sesudah fix (guard agar filter tidak terlalu agresif).
     */
    public function test_pdf_siswa_includes_ujian_and_kegiatan_rows(): void
    {
        $f = $this->createKelasWithSiswa();

        AcademicCalendar::create([
            'tahun_ajaran_id' => $f['kelas']->tahun_ajaran_id,
            'nama_event'      => 'Ujian Uji PDF D4',
            'tipe'            => 'ujian',
            'tanggal_mulai'   => '2025-03-04',
            'tanggal_selesai' => '2025-03-04',
        ]);

        AcademicCalendar::create([
            'tahun_ajaran_id' => $f['kelas']->tahun_ajaran_id,
            'nama_event'      => 'Kegiatan Uji PDF D4',
            'tipe'            => 'kegiatan',
            'tanggal_mulai'   => '2025-03-06',
            'tanggal_selesai' => '2025-03-06',
        ]);

        // Selasa 04 (ujian) + Kamis 06 (kegiatan) — keduanya tetap aktif
        $this->hadirPada($f['kelas'], $f['siswa'], ['2025-03-04', '2025-03-06']);

        $this->assertMaret2025(
            $f['kelas'],
            $f['siswa'],
            function (array $row, array $classStats): void {
                $this->assertSame(2, $row['hadir'], 'ujian/kegiatan harus tetap dihitung');
                $this->assertSame(2, $row['total'], 'ujian/kegiatan harus tetap masuk total');
                $this->assertSame(2, $classStats['hadir'], 'classStats hadir harus menyertakan ujian/kegiatan');
            }
        );
    }
}
