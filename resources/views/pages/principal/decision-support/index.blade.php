@extends('layouts.admin')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $title }}</h1>
            <p class="text-muted mb-0">
                Metode SAW digunakan untuk menentukan ranking guru terbaik berdasarkan data absensi, ketepatan waktu, izin, dan kelengkapan input absensi siswa.
            </p>
        </div>
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Bulan</label>
                    <select name="month" class="form-select">
                        @php
                            $months = [
                                1 => 'Januari',
                                2 => 'Februari',
                                3 => 'Maret',
                                4 => 'April',
                                5 => 'Mei',
                                6 => 'Juni',
                                7 => 'Juli',
                                8 => 'Agustus',
                                9 => 'September',
                                10 => 'Oktober',
                                11 => 'November',
                                12 => 'Desember',
                            ];
                        @endphp

                        @foreach ($months as $number => $name)
                            <option value="{{ $number }}" @selected($month == $number)>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tahun</label>
                    <select name="year" class="form-select">
                        @for ($yearOption = now()->year - 3; $yearOption <= now()->year + 1; $yearOption++)
                            <option value="{{ $yearOption }}" @selected($year == $yearOption)>
                                {{ $yearOption }}
                            </option>
                        @endfor
                    </select>
                </div>

                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        Hitung SAW
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if (!empty($diLuarTahunAjaran))
        <div class="alert alert-warning d-flex align-items-start gap-2 mb-4" role="alert">
            <i class="bx bx-error-circle mt-1"></i>
            <div>
                Periode yang dipilih berada di luar rentang tanggal tahun ajaran yang tercatat,
                sehingga penyebut dihitung dari hari kalender biasa, bukan hari sekolah.
                Isi <strong>Tanggal Mulai</strong> dan <strong>Tanggal Selesai</strong> pada menu
                Tahun Ajaran agar hanya hari sekolah yang ikut dihitung.
            </div>
        </div>
    @endif

    <div class="card border-0 mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Kriteria dan Bobot SAW</h5>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Kriteria</th>
                            <th>Tipe</th>
                            <th>Bobot</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($criteria as $item)
                            <tr>
                                <td>{{ $item['code'] }}</td>
                                <td>{{ $item['name'] }}</td>
                                <td>
                                    <span class="badge bg-{{ $item['type'] == 'benefit' ? 'success' : 'danger' }}">
                                        {{ ucfirst($item['type']) }}
                                    </span>
                                </td>
                                <td>{{ $item['weight'] * 100 }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <small class="text-muted">
                Benefit: semakin tinggi semakin baik. Cost: semakin rendah semakin baik.
            </small>
        </div>
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Hasil Ranking Guru Terbaik</h5>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Rank</th>
                            <th>Nama Guru</th>
                            <th>C1 Kehadiran</th>
                            <th>C2 Tepat Waktu</th>
                            <th>C3 Absensi Siswa</th>
                            <th>C4 Izin</th>
                            <th>C5 Terlambat</th>
                            <th>Nilai Preferensi</th>
                            <th>Nilai Akhir</th>
                            <th>Kategori</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($results as $result)
                            <tr>
                                <td>
                                    <span class="badge bg-primary">
                                        #{{ $result['rank'] }}
                                    </span>
                                </td>

                                <td>
                                    <strong>{{ $result['teacher']->nama }}</strong><br>
                                    <small class="text-muted">
                                        NIP: {{ $result['teacher']->nip ?? '-' }}
                                    </small>
                                </td>

                                <td>
                                    {{ $result['raw']['c1'] }}
                                    <small class="text-muted d-block">
                                        Normalisasi: {{ $result['normalized']['c1'] }}
                                    </small>
                                    <small class="text-muted d-block">
                                        {{ $result['attended_days'] }}/{{ $result['scheduled_work_days'] }} hari
                                    </small>
                                </td>

                                <td>
                                    {{ $result['raw']['c2'] }}
                                    <small class="text-muted d-block">
                                        Normalisasi: {{ $result['normalized']['c2'] }}
                                    </small>
                                </td>

                                <td>
                                    {{ $result['raw']['c3'] }}
                                    <small class="text-muted d-block">
                                        Normalisasi: {{ $result['normalized']['c3'] }}
                                    </small>
                                    <small class="text-muted d-block">
                                        {{ $result['actual_student_attendance'] }}/{{ $result['expected_student_attendance'] }} data
                                    </small>
                                </td>

                                <td>
                                    {{ $result['leave_days'] }} hari
                                    <small class="text-muted d-block">
                                        Normalisasi: {{ $result['normalized']['c4'] }}
                                    </small>
                                </td>

                                <td>
                                    {{ $result['late_days'] }} kali
                                    <small class="text-muted d-block">
                                        Normalisasi: {{ $result['normalized']['c5'] }}
                                    </small>
                                </td>

                                <td>
                                    {{ $result['preference_value'] }}
                                </td>

                                <td>
                                    <h5 class="fw-bold mb-0">{{ $result['final_score'] }}</h5>
                                </td>

                                <td>
                                    @php
                                        $badge = match ($result['category']) {
                                            'Sangat Baik' => 'success',
                                            'Baik' => 'primary',
                                            'Cukup' => 'info',
                                            'Kurang' => 'warning',
                                            default => 'danger',
                                        };
                                    @endphp

                                    <span class="badge bg-{{ $badge }}">
                                        {{ $result['category'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-4">
                                    Belum ada data guru untuk dihitung.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="alert alert-info mt-3 mb-0">
                <strong>Rumus SAW:</strong>
                Benefit = nilai / nilai maksimum.
                Cost = nilai minimum / nilai.
                Nilai Preferensi = (R1 × 30%) + (R2 × 25%) + (R3 × 20%) + (R4 × 15%) + (R5 × 10%).
            </div>
        </div>
    </div>
</div>
@endsection