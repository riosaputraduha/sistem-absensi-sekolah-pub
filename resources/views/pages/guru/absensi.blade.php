@extends('layouts.admin')

@section('content')
    <h2 class="fw-bold mb-4">{{ $title }}</h2>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Informasi Jadwal</h5>

            <div class="row g-3">
                <div class="col-md-6">
                    <p class="mb-1">
                        <strong>Kelas:</strong> {{ $kelas->nama_kelas }}
                    </p>

                    <p class="mb-1">
                        <strong>Mata Pelajaran:</strong> {{ $jadwal->mata_pelajaran }}
                    </p>

                    <p class="mb-0">
                        <strong>Guru:</strong> {{ auth()->user()->name }}
                    </p>
                </div>

                <div class="col-md-6">
                    <p class="mb-1">
                        <strong>Hari Jadwal:</strong> {{ $jadwal->hari }}
                    </p>

                    <p class="mb-1">
                        <strong>Jam Jadwal:</strong>
                        {{ \Carbon\Carbon::parse($jadwal->jam_mulai)->format('H:i') }}
                        -
                        {{ \Carbon\Carbon::parse($jadwal->jam_selesai)->format('H:i') }}
                    </p>

                    <p class="mb-0">
                        <strong>Hari Ini:</strong> {{ $hariSekarang }}
                    </p>
                </div>
            </div>

            <hr>

            @if ($modeDemo)
                <div class="alert alert-warning mb-0">
                    <strong>Mode Demo Absensi aktif.</strong>
                    Input absensi siswa dibuka di luar hari/jam jadwal dan tanpa check-in harian.
                    Matikan mode ini di halaman Pengaturan setelah demo.
                </div>
            @elseif (!$isScheduleDay)
                <div class="alert alert-warning mb-0">
                    Jadwal ini bukan untuk hari ini. Halaman tetap dapat dibuka, tetapi absensi mengajar dan input absensi siswa belum dapat dilakukan.
                </div>
            @elseif (!$isScheduleTime)
                <div class="alert alert-warning mb-0">
                    Jadwal belum masuk waktu aktif. Absensi hanya dapat dilakukan pada jam jadwal.
                </div>
            @elseif (!$dailyCheckIn)
                <div class="alert alert-info mb-0">
                    Anda belum melakukan check-in harian. Silakan check-in dari
                    <a href="{{ route('guru.dashboard') }}" class="alert-link">dashboard guru</a>
                    terlebih dahulu.
                </div>
            @else
                <div class="alert alert-success mb-0">
                    Check-in harian sudah tercatat. Input absensi siswa sudah dapat dilakukan.
                </div>
            @endif
        </div>
    </div>

    <div class="card border-0">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Daftar Siswa</h5>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Siswa</th>
                            <th>Jenis Kelamin</th>
                            <th>Kehadiran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($siswa as $item)
                            @php
                                $attendance = $studentAttendances->get($item->id);
                                $status = $attendance->status ?? null;
                            @endphp

                            <tr>
                                <td>{{ $loop->iteration }}</td>

                                <td>
                                    <strong>{{ $item->nis }}</strong>
                                    <br>
                                    {{ $item->nama }}
                                </td>

                                <td>{{ $item->jenis_kelamin }}</td>

                                <td>
                                    @if (!$status)
                                        <span class="badge bg-secondary">Belum Diinput</span>
                                    @elseif ($status === 'Hadir')
                                        <span class="badge bg-success">Hadir</span>
                                    @elseif ($status === 'Izin')
                                        <span class="badge bg-warning">Izin</span>
                                    @elseif ($status === 'Sakit')
                                        <span class="badge bg-info">Sakit</span>
                                    @elseif ($status === 'Alfa')
                                        <span class="badge bg-danger">Alfa</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $status }}</span>
                                    @endif
                                </td>

                                <td>
                                    @if ($canInputStudentAttendance)
                                        <div class="dropdown">
                                            <button class="btn btn-light border dropdown-toggle" type="button"
                                                data-bs-toggle="dropdown">
                                                {{ $status ? 'Ubah Status' : 'Pilih Kehadiran' }}
                                            </button>

                                            <ul class="dropdown-menu">
                                                <li>
                                                    <form action="{{ route('guru.absensi.storeManual') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="jadwal_id" value="{{ $jadwal->id }}">
                                                        <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                                                        <input type="hidden" name="siswa_id" value="{{ $item->id }}">
                                                        <input type="hidden" name="status" value="Hadir">

                                                        <button class="dropdown-item" type="submit">
                                                            Hadir
                                                        </button>
                                                    </form>
                                                </li>

                                                <li>
                                                    <form action="{{ route('guru.absensi.storeManual') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="jadwal_id" value="{{ $jadwal->id }}">
                                                        <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                                                        <input type="hidden" name="siswa_id" value="{{ $item->id }}">
                                                        <input type="hidden" name="status" value="Sakit">

                                                        <button class="dropdown-item" type="submit">
                                                            Sakit
                                                        </button>
                                                    </form>
                                                </li>

                                                <li>
                                                    <form action="{{ route('guru.absensi.storeManual') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="jadwal_id" value="{{ $jadwal->id }}">
                                                        <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                                                        <input type="hidden" name="siswa_id" value="{{ $item->id }}">
                                                        <input type="hidden" name="status" value="Izin">

                                                        <button class="dropdown-item" type="submit">
                                                            Izin
                                                        </button>
                                                    </form>
                                                </li>

                                                <li>
                                                    <form action="{{ route('guru.absensi.storeManual') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="jadwal_id" value="{{ $jadwal->id }}">
                                                        <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                                                        <input type="hidden" name="siswa_id" value="{{ $item->id }}">
                                                        <input type="hidden" name="status" value="Alfa">

                                                        <button class="dropdown-item" type="submit">
                                                            Alfa
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    @else
                                        <button class="btn btn-light border" disabled>
                                            Belum Tersedia
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    Belum ada data siswa pada kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (!$canInputStudentAttendance)
                <div class="alert alert-secondary mt-3 mb-0">
                    Input absensi siswa hanya dapat dilakukan setelah guru melakukan check-in harian dan jadwal sedang aktif.
                </div>
            @endif
        </div>
    </div>
@endsection