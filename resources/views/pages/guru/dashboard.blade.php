@extends('layouts.admin')

@section('content')
    <h1 class="text-dark fw-bold mb-3">{{ $title }}</h1>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Status Badges -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Status Absensi Hari Ini</h6>
                </div>
                <div class="card-body">
                    @if($todayAttendance)
                        <div class="alert alert-{{ $todayAttendance->status == 'hadir' ? 'success' : ($todayAttendance->status == 'terlambat' ? 'warning' : 'info') }} mb-0">
                            <strong>Absensi Hari Ini:</strong>
                            <span class="badge bg-{{ $todayAttendance->status == 'hadir' ? 'success' : ($todayAttendance->status == 'terlambat' ? 'warning' : 'secondary') }}">
                                {{ ucfirst($todayAttendance->status) }}
                            </span>
                            @if($todayAttendance->check_in_time)
                                - Masuk: {{ $todayAttendance->check_in_time->format('H:i') }}
                            @endif
                            @if($todayAttendance->is_late)
                                <span class="badge bg-danger">Terlambat</span>
                            @endif
                        </div>
                    @else
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="alert alert-secondary mb-0 flex-grow-1">
                                Belum ada check-in hari ini. Silakan check-in pada pukul 06:00–09:00.
                            </div>

                            @if($teacher->id !== null)
                                <form action="{{ route('guru.absensi.checkInHarian') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bx bx-check-circle"></i>
                                        Check-in Sekarang
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Stats -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Rekap Pribadi Bulan Ini</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-2">
                            <h6 class="text-muted">Hadir</h6>
                            <h4 class="text-success">{{ $monthlyStats['hadir'] }}</h4>
                        </div>
                        <div class="col-md-2">
                            <h6 class="text-muted">Terlambat</h6>
                            <h4 class="text-warning">{{ $monthlyStats['terlambat'] }}</h4>
                        </div>
                        <div class="col-md-2">
                            <h6 class="text-muted">Izin</h6>
                            <h4 class="text-info">{{ $monthlyStats['izin'] }}</h4>
                        </div>
                        <div class="col-md-2">
                            <h6 class="text-muted">Sakit</h6>
                            <h4 class="text-secondary">{{ $monthlyStats['sakit'] }}</h4>
                        </div>
                        <div class="col-md-2">
                            <h6 class="text-muted">Alpha</h6>
                            <h4 class="text-danger">{{ $monthlyStats['alpha'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Info Cepat</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2">
                        <strong>Kelas Diajar:</strong> {{ $classes->count() }} kelas
                    </p>
                    <p class="mb-2">
                        <strong>Total Siswa:</strong> {{ $totalStudents }} siswa
                    </p>
                    @if($pendingLeaves > 0)
                        <p class="mb-0">
                            <strong>Izin Pending:</strong>
                            <span class="badge bg-warning">{{ $pendingLeaves }}</span>
                            <a href="{{ route('guru.leave-request.index') }}" class="text-decoration-none">Lihat</a>
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row row-cols-2 row-cols-md-3 g-3">
        <div class="col">
            <a href="{{ route('guru.attendance.index') }}" class="card card-dashboard">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <span class="icon">
                            <i class='bx bxs-school'></i>
                        </span>
                        <div>
                            <p class="fw-semibold text-secondary mb-0">Input Absensi Siswa</p>
                            <h4 class="fw-bold">{{ $totalStudents }} Siswa</h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="{{ route('guru.leave-request.index') }}" class="card card-dashboard">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <span class="icon">
                            <i class='bx bx-file-blank'></i>
                        </span>
                        <div>
                            <p class="fw-semibold text-secondary mb-0">Pengajuan Izin</p>
                            <h4 class="fw-bold">{{ $pendingLeaves > 0 ? $pendingLeaves . ' Pending' : 'Lihat' }}</h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col">
            <a href="#" class="card card-dashboard">
                <div class="card-body">
                    <div class="d-flex gap-2">
                        <span class="icon">
                            <i class='bx bx-user-pin'></i>
                        </span>
                        <div>
                            <p class="fw-semibold text-secondary mb-0">Kelas Diajar</p>
                            <h4 class="fw-bold">{{ $classes->count() }} Kelas</h4>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>
@endsection
