import './bootstrap';
// Sidebar
document.addEventListener('DOMContentLoaded', function () {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebar = document.getElementById('sidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    const desktopBreakpoint = 992;

    function isDesktop() {
        return window.innerWidth >= desktopBreakpoint;
    }

    function openMobileSidebar() {
        document.body.classList.add('sidebar-open');
    }

    function closeMobileSidebar() {
        document.body.classList.remove('sidebar-open');
    }

    function toggleSidebar() {
        if (!sidebar) {
            return;
        }

        if (isDesktop()) {
            sidebar.classList.toggle('collapsed');

            localStorage.setItem(
                'sidebar-collapsed',
                sidebar.classList.contains('collapsed') ? '1' : '0'
            );

            closeMobileSidebar();
        } else {
            if (document.body.classList.contains('sidebar-open')) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        }
    }

    if (sidebar && isDesktop() && localStorage.getItem('sidebar-collapsed') === '1') {
        sidebar.classList.add('collapsed');
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', closeMobileSidebar);
    }

    if (sidebarBackdrop) {
        sidebarBackdrop.addEventListener('click', closeMobileSidebar);
    }

    window.addEventListener('resize', function () {
        if (isDesktop()) {
            closeMobileSidebar();

            if (sidebar && localStorage.getItem('sidebar-collapsed') === '1') {
                sidebar.classList.add('collapsed');
            }
        } else if (sidebar) {
            sidebar.classList.remove('collapsed');
        }
    });

    window.toggleMenu = toggleSidebar;
});

// Login
document.addEventListener('DOMContentLoaded', function () {
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';

            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            togglePassword.textContent = isPassword ? 'Sembunyikan' : 'Tampilkan';
        });
    }
});