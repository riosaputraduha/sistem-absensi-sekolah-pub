<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\LeaveRequest;
use App\Models\Absensi;
use App\Models\User;
use App\Models\WaliKelas;
use App\Models\Jadwal;
use App\Support\Greeting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function redirectByRole()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->hasRole('admin') || $user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('principal') || $user->role === 'principal') {
            return redirect()->route('principal.dashboard');
        }

        if ($user->hasRole('teacher') || $user->role === 'guru' || $user->role === 'teacher') {
            return redirect()->route('guru.dashboard');
        }

        abort(403, 'Role tidak dikenali.');
    }

    public function dashboardAdmin()
    {
        $title = 'Dashboard Admin';

        // Basic counts
        $totalTeachers = Teacher::count();
        $totalStudents = Siswa::count();
        $totalClasses = Kelas::count();

        $jumlahSiswa = $totalStudents;
        $jumlahKelas = $totalClasses;
        $jumlahWaliKelas = WaliKelas::count();

        // Today's attendance
        $today = Carbon::today();
        $presentToday = TeacherAttendance::whereDate('tanggal', $today)
            ->where('status', 'hadir')
            ->count();

        $lateToday = TeacherAttendance::whereDate('tanggal', $today)
            ->where('status', 'terlambat')
            ->count();

        // Pending leaves
        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();

        // Attendance summary for chart
        $attendanceData = [
            'hadir' => TeacherAttendance::where('status', 'hadir')->count(),
            'terlambat' => TeacherAttendance::where('status', 'terlambat')->count(),
            'izin' => TeacherAttendance::where('status', 'izin')->count(),
            'sakit' => TeacherAttendance::where('status', 'sakit')->count(),
            'alpha' => TeacherAttendance::where('status', 'alpha')->count(),
        ];

        return view('pages.admin.home', compact(
            'title',
            'totalTeachers',
            'totalStudents',
            'totalClasses',
            'jumlahSiswa',
            'jumlahKelas',
            'jumlahWaliKelas',
            'presentToday',
            'lateToday',
            'pendingLeaves',
            'attendanceData'
        ));
    }

    public function profileAdmin()
    {
        $title = 'Profil Admin';
        $user = Auth::user();

        $totalTeachers = Teacher::count();
        $totalStudents = Siswa::count();
        $totalClasses = Kelas::count();
        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();

        return view('pages.admin.profile', compact(
            'title',
            'user',
            'totalTeachers',
            'totalStudents',
            'totalClasses',
            'pendingLeaves'
        ));
    }

    public function profileGuru()
    {
        $title = 'Profil Guru';
        $user = Auth::user();

        $teacher = Teacher::where('user_id', Auth::id())->first();

        $jadwals = Jadwal::with('kelas')
            ->where('guru_id', Auth::id())
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $kelasIds = $jadwals->pluck('kelas_id')->unique()->values();

        $classes = Kelas::withCount('siswa')
            ->whereIn('id', $kelasIds)
            ->orderBy('nama_kelas')
            ->get();

        $totalStudents = $classes->sum('siswa_count');

        return view('pages.guru.profile', compact(
            'title',
            'user',
            'teacher',
            'jadwals',
            'classes',
            'totalStudents'
        ));
    }

    public function dashboardGuru()
    {
        $title = Greeting::forTime() . ' ' . Auth::user()->name;

        $teacher = Teacher::where('user_id', Auth::id())->first();

        if (!$teacher) {
            $teacher = (object) [
                'id' => null,
                'nama' => Auth::user()->name,
                'nip' => '-',
            ];
        }

        $today = Carbon::today();
        $todayAttendance = null;

        $monthlyStats = [
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0,
        ];

        if ($teacher->id !== null) {
            $todayAttendance = TeacherAttendance::where('teacher_id', $teacher->id)
                ->whereDate('tanggal', $today)
                ->latest('check_in_time')
                ->first();

            $monthStart = Carbon::now()->startOfMonth();
            $monthEnd = Carbon::now()->endOfMonth();

            $monthlyStats = [
                'hadir' => TeacherAttendance::where('teacher_id', $teacher->id)
                    ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->where('status', 'hadir')
                    ->count(),

                'terlambat' => TeacherAttendance::where('teacher_id', $teacher->id)
                    ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->where('status', 'terlambat')
                    ->count(),

                'izin' => TeacherAttendance::where('teacher_id', $teacher->id)
                    ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->where('status', 'izin')
                    ->count(),

                'sakit' => TeacherAttendance::where('teacher_id', $teacher->id)
                    ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->where('status', 'sakit')
                    ->count(),

                'alpha' => TeacherAttendance::where('teacher_id', $teacher->id)
                    ->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->where('status', 'alpha')
                    ->count(),
            ];
        }

        $kelasIds = Jadwal::where('guru_id', Auth::id())
            ->pluck('kelas_id')
            ->unique()
            ->values();

        $classes = Kelas::withCount('siswa')
            ->whereIn('id', $kelasIds)
            ->orderBy('nama_kelas')
            ->get();

        $totalStudents = $classes->sum('siswa_count');

        $pendingLeaves = LeaveRequest::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->count();

        return view('pages.guru.dashboard', compact(
            'title',
            'todayAttendance',
            'monthlyStats',
            'classes',
            'totalStudents',
            'teacher',
            'pendingLeaves'
        ));
    }

    public function profilePrincipal()
    {
        $title = 'Profil Kepala Sekolah';
        $user = Auth::user();

        $processedLeaves = LeaveRequest::where('approved_by', Auth::id())->count();
        $approvedLeaves = LeaveRequest::where('approved_by', Auth::id())
            ->where('status', 'approved')
            ->count();
        $rejectedLeaves = LeaveRequest::where('approved_by', Auth::id())
            ->where('status', 'rejected')
            ->count();

        $totalAttendanceRecords = TeacherAttendance::count();

        return view('pages.principal.profile', compact(
            'title',
            'user',
            'processedLeaves',
            'approvedLeaves',
            'rejectedLeaves',
            'totalAttendanceRecords'
        ));
    }

    public function dashboardPrincipal()
    {
        $title = 'Dashboard Kepala Sekolah';

        // School statistics
        $totalTeachers = Teacher::count();
        $totalStudents = Siswa::count();
        $totalClasses = Kelas::count();

        // Attendance statistics
        $totalAttendanceRecords = TeacherAttendance::count();
        $attendanceStats = [
            'hadir' => TeacherAttendance::where('status', 'hadir')->count(),
            'terlambat' => TeacherAttendance::where('status', 'terlambat')->count(),
            'izin' => TeacherAttendance::where('status', 'izin')->count(),
            'sakit' => TeacherAttendance::where('status', 'sakit')->count(),
            'alpha' => TeacherAttendance::where('status', 'alpha')->count(),
        ];

        // Discipline ranking (based on alpha/late count)
        $disciplineRanking = Teacher::select('teachers.id', 'teachers.nama', 'teachers.nip')
            ->leftJoin('teacher_attendances', 'teachers.id', '=', 'teacher_attendances.teacher_id')
            ->selectRaw('COUNT(CASE WHEN teacher_attendances.status = "alpha" THEN 1 END) as alpha_count')
            ->selectRaw('COUNT(CASE WHEN teacher_attendances.is_late = true THEN 1 END) as late_count')
            ->groupBy('teachers.id', 'teachers.nama', 'teachers.nip')
            ->orderByRaw('(alpha_count + late_count) DESC')
            ->limit(5)
            ->get();

        // Monthly attendance trend
        $monthlyTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $count = TeacherAttendance::whereMonth('tanggal', $month->month)
                ->whereYear('tanggal', $month->year)
                ->where('status', 'hadir')
                ->count();
            $monthlyTrend[$month->format('M')] = $count;
        }

        // Leave request summary
        $leaveStats = [
            'pending' => LeaveRequest::where('status', 'pending')->count(),
            'approved' => LeaveRequest::where('status', 'approved')->count(),
            'rejected' => LeaveRequest::where('status', 'rejected')->count(),
        ];

        return view('pages.principal.dashboard', compact(
            'title',
            'totalTeachers',
            'totalStudents',
            'totalClasses',
            'attendanceStats',
            'disciplineRanking',
            'monthlyTrend',
            'leaveStats',
            'totalAttendanceRecords'
        ));
    }
}
