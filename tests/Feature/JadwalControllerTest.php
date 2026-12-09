<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Feature test untuk JadwalController::store()/update(), fokus pada validasi
 * rule 'hari' (Milestone 0, bug #8 & #9 BACKLOG.md):
 * - rule 'hari' sempat dikomentari di store() -> jadwal bisa dibuat tanpa/hari sembarang.
 * - enum 'hari' di update() sempat ada spasi sebelum "Sabtu" -> update ke hari Sabtu gagal.
 *
 * Memakai DatabaseTransactions (bukan RefreshDatabase) supaya tidak menjalankan
 * migrate dan semua data yang dibuat di sini otomatis rollback setelah test.
 */
class JadwalControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function buatTahunAjaranDanKelas(): array
    {
        $tahunAjaran = TahunAjaran::create([
            'tahun_ajaran' => 'TEST-' . uniqid(),
            'semester' => 'Ganjil',
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => 'Kelas Test Jadwal',
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        return [$tahunAjaran, $kelas];
    }

    private function payloadJadwal(int $tahunAjaranId, int $kelasId, int $guruId, string $hari, string $jamMulai = '07:00'): array
    {
        // jam_selesai selalu 1 jam setelah jam_mulai agar valid untuk jam_mulai berapa pun
        // (rule 'jam_selesai' => 'after:jam_mulai').
        $jamSelesai = \Illuminate\Support\Carbon::createFromFormat('H:i', $jamMulai)
            ->addHour()
            ->format('H:i');

        return [
            'tahun_ajaran_id' => $tahunAjaranId,
            'kelas_id' => $kelasId,
            'guru_id' => $guruId,
            'mata_pelajaran' => 'Matematika',
            'hari' => $hari,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'ruangan' => 'R01',
            'semester' => '1',
        ];
    }

    public function test_admin_can_store_jadwal_with_hari_sabtu(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $guru = User::where('role', 'guru')->firstOrFail();
        [$tahunAjaran, $kelas] = $this->buatTahunAjaranDanKelas();

        $response = $this->actingAs($admin)->post(
            route('jadwal.store'),
            $this->payloadJadwal($tahunAjaran->id, $kelas->id, $guru->id, 'Sabtu')
        );

        $response->assertRedirect(route('jadwal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('jadwals', [
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'hari' => 'Sabtu',
        ]);
    }

    /**
     * Regression test untuk bug #9: enum 'hari' di update() dulu
     * "in:Senin,Selasa,Rabu,Kamis,Jumat, Sabtu" (ada spasi) sehingga nilai
     * "Sabtu" yang dikirim client (tanpa spasi) gagal validasi.
     */
    public function test_admin_can_update_jadwal_to_hari_sabtu(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $guru = User::where('role', 'guru')->firstOrFail();
        [$tahunAjaran, $kelas] = $this->buatTahunAjaranDanKelas();

        $jadwal = Jadwal::create($this->payloadJadwal($tahunAjaran->id, $kelas->id, $guru->id, 'Senin'));

        $response = $this->actingAs($admin)->put(
            route('jadwal.update', $jadwal->id),
            $this->payloadJadwal($tahunAjaran->id, $kelas->id, $guru->id, 'Sabtu')
        );

        $response->assertRedirect(route('jadwal.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwal->id,
            'hari' => 'Sabtu',
        ]);
    }

    /**
     * Regression test untuk bug #8: rule 'hari' sempat dikomentari di store()
     * sehingga nilai di luar enum (mis. "Minggu") lolos validasi.
     */
    public function test_store_rejects_hari_outside_enum(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $guru = User::where('role', 'guru')->firstOrFail();
        [$tahunAjaran, $kelas] = $this->buatTahunAjaranDanKelas();

        $response = $this->actingAs($admin)->post(
            route('jadwal.store'),
            $this->payloadJadwal($tahunAjaran->id, $kelas->id, $guru->id, 'Minggu')
        );

        $response->assertSessionHasErrors('hari');
        $this->assertDatabaseMissing('jadwals', [
            'kelas_id' => $kelas->id,
            'hari' => 'Minggu',
        ]);
    }

    public function test_store_accepts_all_six_valid_hari_values(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $guru = User::where('role', 'guru')->firstOrFail();
        [$tahunAjaran, $kelas] = $this->buatTahunAjaranDanKelas();

        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        foreach ($hariList as $index => $hari) {
            // jam_mulai dibuat unik per hari agar tidak kena unique constraint
            // (tahun_ajaran_id, kelas_id, guru_id, hari, jam_mulai).
            $jamMulai = sprintf('%02d:00', 7 + $index);

            $response = $this->actingAs($admin)->post(
                route('jadwal.store'),
                $this->payloadJadwal($tahunAjaran->id, $kelas->id, $guru->id, $hari, $jamMulai)
            );

            $response->assertRedirect(route('jadwal.index'));
            $response->assertSessionDoesntHaveErrors('hari');

            $this->assertDatabaseHas('jadwals', [
                'kelas_id' => $kelas->id,
                'hari' => $hari,
                'jam_mulai' => $jamMulai . ':00',
            ]);
        }
    }
}
