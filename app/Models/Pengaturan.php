<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    use HasFactory;

    protected $table = 'pengaturan';
    protected $fillable = [
        'nama_sekolah',
        'logo',
        'alamat',
        'jam_masuk',
        'jam_pulang',
        'mode_demo_absensi'
    ];

    protected $casts = [
        'mode_demo_absensi' => 'boolean',
    ];

    /**
     * Mode Demo Absensi membuka gating jadwal dan check-in harian untuk kebutuhan
     * demo/pameran. Default mati; hanya bisa dinyalakan admin lewat halaman Pengaturan.
     */
    public static function modeDemoAktif(): bool
    {
        return (bool) optional(static::first())->mode_demo_absensi;
    }
}
