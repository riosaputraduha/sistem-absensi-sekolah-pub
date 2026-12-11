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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

    /**
     * Gerbang bersama semua jalur input absensi siswa (per siswa maupun bulk):
     * kepemilikan jadwal, jadwal aktif, dan check-in harian guru.
     *
     * @return string|null Pesan error untuk pengguna, atau null bila input diizinkan.
     */
    private function alasanInputDitolak(Jadwal $jadwal, Carbon $now): ?string
    {
        if ((int) $jadwal->guru_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke jadwal ini.');
        }

        $teacher = Teacher::where('user_id', Auth::id())->firstOrFail();

        // Mode Demo Absensi membuka gerbang jadwal sekaligus gerbang check-in.
        if (Pengaturan::modeDemoAktif()) {
            return null;
        }

        // Keputusan "jadwal aktif" dipusatkan ke SchoolSchedule (Milestone 2).
        if (!SchoolSchedule::isActive($jadwal, $now)) {
            return 'Absensi siswa hanya dapat dilakukan pada hari dan jam jadwal aktif.';
        }

        // Tahap 1B: gating berdasarkan check-in harian guru (teacher_id + tanggal,
        // status hadir/terlambat), bukan check-in per-jadwal.
        $dailyCheckIn = TeacherAttendance::where('teacher_id', $teacher->id)
            ->whereDate('tanggal', $now->toDateString())
            ->whereIn('status', ['hadir', 'terlambat'])
            ->exists();

        if (!$dailyCheckIn) {
            return 'Anda harus melakukan check-in harian dari dashboard guru terlebih dahulu.';
        }

        return null;
    }

    /**
     * Tulis satu status untuk sekumpulan siswa pada tanggal berjalan.
     * Dipakai oleh storeManual (satu siswa) dan storeBulk (banyak siswa sekaligus).
     */
    private function simpanStatusSiswa(int $kelasId, array $siswaIds, string $status, Jadwal $jadwal, Carbon $now): int
    {
        $tanggal = $now->toDateString();
        $keterangan = 'Diinput oleh guru melalui jadwal ' . $jadwal->mata_pelajaran;

        return DB::transaction(function () use ($kelasId, $siswaIds, $status, $tanggal, $keterangan, $now) {
            foreach ($siswaIds as $siswaId) {
                $absensi = Absensi::firstOrNew([
                    'kelas_id' => $kelasId,
                    'siswa_id' => $siswaId,
                    'tanggal' => $tanggal,
                ]);

                // jam_masuk hanya ditulis ketika status benar-benar berubah. Menekan
                // simpan ulang dengan status yang sama tidak boleh menghapus jam
                // kedatangan yang sudah tercatat sebelumnya.
                if ($absensi->status !== $status) {
                    $absensi->jam_masuk = $now->format('H:i:s');
                }

                $absensi->status = $status;
                $absensi->keterangan = $keterangan;
                $absensi->save();
            }

            return count($siswaIds);
        });
    }

    public function storeManual(Request $request)
    {
        $validated = $request->validate([
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'siswa_id' => ['required', 'exists:siswa,id'],
            'status' => ['required', Rule::in(Absensi::STATUS)],
        ]);

        $jadwal = Jadwal::findOrFail($validated['jadwal_id']);
        $now = Carbon::now('Asia/Jakarta');

        if ($pesan = $this->alasanInputDitolak($jadwal, $now)) {
            return redirect()
                ->route('guru.absensi.showByJadwal', $jadwal->id)
                ->with('error', $pesan);
        }

        // Kelas ditentukan jadwal, bukan input pengguna: inilah yang mencegah
        // absensi ditulis ke kelas yang tidak diajar guru tersebut.
        $kelasId = (int) $jadwal->kelas_id;

        $anggotaKelas = Siswa::where('id', $validated['siswa_id'])
            ->where('kelas_id', $kelasId)
            ->exists();

        if (!$anggotaKelas) {
            return redirect()
                ->route('guru.absensi.showByJadwal', $jadwal->id)
                ->with('error', 'Siswa tersebut bukan anggota kelas pada jadwal ini.');
        }

        $this->simpanStatusSiswa($kelasId, [(int) $validated['siswa_id']], $validated['status'], $jadwal, $now);

        return redirect()
            ->route('guru.absensi.showByJadwal', $jadwal->id)
            ->with('success', 'Status absensi siswa berhasil diperbarui.');
    }

    /**
     * Input status untuk banyak siswa sekaligus dalam satu permintaan.
     *
     * Guru memilih satu status, mencentang siswa, lalu menyimpan. Halaman tidak
     * dimuat ulang ketika permintaan datang dari JavaScript (axios): controller
     * membalas JSON berisi id siswa dan kelas badge-nya, sehingga baris yang
     * berubah diperbarui di tempat dan posisi gulir tidak hilang.
     */
    public function storeBulk(Request $request)
    {
        $validated = $request->validate([
            'jadwal_id' => ['required', 'exists:jadwals,id'],
            'status' => ['required', Rule::in(Absensi::STATUS)],
            'siswa_ids' => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['integer', 'distinct', 'exists:siswa,id'],
        ], [
            'siswa_ids.required' => 'Pilih minimal satu siswa terlebih dahulu.',
            'siswa_ids.min' => 'Pilih minimal satu siswa terlebih dahulu.',
            'siswa_ids.*.exists' => 'Ada siswa yang tidak dikenal pada pilihan Anda.',
        ]);

        $jadwal = Jadwal::findOrFail($validated['jadwal_id']);
        $now = Carbon::now('Asia/Jakarta');

        if ($pesan = $this->alasanInputDitolak($jadwal, $now)) {
            return $this->balasanBulkGagal($request, $jadwal, $pesan);
        }

        $kelasId = (int) $jadwal->kelas_id;
        $diminta = array_map('intval', $validated['siswa_ids']);

        // Hanya siswa yang benar-benar anggota kelas pada jadwal ini yang ditulis.
        // Tanpa saringan ini, id siswa kelas lain bisa diselipkan lewat request.
        $anggotaKelas = Siswa::where('kelas_id', $kelasId)
            ->whereIn('id', $diminta)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($diminta, $anggotaKelas) !== []) {
            return $this->balasanBulkGagal(
                $request,
                $jadwal,
                'Ada siswa yang bukan anggota kelas pada jadwal ini.'
            );
        }

        $this->simpanStatusSiswa($kelasId, $anggotaKelas, $validated['status'], $jadwal, $now);

        return $this->balasanBulkBerhasil(
            $request,
            $jadwal,
            $validated['status'],
            $anggotaKelas,
            $now->toDateString()
        );
    }

    private function balasanBulkGagal(Request $request, Jadwal $jadwal, string $pesan)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $pesan], 422);
        }

        return redirect()
            ->route('guru.absensi.showByJadwal', $jadwal->id)
            ->with('error', $pesan);
    }

    private function balasanBulkBerhasil(
        Request $request,
        Jadwal $jadwal,
        string $status,
        array $siswaIds,
        string $tanggal
    ) {
        $jumlah = count($siswaIds);
        $pesan = $jumlah . ' siswa ditandai ' . $status . '.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $pesan,
                'status' => $status,
                'badge_class' => 'bg-' . (Absensi::WARNA[$status] ?? 'secondary'),
                'siswa_ids' => array_values($siswaIds),
                'tanggal' => $tanggal,
                'jumlah' => $jumlah,
            ]);
        }

        return redirect()
            ->route('guru.absensi.showByJadwal', $jadwal->id)
            ->with('success', $pesan);
    }

    public function storeQr(Request $request)
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Fitur QR sementara dinonaktifkan.'
        ], 400);
    }
}