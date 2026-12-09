@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4 fw-bold">Input Absensi Siswa</h2>

    <div class="card">
        <div class="card-header">
            <h5>Jadwal Aktif Saat Ini</h5>
        </div>

        <div class="card-body">
            <div class="row g-2">
                @forelse ($jadwals as $jadwal)
                    <div class="col-md-6 col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h6 class="card-title">{{ $jadwal->kelas->nama_kelas }}</h6>

                                <p class="text-muted small mb-1">
                                    {{ $jadwal->mata_pelajaran }}
                                </p>

                                <p class="text-muted small mb-1">
                                    {{ $jadwal->hari }},
                                    {{ $jadwal->jam_mulai }} - {{ $jadwal->jam_selesai }}
                                </p>

                                <p class="text-muted small">
                                    <strong>{{ $jadwal->kelas->siswa()->count() }}</strong> Siswa
                                </p>

                                @if ($jadwal->is_active_now)
                                    <a href="{{ route('guru.absensi.showByJadwal', $jadwal->id) }}"
                                    class="btn btn-sm btn-primary w-100">
                                        Input Absensi
                                    </a>
                                @else
                                    <button class="btn btn-sm btn-secondary w-100" disabled>
                                        Belum Waktu Absensi
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-warning mb-0">
                            Tidak ada jadwal mengajar hari ini.
                        </div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection