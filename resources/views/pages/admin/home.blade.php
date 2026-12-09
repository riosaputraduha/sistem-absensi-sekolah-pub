@extends('layouts.admin')

@section('content')
    <h1 class="text-dark fw-bold mb-3">{{ $title }}</h1>

    <!-- Stats Cards -->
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
                    <h3 class="mb-0">{{ $jumlahSiswa }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card bg-info text-white h-100">
                <div class="card-body">
                    <h6 class="card-title small">Hadir Hari Ini</h6>
                    <h3 class="mb-0">{{ $presentToday }}</h3>
                    <small>Terlambat: {{ $lateToday }}</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card bg-warning text-white h-100">
                <div class="card-body">
                    <h6 class="card-title small">Izin Pending</h6>
                    <h3 class="mb-0">{{ $pendingLeaves }}</h3>
                    <a href="{{ route('admin.leave-request.index') }}" class="text-white text-decoration-none"><small>Lihat →</small></a>
                </div>
            </div>
        </div>
    </div>

    <div class="row row-cols-2 row-cols-md-4 g-3">
        <div class="col">
            <a href="{{ route('kelas.index') }}" class="card card-dashboard">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <span class="icon">
                            <i class='bx bxs-school'></i>
                        </span>
                        <div>
                            <p class="fw-semibold text-secondary mb-0">Jumlah Kelas</p>
                            <h4 class="fw-bold">{{ number_format($jumlahKelas) }} Kelas</h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('teacher-attendance.index') }}" class="card card-dashboard">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <span class="icon">
                            <i class='bx bx-check-circle'></i>
                        </span>
                        <div>
                            <p class="fw-semibold text-secondary mb-0">Hadir (Total)</p>
                            <h4 class="fw-bold">{{ $attendanceData['hadir'] }}</h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('teacher-attendance.index', ['status' => 'terlambat']) }}" class="card card-dashboard">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <span class="icon">
                            <i class='bx bx-time'></i>
                        </span>
                        <div>
                            <p class="fw-semibold text-secondary mb-0">Terlambat</p>
                            <h4 class="fw-bold">{{ $attendanceData['terlambat'] }}</h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('teacher-attendance.index', ['status' => 'alpha']) }}" class="card card-dashboard">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <span class="icon">
                            <i class='bx bx-x-circle'></i>
                        </span>
                        <div>
                            <p class="fw-semibold text-secondary mb-0">Alpha</p>
                            <h4 class="fw-bold text-danger">{{ $attendanceData['alpha'] }}</h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Rekapitulasi Absensi Guru</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h6 class="text-muted">Hadir</h6>
                            <h4 class="text-success">{{ $attendanceData['hadir'] }}</h4>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Terlambat</h6>
                            <h4 class="text-warning">{{ $attendanceData['terlambat'] }}</h4>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Izin</h6>
                            <h4 class="text-info">{{ $attendanceData['izin'] }}</h4>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Sakit</h6>
                            <h4 class="text-secondary">{{ $attendanceData['sakit'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Menu Cepat</h6>
                </div>
                <div class="card-body">
                    <a href="{{ route('teacher-attendance.index') }}" class="btn btn-sm btn-outline-primary w-100 mb-2">
                        <i class="fas fa-clipboard-list"></i> Absensi Guru
                    </a>
                    <a href="{{ route('admin.leave-request.index') }}" class="btn btn-sm btn-outline-warning w-100 mb-2">
                        <i class="fas fa-file-alt"></i> Verifikasi Izin
                    </a>
                    <a href="{{ route('admin.teacher-attendance.recap') }}" class="btn btn-sm btn-outline-success w-100">
                        <i class="fas fa-calendar"></i> Rekap Bulanan
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
