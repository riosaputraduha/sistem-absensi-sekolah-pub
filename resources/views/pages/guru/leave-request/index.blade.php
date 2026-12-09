@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold">Pengajuan Izin</h1>

        <a href="{{ route('guru.leave-request.create') }}" class="btn btn-primary">
            Ajukan Izin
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

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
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
                                <span class="badge bg-{{ $leave->jenis_izin == 'izin' ? 'info' : ($leave->jenis_izin == 'sakit' ? 'warning' : 'secondary') }}">
                                    {{ ucfirst($leave->jenis_izin) }}
                                </span>
                            </td>
                            <td>
                                {{ $leave->tanggal_mulai->format('d/m/Y') }}
                                @if ($leave->tanggal_mulai != $leave->tanggal_selesai)
                                    s/d {{ $leave->tanggal_selesai->format('d/m/Y') }}
                                @endif
                            </td>
                            <td>{{ Str::limit($leave->alasan, 40) }}</td>
                            <td>
                                <span class="badge bg-{{ $leave->status == 'approved' ? 'success' : ($leave->status == 'rejected' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($leave->status) }}
                                </span>
                            </td>
                            <td><small>{{ $leave->created_at->format('d/m/Y H:i') }}</small></td>
                            <td>
                                <a href="{{ route('guru.leave-request.show', $leave) }}" class="btn btn-sm btn-info">Lihat</a>
                                @if ($leave->status == 'pending')
                                    <form method="POST" action="{{ route('guru.leave-request.destroy', $leave) }}" style="display:inline;">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Hapus?')">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">Belum ada pengajuan izin</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            {{ $leaves->links() }}
        </div>
    </div>
</div>
@endsection
