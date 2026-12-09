@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <h1 class="h3 fw-bold mb-4">{{ $title }}</h1>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Informasi Akun</h5>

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
                            <th>Role</th>
                            <td>
                                <span class="badge bg-primary">Administrator</span>
                            </td>
                        </tr>
                        <tr>
                            <th>Dibuat Pada</th>
                            <td>{{ $user->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Ringkasan Sistem</h5>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1">Total Guru</p>
                                <h4 class="fw-bold mb-0">{{ $totalTeachers }}</h4>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1">Total Siswa</p>
                                <h4 class="fw-bold mb-0">{{ $totalStudents }}</h4>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1">Total Kelas</p>
                                <h4 class="fw-bold mb-0">{{ $totalClasses }}</h4>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <p class="text-muted mb-1">Izin Pending</p>
                                <h4 class="fw-bold mb-0">{{ $pendingLeaves }}</h4>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('pengaturan.index') }}" class="btn btn-primary mt-3">
                        Buka Pengaturan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection