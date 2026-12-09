<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Support\SchoolCalendar;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RekapKehadiranController extends Controller
{
    public function kehadiran()
    {
        $kelas = Kelas::with(['waliKelas', 'siswa'])->get();
        $title = 'Semua Kelas';

        return view('pages.admin.kehadiran.index', compact('title', 'kelas'));
    }

    public function showKehadiran($id)
    {
        $kelas = Kelas::findOrFail($id);
        $title = 'Catatan Kehadiran Kelas ' . $kelas->nama_kelas;
        $absensi = Absensi::where('kelas_id', $id)
            ->select('tanggal')
            ->orderBy('tanggal', 'desc')
            ->distinct()
            ->paginate(10);

        return view('pages.admin.kehadiran.show', compact('title', 'kelas', 'absensi'));
    }

    public function detailKehadiran($id, $tanggal)
    {
        $kelas = Kelas::findOrFail($id);
        $title = 'Detail Kehadiran Kelas ' . $kelas->nama_kelas . ' Tanggal ' . Carbon::parse($tanggal)->translatedFormat('d F Y');
        $absensi = Absensi::where('kelas_id', $id)
            ->where('tanggal', $tanggal)
            ->with(['siswa'])
            ->get();

        return view('pages.admin.kehadiran.detail', compact('title', 'kelas', 'absensi'));
    }

    public function rekap()
    {
        $title = 'Rekap Absensi';
        $kelas = Kelas::get();

        return view('pages.admin.rekap.index', compact('title', 'kelas'));
    }

    public function showRekap($id, Request $request)
    {
        // M3 Slice 4: validasi input — cegah silent zero table dan export month rusak.
        // Pola sama dengan Guru\RekapAbsensiController::show() yang sudah validate sejak awal.
        $validated = $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => 'required|integer|min:2020|max:' . (now()->year + 1),
        ], [
            'bulan.required' => 'Bulan harus dipilih.',
            'bulan.between'  => 'Bulan tidak valid (pilih 1–12).',
            'tahun.required' => 'Tahun harus dipilih.',
            'tahun.min'      => 'Tahun minimal 2020.',
            'tahun.max'      => 'Tahun tidak valid.',
        ]);

        $bulan = $validated['bulan'];
        $tahun = $validated['tahun'];
        $kelas = Kelas::with('siswa')->findOrFail($id);

        $siswaIds = $kelas->siswa->pluck('id');

        // M5.2A: Hitung tanggal non-aktif untuk bulan/tahun ini (1 DB query).
        // Non-aktif = Minggu + AcademicCalendar tipe='libur'.
        // Sabtu, ujian, dan kegiatan tetap aktif — tidak difilter.
        $periodStart    = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $periodEnd      = $periodStart->copy()->endOfMonth();
        $inactiveDates  = SchoolCalendar::inactiveDatesInPeriod($periodStart, $periodEnd);

        // Satu grouped query — tidak ada N+1
        $query = Absensi::selectRaw('siswa_id, status, COUNT(*) as total')
            ->whereIn('siswa_id', $siswaIds)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        // Filter tanggal non-aktif hanya jika ada (whereNotIn([]) menambahkan kondisi
        // yang selalu TRUE di MySQL, jadi aman untuk dibiarkan — namun kita hindari
        // kondisi kosong untuk kebersihan query plan).
        if (!empty($inactiveDates)) {
            $query->whereNotIn('tanggal', $inactiveDates);
        }

        $rows = $query->groupBy('siswa_id', 'status')->get();

        // $rekap[siswa_id][status] = count
        $rekap = [];
        foreach ($rows as $row) {
            $rekap[$row->siswa_id][$row->status] = $row->total;
        }

        // Grand totals
        $totals = ['Hadir' => 0, 'Sakit' => 0, 'Izin' => 0, 'Alfa' => 0];
        foreach ($rekap as $counts) {
            foreach ($totals as $status => $_) {
                $totals[$status] += $counts[$status] ?? 0;
            }
        }

        $title = 'Rekap Absensi Kelas ' . $kelas->nama_kelas . ' Bulan ' . $bulan . ' Tahun ' . $tahun;

        return view('pages.admin.rekap.show', compact('title', 'kelas', 'bulan', 'tahun', 'rekap', 'totals'));
    }
}
