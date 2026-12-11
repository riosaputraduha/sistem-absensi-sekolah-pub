<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    protected $table = 'absensi';

    /**
     * Status yang sah, sekaligus urutan tampil di halaman absensi guru.
     * Dipakai untuk validasi (Rule::in) dan untuk label tombol di view.
     */
    public const STATUS = ['Hadir', 'Sakit', 'Izin', 'Alfa'];

    /**
     * Warna Bootstrap per status. Satu sumber untuk badge di view, badge yang
     * dikirim ke JavaScript, dan warna tombol pilihan status.
     */
    public const WARNA = [
        'Hadir' => 'success',
        'Sakit' => 'info',
        'Izin' => 'warning',
        'Alfa' => 'danger',
    ];

    protected $fillable = [
        'kelas_id',
        'siswa_id',
        'tanggal',
        'jam_masuk',
        'jam_pulang',
        'status', // Hadir, Izin, Sakit, Alfa
        'keterangan'
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
