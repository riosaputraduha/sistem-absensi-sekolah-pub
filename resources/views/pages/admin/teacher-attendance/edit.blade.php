@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col">
            <h2>Edit Absensi Guru</h2>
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

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('teacher-attendance.update', $teacherAttendance) }}">
                @csrf @method('PUT')

                <div class="mb-3">
                    <label for="teacher_id" class="form-label">Guru <span class="text-danger">*</span></label>
                    <select name="teacher_id" id="teacher_id" class="form-select @error('teacher_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Guru --</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" {{ old('teacher_id', $teacherAttendance->teacher_id) == $teacher->id ? 'selected' : '' }}>
                                {{ $teacher->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('teacher_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>

                <div class="mb-3">
                    <label for="tanggal" class="form-label">Tanggal <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal" id="tanggal"
                        class="form-control @error('tanggal') is-invalid @enderror"
                        value="{{ old('tanggal', $teacherAttendance->tanggal ? \Carbon\Carbon::parse($teacherAttendance->tanggal)->format('Y-m-d') : '') }}"
                        required>
                    @error('tanggal') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="check_in_time" class="form-label">Jam Masuk</label>
                            <input type="datetime-local" name="check_in_time" id="check_in_time"
                                class="form-control @error('check_in_time') is-invalid @enderror"
                                value="{{ old('check_in_time', $teacherAttendance->check_in_time?->format('Y-m-d\TH:i')) }}">
                            @error('check_in_time') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="check_out_time" class="form-label">Jam Pulang</label>
                            <input type="datetime-local" name="check_out_time" id="check_out_time"
                                class="form-control @error('check_out_time') is-invalid @enderror"
                                value="{{ old('check_out_time', $teacherAttendance->check_out_time?->format('Y-m-d\TH:i')) }}">
                            @error('check_out_time') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                        <option value="">-- Pilih Status --</option>
                        <option value="hadir" {{ old('status', $teacherAttendance->status) == 'hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="terlambat" {{ old('status', $teacherAttendance->status) == 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                        <option value="izin" {{ old('status', $teacherAttendance->status) == 'izin' ? 'selected' : '' }}>Izin</option>
                        <option value="sakit" {{ old('status', $teacherAttendance->status) == 'sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="alpha" {{ old('status', $teacherAttendance->status) == 'alpha' ? 'selected' : '' }}>Alpha</option>
                    </select>
                    @error('status') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>

                <div class="mb-3">
                    <label for="keterangan" class="form-label">Keterangan</label>
                    <textarea name="keterangan" id="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3">{{ old('keterangan', $teacherAttendance->keterangan) }}</textarea>
                    @error('keterangan') <span class="invalid-feedback">{{ $message }}</span> @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="{{ route('teacher-attendance.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
