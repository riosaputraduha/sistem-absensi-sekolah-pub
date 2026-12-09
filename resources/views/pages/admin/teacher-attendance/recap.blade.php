@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2>Rekap Absensi Guru</h2>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <form method="GET" class="row g-2">
                <div class="col-md-3">
                    <input type="month" name="month" class="form-control" value="{{ $month }}">
                </div>
                <div class="col-md-3">
                    <select name="teacher_id" class="form-select">
                        <option value="">-- Semua Guru --</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" {{ request('teacher_id') == $teacher->id ? 'selected' : '' }}>
                                {{ $teacher->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('admin.report.teacher-attendance', ['month' => $month, 'teacher_id' => request('teacher_id')]) }}" class="btn btn-primary w-100" target="_blank">
                        <i class="bx bx-file-pdf"></i> Export PDF
                    </a>
                </div>
                <div class="col-md-2">
                    <a href="{{ route('teacher-attendance.index') }}" class="btn btn-secondary w-100">Kembali</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-2">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h5>{{ $stats['hadir'] }}</h5>
                    <small>Hadir</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h5>{{ $stats['terlambat'] }}</h5>
                    <small>Terlambat</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h5>{{ $stats['izin'] }}</h5>
                    <small>Izin</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card bg-secondary text-white">
                <div class="card-body text-center">
                    <h5>{{ $stats['sakit'] }}</h5>
                    <small>Sakit</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card bg-danger text-white">
                <div class="card-body text-center">
                    <h5>{{ $stats['alpha'] }}</h5>
                    <small>Alpha</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card bg-dark text-white">
                <div class="card-body text-center">
                    <h5>{{ $stats['total_late'] }}</h5>
                    <small>Terlambat (Total)</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5>Daftar Absensi Bulan {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Guru</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                        <th>Terlambat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attendances as $attendance)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($attendance->tanggal)->format('d/m/Y') }}</td>
                            <td><strong>{{ $attendance->teacher->nama }}</strong></td>
                            <td>{{ $attendance->check_in_time?->format('H:i') ?? '-' }}</td>
                            <td>{{ $attendance->check_out_time?->format('H:i') ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $attendance->status == 'hadir' ? 'success' : ($attendance->status == 'terlambat' ? 'warning' : ($attendance->status == 'alpha' ? 'danger' : 'info')) }}">
                                    {{ ucfirst($attendance->status) }}
                                </span>
                            </td>
                            <td>
                                @if ($attendance->is_late)
                                    <span class="badge bg-warning">Ya</span>
                                @else
                                    <span class="badge bg-secondary">Tidak</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">Tidak ada data</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
