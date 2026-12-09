<?php

namespace App\Http\Controllers\Principal;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\LeaveRequest;
use App\Models\Siswa;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TahunAjaran;
use App\Support\SchoolCalendar;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DecisionSupportController extends Controller
{
    private array $criteria = [
        'c1' => [
            'code' => 'C1',
            'name' => 'Kehadiran Mengajar',
            'weight' => 0.30,
            'type' => 'benefit',
        ],
        'c2' => [
            'code' => 'C2',
            'name' => 'Ketepatan Waktu',
            'weight' => 0.25,
            'type' => 'benefit',
        ],
        'c3' => [
            'code' => 'C3',
            'name' => 'Kelengkapan Input Absensi Siswa',
            'weight' => 0.20,
            'type' => 'benefit',
        ],
        'c4' => [
            'code' => 'C4',
            'name' => 'Jumlah Izin',
            'weight' => 0.15,
            'type' => 'cost',
        ],
        'c5' => [
            'code' => 'C5',
            'name' => 'Jumlah Terlambat',
            'weight' => 0.10,
            'type' => 'cost',
        ],
    ];

    public function index(Request $request)
    {
        $title = 'SPK Pemilihan Guru Terbaik';

        $month = (int) $request->get('month', now()->month);
        $year = (int) $request->get('year', now()->year);

        $periodStart = Carbon::create($year, $month, 1)->startOfDay();
        $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();

        /*
         * Tahun ajaran yang tanggal aktifnya mencakup periode terpilih.
         * Hanya baris bertanggal yang dipertimbangkan: baris lama tanpa
         * tanggal_mulai/tanggal_selesai dianggap "rentang tidak diketahui"
         * dan perilakunya sama seperti sebelum kolom itu ada.
         */
        $aktifTahunAjaran = TahunAjaran::query()
            ->whereNotNull('tanggal_mulai')
            ->whereNotNull('tanggal_selesai')
            ->whereDate('tanggal_mulai', '<=', $periodEnd->toDateString())
            ->whereDate('tanggal_selesai', '>=', $periodStart->toDateString())
            ->get();

        $adaTahunAjaranBertanggal = TahunAjaran::query()
            ->whereNotNull('tanggal_mulai')
            ->whereNotNull('tanggal_selesai')
            ->exists();

        $diLuarTahunAjaran = $adaTahunAjaranBertanggal && $aktifTahunAjaran->isEmpty();

        /*
         * Pangkas periode ke masa aktif sekolah.
         *
         * Tanpa pangkasan ini penyebut C1/C3 memakai seluruh hari kalender
         * dalam bulan terpilih. Juli 2026 misalnya dihitung 23 hari padahal
         * tahun ajaran baru dibuka 13 Juli, sehingga guru yang hadir di
         * seluruh 15 hari sekolah justru tampil 15/23 dan turun peringkat.
         */
        if ($aktifTahunAjaran->isNotEmpty()) {
            $batasMulai = null;
            $batasAkhir = null;

            foreach ($aktifTahunAjaran as $ta) {
                $mulai = Carbon::parse($ta->tanggal_mulai)->startOfDay();
                $akhir = Carbon::parse($ta->tanggal_selesai)->endOfDay();

                if ($batasMulai === null || $mulai->lt($batasMulai)) {
                    $batasMulai = $mulai;
                }
                if ($batasAkhir === null || $akhir->gt($batasAkhir)) {
                    $batasAkhir = $akhir;
                }
            }

            if ($batasMulai->gt($periodStart)) {
                $periodStart = $batasMulai;
            }
            if ($batasAkhir->lt($periodEnd)) {
                $periodEnd = $batasAkhir;
            }
        }

        $teachers = Teacher::with('user')
            ->orderBy('nama')
            ->get();

        // Prefetch semua tanggal libur dalam periode sekali pakai (hindari N+1
        // query-per-tanggal saat menghitung penyebut C1 dan C3 per guru).
        $liburDates = SchoolCalendar::liburDatesInPeriod($periodStart, $periodEnd);

        /*
         * Prefetch data mentah untuk SEMUA guru dalam beberapa query, lalu
         * dipetakan per guru di memori. Sebelumnya tiap guru memicu 4 query
         * dan tiap (jadwal × tanggal) memicu 1 query absensi, sehingga halaman
         * ini menembus 663 query dan 2–3 detik.
         */
        $teacherIds = $teachers->pluck('id');
        $userIds = $teachers->pluck('user_id')->filter()->unique()->values();

        $jadwalPerGuru = Jadwal::with('kelas')
            ->whereIn('guru_id', $userIds)
            ->when(
                $aktifTahunAjaran->isNotEmpty(),
                fn ($query) => $query->whereIn('tahun_ajaran_id', $aktifTahunAjaran->pluck('id'))
            )
            ->get()
            ->groupBy('guru_id');

        $kehadiranGuruPerTeacher = TeacherAttendance::whereIn('teacher_id', $teacherIds)
            ->whereBetween('tanggal', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->get()
            ->groupBy('teacher_id');

        $izinPerUser = LeaveRequest::whereIn('user_id', $userIds)
            ->where('status', 'approved')
            ->whereDate('tanggal_mulai', '<=', $periodEnd->toDateString())
            ->whereDate('tanggal_selesai', '>=', $periodStart->toDateString())
            ->get()
            ->groupBy('user_id');

        $kelasIds = $jadwalPerGuru->flatMap(fn (Collection $jadwals) => $jadwals)
            ->pluck('kelas_id')
            ->unique()
            ->filter()
            ->values();

        $siswaPerKelas = Siswa::whereIn('kelas_id', $kelasIds)
            ->select('kelas_id', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('kelas_id')
            ->get()
            ->keyBy('kelas_id');

        $absensiPerHari = Absensi::whereIn('kelas_id', $kelasIds)
            ->whereBetween('tanggal', [
                $periodStart->toDateString(),
                $periodEnd->toDateString(),
            ])
            ->select('kelas_id', 'tanggal', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('kelas_id', 'tanggal')
            ->get()
            ->keyBy(fn ($row) => $row->kelas_id . '|' . Carbon::parse($row->tanggal)->toDateString());

        $rawResults = $teachers->map(fn (Teacher $teacher) => $this->calculateRawTeacherData(
            $teacher,
            $periodStart,
            $periodEnd,
            $liburDates,
            $jadwalPerGuru->get($teacher->user_id, collect()),
            $kehadiranGuruPerTeacher->get($teacher->id, collect()),
            $izinPerUser->get($teacher->user_id, collect()),
            $siswaPerKelas,
            $absensiPerHari,
        ))->values();

        $results = $this->calculateSawResults($rawResults)
            ->sortByDesc('final_score')
            ->values()
            ->map(function ($result, $index) {
                $result['rank'] = $index + 1;
                return $result;
            });

        return view('pages.principal.decision-support.index', [
            'title' => $title,
            'month' => $month,
            'year' => $year,
            'criteria' => $this->criteria,
            'results' => $results,
            'diLuarTahunAjaran' => $diLuarTahunAjaran,
        ]);
    }

    /**
     * @param  Collection<int, \App\Models\Jadwal>  $jadwals
     * @param  Collection<int, \App\Models\TeacherAttendance>  $kehadiranGuru
     * @param  Collection<int, \App\Models\LeaveRequest>  $izin
     * @param  Collection<int, object>  $siswaPerKelas  key: kelas_id
     * @param  Collection<string, object>  $absensiPerHari  key: "{kelas_id}|{Y-m-d}"
     */
    private function calculateRawTeacherData(
        Teacher $teacher,
        Carbon $periodStart,
        Carbon $periodEnd,
        array $liburDates,
        Collection $jadwals,
        Collection $kehadiranGuru,
        Collection $izin,
        Collection $siswaPerKelas,
        Collection $absensiPerHari,
    ): array {
        // Hari kerja terjadwal: jumlah tanggal distinct dalam periode di mana guru
        // punya jadwal mengajar. Guru dengan 2 jadwal pada hari Senin yang sama
        // tetap dihitung 1 hari kerja per tanggal Senin — bukan 1 sesi per jadwal.
        // Tanggal libur AcademicCalendar dikecualikan dari penyebut (C1).
        $scheduledWorkDays = $this->countScheduledWorkDays($jadwals, $periodStart, $periodEnd, $liburDates);

        // Hadir = hanya status hadir / terlambat (bukan izin/sakit/alpha).
        $attendedDays = $kehadiranGuru
            ->filter(fn ($a) => in_array($a->status, ['hadir', 'terlambat'], true))
            ->count();

        $attendancePercentage = $scheduledWorkDays > 0
            ? round(($attendedDays / $scheduledWorkDays) * 100, 2)
            : 0;

        $lateDays = $kehadiranGuru
            ->filter(fn ($a) => $a->is_late || $a->status === 'terlambat')
            ->count();

        $onTimeDays = max(0, $attendedDays - $lateDays);

        $punctualityPercentage = $attendedDays > 0
            ? round(($onTimeDays / $attendedDays) * 100, 2)
            : 0;

        [$studentAttendancePercentage, $expectedStudentAttendance, $actualStudentAttendance] =
            $this->calculateStudentAttendanceCompleteness(
                $jadwals,
                $periodStart,
                $periodEnd,
                $liburDates,
                $siswaPerKelas,
                $absensiPerHari,
            );

        $leaveDays = $this->countApprovedLeaveDays($izin, $periodStart, $periodEnd);

        /*
         * Untuk kriteria cost SAW, nilai 0 bisa menyebabkan pembagian bermasalah.
         * Maka nilai cost dibuat +1:
         * - 0 hari izin menjadi 1
         * - 1 hari izin menjadi 2
         * Semakin kecil tetap semakin baik.
         */
        $leaveCostValue = $leaveDays + 1;
        $lateCostValue  = $lateDays + 1;

        return [
            'teacher' => $teacher,

            'scheduled_work_days'         => $scheduledWorkDays,
            'attended_days'               => $attendedDays,
            'late_days'                   => $lateDays,
            'leave_days'                  => $leaveDays,
            'expected_student_attendance' => $expectedStudentAttendance,
            'actual_student_attendance'   => $actualStudentAttendance,

            'raw' => [
                'c1' => $attendancePercentage,
                'c2' => $punctualityPercentage,
                'c3' => $studentAttendancePercentage,
                'c4' => $leaveCostValue,
                'c5' => $lateCostValue,
            ],
        ];
    }

    private function calculateSawResults($rawResults)
    {
        $maxC1 = max($rawResults->pluck('raw.c1')->max(), 0);
        $maxC2 = max($rawResults->pluck('raw.c2')->max(), 0);
        $maxC3 = max($rawResults->pluck('raw.c3')->max(), 0);

        $minC4 = max($rawResults->pluck('raw.c4')->min(), 1);
        $minC5 = max($rawResults->pluck('raw.c5')->min(), 1);

        return $rawResults->map(function ($result) use ($maxC1, $maxC2, $maxC3, $minC4, $minC5) {
            $raw = $result['raw'];

            $normalized = [
                'c1' => $maxC1 > 0 ? round($raw['c1'] / $maxC1, 4) : 0,
                'c2' => $maxC2 > 0 ? round($raw['c2'] / $maxC2, 4) : 0,
                'c3' => $maxC3 > 0 ? round($raw['c3'] / $maxC3, 4) : 0,
                'c4' => $raw['c4'] > 0 ? round($minC4 / $raw['c4'], 4) : 0,
                'c5' => $raw['c5'] > 0 ? round($minC5 / $raw['c5'], 4) : 0,
            ];

            $preferenceValue =
                ($normalized['c1'] * $this->criteria['c1']['weight']) +
                ($normalized['c2'] * $this->criteria['c2']['weight']) +
                ($normalized['c3'] * $this->criteria['c3']['weight']) +
                ($normalized['c4'] * $this->criteria['c4']['weight']) +
                ($normalized['c5'] * $this->criteria['c5']['weight']);

            $finalScore = round($preferenceValue * 100, 2);

            $result['normalized'] = $normalized;
            $result['preference_value'] = round($preferenceValue, 4);
            $result['final_score'] = $finalScore;
            $result['category'] = $this->getCategory($finalScore);

            return $result;
        });
    }

    private function countScheduledWorkDays(Collection $jadwals, Carbon $periodStart, Carbon $periodEnd, array $liburDates = []): int
    {
        if ($jadwals->isEmpty()) {
            return 0;
        }

        // Distinct scheduled days-of-week (e.g. ['Senin', 'Rabu']).
        // A teacher with multiple jadwals on the same hari still counts
        // as 1 scheduled work day per calendar date — not 1 per jadwal.
        // Tanggal libur AcademicCalendar dikecualikan dari penghitungan.
        $scheduledHari = $jadwals->pluck('hari')->unique()->values()->all();

        $count = 0;

        foreach (CarbonPeriod::create($periodStart, $periodEnd) as $date) {
            if (in_array($this->getHariIndonesia($date), $scheduledHari, true)
                && !in_array($date->toDateString(), $liburDates, true)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param  Collection<int, \App\Models\Jadwal>  $jadwals
     * @param  Collection<int, object>  $siswaPerKelas  key: kelas_id
     * @param  Collection<string, object>  $absensiPerHari  key: "{kelas_id}|{Y-m-d}"
     * @return array{0: float, 1: int, 2: int}
     */
    private function calculateStudentAttendanceCompleteness(
        Collection $jadwals,
        Carbon $periodStart,
        Carbon $periodEnd,
        array $liburDates,
        Collection $siswaPerKelas,
        Collection $absensiPerHari,
    ): array {
        $expected = 0;
        $actual = 0;

        foreach ($jadwals as $jadwal) {
            $studentCount = (int) ($siswaPerKelas->get($jadwal->kelas_id)?->jumlah ?? 0);

            foreach (CarbonPeriod::create($periodStart, $periodEnd) as $date) {
                if ($this->getHariIndonesia($date) !== $jadwal->hari) {
                    continue;
                }

                // Tanggal libur AcademicCalendar dikecualikan dari penyebut C3.
                if (in_array($date->toDateString(), $liburDates, true)) {
                    continue;
                }

                $expected += $studentCount;

                $actual += (int) ($absensiPerHari->get($jadwal->kelas_id . '|' . $date->toDateString())?->jumlah ?? 0);
            }
        }

        $score = $expected > 0
            ? min(100, round(($actual / $expected) * 100, 2))
            : 0;

        return [$score, $expected, $actual];
    }

    /**
     * @param  Collection<int, \App\Models\LeaveRequest>  $izin
     */
    private function countApprovedLeaveDays(Collection $izin, Carbon $periodStart, Carbon $periodEnd): int
    {
        $totalDays = 0;

        foreach ($izin as $leave) {
            $start = Carbon::parse($leave->tanggal_mulai)->max($periodStart);
            $end = Carbon::parse($leave->tanggal_selesai)->min($periodEnd);

            foreach (CarbonPeriod::create($start, $end) as $date) {
                if ($date->isWeekday()) {
                    $totalDays++;
                }
            }
        }

        return $totalDays;
    }

    private function getHariIndonesia(Carbon $date): string
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ][$date->dayOfWeekIso];
    }

    private function getCategory(float $score): string
    {
        return match (true) {
            $score >= 90 => 'Sangat Baik',
            $score >= 80 => 'Baik',
            $score >= 70 => 'Cukup',
            $score >= 60 => 'Kurang',
            default => 'Perlu Pembinaan',
        };
    }
}
