@php
    $user = Auth::user();

    $isAdmin = $user->hasRole('admin') || $user->role === 'admin';

    $isGuru = $user->hasRole('teacher')
        || $user->hasRole('guru')
        || $user->role === 'guru'
        || $user->role === 'teacher';

    $isPrincipal = $user->hasRole('principal')
        || $user->hasRole('kepala-sekolah')
        || $user->role === 'principal'
        || $user->role === 'kepala-sekolah';

    $dashboardRoute = '#';

    if ($isAdmin) {
        $dashboardRoute = route('admin.dashboard');
    } elseif ($isGuru) {
        $dashboardRoute = route('guru.dashboard');
    } elseif ($isPrincipal) {
        $dashboardRoute = route('principal.dashboard');
    }

    $guruClasses = collect();

    if ($isGuru) {
        $guruClasses = \App\Models\Jadwal::with('kelas')
            ->where('guru_id', $user->id)
            ->get()
            ->pluck('kelas')
            ->filter()
            ->unique('id')
            ->sortBy('nama_kelas')
            ->values();
    }
@endphp

<aside id="sidebar" class="app-sidebar">
    <div class="sidebar-brand">
        <a href="{{ $dashboardRoute }}" class="brand-link">
            <span class="brand-icon">
                <i class="bx bx-calendar-check"></i>
            </span>
            <span class="brand-text">Presensi</span>
        </a>

        <button type="button" class="sidebar-close d-lg-none" id="sidebarClose" aria-label="Tutup sidebar">
            <i class="bx bx-x"></i>
        </button>
    </div>

    <nav class="sidebar-menu" id="sidebarMenu">
        @if ($isAdmin)
            <div class="sidebar-section">
                <p class="sidebar-section-title">Utama</p>

                <a href="{{ route('admin.dashboard') }}"
                    class="sidebar-btn {{ request()->is('admin') ? 'active' : '' }}">
                    <i class="bx bx-home"></i>
                    <span>Dashboard</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Rekap</p>

                <a href="{{ route('admin.kehadiran') }}"
                    class="sidebar-btn {{ request()->is('admin/kehadiran*') ? 'active' : '' }}">
                    <i class="bx bx-file"></i>
                    <span>Kehadiran</span>
                </a>

                <a href="{{ route('admin.rekap-absensi.index') }}"
                    class="sidebar-btn {{ request()->is('admin/rekap-absensi*') ? 'active' : '' }}">
                    <i class="bx bx-bar-chart-alt-2"></i>
                    <span>Rekap</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Master</p>

                <a href="{{ route('tahun-ajaran.index') }}"
                    class="sidebar-btn {{ request()->is('admin/tahun-ajaran*') ? 'active' : '' }}">
                    <i class="bx bx-calendar"></i>
                    <span>Tahun Ajaran</span>
                </a>

                <a href="{{ route('jadwal.index') }}"
                    class="sidebar-btn {{ request()->is('admin/jadwal*') ? 'active' : '' }}">
                    <i class="bx bx-time-five"></i>
                    <span>Jadwal</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Kelas</p>

                <a href="{{ route('siswa.index') }}"
                    class="sidebar-btn {{ request()->is('admin/siswa*') ? 'active' : '' }}">
                    <i class="bx bxs-graduation"></i>
                    <span>Siswa</span>
                </a>

                <a href="{{ route('wali-kelas.index') }}"
                    class="sidebar-btn {{ request()->is('admin/wali-kelas*') ? 'active' : '' }}">
                    <i class="bx bx-user-check"></i>
                    <span>Wali Kelas</span>
                </a>

                <a href="{{ route('kelas.index') }}"
                    class="sidebar-btn {{ request()->is('admin/kelas*') ? 'active' : '' }}">
                    <i class="bx bx-building-house"></i>
                    <span>Kelas</span>
                </a>
            </div>

            {{--
                Keempat rute ini sudah ada sejak awal tapi tidak pernah ditautkan
                dari mana pun, sehingga fitur ekspornya tidak bisa dijangkau.
                Semuanya merespons dengan unduhan PDF, jadi tidak ada state
                "active" yang perlu dihitung — sekali klik langsung terunduh.
            --}}
            <div class="sidebar-section">
                <p class="sidebar-section-title">Laporan</p>

                <a href="{{ route('admin.report.teacher-attendance') }}" class="sidebar-btn">
                    <i class="bx bx-user-check"></i>
                    <span>Absensi Guru</span>
                </a>

                <a href="{{ route('admin.report.student-attendance') }}" class="sidebar-btn">
                    <i class="bx bxs-graduation"></i>
                    <span>Absensi Siswa</span>
                </a>

                <a href="{{ route('admin.report.teacher-discipline') }}" class="sidebar-btn">
                    <i class="bx bx-time-five"></i>
                    <span>Disiplin Guru</span>
                </a>

                <a href="{{ route('admin.report.leave-requests') }}" class="sidebar-btn">
                    <i class="bx bx-check-circle"></i>
                    <span>Pengajuan Izin</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Pengaturan</p>

                <a href="{{ route('pengaturan.index') }}"
                    class="sidebar-btn {{ request()->is('admin/pengaturan*') ? 'active' : '' }}">
                    <i class="bx bx-cog"></i>
                    <span>Pengaturan</span>
                </a>

                <a href="{{ route('admin.profile') }}"
                    class="sidebar-btn {{ request()->is('admin/profile') ? 'active' : '' }}">
                    <i class="bx bx-user"></i>
                    <span>Profil Admin</span>
                </a>

                <a href="{{ route('logout') }}" class="sidebar-btn"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="bx bx-log-out"></i>
                    <span>Log Out</span>
                </a>
            </div>
        @elseif ($isGuru)
            @php
                $uniqueGuruClasses = collect($guruClasses ?? [])->unique('id')->values();

                $guruSchedules = \App\Models\Jadwal::with('kelas')
                    ->where('guru_id', auth()->id())
                    ->orderBy('hari')
                    ->orderBy('jam_mulai')
                    ->get();
            @endphp

            <div class="sidebar-section">
                <p class="sidebar-section-title">Utama</p>

                <a href="{{ route('guru.dashboard') }}"
                    class="sidebar-btn {{ request()->is('dashboard') ? 'active' : '' }}">
                    <i class="bx bx-home"></i>
                    <span>Dashboard</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Absensi</p>

                <a href="{{ route('guru.attendance.index') }}"
                    class="sidebar-btn {{ request()->is('attendance*') || request()->is('absensi*') ? 'active' : '' }}">
                    <i class="bx bx-edit-alt"></i>
                    <span>Input Absensi Siswa</span>
                </a>

                <a href="{{ route('guru.kehadiran.index') }}"
                    class="sidebar-btn {{ request()->is('kehadiran*') ? 'active' : '' }}">
                    <i class="bx bx-clipboard"></i>
                    <span>Catatan Kehadiran</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Kelas Diajar</p>

                @forelse ($guruSchedules as $jadwal)
                    <a href="{{ route('guru.absensi.showByJadwal', $jadwal->id) }}"
                        class="sidebar-btn {{ request()->is('absensi/jadwal/' . $jadwal->id) ? 'active' : '' }}">
                        <i class="bx bx-book-open"></i>

                        <span>
                            {{ $jadwal->kelas->nama_kelas ?? '-' }}
                            -
                            {{ $jadwal->mata_pelajaran }}
                        </span>
                    </a>
                @empty
                    <div class="sidebar-empty">
                        <i class="bx bx-info-circle"></i>
                        <span>Belum ada jadwal</span>
                    </div>
                @endforelse
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Rekap</p>

                <a href="{{ route('guru.rekap-absensi.index') }}"
                    class="sidebar-btn {{ request()->is('rekap-absensi*') ? 'active' : '' }}">
                    <i class="bx bx-bar-chart-alt-2"></i>
                    <span>Rekap Absensi</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Lainnya</p>

                <a href="{{ route('guru.leave-request.index') }}"
                    class="sidebar-btn {{ request()->is('leave-request*') ? 'active' : '' }}">
                    <i class="bx bx-file"></i>
                    <span>Pengajuan Izin</span>
                </a>

                <a href="{{ route('guru.profile') }}"
                    class="sidebar-btn {{ request()->is('profile') ? 'active' : '' }}">
                    <i class="bx bx-user"></i>
                    <span>Profil Guru</span>
                </a>

                <a href="{{ route('logout') }}" class="sidebar-btn"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="bx bx-log-out"></i>
                    <span>Log Out</span>
                </a>
            </div>
        @elseif ($isPrincipal)
            <div class="sidebar-section">
                <p class="sidebar-section-title">Utama</p>

                <a href="{{ route('principal.dashboard') }}"
                    class="sidebar-btn {{ request()->is('principal') ? 'active' : '' }}">
                    <i class="bx bx-home"></i>
                    <span>Dashboard</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Rekap</p>

                <a href="{{ route('principal.teacher-attendance.index') }}"
                    class="sidebar-btn {{ request()->is('principal/teacher-attendance*') ? 'active' : '' }}">
                    <i class="bx bx-calendar-check"></i>
                    <span>Absensi Guru</span>
                </a>

                <a href="{{ route('principal.leave-request.index') }}"
                    class="sidebar-btn {{ request()->is('principal/leave-request*') ? 'active' : '' }}">
                    <i class="bx bx-file"></i>
                    <span>Pengajuan Izin</span>
                </a>

                <a href="{{ route('principal.decision-support.index') }}"
                    class="sidebar-btn {{ request()->is('principal/decision-support*') ? 'active' : '' }}">
                    <i class="bx bx-bar-chart-alt-2"></i>
                    <span>Guru Terbaik</span>
                </a>
            </div>

            <div class="sidebar-section">
                <p class="sidebar-section-title">Pengaturan</p>

                <a href="{{ route('principal.profile') }}"
                    class="sidebar-btn {{ request()->is('principal/profile') ? 'active' : '' }}">
                    <i class="bx bx-user"></i>
                    <span>Profil Kepala Sekolah</span>
                </a>

                <a href="{{ route('logout') }}" class="sidebar-btn"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="bx bx-log-out"></i>
                    <span>Log Out</span>
                </a>
            </div>
        @endif
    </nav>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
        @csrf
    </form>
</aside>