<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-3">
    <div class="d-flex align-items-center gap-3">

        {{-- Toggle Sidebar --}}
        <button type="button" id="sidebarToggle" class="btn btn-light">
            <i class="bx bx-menu"></i>
        </button>

        <h5 class="mb-0 fw-bold">
            Sistem Absensi Sekolah
        </h5>
    </div>

    <div class="ms-auto dropdown">
        <button class="btn btn-light dropdown-toggle"
                data-bs-toggle="dropdown">

            <i class="bx bx-user-circle"></i>
            {{ Auth::user()->name }}
        </button>

        <ul class="dropdown-menu dropdown-menu-end">
            <li>
                @php
                    $profileRoute = '#';

                    if (Auth::user()->hasRole('admin')) {
                        $profileRoute = '#';
                    } elseif (Auth::user()->hasRole('teacher')) {
                        $profileRoute = route('guru.profile');
                    } elseif (Auth::user()->hasRole('principal')) {
                        $profileRoute = '#';
                    }
                @endphp
                <a class="dropdown-item" href="{{ $profileRoute }}">
                    <i class="bx bx-user"></i> Profil
                </a>
            </li>

            <!-- <li>
                <a class="dropdown-item"
                   href="#">
                    Pengaturan
                </a>
            </li> -->

            <li><hr class="dropdown-divider"></li>

            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button class="dropdown-item text-danger">
                        Logout
                    </button>
                </form>
            </li>
        </ul>
    </div>
</nav>