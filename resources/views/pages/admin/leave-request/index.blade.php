@extends('layouts.admin')

@section('content')
@php
    $routePrefix = request()->is('principal*') ? 'principal.leave-request' : 'admin.leave-request';
@endphp

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold">Verifikasi Pengajuan Izin</h1>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0">
        <div class="card-header bg-white">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <select name="status" class="form-select">
                        <option value="">-- Semua Status --</option>
                        <option value="pending" @selected(request('status') == 'pending')>Pending</option>
                        <option value="approved" @selected(request('status') == 'approved')>Disetujui</option>
                        <option value="rejected" @selected(request('status') == 'rejected')>Ditolak</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <select name="jenis_izin" class="form-select">
                        <option value="">-- Semua Jenis --</option>
                        <option value="izin" @selected(request('jenis_izin') == 'izin')>Izin</option>
                        <option value="sakit" @selected(request('jenis_izin') == 'sakit')>Sakit</option>
                        <option value="cuti" @selected(request('jenis_izin') == 'cuti')>Cuti</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary w-100">
                        Filter
                    </button>
                </div>

                <div class="col-md-2">
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light border w-100">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nama Guru</th>
                        <th>Jenis Izin</th>
                        <th>Tanggal</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Diajukan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($leaves as $leave)
                        <tr>
                            <td>
                                <strong>{{ $leave->user->name ?? '-' }}</strong>
                            </td>

                            <td>
                                <span class="badge bg-{{ $leave->jenis_izin == 'izin' ? 'info' : ($leave->jenis_izin == 'sakit' ? 'warning' : 'secondary') }}">
                                    {{ ucfirst($leave->jenis_izin) }}
                                </span>
                            </td>

                            <td>
                                {{ $leave->tanggal_mulai?->format('d/m/Y') }}
                                @if ($leave->tanggal_mulai != $leave->tanggal_selesai)
                                    s/d {{ $leave->tanggal_selesai?->format('d/m/Y') }}
                                @endif
                            </td>

                            <td>{{ \Illuminate\Support\Str::limit($leave->alasan, 40) }}</td>

                            <td>
                                <span class="badge bg-{{ $leave->status == 'approved' ? 'success' : ($leave->status == 'rejected' ? 'danger' : 'warning') }}">
                                    {{ $leave->status == 'approved' ? 'Disetujui' : ($leave->status == 'rejected' ? 'Ditolak' : 'Pending') }}
                                </span>
                            </td>

                            <td>
                                <small>{{ $leave->created_at?->format('d/m/Y H:i') }}</small>
                            </td>

                            <td>
                                <a href="{{ route($routePrefix . '.show', $leave) }}" class="btn btn-sm btn-info">
                                    Lihat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                Belum ada pengajuan izin.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer bg-white">
            {{ $leaves->links() }}
        </div>
    </div>
</div>
@endsection