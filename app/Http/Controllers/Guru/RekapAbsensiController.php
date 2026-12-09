<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Support\SchoolCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RekapAbsensiController extends Controller
{
    public function index()
    {
        $title = 'Rekap Absensi';

        $kelasIds = Jadwal::where('guru_id', Auth::id())
            ->pluck('kelas_id')
            ->unique()
            ->values();

        $kelas = Kelas::withCount('siswa')
            ->whereIn('id', $kelasIds)
            ->orderBy('nama_kelas')
            ->get();

        $tahunOptions = Absensi::selectRaw('YEAR(tanggal) as tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->filter()
            ->values();

        if ($tahunOptions->isEmpty()) {
            $tahunOptions = collect([now()->year]);
        }

        return view('pages.guru.rekap.index', compact(
            'title',
            'kelas',
            'tahunOptions'
        ));
    }

    public function show($id, Request $request)
    {
        $validated = $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|min:2020|max:' . (now()->year + 1),
        ], [
            'bulan.required' => 'Bulan harus dipilih.',
            'tahun.required' => 'Tahun harus dipilih.',
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];

        $hasAccess = Jadwal::where('guru_id', Auth::id())
            ->where('kelas_id', $id)
            ->exists();

        abort_unless($hasAccess, 403, 'Anda tidak memiliki akses ke rekap kelas ini.');

        $kelas = Kelas::with('siswa')
            ->findOrFail($id);

        // M5.2A: Hitung tanggal non-aktif untuk bulan/tahun ini (1 DB query).
        // Non-aktif = Minggu + AcademicCalendar tipe='libur'.
        // Sabtu, ujian, dan kegiatan tetap aktif — tidak difilter.
        $periodStart   = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $periodEnd     = $periodStart->copy()->endOfMonth();
        $inactiveDates = SchoolCalendar::inactiveDatesInPeriod($periodStart, $periodEnd);

        $query = Absensi::where('kelas_id', $kelas->id)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->selectRaw('siswa_id, status, COUNT(*) as total')
            ->groupBy('siswa_id', 'status');

        if (!empty($inactiveDates)) {
            $query->whereNotIn('tanggal', $inactiveDates);
        }

        $absensiGrouped = $query->get()->groupBy('siswa_id');

        $rekap = $kelas->siswa->map(function ($siswa) use ($absensiGrouped) {
            $rows = $absensiGrouped->get($siswa->id, collect());

            $countStatus = function (string $status) use ($rows) {
                $row = $rows->firstWhere('status', $status);
                return $row ? (int) $row->total : 0;
            };

            return (object) [
                'siswa' => $siswa,
                'hadir' => $countStatus('Hadir'),
                'sakit' => $countStatus('Sakit'),
                'izin'  => $countStatus('Izin'),
                'alfa'  => $countStatus('Alfa'),
            ];
        });

        $totals = [
            'hadir' => $rekap->sum('hadir'),
            'sakit' => $rekap->sum('sakit'),
            'izin'  => $rekap->sum('izin'),
            'alfa'  => $rekap->sum('alfa'),
        ];

        $namaBulan = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ][$bulan];

        $title = 'Rekap Absensi Kelas ' . $kelas->nama_kelas . ' Bulan ' . $namaBulan . ' Tahun ' . $tahun;

        return view('pages.guru.rekap.show', compact(
            'title',
            'kelas',
            'bulan',
            'tahun',
            'namaBulan',
            'rekap',
            'totals'
        ));
    }
}
