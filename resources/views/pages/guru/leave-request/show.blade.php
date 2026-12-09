@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3 fw-bold">Detail Pengajuan Izin</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('guru.leave-request.index') }}" class="btn btn-secondary">Kembali</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h5 class="mb-0">
                        <span class="badge bg-{{ $leaveRequest->status == 'approved' ? 'success' : ($leaveRequest->status == 'rejected' ? 'danger' : 'warning') }}">
                            {{ ucfirst($leaveRequest->status) }}
                        </span>
                    </h5>
                </div>
                <div class="col-auto">
                    <small class="text-muted">Diajukan: {{ $leaveRequest->created_at->format('d/m/Y H:i') }}</small>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <h6 class="text-muted">Jenis Izin</h6>
                    <p><strong>{{ ucfirst($leaveRequest->jenis_izin) }}</strong></p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-muted">Tanggal</h6>
                    <p>
                        <strong>{{ $leaveRequest->tanggal_mulai->format('d/m/Y') }}</strong>
                        @if ($leaveRequest->tanggal_mulai != $leaveRequest->tanggal_selesai)
                            s/d <strong>{{ $leaveRequest->tanggal_selesai->format('d/m/Y') }}</strong>
                        @endif
                    </p>
                </div>
            </div>

            <div class="mb-3">
                <h6 class="text-muted">Alasan</h6>
                <p>{{ $leaveRequest->alasan }}</p>
            </div>

            @if ($leaveRequest->dokumen)
                <div class="mb-3">
                    <h6 class="text-muted">Dokumen Pendukung</h6>
                    {{-- M4 Slice 5: gunakan route ter-autentikasi, bukan URL statis storage --}}
                    <a href="{{ route('guru.leave-request.dokumen', $leaveRequest) }}" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-download"></i> Download
                    </a>
                </div>
            @endif

            @if ($leaveRequest->approver)
                <hr>
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Diverifikasi oleh</h6>
                        <p><strong>{{ $leaveRequest->approver->name }}</strong></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Tanggal Verifikasi</h6>
                        <p><strong>{{ $leaveRequest->updated_at->format('d/m/Y H:i') }}</strong></p>
                    </div>
                </div>
            @endif
        </div>

        @if ($leaveRequest->status == 'pending')
            <div class="card-footer">
                <form method="POST" action="{{ route('guru.leave-request.destroy', $leaveRequest) }}" style="display:inline;">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Hapus pengajuan ini?')">Hapus</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
