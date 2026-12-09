<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\LeaveRequest;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Support\SchoolCalendar;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportExportController extends Controller
{
    public function teacherAttendanceReport(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $teacherId = $request->input('teacher_id');

        try {
            $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $endDate = $startDate->clone()->endOfMonth();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Format bulan tidak valid');
        }

        $query = TeacherAttendance::with('teacher')
            ->whereBetween('tanggal', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ]);

        if ($teacherId) {
            $query->where('teacher_id', $teacherId);
        }

        $attendances = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('check_in_time')
            ->get();
        $teacher = $teacherId ? Teacher::find($teacherId) : null;

        $stats = [
            'hadir' => $attendances->where('status', 'hadir')->count(),
            'terlambat' => $attendances->where('status', 'terlambat')->count(),
            'izin' => $attendances->where('status', 'izin')->count(),
            'sakit' => $attendances->where('status', 'sakit')->count(),
            'alpha' => $attendances->where('status', 'alpha')->count(),
            'late' => $attendances->where('is_late', true)->count(),
            'total' => $attendances->count(),
        ];

        $schoolName = Pengaturan::first()?->nama_sekolah ?? 'Sekolah';

        $pdf = Pdf::loadView('pdf.teacher-attendance-monthly', [
            'attendances' => $attendances,
            'stats' => $stats,
            'month' => $month,
            'teacher' => $teacher,
            'schoolName' => $schoolName,
        ]);

        $fileName = 'laporan-absensi-guru-' . $month . '.pdf';
        return $pdf->download($fileName);
    }

    public function studentAttendanceReport(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));
        $kelasId = $request->input('kelas_id');

        try {
            $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $endDate = $startDate->clone()->endOfMonth();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Format bulan tidak valid');
        }

        // M5.2B: Hitung tanggal non-aktif untuk periode ini (1 DB query).
        // Non-aktif = Minggu + AcademicCalendar tipe='libur'.
        // Sabtu, ujian, dan kegiatan tetap aktif — tidak difilter.
        $inactiveDates = SchoolCalendar::inactiveDatesInPeriod($startDate, $endDate);

        $query = Absensi::with(['siswa', 'kelas'])
            ->whereBetween('tanggal', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ]);

        if (!empty($inactiveDates)) {
            $query->whereNotIn('tanggal', $inactiveDates);
        }

        if ($kelasId) {
            $query->where('kelas_id', $kelasId);
        }

        $absensis = $query->orderBy('tanggal')->get();
        $kelas = $kelasId ? Kelas::find($kelasId) : null;

        $students = Siswa::when($kelasId, function ($q) use ($kelasId) {
            return $q->where('kelas_id', $kelasId);
        })->get();

        $studentStats = [];
        foreach ($students as $student) {
            $studentAbsensis = $absensis->where('siswa_id', $student->id);
            $total = $studentAbsensis->count();
            $hadir = $studentAbsensis->where('status', 'Hadir')->count();
            $percentage = $total > 0 ? round(($hadir / $total) * 100, 2) : 0;

            $studentStats[] = [
                'siswa' => $student,
                'hadir' => $hadir,
                'sakit' => $studentAbsensis->where('status', 'Sakit')->count(),
                'izin' => $studentAbsensis->where('status', 'Izin')->count(),
                'alfa' => $studentAbsensis->where('status', 'Alfa')->count(),
                'total' => $total,
                'percentage' => $percentage,
            ];
        }

        $classStats = [
            'hadir' => $absensis->where('status', 'Hadir')->count(),
            'sakit' => $absensis->where('status', 'Sakit')->count(),
            'izin' => $absensis->where('status', 'Izin')->count(),
            'alfa' => $absensis->where('status', 'Alfa')->count(),
            'total' => $absensis->count(),
        ];

        $schoolName = Pengaturan::first()?->nama_sekolah ?? 'Sekolah';

        $pdf = Pdf::loadView('pdf.student-attendance-monthly', [
            'studentStats' => $studentStats,
            'classStats' => $classStats,
            'month' => $month,
            'kelas' => $kelas,
            'schoolName' => $schoolName,
        ]);

        $fileName = 'laporan-absensi-siswa-' . $month . '.pdf';
        return $pdf->download($fileName);
    }

    public function leaveRequestReport(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->subMonth()->format('Y-m-d'));
        $dateTo = $request->input('date_to', now()->format('Y-m-d'));
        $status = $request->input('status');

        $query = LeaveRequest::with(['user', 'approver'])
            ->whereBetween('tanggal_mulai', [$dateFrom, $dateTo]);

        if ($status) {
            $query->where('status', $status);
        }

        $leaveRequests = $query->orderByDesc('created_at')->get();

        $stats = [
            'approved' => $leaveRequests->where('status', 'approved')->count(),
            'rejected' => $leaveRequests->where('status', 'rejected')->count(),
            'pending' => $leaveRequests->where('status', 'pending')->count(),
            'total' => $leaveRequests->count(),
        ];

        $schoolName = Pengaturan::first()?->nama_sekolah ?? 'Sekolah';

        $pdf = Pdf::loadView('pdf.leave-requests', [
            'leaveRequests' => $leaveRequests,
            'stats' => $stats,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'schoolName' => $schoolName,
        ]);

        $fileName = 'laporan-izin-' . now()->format('Y-m-d-His') . '.pdf';
        return $pdf->download($fileName);
    }

    public function teacherDisciplineReport(Request $request)
    {
        $month = $request->input('month', now()->format('Y-m'));

        try {
            $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $endDate = $startDate->clone()->endOfMonth();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Format bulan tidak valid');
        }

        $teachers = Teacher::with('attendances')
            ->orderBy('nama')
            ->get();

        $problemTeachers = [];
        foreach ($teachers as $teacher) {
            $attendances = $teacher->attendances()
                ->whereBetween('tanggal', [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ])
                ->get();

            $alphaCount = $attendances->where('status', 'alpha')->count();
            $lateCount = $attendances->where('is_late', true)->count();
            $issueCount = $alphaCount + $lateCount;

            if ($issueCount > 0) {
                $problemTeachers[] = [
                    'teacher' => $teacher,
                    'alpha_count' => $alphaCount,
                    'late_count' => $lateCount,
                    'issue_count' => $issueCount,
                ];
            }
        }

        usort($problemTeachers, fn($a, $b) => $b['issue_count'] <=> $a['issue_count']);
        $problemTeachers = array_slice($problemTeachers, 0, 10);

        $totalTeachers = Teacher::count();
        $totalProblematic = count($problemTeachers);

        $schoolName = Pengaturan::first()?->nama_sekolah ?? 'Sekolah';

        $pdf = Pdf::loadView('pdf.teacher-discipline', [
            'problemTeachers' => $problemTeachers,
            'month' => $month,
            'totalTeachers' => $totalTeachers,
            'totalProblematic' => $totalProblematic,
            'schoolName' => $schoolName,
        ]);

        $fileName = 'laporan-disiplin-guru-' . $month . '.pdf';
        return $pdf->download($fileName);
    }
}
