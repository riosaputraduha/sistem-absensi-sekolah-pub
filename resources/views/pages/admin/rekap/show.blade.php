@extends('layouts.admin')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="text-dark fw-bold mb-0">{{ $title }}</h2>
        <div class="gap-2 d-flex">
            <a href="{{ route('admin.report.student-attendance', ['month' => $tahun . '-' . str_pad($bulan, 2, '0', STR_PAD_LEFT), 'kelas_id' => $kelas->id]) }}" class="btn btn-primary" target="_blank">
                <i class="bx bx-file-pdf"></i> Export PDF
            </a>
            <a href="{{ route('admin.rekap-absensi.index') }}" class="btn btn-light border">
                <i class="bx bx-arrow-back"></i> Kembali
            </a>
        </div>
    </div>

    <div class="card border-0">
        <div class="card-body p-4">
            <div class="table-responsive mb-4">
                <table class="table table-striped">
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
                        @foreach ($kelas->siswa as $item)
                            @php $counts = $rekap[$item->id] ?? []; @endphp
                            <tr>
                                <td>{{ $item->nis }}</td>
                                <td>{{ $item->nama }}</td>
                                <td>{{ $item->jenis_kelamin }}</td>
                                <td>{{ $counts['Hadir'] ?? 0 }}</td>
                                <td>{{ $counts['Sakit'] ?? 0 }}</td>
                                <td>{{ $counts['Izin'] ?? 0 }}</td>
                                <td>{{ $counts['Alfa'] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total</th>
                            <th>{{ number_format($totals['Hadir']) }}</th>
                            <th>{{ number_format($totals['Sakit']) }}</th>
                            <th>{{ number_format($totals['Izin']) }}</th>
                            <th>{{ number_format($totals['Alfa']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
