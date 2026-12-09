@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2>Edit Absensi - {{ $kelas->nama_kelas }}</h2>
            <p class="text-muted">Tanggal: <strong>{{ \Carbon\Carbon::parse($tanggal)->format('d/m/Y') }}</strong></p>
        </div>
        <div class="col-auto">
            <a href="{{ route('guru.attendance.history', $kelas->id) }}" class="btn btn-secondary">Kembali</a>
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

    <form method="POST" action="{{ route('guru.attendance.update', [$kelas->id, $tanggal]) }}">
        @csrf @method('PUT')

        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 30px">#</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th style="width: 150px">Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $index => $siswa)
                            @php
                                $existingAttendance = $attendanceData->get($siswa->id);
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $siswa->nis }}</td>
                                <td><strong>{{ $siswa->nama }}</strong></td>
                                <td>
                                    <input type="hidden" name="attendance[{{ $index }}][siswa_id]" value="{{ $siswa->id }}">
                                    <select name="attendance[{{ $index }}][status]" class="form-select form-select-sm">
                                        <option value="Hadir" {{ $existingAttendance?->status == 'Hadir' ? 'selected' : '' }}>Hadir</option>
                                        <option value="Izin" {{ $existingAttendance?->status == 'Izin' ? 'selected' : '' }}>Izin</option>
                                        <option value="Sakit" {{ $existingAttendance?->status == 'Sakit' ? 'selected' : '' }}>Sakit</option>
                                        <option value="Alfa" {{ $existingAttendance?->status == 'Alfa' ? 'selected' : '' }}>Alfa</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="attendance[{{ $index }}][keterangan]" class="form-control form-control-sm"
                                        value="{{ $existingAttendance?->keterangan ?? '' }}" placeholder="Catatan">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">Tidak ada siswa</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary">Update Absensi</button>
                <button type="reset" class="btn btn-secondary">Reset</button>
                <a href="{{ route('guru.attendance.history', $kelas->id) }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
@endsection
