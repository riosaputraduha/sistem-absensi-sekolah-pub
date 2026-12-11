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
 * Input status kehadiran siswa secara bulk: guru memilih satu status, mencentang
 * siswa yang sesuai, lalu menyimpan sekali untuk semua baris terpilih.
 *
 * Memakai DatabaseTransactions (bukan RefreshDatabase) supaya data fixture
 * otomatis rollback dan suite tidak menjalankan migrate ulang.
 */
class AbsensiBulkTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // -------------------------------------------------------------------------
    // Jalur bulk
    // -------------------------------------------------------------------------

    public function test_bulk_menyimpan_satu_status_untuk_semua_siswa_terpilih(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(3);
        $this->catatCheckInHarian($konteks['teacher']);

        $response = $this->actingAs($konteks['guru'])->post(route('guru.absensi.storeBulk'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'status' => 'Izin',
            'siswa_ids' => $konteks['siswa']->pluck('id')->all(),
        ]);

        $response->assertRedirect(route('guru.absensi.showByJadwal', $konteks['jadwal']->id));
        $response->assertSessionHas('success');

        $this->assertSame(
            3,
            Absensi::where('kelas_id', $konteks['kelas']->id)
                ->whereDate('tanggal', '2026-07-22')
                ->where('status', 'Izin')
                ->count(),
            'Ketiga siswa terpilih harus tersimpan dengan satu status yang sama.'
        );
    }

    public function test_bulk_mengubah_status_tanpa_membuat_baris_ganda(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(2);
        $this->catatCheckInHarian($konteks['teacher']);

        $siswa = $konteks['siswa']->first();

        Absensi::create([
            'kelas_id' => $konteks['kelas']->id,
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-07-22',
            'jam_masuk' => '07:05:00',
            'status' => 'Hadir',
            'keterangan' => 'Data awal sebelum bulk.',
        ]);

        $this->actingAs($konteks['guru'])->post(route('guru.absensi.storeBulk'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'status' => 'Alfa',
            'siswa_ids' => [$siswa->id],
        ])->assertSessionHas('success');

        $this->assertSame(
            1,
            Absensi::where('siswa_id', $siswa->id)->whereDate('tanggal', '2026-07-22')->count(),
            'Bulk harus mengubah baris yang ada, bukan menambah baris kedua.'
        );

        $this->assertDatabaseHas('absensi', [
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-07-22',
            'status' => 'Alfa',
            'jam_masuk' => '10:00:00',
        ]);
    }

    public function test_bulk_dengan_status_yang_sama_tidak_menimpa_jam_masuk(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(1);
        $this->catatCheckInHarian($konteks['teacher']);

        $siswa = $konteks['siswa']->first();

        Absensi::create([
            'kelas_id' => $konteks['kelas']->id,
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-07-22',
            'jam_masuk' => '07:05:00',
            'status' => 'Hadir',
            'keterangan' => 'Data awal sebelum bulk.',
        ]);

        $this->actingAs($konteks['guru'])->post(route('guru.absensi.storeBulk'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'status' => 'Hadir',
            'siswa_ids' => [$siswa->id],
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('absensi', [
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-07-22',
            'status' => 'Hadir',
            'jam_masuk' => '07:05:00',
        ]);
    }

    public function test_bulk_membalas_json_untuk_pembaruan_tanpa_muat_ulang(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(2);
        $this->catatCheckInHarian($konteks['teacher']);

        $ids = $konteks['siswa']->pluck('id')->all();

        $respons = $this->actingAs($konteks['guru'])->postJson(route('guru.absensi.storeBulk'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'status' => 'Hadir',
            'siswa_ids' => $ids,
        ]);

        $respons->assertOk()
            ->assertJson([
                'status' => 'Hadir',
                'badge_class' => 'bg-success',
                'jumlah' => 2,
                'tanggal' => '2026-07-22',
            ]);

        $this->assertEqualsCanonicalizing($ids, $respons->json('siswa_ids'));
    }

    public function test_bulk_menolak_siswa_dari_kelas_lain(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(1);
        $this->catatCheckInHarian($konteks['teacher']);

        $siswaLain = $this->buatSiswa($this->buatKelasLain($konteks['tahunAjaran']), 'Siswa Kelas Lain');

        $respons = $this->actingAs($konteks['guru'])->postJson(route('guru.absensi.storeBulk'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'status' => 'Hadir',
            'siswa_ids' => [$konteks['siswa']->first()->id, $siswaLain->id],
        ]);

        $respons->assertStatus(422);

        $this->assertSame(
            0,
            Absensi::whereIn('siswa_id', [$konteks['siswa']->first()->id, $siswaLain->id])->count(),
            'Satu id di luar kelas membatalkan seluruh permintaan, bukan menyimpan sebagian.'
        );
    }

    public function test_bulk_ditolak_tanpa_check_in_harian(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(2);

        $respons = $this->actingAs($konteks['guru'])->post(route('guru.absensi.storeBulk'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'status' => 'Hadir',
            'siswa_ids' => $konteks['siswa']->pluck('id')->all(),
        ]);

        $respons->assertRedirect(route('guru.absensi.showByJadwal', $konteks['jadwal']->id));
        $respons->assertSessionHas('error');

        $this->assertSame(
            0,
            Absensi::where('kelas_id', $konteks['kelas']->id)->count(),
            'Tanpa check-in harian tidak ada satu pun baris absensi yang boleh tersimpan.'
        );
    }

    public function test_bulk_menolak_pilihan_kosong(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(2);
        $this->catatCheckInHarian($konteks['teacher']);

        $respons = $this->actingAs($konteks['guru'])->postJson(route('guru.absensi.storeBulk'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'status' => 'Hadir',
            'siswa_ids' => [],
        ]);

        $respons->assertStatus(422)->assertJsonValidationErrors('siswa_ids');
    }

    // -------------------------------------------------------------------------
    // jalur per siswa: kelas ditentukan jadwal, bukan input klien
    // -------------------------------------------------------------------------

    public function test_storeManual_menolak_siswa_dari_kelas_lain(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(1);
        $this->catatCheckInHarian($konteks['teacher']);

        $kelasLain = $this->buatKelasLain($konteks['tahunAjaran']);
        $siswaLain = $this->buatSiswa($kelasLain, 'Siswa Kelas Lain');

        $respons = $this->actingAs($konteks['guru'])->post(route('guru.absensi.storeManual'), [
            'jadwal_id' => $konteks['jadwal']->id,
            'kelas_id' => $kelasLain->id, // dikirim klien, harus diabaikan controller
            'siswa_id' => $siswaLain->id,
            'status' => 'Hadir',
        ]);

        $respons->assertRedirect(route('guru.absensi.showByJadwal', $konteks['jadwal']->id));
        $respons->assertSessionHas('error');

        $this->assertSame(0, Absensi::where('siswa_id', $siswaLain->id)->count());
    }

    // -------------------------------------------------------------------------
    // Render halaman
    // -------------------------------------------------------------------------

    public function test_halaman_absensi_merender_form_bulk(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(2);
        $this->catatCheckInHarian($konteks['teacher']);

        $this->actingAs($konteks['guru'])
            ->get(route('guru.absensi.showByJadwal', $konteks['jadwal']->id))
            ->assertOk()
            ->assertSee('id="formAbsensiBulk"', false)
            ->assertSee('name="siswa_ids[]"', false)
            ->assertSee('Simpan status');
    }

    public function test_halaman_absensi_tanpa_check_in_tidak_menampilkan_form_bulk(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-22 10:00:00', 'Asia/Jakarta'));

        $konteks = $this->buatKonteks(2);

        $this->actingAs($konteks['guru'])
            ->get(route('guru.absensi.showByJadwal', $konteks['jadwal']->id))
            ->assertOk()
            ->assertDontSee('id="formAbsensiBulk"', false)
            ->assertDontSee('name="siswa_ids[]"', false)
            ->assertSee('Input absensi siswa hanya dapat dilakukan');
    }

    // -------------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------------

    /**
     * Buat fixture lengkap: User(guru) + Teacher + TahunAjaran + Kelas + siswa + Jadwal.
     *
     * @return array{guru: User, teacher: Teacher, tahunAjaran: TahunAjaran, kelas: Kelas, siswa: \Illuminate\Support\Collection, jadwal: Jadwal}
     */
    private function buatKonteks(int $jumlahSiswa = 3): array
    {
        $uid = uniqid();

        $guru = User::create([
            'name' => 'Guru Bulk ' . $uid,
            'email' => 'gurubulk' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role' => 'guru',
        ]);

        $teacher = Teacher::create([
            'user_id' => $guru->id,
            'nip' => 'BLK' . $uid,
            'nama' => 'Guru Bulk ' . $uid,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'tempat_lahir' => 'Test',
            'alamat' => 'Test',
        ]);

        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-BULK-' . $uid,
            'semester' => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas Bulk ' . $uid,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $siswa = collect();

        for ($i = 1; $i <= $jumlahSiswa; $i++) {
            $siswa->push($this->buatSiswa($kelas, 'Siswa Bulk ' . $i));
        }

        // Jadwal mencakup seluruh hari Rabu supaya gating "jadwal aktif" pasti lolos
        // pada jam test 10:00.
        $jadwal = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mata_pelajaran' => 'Test Bulk',
            'hari' => 'Rabu',
            'jam_mulai' => '00:00',
            'jam_selesai' => '23:59',
            'ruangan' => 'T01',
            'semester' => '1',
        ]);

        return compact('guru', 'teacher', 'tahunAjaran', 'kelas', 'siswa', 'jadwal');
    }

    private function buatKelasLain(TahunAjaran $tahunAjaran): Kelas
    {
        return Kelas::create([
            'nama_kelas' => 'Kelas Lain ' . uniqid(),
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);
    }

    private function buatSiswa(Kelas $kelas, string $nama): Siswa
    {
        return Siswa::create([
            'nis' => 'NIS' . uniqid(),
            'nama' => $nama,
            'kelas_id' => $kelas->id,
            'tempat_lahir' => 'Test',
            'tanggal_lahir' => '2015-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Test',
            'nama_orang_tua' => 'Test',
            'no_hp' => '080000000000',
        ]);
    }

    private function catatCheckInHarian(Teacher $teacher): void
    {
        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'jadwal_id' => null,
            'kelas_id' => null,
            'tanggal' => now()->toDateString(),
            'check_in_time' => now(),
            'status' => 'hadir',
            'keterangan' => 'Check-in harian untuk test bulk.',
        ]);
    }
}
