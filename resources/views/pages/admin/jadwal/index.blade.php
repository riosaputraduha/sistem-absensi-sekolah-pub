@extends('layouts.admin')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <h2 class="text-dark fw-bold">{{ $title }}</h2>
    <a href="{{ route('jadwal.create') }}" class="btn btn-primary">
        <i class="bx bx-plus"></i> Tambah Jadwal
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card border-0 mb-3">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label for="tahun_ajaran" class="form-label">Tahun Ajaran</label>
                <select name="tahun_ajaran_id" id="tahun_ajaran" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Semua --</option>
                    @foreach ($tahunAjarans as $ta)
                        <option value="{{ $ta->id }}" @if ($tahunAjaranSelected == $ta->id) selected @endif>
                            {{ $ta->tahun_ajaran }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="kelas" class="form-label">Kelas</label>
                <select name="kelas_id" id="kelas" class="form-select">
                    <option value="">-- Semua --</option>
                    @foreach ($kelas as $k)
                        <option value="{{ $k->id }}" @if ($kelasSelected == $k->id) selected @endif>
                            {{ $k->nama_kelas }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="search" class="form-label">Cari Guru/Mata Pelajaran</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Nama guru atau mata pelajaran" value="{{ $search }}">
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bx bx-search"></i> Cari
                </button>
                <a href="{{ route('jadwal.index') }}" class="btn btn-light border w-100">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0">
    <div class="card-body">
        <div class="d-flex gap-2 mb-3 justify-content-end">
            @if ($tahunAjaranSelected || $kelasSelected)
                <a href="{{ route('jadwal.export.pdf', ['tahun_ajaran_id' => $tahunAjaranSelected, 'kelas_id' => $kelasSelected]) }}" class="btn btn-warning btn-sm">
                    <i class="bx bx-file-pdf"></i> Export PDF
                </a>
                <a href="{{ route('jadwal.export.excel', ['tahun_ajaran_id' => $tahunAjaranSelected, 'kelas_id' => $kelasSelected]) }}" class="btn btn-success btn-sm">
                    <i class="bx bx-file-export"></i> Export Excel
                </a>
            @endif
        </div>

        @if ($jadwal->count())
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Tahun Ajaran</th>
                            <th>Kelas</th>
                            <th>Guru</th>
                            <th>Mata Pelajaran</th>
                            <th>Hari</th>
                            <th>Jam</th>
                            <th>Ruangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwal as $index => $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->tahunAjaran->tahun_ajaran }}</td>
                                <td>{{ $item->kelas->nama_kelas }}</td>
                                <td>{{ $item->guru->name }}</td>
                                <td>{{ $item->mata_pelajaran }}</td>
                                <td>{{ $item->hari }}</td>
                                <td>{{ $item->jam_mulai }} - {{ $item->jam_selesai }}</td>
                                <td>{{ $item->ruangan }}</td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('jadwal.edit', $item->id) }}" class="btn btn-warning btn-sm">
                                            <i class="bx bx-edit"></i>
                                        </a>
                                        <form method="POST" action="{{ route('jadwal.destroy', $item->id) }}" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Apakah kamu yakin ingin menghapus data ini?')">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <nav>
                {{ $jadwal->links('pagination::bootstrap-5') }}
            </nav>
        @else
            <div class="alert alert-info">
                <i class="bx bx-info-circle"></i> Tidak ada data jadwal.
            </div>
        @endif
    </div>
</div>
@endsection
