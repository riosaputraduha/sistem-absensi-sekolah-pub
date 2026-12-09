@extends('layouts.admin')

@section('content')
    <h1 class="text-dark fw-bold mb-3">{{ $title }}</h1>

    <!-- Main Stats Cards -->
    <div class="row row-cols-1 row-cols-md-4 g-3 mb-4">
        <div class="col">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <h6 class="card-title small">Total Guru</h6>
                    <h3 class="mb-0">{{ $totalTeachers }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card bg-success text-white h-100">
                <div class="card-body">
                    <h6 class="card-title small">Total Siswa</h6>
                    <h3 class="mb-0">{{ $totalStudents }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <h6 class="card-title small">Total Kelas</h6>
                    <h3 class="mb-0">{{ $totalClasses }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <h6 class="card-title small">Total Absensi</h6>
                    <h3 class="mb-0">{{ $totalAttendanceRecords }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Statistics -->
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Statistik Kehadiran Guru</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h6 class="text-muted">Hadir</h6>
                            <h4 class="text-success">{{ $attendanceStats['hadir'] }}</h4>
                            <small class="text-muted">{{ $totalAttendanceRecords > 0 ? round(($attendanceStats['hadir'] / $totalAttendanceRecords * 100), 1) : 0 }}%</small>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Terlambat</h6>
                            <h4 class="text-warning">{{ $attendanceStats['terlambat'] }}</h4>
                            <small class="text-muted">{{ $totalAttendanceRecords > 0 ? round(($attendanceStats['terlambat'] / $totalAttendanceRecords * 100), 1) : 0 }}%</small>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Izin</h6>
                            <h4 class="text-info">{{ $attendanceStats['izin'] }}</h4>
                            <small class="text-muted">{{ $totalAttendanceRecords > 0 ? round(($attendanceStats['izin'] / $totalAttendanceRecords * 100), 1) : 0 }}%</small>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Sakit/Alpha</h6>
                            <h4 class="text-danger">{{ $attendanceStats['sakit'] + $attendanceStats['alpha'] }}</h4>
                            <small class="text-muted">{{ $totalAttendanceRecords > 0 ? round((($attendanceStats['sakit'] + $attendanceStats['alpha']) / $totalAttendanceRecords * 100), 1) : 0 }}%</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Leave Request Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0">Status Pengajuan Izin</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4">
                            <h6 class="text-muted">Pending</h6>
                            <h4 class="text-warning">{{ $leaveStats['pending'] }}</h4>
                            <a href="{{ route('principal.leave-request.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-warning">Proses</a>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-muted">Disetujui</h6>
                            <h4 class="text-success">{{ $leaveStats['approved'] }}</h4>
                        </div>
                        <div class="col-md-4">
                            <h6 class="text-muted">Ditolak</h6>
                            <h4 class="text-danger">{{ $leaveStats['rejected'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Discipline Ranking -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">🔴 Top 5 Guru Kurang Disiplin</h6>
                </div>
                <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                    @forelse($disciplineRanking as $index => $teacher)
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h6 class="mb-0">
                                        <span class="badge bg-danger">{{ $index + 1 }}</span>
                                        {{ $teacher->nama }}
                                    </h6>
                                    <small class="text-muted">NIP: {{ $teacher->nip }}</small>
                                </div>
                            </div>
                            <div class="mt-2">
                                <small>
                                    <span class="badge bg-secondary">Alpha: {{ $teacher->alpha_count ?? 0 }}</span>
                                    <span class="badge bg-warning">Terlambat: {{ $teacher->late_count ?? 0 }}</span>
                                </small>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted text-center">Tidak ada data</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Trend -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Tren Kehadiran 7 Bulan Terakhir</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        @foreach($monthlyTrend as $month => $count)
                            <div class="col-md-1-7">
                                <h6 class="text-muted mb-2">{{ $month }}</h6>
                                <div class="bg-light p-3 rounded">
                                    <h4 class="text-success">{{ $count }}</h4>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Menu Cepat</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('principal.teacher-attendance.index') }}" class="btn btn-outline-primary w-100">
                                <i class="fas fa-clipboard-list"></i> Absensi Guru
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('principal.leave-request.index') }}" class="btn btn-outline-warning w-100">
                                <i class="fas fa-file-alt"></i> Pengajuan Izin
                            </a>
                        </div>
                        <div class="col-md-3 mb-2">
                            <a href="{{ route('principal.dashboard') }}" class="btn btn-outline-success w-100">
                                <i class="fas fa-calendar"></i> Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

<style>
    .col-md-1-7 {
        flex: 0 0 14.28571429%;
        max-width: 14.28571429%;
    }
    @media (max-width: 768px) {
        .col-md-1-7 {
            flex: 0 0 33.33%;
            max-width: 33.33%;
        }
    }
</style>
