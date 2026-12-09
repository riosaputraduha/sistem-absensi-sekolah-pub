<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Root tidak lagi mengembalikan 200 langsung sejak HomeController::redirectByRole
     * meredirect ke login untuk guest. Smoke test ini menggantikan asumsi lama
     * ("GET / harus 200") yang sudah tidak sesuai dengan realita aplikasi.
     */
    public function test_guest_root_redirects_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    /**
     * Admin (role kolom 'admin' + spatie role 'admin') bisa membuka dashboard admin.
     */
    public function test_admin_can_access_dashboard(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertStatus(200);
    }

    /**
     * Guru (role kolom 'guru') bisa membuka dashboard guru. dashboardGuru() sudah
     * menangani kasus tanpa relasi Teacher, jadi ini valid untuk user guru mana pun.
     */
    public function test_guru_can_access_dashboard(): void
    {
        $guru = User::where('role', 'guru')->firstOrFail();

        $response = $this->actingAs($guru)->get('/dashboard');

        $response->assertStatus(200);
    }

    /**
     * Kepala sekolah (role kolom 'principal' + spatie role 'principal') bisa
     * membuka dashboard principal.
     */
    public function test_principal_can_access_dashboard(): void
    {
        $principal = User::where('role', 'principal')->firstOrFail();

        $response = $this->actingAs($principal)->get('/principal');

        $response->assertStatus(200);
    }
}
