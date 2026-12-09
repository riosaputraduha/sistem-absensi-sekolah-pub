<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Verifikasi LoginController::redirectTo() mengarahkan ke halaman yang tepat
 * sesuai peran, termasuk fallback kolom legacy users.role.
 *
 * Catatan path:
 *   - admin.dashboard   → /admin      (prefix admin + GET /)
 *   - guru.dashboard    → /dashboard  (GET /dashboard)
 *   - principal.dashboard → /principal (prefix principal + GET /)
 *
 * Memakai DatabaseTransactions agar rollback otomatis; tidak menjalankan migrate.
 */
class LoginFlowTest extends TestCase
{
    use DatabaseTransactions;

    /** Nilai captcha tetap yang diinjeksi ke session sebelum POST /login. */
    private const CAPTCHA_ANSWER = 7;

    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan spatie roles tersedia di DB (test memakai DatabaseTransactions,
        // bukan RefreshDatabase, jadi roles dari RoleSeeder sudah ada di DB nyata).
        foreach (['admin', 'teacher', 'principal'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    /**
     * POST ke /login dengan captcha yang sudah di-inject ke session.
     * Mengembalikan TestResponse tanpa mengikuti redirect.
     */
    private function attemptLogin(string $email): \Illuminate\Testing\TestResponse
    {
        return $this->withSession([
            'login_captcha_answer'   => self::CAPTCHA_ANSWER,
            'login_captcha_question' => 'Berapa hasil dari 3 + 4?',
        ])->post('/login', [
            'email'          => $email,
            'password'       => 'password',
            'captcha_answer' => self::CAPTCHA_ANSWER,
        ]);
    }

    /** POST /login sebagai admin (spatie role 'admin') → redirect /admin */
    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $user->syncRoles(['admin']);

        $this->attemptLogin($user->email)->assertRedirect('/admin');
    }

    /**
     * POST /login sebagai guru dengan role legacy (users.role='guru') tanpa spatie role
     * → redirectTo() harus jatuh ke fallback kolom dan tetap redirect /dashboard.
     * GET /dashboard juga harus lolos isGuru middleware (via kolom role='guru').
     */
    public function test_guru_legacy_role_login_redirects_to_dashboard(): void
    {
        // Sengaja tidak syncRoles — user ini hanya punya kolom users.role='guru'.
        $user = User::factory()->create(['role' => 'guru']);

        $this->attemptLogin($user->email)->assertRedirect('/dashboard');

        // Middleware isGuru harus lolos via kolom legacy (users.role='guru').
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    /** POST /login sebagai guru dengan spatie role 'teacher' → redirect /dashboard */
    public function test_teacher_spatie_role_login_redirects_to_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'teacher']);
        $user->syncRoles(['teacher']);

        $this->attemptLogin($user->email)->assertRedirect('/dashboard');
    }

    /**
     * Setelah login sebagai teacher (spatie role), GET /dashboard harus 200.
     * Verifikasi isGuru middleware menerima hasRole('teacher') maupun role='teacher'.
     */
    public function test_teacher_spatie_role_can_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'teacher']);
        $user->syncRoles(['teacher']);

        // Middleware isGuru harus lolos via spatie hasRole('teacher').
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    /** POST /login sebagai principal (spatie role 'principal') → redirect /principal */
    public function test_principal_login_redirects_to_principal_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'principal']);
        $user->syncRoles(['principal']);

        $this->attemptLogin($user->email)->assertRedirect('/principal');
    }
}
