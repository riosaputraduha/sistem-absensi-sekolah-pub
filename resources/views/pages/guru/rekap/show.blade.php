@extends('layouts.admin')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="text-dark fw-bold mb-0">{{ $title }}</h2>

        <a href="{{ route('guru.rekap-absensi.index') }}" class="btn btn-light border">
            <i class="bx bx-arrow-back"></i> Kembali
        </a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0">
                <div class="card-body">
                    <p class="text-muted mb-1">Kelas</p>
                    <h5 class="fw-bold mb-0">{{ $kelas->nama_kelas }}</h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0">
                <div class="card-body">
                    <p class="text-muted mb-1">Periode</p>
                    <h5 class="fw-bold mb-0">{{ $namaBulan }} {{ $tahun }}</h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Siswa</p>
                    <h5 class="fw-bold mb-0">{{ $kelas->siswa->count() }} siswa</h5>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 mb-3">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Ringkasan Total</h5>

            <div class="row g-3">
                <div class="col-md-3">
                    <div class="p-3 bg-light rounded">
                        <p class="mb-1 text-muted">Hadir</p>
                        <h4 class="fw-bold text-success mb-0">{{ $totals['hadir'] }}</h4>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="p-3 bg-light rounded">
                        <p class="mb-1 text-muted">Sakit</p>
                        <h4 class="fw-bold text-info mb-0">{{ $totals['sakit'] }}</h4>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="p-3 bg-light rounded">
                        <p class="mb-1 text-muted">Izin</p>
                        <h4 class="fw-bold text-warning mb-0">{{ $totals['izin'] }}</h4>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="p-3 bg-light rounded">
                        <p class="mb-1 text-muted">Alfa</p>
                        <h4 class="fw-bold text-danger mb-0">{{ $totals['alfa'] }}</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Detail Rekap Siswa</h5>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Jenis Kelamin</th>
                            <th>Total Hadir</th>
                            <th>Total Sakit</th>
                            <th>Total Izin</th>
                            <th>Total Alfa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekap as $item)
                            <tr>
                                <td>{{ $item->siswa->nis }}</td>
                                <td>
                                    <strong>{{ $item->siswa->nama }}</strong>
                                </td>
                                <td>{{ $item->siswa->jenis_kelamin }}</td>
                                <td>{{ $item->hadir }}</td>
                                <td>{{ $item->sakit }}</td>
                                <td>{{ $item->izin }}</td>
                                <td>{{ $item->alfa }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    Tidak ada data siswa.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total</th>
                            <th>{{ $totals['hadir'] }}</th>
                            <th>{{ $totals['sakit'] }}</th>
                            <th>{{ $totals['izin'] }}</th>
                            <th>{{ $totals['alfa'] }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection