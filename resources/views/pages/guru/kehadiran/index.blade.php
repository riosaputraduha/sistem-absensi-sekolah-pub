@extends('layouts.admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">Catatan Kehadiran</h2>
            <p class="text-muted mb-0">Pilih kelas untuk melihat catatan kehadiran siswa.</p>
        </div>
    </div>

    <div class="card border-0">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold">Daftar Kelas Diajar</h5>
        </div>

        <div class="card-body">
            @if ($kelas->count() > 0)
                <div class="row g-3">
                    @foreach ($kelas as $item)
                        <div class="col-md-4">
                            <div class="card border h-100">
                                <div class="card-body">
                                    <h5 class="fw-bold mb-2">{{ $item->nama_kelas }}</h5>

                                    <p class="text-muted mb-3">
                                        {{ $item->siswa_count }} siswa
                                    </p>

                                    <a href="{{ route('guru.kehadiran.show', $item->id) }}"
                                        class="btn btn-primary w-100">
                                        Lihat Catatan Kehadiran
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="alert alert-info mb-0">
                    Belum ada kelas yang terhubung dengan jadwal mengajar Anda.
                </div>
            @endif
        </div>
    </div>
@endsection