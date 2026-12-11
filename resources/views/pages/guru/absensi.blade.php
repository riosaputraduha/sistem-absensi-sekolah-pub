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

    @php
        $daftarStatus = \App\Models\Absensi::STATUS;
        $warnaStatus = \App\Models\Absensi::WARNA;
    @endphp

    {{--
        Satu form membungkus toolbar dan tabel: guru memilih satu status, mencentang
        siswa yang sesuai, lalu menyimpan sekali untuk semua baris terpilih. Form
        hanya dirender ketika input diizinkan; di luar itu tabel tampil tanpa kolom
        centang dan tanpa tombol simpan.
    --}}
    <div class="card border-0">
        @if ($canInputStudentAttendance)
            <form id="formAbsensiBulk" action="{{ route('guru.absensi.storeBulk') }}" method="POST">
                @csrf
                <input type="hidden" name="jadwal_id" value="{{ $jadwal->id }}">
        @endif

            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h5 class="fw-bold mb-0">Daftar Siswa</h5>

                    @if ($canInputStudentAttendance)
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="text-muted small">Tandai sebagai</span>

                            <div class="btn-group btn-group-sm" role="group" aria-label="Pilih status kehadiran">
                                @foreach ($daftarStatus as $opsi)
                                    <input type="radio" class="btn-check" name="status" id="status-{{ $opsi }}"
                                        value="{{ $opsi }}" autocomplete="off" @checked($opsi === 'Hadir')>
                                    <label class="btn btn-outline-{{ $warnaStatus[$opsi] }}" for="status-{{ $opsi }}">
                                        {{ $opsi }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div id="pesanBulk" class="alert d-none" role="status" aria-live="polite"></div>

                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th>No.</th>

                                @if ($canInputStudentAttendance)
                                    <th class="text-center" style="width: 44px;">
                                        <input type="checkbox" class="form-check-input mt-0" id="pilihSemuaSiswa"
                                            aria-label="Pilih semua siswa">
                                    </th>
                                @endif

                                <th>Nama Siswa</th>
                                <th>Jenis Kelamin</th>
                                <th>Kehadiran</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($siswa as $item)
                                @php
                                    $attendance = $studentAttendances->get($item->id);
                                    $status = $attendance->status ?? null;
                                @endphp

                                <tr data-siswa-id="{{ $item->id }}">
                                    <td>{{ $loop->iteration }}</td>

                                    @if ($canInputStudentAttendance)
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input mt-0" name="siswa_ids[]"
                                                value="{{ $item->id }}" aria-label="Pilih {{ $item->nama }}">
                                        </td>
                                    @endif

                                    <td>
                                        <strong>{{ $item->nis }}</strong>
                                        <br>
                                        {{ $item->nama }}
                                    </td>

                                    <td>{{ $item->jenis_kelamin }}</td>

                                    <td>
                                        <span class="badge {{ $status ? 'bg-' . ($warnaStatus[$status] ?? 'secondary') : 'bg-secondary' }}"
                                            data-status-badge>{{ $status ?? 'Belum Diinput' }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canInputStudentAttendance ? 5 : 4 }}" class="text-center py-4">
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

            @if ($canInputStudentAttendance)
                {{-- Tombol simpan menempel di bawah layar supaya tetap terjangkau
                     saat siswa yang dicentang berada di baris paling bawah. --}}
                <div class="card-footer bg-white border-top position-sticky bottom-0 py-3" style="z-index: 3;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <p class="text-muted small mb-0">
                            <span id="jumlahTerpilih" class="fw-bold">0</span> siswa dipilih
                        </p>

                        <div class="d-flex gap-2">
                            <button type="button" id="tombolResetPilihan" class="btn btn-light border">
                                Bersihkan
                            </button>

                            <button type="submit" id="tombolSimpanBulk" class="btn btn-primary" disabled>
                                Simpan status
                            </button>
                        </div>
                    </div>
                </div>
            @endif

        @if ($canInputStudentAttendance)
            </form>
        @endif
    </div>

    @if ($canInputStudentAttendance)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const form = document.getElementById('formAbsensiBulk');

                if (!form) {
                    return;
                }

                const kotakSiswa = Array.from(form.querySelectorAll('input[name="siswa_ids[]"]'));
                const pilihSemua = document.getElementById('pilihSemuaSiswa');
                const labelJumlah = document.getElementById('jumlahTerpilih');
                const tombolSimpan = document.getElementById('tombolSimpanBulk');
                const tombolBersihkan = document.getElementById('tombolResetPilihan');
                const kotakPesan = document.getElementById('pesanBulk');

                function jumlahTercentang() {
                    return kotakSiswa.filter(function (kotak) {
                        return kotak.checked;
                    }).length;
                }

                function statusTerpilih() {
                    const radio = form.querySelector('input[name="status"]:checked');

                    return radio ? radio.value : 'Hadir';
                }

                function segarkan() {
                    const terpilih = jumlahTercentang();

                    labelJumlah.textContent = terpilih;
                    tombolSimpan.disabled = terpilih === 0;

                    if (pilihSemua) {
                        pilihSemua.checked = kotakSiswa.length > 0 && terpilih === kotakSiswa.length;
                        pilihSemua.indeterminate = terpilih > 0 && terpilih < kotakSiswa.length;
                    }
                }

                function tampilkanPesan(teks, jenis) {
                    kotakPesan.textContent = teks;
                    kotakPesan.className = 'alert alert-' + jenis;
                }

                function sembunyikanPesan() {
                    kotakPesan.className = 'alert d-none';
                    kotakPesan.textContent = '';
                }

                function bersihkanPilihan() {
                    kotakSiswa.forEach(function (kotak) {
                        kotak.checked = false;
                    });

                    segarkan();
                }

                function perbaruiBadge(data) {
                    data.siswa_ids.forEach(function (id) {
                        const baris = form.querySelector('tr[data-siswa-id="' + id + '"]');

                        if (!baris) {
                            return;
                        }

                        const badge = baris.querySelector('[data-status-badge]');

                        if (badge) {
                            badge.textContent = data.status;
                            badge.className = 'badge ' + data.badge_class;
                        }
                    });
                }

                kotakSiswa.forEach(function (kotak) {
                    kotak.addEventListener('change', function () {
                        segarkan();
                        sembunyikanPesan();
                    });
                });

                if (pilihSemua) {
                    pilihSemua.addEventListener('change', function () {
                        kotakSiswa.forEach(function (kotak) {
                            kotak.checked = pilihSemua.checked;
                        });

                        segarkan();
                    });
                }

                if (tombolBersihkan) {
                    tombolBersihkan.addEventListener('click', function () {
                        bersihkanPilihan();
                        sembunyikanPesan();
                    });
                }

                form.querySelectorAll('input[name="status"]').forEach(function (radio) {
                    radio.addEventListener('change', sembunyikanPesan);
                });

                form.addEventListener('submit', function (event) {
                    const status = statusTerpilih();
                    const terpilih = jumlahTercentang();

                    if (terpilih === 0) {
                        event.preventDefault();

                        return;
                    }

                    // Status selain Hadir menandai ketidakhadiran, jadi minta
                    // konfirmasi sekali lagi sebelum tersimpan untuk semua siswa.
                    if (status !== 'Hadir' && !window.confirm('Tandai ' + terpilih + ' siswa sebagai ' + status + '?')) {
                        event.preventDefault();

                        return;
                    }

                    // Tanpa axios (mis. aset gagal dimuat) form tetap dikirim biasa.
                    if (!window.axios) {
                        return;
                    }

                    event.preventDefault();
                    tombolSimpan.disabled = true;

                    window.axios.post(form.action, new FormData(form))
                        .then(function (respons) {
                            perbaruiBadge(respons.data);
                            tampilkanPesan(respons.data.message, 'success');
                            bersihkanPilihan();
                        })
                        .catch(function (galat) {
                            const data = galat.response ? galat.response.data : null;

                            if (data && data.message) {
                                tampilkanPesan(data.message, 'danger');
                            } else if (galat.response && galat.response.status === 419) {
                                tampilkanPesan('Sesi Anda berakhir. Muat ulang halaman lalu coba lagi.', 'danger');
                            } else {
                                tampilkanPesan('Gagal menyimpan. Periksa koneksi lalu coba lagi.', 'danger');
                            }
                        })
                        .finally(function () {
                            segarkan();
                        });
                });

                segarkan();
            });
        </script>
    @endif
@endsection