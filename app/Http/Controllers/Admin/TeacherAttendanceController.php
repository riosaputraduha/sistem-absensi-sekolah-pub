<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherAttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = TeacherAttendance::with([
            'teacher',
            'jadwal',
            'jadwal.kelas',
            'kelas',
        ]);

        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('tanggal', $request->date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendances = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('check_in_time')
            ->paginate(20);
        $teachers = Teacher::orderBy('nama')->get();

        return view('pages.admin.teacher-attendance.index', compact('attendances', 'teachers'));
    }

    public function create()
    {
        $teachers = Teacher::orderBy('nama')->get();
        return view('pages.admin.teacher-attendance.create', compact('teachers'));
    }

    /**
     * Hitung status & is_late berdasarkan Pengaturan.jam_masuk (model harian).
     * Sama pola dengan Guru\AbsensiController::checkInHarian(): hanya status
     * hadir/terlambat yang dihitung ulang; izin/sakit/alpha dipertahankan
     * apa adanya dengan is_late dipaksa false.
     */
    private function resolveStatusAndIsLate(string $status, ?string $tanggal, ?string $checkInTime): array
    {
        if (!in_array($status, ['hadir', 'terlambat'], true) || !$checkInTime) {
            return [$status, false];
        }

        $jamMasuk = optional(Pengaturan::first())->jam_masuk ?: '07:00:00';
        $tanggalAcuan = $tanggal ?: Carbon::parse($checkInTime)->toDateString();
        $batasHadir = Carbon::parse($tanggalAcuan . ' ' . $jamMasuk, 'Asia/Jakarta');
        $checkIn = Carbon::parse($checkInTime, 'Asia/Jakarta');

        $isLate = $checkIn->gt($batasHadir);

        return [$isLate ? 'terlambat' : 'hadir', $isLate];
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('teacher_attendances', 'tanggal')
                    ->where('teacher_id', $request->teacher_id),
            ],
            'check_in_time' => 'nullable|date_format:Y-m-d H:i',
            'check_out_time' => 'nullable|date_format:Y-m-d H:i',
            'status' => 'required|in:hadir,terlambat,izin,sakit,alpha',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'tanggal.unique' => 'Guru ini sudah memiliki data absensi pada tanggal tersebut.',
        ]);

        [$status, $isLate] = $this->resolveStatusAndIsLate(
            $validated['status'],
            $validated['tanggal'],
            $validated['check_in_time'] ?? null
        );

        TeacherAttendance::create([
            'teacher_id' => $validated['teacher_id'],
            'tanggal' => $validated['tanggal'],
            'check_in_time' => $validated['check_in_time'] ?? null,
            'check_out_time' => $validated['check_out_time'] ?? null,
            'status' => $status,
            'is_late' => $isLate,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('teacher-attendance.index')
            ->with('success', 'Absensi guru berhasil ditambahkan');
    }

    public function edit(TeacherAttendance $teacherAttendance)
    {
        $teachers = Teacher::orderBy('nama')->get();
        return view('pages.admin.teacher-attendance.edit', compact('teacherAttendance', 'teachers'));
    }

    public function update(Request $request, TeacherAttendance $teacherAttendance)
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:teachers,id',
            'tanggal' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('teacher_attendances', 'tanggal')
                    ->where('teacher_id', $request->teacher_id)
                    ->ignore($teacherAttendance->id),
            ],
            'check_in_time' => 'nullable|date_format:Y-m-d H:i',
            'check_out_time' => 'nullable|date_format:Y-m-d H:i',
            'status' => 'required|in:hadir,terlambat,izin,sakit,alpha',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'tanggal.unique' => 'Guru ini sudah memiliki data absensi pada tanggal tersebut.',
        ]);

        [$status, $isLate] = $this->resolveStatusAndIsLate(
            $validated['status'],
            $validated['tanggal'],
            $validated['check_in_time'] ?? null
        );

        $teacherAttendance->update([
            'teacher_id' => $validated['teacher_id'],
            'tanggal' => $validated['tanggal'],
            'check_in_time' => $validated['check_in_time'] ?? null,
            'check_out_time' => $validated['check_out_time'] ?? null,
            'status' => $status,
            'is_late' => $isLate,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()->route('teacher-attendance.index')
            ->with('success', 'Absensi guru berhasil diperbarui');
    }

    public function recap(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $validated['month'] ?? now()->format('Y-m');
        $teacherId = $request->get('teacher_id');
        $startDate = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $endDate = $startDate->clone()->endOfMonth();

        $query = TeacherAttendance::with('teacher')
            ->whereBetween('tanggal', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ]);

        if ($teacherId) {
            $query->where('teacher_id', $teacherId);
        }

        $attendances = $query->orderBy('tanggal')->get();
        $teachers = Teacher::orderBy('nama')->get();

        $stats = [
            'hadir' => $attendances->where('status', 'hadir')->count(),
            'terlambat' => $attendances->where('status', 'terlambat')->count(),
            'izin' => $attendances->where('status', 'izin')->count(),
            'sakit' => $attendances->where('status', 'sakit')->count(),
            'alpha' => $attendances->where('status', 'alpha')->count(),
            'total_late' => $attendances->where('is_late', true)->count(),
        ];

        return view('pages.admin.teacher-attendance.recap', compact('attendances', 'teachers', 'stats', 'month', 'teacherId'));
    }

    public function destroy(TeacherAttendance $teacherAttendance)
    {
        $teacherAttendance->delete();
        return redirect()->route('teacher-attendance.index')
            ->with('success', 'Absensi guru berhasil dihapus');
    }
}
