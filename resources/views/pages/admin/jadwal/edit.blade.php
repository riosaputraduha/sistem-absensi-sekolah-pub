@extends('layouts.admin')

@section('content')
<div class="d-flex align-items-center mb-3">
    <h2 class="text-dark fw-bold">{{ $title }}</h2>
</div>

<div class="card border-0">
    <div class="card-body">
        <form action="{{ route('jadwal.update', $jadwal->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="tahun_ajaran_id" class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                    <select name="tahun_ajaran_id" id="tahun_ajaran_id" class="form-select @error('tahun_ajaran_id') is-invalid @enderror">
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        @foreach ($tahunAjarans as $ta)
                            <option value="{{ $ta->id }}" @if (old('tahun_ajaran_id', $jadwal->tahun_ajaran_id) == $ta->id) selected @endif>
                                {{ $ta->tahun_ajaran }}
                            </option>
                        @endforeach
                    </select>
                    @error('tahun_ajaran_id')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="kelas_id" class="form-label">Kelas <span class="text-danger">*</span></label>
                    <select name="kelas_id" id="kelas_id" class="form-select @error('kelas_id') is-invalid @enderror">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach ($kelas as $k)
                            <option value="{{ $k->id }}" @if (old('kelas_id', $jadwal->kelas_id) == $k->id) selected @endif>
                                {{ $k->nama_kelas }}
                            </option>
                        @endforeach
                    </select>
                    @error('kelas_id')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="guru_id" class="form-label">Guru <span class="text-danger">*</span></label>
                    <select name="guru_id" id="guru_id" class="form-select @error('guru_id') is-invalid @enderror">
                        <option value="">-- Pilih Guru --</option>
                        @foreach ($gurus as $guru)
                            <option value="{{ $guru->id }}" @if (old('guru_id', $jadwal->guru_id) == $guru->id) selected @endif>
                                {{ $guru->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('guru_id')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="mata_pelajaran" class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                    <input type="text" name="mata_pelajaran" id="mata_pelajaran" class="form-control @error('mata_pelajaran') is-invalid @enderror" placeholder="Contoh: Matematika" value="{{ old('mata_pelajaran', $jadwal->mata_pelajaran) }}">
                    @error('mata_pelajaran')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="hari" class="form-label">Hari <span class="text-danger">*</span></label>
                    <select name="hari" id="hari" class="form-select @error('hari') is-invalid @enderror">
                        <option value="">-- Pilih Hari --</option>
                        <option value="Senin" @if (old('hari', $jadwal->hari) == 'Senin') selected @endif>Senin</option>
                        <option value="Selasa" @if (old('hari', $jadwal->hari) == 'Selasa') selected @endif>Selasa</option>
                        <option value="Rabu" @if (old('hari', $jadwal->hari) == 'Rabu') selected @endif>Rabu</option>
                        <option value="Kamis" @if (old('hari', $jadwal->hari) == 'Kamis') selected @endif>Kamis</option>
                        <option value="Jumat" @if (old('hari', $jadwal->hari) == 'Jumat') selected @endif>Jumat</option>
                        <option value="Sabtu" @if (old('hari', $jadwal->hari) == 'Sabtu') selected @endif>Sabtu</option>
                    </select>
                    @error('hari')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                    <select name="semester" id="semester" class="form-select @error('semester') is-invalid @enderror">
                        <option value="">-- Pilih Semester --</option>
                        <option value="1" @if (old('semester', $jadwal->semester) == '1') selected @endif>Semester 1</option>
                        <option value="2" @if (old('semester', $jadwal->semester) == '2') selected @endif>Semester 2</option>
                    </select>
                    @error('semester')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="jam_mulai" class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                    <input type="time" name="jam_mulai" id="jam_mulai" class="form-control @error('jam_mulai') is-invalid @enderror" value="{{ old('jam_mulai', $jadwal->jam_mulai) }}">
                    @error('jam_mulai')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="jam_selesai" class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                    <input type="time" name="jam_selesai" id="jam_selesai" class="form-control @error('jam_selesai') is-invalid @enderror" value="{{ old('jam_selesai', $jadwal->jam_selesai) }}">
                    @error('jam_selesai')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="ruangan" class="form-label">Ruangan <span class="text-danger">*</span></label>
                    <input type="text" name="ruangan" id="ruangan" class="form-control @error('ruangan') is-invalid @enderror" placeholder="Contoh: Ruang A1" value="{{ old('ruangan', $jadwal->ruangan) }}">
                    @error('ruangan')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="kapasitas" class="form-label">Kapasitas (Opsional)</label>
                    <input type="number" name="kapasitas" id="kapasitas" class="form-control @error('kapasitas') is-invalid @enderror" placeholder="Jumlah siswa" value="{{ old('kapasitas', $jadwal->kapasitas) }}" min="1">
                    @error('kapasitas')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="keterangan" class="form-label">Keterangan (Opsional)</label>
                    <textarea name="keterangan" id="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3" placeholder="Catatan tambahan">{{ old('keterangan', $jadwal->keterangan) }}</textarea>
                    @error('keterangan')
                        <span class="invalid-feedback" role="alert">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="d-flex gap-1 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bx bx-save"></i> Simpan Perubahan
                </button>
                <a href="{{ route('jadwal.index') }}" class="btn btn-light border">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
