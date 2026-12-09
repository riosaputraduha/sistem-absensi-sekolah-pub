@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Absensi Guru</h2>

        <div class="d-flex gap-2">
            @if (!request()->is('principal*'))
                <a href="{{ route('teacher-attendance.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah Absensi
                </a>

                <a href="{{ route('admin.teacher-attendance.recap') }}" class="btn btn-info">
                    <i class="fas fa-chart-bar"></i> Rekap
                </a>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Error!</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <form method="GET" class="row g-2">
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
                <div class="col-md-3">
                    <input type="date" name="date" class="form-control" value="{{ request('date') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">-- Status --</option>
                        <option value="hadir" {{ request('status') == 'hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="terlambat" {{ request('status') == 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="izin" {{ request('status') == 'izin' ? 'selected' : '' }}>Izin</option>
                        <option value="sakit" {{ request('status') == 'sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="alpha" {{ request('status') == 'alpha' ? 'selected' : '' }}>Alpha</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">Filter</button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>Guru</th>
                        <th>Kelas</th>
                        <th>Mata Pelajaran</th>
                        <th>Jam Jadwal</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                        <th>Terlambat</th>
                        <th>Keterangan</th>

                        @if (!request()->is('principal*'))
                            <th>Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($attendances as $attendance)
                        <tr>
                            <td>{{ $attendance->tanggal ? \Carbon\Carbon::parse($attendance->tanggal)->format('d/m/Y') : ($attendance->check_in_time?->format('d/m/Y') ?? '-') }}</td>

                            <td>
                                <strong>{{ $attendance->teacher->nama ?? '-' }}</strong>
                            </td>

                            <td>
                                {{ $attendance->jadwal->kelas->nama_kelas ?? $attendance->kelas->nama_kelas ?? '-' }}
                            </td>

                            <td>
                                {{ $attendance->jadwal->mata_pelajaran ?? '-' }}
                            </td>

                            <td>
                                @if ($attendance->jadwal)
                                    {{ $attendance->jadwal->jam_mulai }} - {{ $attendance->jadwal->jam_selesai }}
                                @else
                                    -
                                @endif
                            </td>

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

                            <td>{{ \Illuminate\Support\Str::limit($attendance->keterangan, 30) }}</td>

                            @if (!request()->is('principal*'))
                                <td>
                                    <a href="{{ route('teacher-attendance.edit', $attendance) }}" class="btn btn-sm btn-warning">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('teacher-attendance.destroy', $attendance) }}" style="display:inline;">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ request()->is('principal*') ? 10 : 11 }}" class="text-center py-4">
                                Tidak ada data
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            {{ $attendances->links() }}
        </div>
    </div>
</div>
@endsection
