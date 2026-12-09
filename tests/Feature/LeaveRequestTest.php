<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * M4 Slice 1 — Characterization tests: alur pengajuan izin guru dan
 * persetujuan admin/kepala sekolah.
 *
 * Tujuan: mengunci perilaku sekarang sebelum perubahan skema/controller
 * di Slice 2 ke depan.
 *
 * Bug yang dikonfirmasi oleh test ini:
 *   H1 – rejection_reason diterima controller tapi tidak tersimpan ke DB
 *         karena kolom belum ada di tabel leave_requests. FIXED M4 Slice 2
 *         (kolom rejection_reason + decided_at ditambahkan & dipersist).
 *   M2 – route edit/update resource ada tapi controller tidak
 *         mengimplementasikannya (BadMethodCallException / 500 laten bila
 *         diakses). FIXED M4 Slice 3 — route dipersempit ke
 *         ->only(['index','create','store','show','destroy']).
 *
 * Semua test memakai DatabaseTransactions → rollback otomatis, tidak perlu
 * migrate/seed ulang.
 */
class LeaveRequestTest extends TestCase
{
    use DatabaseTransactions;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Kembalikan user admin dari seeder (sudah punya Spatie role 'admin').
     * AdminMiddleware hanya mengecek hasRole('admin') — bukan kolom role.
     */
    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    /**
     * Kembalikan user principal dari seeder (sudah punya Spatie role 'principal').
     * PrincipalMiddleware hanya mengecek hasRole('principal') — bukan kolom role.
     */
    private function principal(): User
    {
        return User::where('role', 'principal')->firstOrFail();
    }

    /**
     * Buat user guru baru yang terisolasi via uniqid().
     *
     * isGuru middleware mengecek kolom role langsung (role === 'guru'),
     * sehingga cukup set kolom — tidak perlu assignRole Spatie.
     */
    private function makeGuru(): User
    {
        $uid = uniqid();

        return User::create([
            'name'     => 'Test Guru ' . $uid,
            'email'    => 'testlr' . $uid . '@test.test',
            'password' => bcrypt('password'),
            'role'     => 'guru',
        ]);
    }

    /**
     * Buat LeaveRequest langsung di DB untuk user yang diberikan.
     * Default: pending, tanggal masa depan, tanpa dokumen.
     *
     * @param array<string, mixed> $overrides
     */
    private function makeLeave(User $guru, array $overrides = []): LeaveRequest
    {
        return LeaveRequest::create(array_merge([
            'user_id'         => $guru->id,
            'jenis_izin'      => 'izin',
            'tanggal_mulai'   => '2030-01-15',
            'tanggal_selesai' => '2030-01-17',
            'alasan'          => 'Keperluan keluarga mendesak untuk pengajuan test',
            'dokumen'         => null,
            'status'          => 'pending',
        ], $overrides));
    }

    // -------------------------------------------------------------------------
    // 1. Guru store: row tersimpan dengan status pending
    // -------------------------------------------------------------------------

    /** Submit izin → baris baru di leave_requests dengan status pending. */
    public function test_guru_store_izin_membuat_baris_pending(): void
    {
        $guru = $this->makeGuru();

        $response = $this->actingAs($guru)->post(route('guru.leave-request.store'), [
            'jenis_izin'      => 'izin',
            'tanggal_mulai'   => '2030-01-15',
            'tanggal_selesai' => '2030-01-17',
            'alasan'          => 'Keperluan keluarga mendesak untuk pengajuan test',
        ]);

        $response->assertRedirect(route('guru.leave-request.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'user_id'    => $guru->id,
            'jenis_izin' => 'izin',
            'status'     => 'pending',
            'dokumen'    => null,
        ]);
    }

    /** jenis_izin = 'sakit' juga diterima dan tersimpan pending. */
    public function test_guru_store_sakit_membuat_baris_pending(): void
    {
        $guru = $this->makeGuru();

        $this->actingAs($guru)->post(route('guru.leave-request.store'), [
            'jenis_izin'      => 'sakit',
            'tanggal_mulai'   => '2030-02-01',
            'tanggal_selesai' => '2030-02-03',
            'alasan'          => 'Sakit demam dan perlu istirahat penuh selama pemulihan',
        ]);

        $this->assertDatabaseHas('leave_requests', [
            'user_id'    => $guru->id,
            'jenis_izin' => 'sakit',
            'status'     => 'pending',
        ]);
    }

    /** jenis_izin = 'cuti' juga diterima dan tersimpan pending. */
    public function test_guru_store_cuti_membuat_baris_pending(): void
    {
        $guru = $this->makeGuru();

        $this->actingAs($guru)->post(route('guru.leave-request.store'), [
            'jenis_izin'      => 'cuti',
            'tanggal_mulai'   => '2030-03-10',
            'tanggal_selesai' => '2030-03-14',
            'alasan'          => 'Cuti tahunan untuk keperluan perjalanan keluarga',
        ]);

        $this->assertDatabaseHas('leave_requests', [
            'user_id'    => $guru->id,
            'jenis_izin' => 'cuti',
            'status'     => 'pending',
        ]);
    }

    /**
     * Upload dokumen → path tersimpan di kolom dokumen, file ada di disk local.
     * M4 Slice 5: Controller menyimpan ke 'leave-documents/' pada disk 'local'
     * (bukan lagi 'public') agar file tidak dapat diakses langsung via URL statis.
     */
    public function test_guru_store_dengan_dokumen_menyimpan_path_dan_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $guru = $this->makeGuru();
        $file = UploadedFile::fake()->create('surat-dokter.pdf', 200, 'application/pdf');

        $this->actingAs($guru)->post(route('guru.leave-request.store'), [
            'jenis_izin'      => 'sakit',
            'tanggal_mulai'   => '2030-02-01',
            'tanggal_selesai' => '2030-02-03',
            'alasan'          => 'Sakit demam dan perlu istirahat penuh selama pemulihan',
            'dokumen'         => $file,
        ]);

        $leave = LeaveRequest::where('user_id', $guru->id)->latest()->firstOrFail();

        $this->assertNotNull($leave->dokumen, 'Path dokumen harus tersimpan di DB');
        $this->assertStringStartsWith('leave-documents/', $leave->dokumen);
        Storage::disk('local')->assertExists($leave->dokumen);
    }

    // -------------------------------------------------------------------------
    // 2. Ownership: guru tidak boleh show/destroy izin guru lain
    // -------------------------------------------------------------------------

    /** GuruB mencoba show izin GuruA → 403 Forbidden. */
    public function test_guru_tidak_bisa_show_izin_guru_lain(): void
    {
        $guruA = $this->makeGuru();
        $guruB = $this->makeGuru();
        $leave = $this->makeLeave($guruA);

        $this->actingAs($guruB)
            ->get(route('guru.leave-request.show', $leave))
            ->assertForbidden();
    }

    /** GuruB mencoba destroy izin GuruA → 403 Forbidden, baris tetap ada. */
    public function test_guru_tidak_bisa_hapus_izin_guru_lain(): void
    {
        $guruA = $this->makeGuru();
        $guruB = $this->makeGuru();
        $leave = $this->makeLeave($guruA);

        $this->actingAs($guruB)
            ->delete(route('guru.leave-request.destroy', $leave))
            ->assertForbidden();

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id]);
    }

    // -------------------------------------------------------------------------
    // 3. Destroy rule: hanya izin berstatus pending yang bisa dihapus
    // -------------------------------------------------------------------------

    /** Guru menghapus izin pending milik sendiri → sukses, baris terhapus. */
    public function test_guru_bisa_hapus_izin_pending_sendiri(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'pending']);

        $this->actingAs($guru)
            ->delete(route('guru.leave-request.destroy', $leave))
            ->assertRedirect(route('guru.leave-request.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('leave_requests', ['id' => $leave->id]);
    }

    /** Guru mencoba hapus izin approved milik sendiri → redirect + error flash, baris tetap. */
    public function test_guru_tidak_bisa_hapus_izin_approved(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'approved']);

        $response = $this->actingAs($guru)
            ->delete(route('guru.leave-request.destroy', $leave));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'approved']);
    }

    /** Guru mencoba hapus izin rejected milik sendiri → redirect + error flash, baris tetap. */
    public function test_guru_tidak_bisa_hapus_izin_rejected(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'rejected']);

        $response = $this->actingAs($guru)
            ->delete(route('guru.leave-request.destroy', $leave));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'rejected']);
    }

    // -------------------------------------------------------------------------
    // 4. Date validation
    // -------------------------------------------------------------------------

    /**
     * tanggal_selesai sebelum tanggal_mulai → validation error pada
     * 'tanggal_selesai' (aturan after_or_equal:tanggal_mulai).
     */
    public function test_store_tolak_tanggal_selesai_sebelum_mulai(): void
    {
        $guru = $this->makeGuru();

        $response = $this->actingAs($guru)->post(route('guru.leave-request.store'), [
            'jenis_izin'      => 'izin',
            'tanggal_mulai'   => '2030-01-15',
            'tanggal_selesai' => '2030-01-14', // satu hari sebelum mulai
            'alasan'          => 'Keperluan keluarga mendesak untuk pengajuan test',
        ]);

        $response->assertSessionHasErrors('tanggal_selesai');
        $this->assertDatabaseMissing('leave_requests', ['user_id' => $guru->id]);
    }

    /**
     * tanggal_mulai = kemarin → validation error pada 'tanggal_mulai'
     * (aturan after_or_equal:today).
     */
    public function test_store_tolak_tanggal_mulai_kemarin(): void
    {
        $guru = $this->makeGuru();

        $response = $this->actingAs($guru)->post(route('guru.leave-request.store'), [
            'jenis_izin'      => 'izin',
            'tanggal_mulai'   => Carbon::yesterday()->toDateString(),
            'tanggal_selesai' => Carbon::today()->toDateString(),
            'alasan'          => 'Keperluan keluarga mendesak untuk pengajuan test',
        ]);

        $response->assertSessionHasErrors('tanggal_mulai');
        $this->assertDatabaseMissing('leave_requests', ['user_id' => $guru->id]);
    }

    // -------------------------------------------------------------------------
    // 5. Admin: approve
    // -------------------------------------------------------------------------

    /** Admin approve izin pending → status = approved, approved_by = admin.id. */
    public function test_admin_approve_set_status_approved_dan_approved_by(): void
    {
        $admin = $this->admin();
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->post(route('admin.leave-request.approve', $leave));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'id'          => $leave->id,
            'status'      => 'approved',
            'approved_by' => $admin->id,
        ]);
    }

    /** Admin mencoba approve izin yang sudah approved → diblokir, error flash. */
    public function test_admin_approve_diblokir_jika_sudah_tidak_pending(): void
    {
        $admin = $this->admin();
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'approved', 'approved_by' => $admin->id]);

        $response = $this->actingAs($admin)
            ->post(route('admin.leave-request.approve', $leave));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Status tidak boleh berubah.
        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'approved']);
    }

    // -------------------------------------------------------------------------
    // 6. Admin: reject + karakterisasi rejection_reason tidak tersimpan
    // -------------------------------------------------------------------------

    /**
     * Admin reject izin pending → status = rejected, approved_by = admin.id,
     * rejection_reason tersimpan, decided_at terisi (M4 Slice 2).
     */
    public function test_admin_reject_set_status_rejected_dan_approved_by(): void
    {
        $admin = $this->admin();
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'pending']);

        $response = $this->actingAs($admin)
            ->post(route('admin.leave-request.reject', $leave), [
                'rejection_reason' => 'Tidak ada guru pengganti tersedia',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'id'                => $leave->id,
            'status'            => 'rejected',
            'approved_by'       => $admin->id,
            'rejection_reason'  => 'Tidak ada guru pengganti tersedia',
        ]);

        $this->assertNotNull($leave->refresh()->decided_at, 'decided_at harus terisi setelah reject');
    }

    /** Admin approve izin pending → decided_at ikut terisi (M4 Slice 2). */
    public function test_admin_approve_mengisi_decided_at(): void
    {
        $admin = $this->admin();
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.leave-request.approve', $leave));

        $this->assertNotNull($leave->refresh()->decided_at, 'decided_at harus terisi setelah approve');
    }

    /** Admin mencoba reject izin yang sudah rejected → diblokir, error flash. */
    public function test_admin_reject_diblokir_jika_sudah_tidak_pending(): void
    {
        $admin = $this->admin();
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['status' => 'rejected', 'approved_by' => $admin->id]);

        $response = $this->actingAs($admin)
            ->post(route('admin.leave-request.reject', $leave), [
                'rejection_reason' => 'Coba tolak kedua kali',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('leave_requests', ['id' => $leave->id, 'status' => 'rejected']);
    }

    /**
     * Bug H1 diperbaiki di M4 Slice 2: kolom rejection_reason dan decided_at
     * sekarang ada di tabel leave_requests dan diisi oleh controller.
     */
    public function test_kolom_rejection_reason_dan_decided_at_ada_di_skema(): void
    {
        $this->assertTrue(
            Schema::hasColumn('leave_requests', 'rejection_reason'),
            'M4 Slice 2: kolom rejection_reason harus sudah ada'
        );
        $this->assertTrue(
            Schema::hasColumn('leave_requests', 'decided_at'),
            'M4 Slice 2: kolom decided_at harus sudah ada'
        );
    }

    // -------------------------------------------------------------------------
    // 6b. M4 Slice 3 — route edit/update guru.leave-request dihapus (Bug M2)
    // -------------------------------------------------------------------------

    /**
     * Bug M2 diperbaiki di M4 Slice 3: Route::resource guru leave-request
     * dipersempit ke ->only([...]) — edit/update tidak lagi terdaftar
     * karena controller tidak pernah mengimplementasikannya.
     */
    public function test_route_guru_leave_request_create_tetap_terdaftar(): void
    {
        $this->assertTrue(
            \Illuminate\Support\Facades\Route::has('guru.leave-request.create'),
            'M4 Slice 3: route create harus tetap tersedia setelah resource dipersempit'
        );
    }

    public function test_route_guru_leave_request_edit_tidak_terdaftar(): void
    {
        $this->assertFalse(
            \Illuminate\Support\Facades\Route::has('guru.leave-request.edit'),
            'M4 Slice 3: route edit seharusnya sudah dihapus dari resource'
        );
    }

    public function test_route_guru_leave_request_update_tidak_terdaftar(): void
    {
        $this->assertFalse(
            \Illuminate\Support\Facades\Route::has('guru.leave-request.update'),
            'M4 Slice 3: route update seharusnya sudah dihapus dari resource'
        );
    }

    /**
     * Akses langsung ke URI edit lama (tanpa lewat helper route()) →
     * 404 Not Found, bukan lagi BadMethodCallException/500.
     */
    public function test_akses_langsung_uri_edit_leave_request_menghasilkan_404(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru);

        $this->actingAs($guru)
            ->get('/leave-request/' . $leave->id . '/edit')
            ->assertNotFound();
    }

    /**
     * URI '/leave-request/{id}' masih terdaftar untuk GET (show) & DELETE
     * (destroy) — jadi PUT ke URI yang sama menghasilkan 405 Method Not
     * Allowed (bukan 404), sesuai perilaku standar Laravel/Symfony router
     * saat path cocok tapi method tidak. Yang penting: bukan lagi
     * BadMethodCallException/500.
     */
    public function test_akses_langsung_uri_update_leave_request_menghasilkan_405(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru);

        $this->actingAs($guru)
            ->put('/leave-request/' . $leave->id, ['alasan' => 'coba update'])
            ->assertStatus(405);
    }

    /**
     * PATCH juga merupakan method update resource Laravel. Path tetap cocok
     * dengan show/destroy, tetapi update sudah dihapus sehingga hasilnya 405.
     */
    public function test_akses_langsung_uri_patch_leave_request_menghasilkan_405(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru);

        $this->actingAs($guru)
            ->patch('/leave-request/' . $leave->id, ['alasan' => 'coba update via patch'])
            ->assertStatus(405);
    }

    // -------------------------------------------------------------------------
    // 7. Principal: bisa approve dan reject
    // -------------------------------------------------------------------------

    /** Kepala sekolah approve izin pending → status = approved, approved_by = principal.id. */
    public function test_principal_bisa_approve_izin(): void
    {
        $principal = $this->principal();
        $guru      = $this->makeGuru();
        $leave     = $this->makeLeave($guru, ['status' => 'pending']);

        $response = $this->actingAs($principal)
            ->post(route('principal.leave-request.approve', $leave));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'id'          => $leave->id,
            'status'      => 'approved',
            'approved_by' => $principal->id,
        ]);
    }

    /** Kepala sekolah reject izin pending → status = rejected, approved_by = principal.id. */
    public function test_principal_bisa_reject_izin(): void
    {
        $principal = $this->principal();
        $guru      = $this->makeGuru();
        $leave     = $this->makeLeave($guru, ['status' => 'pending']);

        $response = $this->actingAs($principal)
            ->post(route('principal.leave-request.reject', $leave), [
                'rejection_reason' => 'Kepala sekolah belum menyetujui keperluan ini',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('leave_requests', [
            'id'          => $leave->id,
            'status'      => 'rejected',
            'approved_by' => $principal->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // M4 Slice 5 — Secure document download
    // -------------------------------------------------------------------------

    /** GET download tanpa auth → redirect ke login (auth middleware). */
    public function test_unauthenticated_download_redirects_to_login(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['dokumen' => 'leave-documents/test.pdf']);

        $this->get(route('guru.leave-request.dokumen', $leave))
            ->assertRedirect(route('login'));
    }

    /** GuruB mengunduh dokumen GuruA → 403 Forbidden. */
    public function test_guru_lain_download_dokumen_403(): void
    {
        $guruA = $this->makeGuru();
        $guruB = $this->makeGuru();
        $leave = $this->makeLeave($guruA, ['dokumen' => 'leave-documents/test.pdf']);

        $this->actingAs($guruB)
            ->get(route('guru.leave-request.dokumen', $leave))
            ->assertForbidden();
    }

    /** Guru pemilik mengunduh dokumen sendiri (ada di local disk) → 200. */
    public function test_guru_pemilik_download_dokumen_sendiri_200(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $guru  = $this->makeGuru();
        $path  = 'leave-documents/test.pdf';
        Storage::disk('local')->put($path, 'dummy content');
        $leave = $this->makeLeave($guru, ['dokumen' => $path]);

        $this->actingAs($guru)
            ->get(route('guru.leave-request.dokumen', $leave))
            ->assertOk();
    }

    /** Admin mengunduh dokumen milik guru → 200. */
    public function test_admin_download_dokumen_200(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $guru  = $this->makeGuru();
        $path  = 'leave-documents/test.pdf';
        Storage::disk('local')->put($path, 'dummy content');
        $leave = $this->makeLeave($guru, ['dokumen' => $path]);

        $this->actingAs($admin)
            ->get(route('admin.leave-request.dokumen', $leave))
            ->assertOk();
    }

    /** Principal mengunduh dokumen milik guru → 200. */
    public function test_principal_download_dokumen_200(): void
    {
        Storage::fake('local');

        $principal = $this->principal();
        $guru      = $this->makeGuru();
        $path      = 'leave-documents/test.pdf';
        Storage::disk('local')->put($path, 'dummy content');
        $leave     = $this->makeLeave($guru, ['dokumen' => $path]);

        $this->actingAs($principal)
            ->get(route('principal.leave-request.dokumen', $leave))
            ->assertOk();
    }

    /** Upload baru disimpan di disk local, bukan disk public. */
    public function test_store_menyimpan_file_ke_local_disk_bukan_public(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $guru = $this->makeGuru();
        $file = UploadedFile::fake()->create('surat-izin.pdf', 200, 'application/pdf');

        $this->actingAs($guru)->post(route('guru.leave-request.store'), [
            'jenis_izin'      => 'izin',
            'tanggal_mulai'   => '2030-04-01',
            'tanggal_selesai' => '2030-04-02',
            'alasan'          => 'Keperluan administrasi keluarga yang mendesak sekali',
            'dokumen'         => $file,
        ]);

        $leave = LeaveRequest::where('user_id', $guru->id)->latest()->firstOrFail();

        $this->assertNotNull($leave->dokumen);
        $this->assertStringStartsWith('leave-documents/', $leave->dokumen);
        Storage::disk('local')->assertExists($leave->dokumen);
        Storage::disk('public')->assertMissing($leave->dokumen);
    }

    /** Dokumen lama di public disk (legacy) tetap dapat diunduh via route fallback. */
    public function test_legacy_public_disk_dokumen_tetap_bisa_didownload(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $guru  = $this->makeGuru();
        $path  = 'leave-documents/legacy.pdf';
        // Hanya ada di disk public (legacy), tidak di local
        Storage::disk('public')->put($path, 'legacy content');
        $leave = $this->makeLeave($guru, ['dokumen' => $path]);

        $this->actingAs($guru)
            ->get(route('guru.leave-request.dokumen', $leave))
            ->assertOk();
    }

    /** dokumen null → 404 Not Found. */
    public function test_download_dokumen_null_returns_404(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru, ['dokumen' => null]);

        $this->actingAs($guru)
            ->get(route('guru.leave-request.dokumen', $leave))
            ->assertNotFound();
    }

    /** destroy menghapus file dari local disk jika ada di sana. */
    public function test_destroy_menghapus_file_dari_local_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $guru  = $this->makeGuru();
        $path  = 'leave-documents/test.pdf';
        Storage::disk('local')->put($path, 'content');
        $leave = $this->makeLeave($guru, ['dokumen' => $path]);

        $this->actingAs($guru)
            ->delete(route('guru.leave-request.destroy', $leave))
            ->assertRedirect(route('guru.leave-request.index'));

        Storage::disk('local')->assertMissing($path);
    }

    /** destroy menghapus file dari public disk (fallback) jika tidak ada di local. */
    public function test_destroy_menghapus_file_dari_public_disk_fallback(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $guru  = $this->makeGuru();
        $path  = 'leave-documents/legacy.pdf';
        // Legacy: hanya ada di public
        Storage::disk('public')->put($path, 'legacy content');
        $leave = $this->makeLeave($guru, ['dokumen' => $path]);

        $this->actingAs($guru)
            ->delete(route('guru.leave-request.destroy', $leave))
            ->assertRedirect(route('guru.leave-request.index'));

        Storage::disk('public')->assertMissing($path);
    }

    // -------------------------------------------------------------------------
    // 8. Guru tidak boleh mengakses route approval (admin & principal)
    // -------------------------------------------------------------------------

    /**
     * Guru mencoba POST ke admin approve → AdminMiddleware mengalihkan ke pemilah
     * dashboard (bukan 403 dan bukan login, agar tidak terjadi loop redirect)
     * karena hasRole('admin') false.
     */
    public function test_guru_tidak_bisa_akses_admin_approve(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru);

        $this->actingAs($guru)
            ->post(route('admin.leave-request.approve', $leave))
            ->assertRedirect(route('dashboard.redirect'));
    }

    public function test_guru_tidak_bisa_akses_admin_reject(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru);

        $this->actingAs($guru)
            ->post(route('admin.leave-request.reject', $leave), [
                'rejection_reason' => 'test',
            ])
            ->assertRedirect(route('dashboard.redirect'));
    }

    /**
     * Guru mencoba POST ke principal approve → PrincipalMiddleware mengalihkan ke
     * pemilah dashboard karena hasRole('principal') false.
     */
    public function test_guru_tidak_bisa_akses_principal_approve(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru);

        $this->actingAs($guru)
            ->post(route('principal.leave-request.approve', $leave))
            ->assertRedirect(route('dashboard.redirect'));
    }

    public function test_guru_tidak_bisa_akses_principal_reject(): void
    {
        $guru  = $this->makeGuru();
        $leave = $this->makeLeave($guru);

        $this->actingAs($guru)
            ->post(route('principal.leave-request.reject', $leave), [
                'rejection_reason' => 'test',
            ])
            ->assertRedirect(route('dashboard.redirect'));
    }
}
