<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\Absensi;
use Carbon\Carbon;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Support\SchoolCalendar;
use App\Support\SchoolSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AbsensiController extends Controller
{
    private function getHariIni(): string
    {
        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        return $days[now()->dayOfWeekIso];
    }

    private function getTeacher(): ?Teacher
    {
        return Teacher::where('user_id', Auth::id())->first();
    }

    public function showByJadwal(Jadwal $jadwal)
    {
        $user = Auth::user();

        if ((int) $jadwal->guru_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke jadwal ini.');
        }

        $teacher = Teacher::where('user_id', $user->id)->firstOrFail();

        $jadwal->load('kelas.siswa');

        $kelas = $jadwal->kelas;
        $siswa = $kelas->siswa()->orderBy('nama')->get();

        $now = Carbon::now('Asia/Jakarta');
        $tanggal = $now->toDateString();
        $hariSekarang = $this->getHariIni();

        $jamMulai = Carbon::parse($tanggal . ' ' . $jadwal->jam_mulai);
        $jamSelesai = Carbon::parse($tanggal . ' ' . $jadwal->jam_selesai);

        $isScheduleDay = strtolower($jadwal->hari) === strtolower($hariSekarang);
        $isScheduleTime = $now->betweenIncluded($jamMulai, $jamSelesai);
        // Keputusan "jadwal aktif" dipusatkan ke SchoolSchedule (Milestone 2).
        // $isScheduleDay & $isScheduleTime tetap disediakan terpisah untuk view.
        $isScheduleActive = SchoolSchedule::isActive($jadwal, $now);

        // Mode Demo Absensi (Pengaturan): buka gating jadwal untuk kebutuhan demo.
        $modeDemo = Pengaturan::modeDemoAktif();
        $isScheduleActive = $isScheduleActive || $modeDemo;

        // Tahap 1B: gating absensi siswa dialihkan ke check-in harian (teacher_id + tanggal,
        // status hadir/terlambat). Tidak lagi terikat ke jadwal_id tertentu.
        $dailyCheckIn = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->first();

        $canInputStudentAttendance = $isScheduleActive && ($modeDemo || $dailyCheckIn);

        $studentAttendances = Absensi::where('kelas_id', $kelas->id)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('siswa_id', $siswa->pluck('id'))
            ->get()
            ->keyBy('siswa_id');

        $title = 'Absensi ' . $kelas->nama_kelas . ' - ' . $jadwal->mata_pelajaran;

        return view('pages.guru.absensi', compact(
            'title',
            'jadwal',
            'kelas',
            'siswa',
            'tanggal',
            'hariSekarang',
            'isScheduleDay',
            'isScheduleTime',
            'isScheduleActive',
            'dailyCheckIn',
            'canInputStudentAttendance',
            'studentAttendances',
            'modeDemo'
        ));
    }

    /**
     * Check-in kerja harian guru (Tahap 1A — model harian).
     * Satu record per (teacher_id, tanggal); jadwal_id & kelas_id dibiarkan null.
     * Window 06:00–09:00; status hadir/terlambat mengacu Pengaturan.jam_masuk.
     */
    public function checkInHarian(Request $request)
    {
        $teacher = $this->getTeacher();

        if (!$teacher) {
            return redirect()->route('guru.dashboard')
                ->with('error', 'Data guru belum terhubung dengan akun ini.');
        }

        $now = Carbon::now('Asia/Jakarta');
        $tanggal = $now->toDateString();

        $modeDemo = Pengaturan::modeDemoAktif();

        // Window check-in kerja harian: 06:00–09:00. Di luar window hanya via input manual admin,
        // kecuali Mode Demo Absensi sedang aktif.
        $windowStart = Carbon::parse($tanggal . ' 06:00:00', 'Asia/Jakarta');
        $windowEnd = Carbon::parse($tanggal . ' 09:00:00', 'Asia/Jakarta');

        if (!$modeDemo && ($now->lt($windowStart) || $now->gt($windowEnd))) {
            return redirect()->route('guru.dashboard')
                ->with('error', 'Check-in hanya dapat dilakukan pada pukul 06:00–09:00. Di luar jam ini silakan hubungi admin.');
        }

        // Gating hari aktif sekolah: tolak Minggu dan hari libur AcademicCalendar.
        if (!$modeDemo && !SchoolCalendar::isActiveDay($now)) {
            return redirect()->route('guru.dashboard')
                ->with('error', SchoolCalendar::inactiveDayMessage($now));
        }

        // Idempotent: bila sudah ada record hari ini, jangan buat baris baru.
        $existing = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('tanggal', $tanggal)
            ->first();

        if ($existing) {
            return redirect()->route('guru.dashboard')
                ->with('info', 'Anda sudah melakukan check-in hari ini.');
        }

        // Batas hadir/terlambat = Pengaturan.jam_masuk (fallback 07:00:00 bila belum diatur).
        $jamMasuk = optional(Pengaturan::first())->jam_masuk ?: '07:00:00';
        $batasHadir = Carbon::parse($tanggal . ' ' . $jamMasuk, 'Asia/Jakarta');

        $isLate = $now->gt($batasHadir);
        $status = $isLate ? 'terlambat' : 'hadir';

        TeacherAttendance::create([
            'teacher_id' => $teacher->id,
            'jadwal_id' => null,
            'kelas_id' => null,
            'tanggal' => $tanggal,
            'check_in_time' => $now,
            'status' => $status,
            'is_late' => $isLate,
            'keterangan' => 'Check-in kerja harian via dashboard guru.',
        ]);

        return redirect()->route('guru.dashboard')
            ->with('success', 'Check-in berhasil dicatat dengan status "' . $status . '".');
    }

    public function storeManual(Request $request)
    {
        $request->validate([
            'jadwal_id' => 'required|exists:jadwals,id',
            'kelas_id' => 'required|exists:kelas,id',
            'siswa_id' => 'required|exists:siswa,id',
            'status' => 'required|in:Hadir,Sakit,Izin,Alfa',
        ]);

        $user = Auth::user();

        $jadwal = Jadwal::findOrFail($request->jadwal_id);

        if ((int) $jadwal->guru_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki akses ke jadwal ini.');
        }

        $teacher = Teacher::where('user_id', $user->id)->firstOrFail();

        $now = Carbon::now('Asia/Jakarta');
        $tanggal = $now->toDateString();

        $modeDemo = Pengaturan::modeDemoAktif();

        // Keputusan "jadwal aktif" dipusatkan ke SchoolSchedule (Milestone 2).
        if (!$modeDemo && !SchoolSchedule::isActive($jadwal, $now)) {
            return redirect()
                ->route('guru.absensi.showByJadwal', $jadwal->id)
                ->with('error', 'Absensi siswa hanya dapat dilakukan pada hari dan jam jadwal aktif.');
        }

        // Tahap 1B: gating berdasarkan check-in harian guru (teacher_id + tanggal,
        // status hadir/terlambat), bukan check-in per-jadwal.
        $dailyCheckIn = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->first();

        if (!$modeDemo && !$dailyCheckIn) {
            return redirect()
                ->route('guru.absensi.showByJadwal', $jadwal->id)
                ->with('error', 'Anda harus melakukan check-in harian dari dashboard guru terlebih dahulu.');
        }

        Absensi::updateOrCreate(
            [
                'kelas_id' => $request->kelas_id,
                'siswa_id' => $request->siswa_id,
                'tanggal' => $tanggal,
            ],
            [
                'jam_masuk' => $now->format('H:i:s'),
                'status' => $request->status,
                'keterangan' => 'Diinput oleh guru melalui jadwal ' . $jadwal->mata_pelajaran,
            ]
        );

        return redirect()
            ->route('guru.absensi.showByJadwal', $jadwal->id)
            ->with('success', 'Status absensi siswa berhasil diperbarui.');
    }

    public function storeQr(Request $request)
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Fitur QR sementara dinonaktifkan.'
        ], 400);
    }
}