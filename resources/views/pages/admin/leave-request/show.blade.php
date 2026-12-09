@extends('layouts.admin')

@section('content')
@php
    $routePrefix = request()->is('principal*') ? 'principal.leave-request' : 'admin.leave-request';
@endphp

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold">Detail Pengajuan Izin</h1>

        <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light border">
            <i class="bx bx-arrow-back"></i> Kembali
        </a>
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

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Informasi Pengajuan</h5>

                    <table class="table table-borderless">
                        <tr>
                            <th style="width: 220px;">Nama Guru</th>
                            <td>{{ $leaveRequest->user->name ?? '-' }}</td>
                        </tr>

                        <tr>
                            <th>Jenis Izin</th>
                            <td>
                                <span class="badge bg-{{ $leaveRequest->jenis_izin == 'izin' ? 'info' : ($leaveRequest->jenis_izin == 'sakit' ? 'warning' : 'secondary') }}">
                                    {{ ucfirst($leaveRequest->jenis_izin) }}
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <th>Tanggal Izin</th>
                            <td>
                                {{ $leaveRequest->tanggal_mulai?->format('d/m/Y') }}
                                @if ($leaveRequest->tanggal_mulai != $leaveRequest->tanggal_selesai)
                                    s/d {{ $leaveRequest->tanggal_selesai?->format('d/m/Y') }}
                                @endif
                            </td>
                        </tr>

                        <tr>
                            <th>Alasan</th>
                            <td>{{ $leaveRequest->alasan }}</td>
                        </tr>

                        <tr>
                            <th>Status</th>
                            <td>
                                <span class="badge bg-{{ $leaveRequest->status == 'approved' ? 'success' : ($leaveRequest->status == 'rejected' ? 'danger' : 'warning') }}">
                                    {{ $leaveRequest->status == 'approved' ? 'Disetujui' : ($leaveRequest->status == 'rejected' ? 'Ditolak' : 'Pending') }}
                                </span>
                            </td>
                        </tr>

                        <tr>
                            <th>Diajukan Pada</th>
                            <td>{{ $leaveRequest->created_at?->format('d/m/Y H:i') }}</td>
                        </tr>

                        <tr>
                            <th>Diproses Oleh</th>
                            <td>{{ $leaveRequest->approver->name ?? '-' }}</td>
                        </tr>

                        @if ($leaveRequest->decided_at)
                            <tr>
                                <th>Diproses Pada</th>
                                <td>{{ $leaveRequest->decided_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endif

                        @if ($leaveRequest->status == 'rejected' && $leaveRequest->rejection_reason)
                            <tr>
                                <th>Alasan Penolakan</th>
                                <td>{{ $leaveRequest->rejection_reason }}</td>
                            </tr>
                        @endif

                        <tr>
                            <th>Dokumen Pendukung</th>
                            <td>
                                @if ($leaveRequest->dokumen)
                                    {{-- M4 Slice 5: gunakan route ter-autentikasi, bukan URL statis storage --}}
                                    <a href="{{ route($routePrefix . '.dokumen', $leaveRequest) }}" class="btn btn-sm btn-outline-primary">
                                        Lihat Dokumen
                                    </a>
                                @else
                                    <span class="text-muted">Tidak ada dokumen</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Aksi Verifikasi</h5>

                    @if ($leaveRequest->status == 'pending')
                        <form action="{{ route($routePrefix . '.approve', $leaveRequest) }}" method="POST" class="mb-2">
                            @csrf

                            <button type="submit" class="btn btn-success w-100" onclick="return confirm('Setujui pengajuan izin ini?')">
                                Setujui
                            </button>
                        </form>

                        <form action="{{ route($routePrefix . '.reject', $leaveRequest) }}" method="POST">
                            @csrf

                            <div class="mb-2">
                                <textarea name="rejection_reason" class="form-control" rows="3" placeholder="Alasan penolakan (opsional)"></textarea>
                            </div>

                            <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Tolak pengajuan izin ini?')">
                                Tolak
                            </button>
                        </form>
                    @else
                        <div class="alert alert-info mb-0">
                            Pengajuan ini sudah diproses.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection