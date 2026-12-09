<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Support\SchoolSchedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentAttendanceController extends Controller
{
    public function index()
    {
        $hariIni = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ][now()->dayOfWeekIso];

        $now = now();

        $jadwals = \App\Models\Jadwal::with(['kelas.siswa'])
            ->where('guru_id', auth()->id())
        ->where('hari', $hariIni)
            ->orderBy('jam_mulai')
            ->get()
            ->map(function ($jadwal) use ($now) {
                // Keputusan "aktif" dipusatkan ke SchoolSchedule::isActive (batas tepat inklusif,
                // tanpa toleransi ±menit) agar selaras dengan AbsensiController::storeManual.
                $jadwal->is_active_now = SchoolSchedule::isActive($jadwal, $now);

                return $jadwal;
            });

        return view('pages.guru.attendance.index', compact('jadwals'));
    }

    public function getStudents($kelasId)
    {
        $kelas = Kelas::findOrFail($kelasId);

        $students = Siswa::where('kelas_id', $kelasId)
            ->orderBy('nama')
            ->get();

        $today = Carbon::today()->format('Y-m-d');

        $attendanceToday = Absensi::where('kelas_id', $kelasId)
            ->whereDate('tanggal', $today)
            ->get()
            ->keyBy('siswa_id');

        return view('pages.guru.attendance.form', compact(
            'kelas',
            'students',
            'today',
            'attendanceToday'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'tanggal' => 'required|date',
            'attendance.*' => 'required|array',
            'attendance.*.siswa_id' => 'required|exists:siswa,id',
            'attendance.*.status' => 'required|in:Hadir,Izin,Sakit,Alfa',
            'attendance.*.keterangan' => 'nullable|string|max:500',
        ]);

        $tanggal = $validated['tanggal'];
        $kelasId = $validated['kelas_id'];

        try {
            foreach ($validated['attendance'] as $att) {
                Absensi::updateOrCreate(
                    [
                        'kelas_id' => $kelasId,
                        'siswa_id' => $att['siswa_id'],
                        'tanggal' => $tanggal,
                    ],
                    [
                        'status' => $att['status'],
                        'keterangan' => $att['keterangan'] ?? null,
                    ]
                );
            }

            return redirect()->route('guru.attendance.index')
                ->with('success', 'Absensi siswa berhasil disimpan');
        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * [STUB — M3 Slice 2] Edit absensi legacy dinonaktifkan.
     * Jalur tulis absensi siswa dipusatkan ke AbsensiController::storeManual.
     * Route dan view sengaja dipertahankan agar tidak ada error 404/compile;
     * hanya controller yang menutup aksesnya.
     */
    public function edit($kelasId, $tanggal)
    {
        return redirect()->route('guru.attendance.index')
            ->with('error', 'Edit absensi tidak tersedia. Gunakan halaman absensi jadwal aktif.');
    }

    /**
     * [STUB — M3 Slice 2] Update absensi legacy dinonaktifkan.
     * Sama dengan edit(): dipusatkan ke AbsensiController::storeManual.
     */
    public function update(Request $request, $kelasId, $tanggal)
    {
        return redirect()->route('guru.attendance.index')
            ->with('error', 'Edit absensi tidak tersedia. Gunakan halaman absensi jadwal aktif.');
    }

    /**
     * [M3 Slice 3] Riwayat absensi per tanggal untuk sebuah kelas.
     * Ownership check: guru hanya dapat melihat kelas yang dia ajarkan (via jadwals).
     */
    public function history($kelasId)
    {
        // Gating kepemilikan: tolak guru yang tidak punya jadwal untuk kelas ini.
        $teachesThisKelas = Jadwal::where('guru_id', auth()->id())
            ->where('kelas_id', $kelasId)
            ->exists();

        if (!$teachesThisKelas) {
            abort(403, 'Anda tidak mengajar kelas ini.');
        }

        $kelas = Kelas::findOrFail($kelasId);
        $dates = Absensi::where('kelas_id', $kelasId)
            ->distinct()
            ->orderByDesc('tanggal')
            ->pluck('tanggal');

        return view('pages.guru.attendance.history', compact('kelas', 'dates'));
    }
}
