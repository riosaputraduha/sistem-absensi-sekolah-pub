<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Unduhan QR siswa memakai format SVG karena format PNG pada simple-qrcode
 * membutuhkan ekstensi imagick yang tidak tersedia di server produksi.
 */
class SiswaQrCodeDownloadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_dapat_mengunduh_qr_siswa_sebagai_svg(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $siswa = Siswa::firstOrFail();

        $response = $this->actingAs($admin)
            ->get(route('siswa.qr-code.download', $siswa->id));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $response->getContent());
    }
}
