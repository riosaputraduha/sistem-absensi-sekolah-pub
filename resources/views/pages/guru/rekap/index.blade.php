@extends('layouts.admin')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="text-dark fw-bold mb-0">{{ $title }}</h2>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Pilih Kelas dan Periode Rekap</h5>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Nama Kelas</th>
                            <th>Total Siswa</th>
                            <th style="width: 55%">Periode Rekap</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kelas as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->nama_kelas }}</strong>
                                </td>

                                <td>
                                    {{ $item->siswa_count }} siswa
                                </td>

                                <td>
                                    <form action="{{ route('guru.rekap-absensi.show', $item->id) }}" method="GET">
                                        <div class="d-flex gap-2">
                                            <select name="bulan" class="form-select" required>
                                                <option value="">Pilih Bulan</option>
                                                <option value="1" @selected(request('bulan') == 1)>Januari</option>
                                                <option value="2" @selected(request('bulan') == 2)>Februari</option>
                                                <option value="3" @selected(request('bulan') == 3)>Maret</option>
                                                <option value="4" @selected(request('bulan') == 4)>April</option>
                                                <option value="5" @selected(request('bulan') == 5)>Mei</option>
                                                <option value="6" @selected(request('bulan') == 6)>Juni</option>
                                                <option value="7" @selected(request('bulan') == 7)>Juli</option>
                                                <option value="8" @selected(request('bulan') == 8)>Agustus</option>
                                                <option value="9" @selected(request('bulan') == 9)>September</option>
                                                <option value="10" @selected(request('bulan') == 10)>Oktober</option>
                                                <option value="11" @selected(request('bulan') == 11)>November</option>
                                                <option value="12" @selected(request('bulan') == 12)>Desember</option>
                                            </select>

                                            <select name="tahun" class="form-select" required>
                                                <option value="">Pilih Tahun</option>
                                                @foreach ($tahunOptions as $tahun)
                                                    <option value="{{ $tahun }}" @selected(request('tahun') == $tahun)>
                                                        {{ $tahun }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <button class="btn btn-primary" type="submit">
                                                Lihat Rekap
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-4">
                                    Tidak ada kelas yang terhubung dengan jadwal mengajar Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection