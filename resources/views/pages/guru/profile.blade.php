@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <h1 class="h3 fw-bold mb-4">{{ $title }}</h1>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Informasi Guru</h5>

                    <table class="table table-borderless">
                        <tr>
                            <th style="width: 180px;">Nama</th>
                            <td>{{ $user->name }}</td>
                        </tr>
                        <tr>
                            <th>Email</th>
                            <td>{{ $user->email }}</td>
                        </tr>
                        <tr>
                            <th>NIP</th>
                            <td>{{ $teacher->nip ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>No. HP</th>
                            <td>{{ $teacher->phone ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Jenis Kelamin</th>
                            <td>{{ $teacher->gender ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Alamat</th>
                            <td>{{ $teacher->address ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Status</th>
                            <td>{{ $teacher->status ?? '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 mb-3">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Ringkasan Mengajar</h5>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1">Kelas Diajar</p>
                                <h4 class="fw-bold mb-0">{{ $classes->count() }} kelas</h4>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1">Total Siswa</p>
                                <h4 class="fw-bold mb-0">{{ $totalStudents }} siswa</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Jadwal Mengajar</h5>

                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Hari</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Jam</th>
                                    <th>Ruangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($jadwals as $jadwal)
                                    <tr>
                                        <td>{{ $jadwal->hari }}</td>
                                        <td>{{ $jadwal->kelas->nama_kelas ?? '-' }}</td>
                                        <td>{{ $jadwal->mata_pelajaran ?? '-' }}</td>
                                        <td>{{ $jadwal->jam_mulai }} - {{ $jadwal->jam_selesai }}</td>
                                        <td>{{ $jadwal->ruangan ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            Belum ada jadwal mengajar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <a href="{{ route('guru.attendance.index') }}" class="btn btn-primary mt-2">
                        Buka Absensi Kelas
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection