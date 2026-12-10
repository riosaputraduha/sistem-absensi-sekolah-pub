import './bootstrap';
// Sidebar
document.addEventListener('DOMContentLoaded', function () {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebar = document.getElementById('sidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    const desktopBreakpoint = 992;
    const groupStorePrefix = 'sidebar-group-';

    function isDesktop() {
        return window.innerWidth >= desktopBreakpoint;
    }

    function syncToggleState() {
        if (!sidebarToggle || !sidebar) {
            return;
        }

        const expanded = isDesktop()
            ? !sidebar.classList.contains('collapsed')
            : document.body.classList.contains('sidebar-open');

        sidebarToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }

    function openMobileSidebar() {
        document.body.classList.add('sidebar-open');
        syncToggleState();
    }

    function closeMobileSidebar() {
        document.body.classList.remove('sidebar-open');
        syncToggleState();
    }

    function setDesktopCollapsed(collapsed) {
        if (!sidebar) {
            return;
        }

        sidebar.classList.toggle('collapsed', collapsed);

        localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0');

        syncToggleState();
    }

    function toggleSidebar() {
        if (!sidebar) {
            return;
        }

        if (isDesktop()) {
            setDesktopCollapsed(!sidebar.classList.contains('collapsed'));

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

    syncToggleState();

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

            if (sidebar) {
                sidebar.classList.toggle('collapsed', localStorage.getItem('sidebar-collapsed') === '1');
            }
        } else if (sidebar) {
            sidebar.classList.remove('collapsed');
        }

        syncToggleState();
    });

    // Submenu lipat di sidebar (mis. Jadwal mengajar guru)
    document.querySelectorAll('[data-sidebar-group]').forEach(function (button) {
        const group = button.closest('.sidebar-group');

        if (!group) {
            return;
        }

        const key = groupStorePrefix + button.dataset.sidebarGroup;
        const storedState = localStorage.getItem(key);
        const openFromServer = group.classList.contains('open');

        if (openFromServer) {
            // Rute aktif ikut membuka grup dari server; simpan agar tidak
            // ditutup lagi oleh state lama di localStorage.
            localStorage.setItem(key, '1');
        } else if (storedState === '1') {
            group.classList.add('open');
        }

        button.setAttribute('aria-expanded', group.classList.contains('open') ? 'true' : 'false');

        button.addEventListener('click', function () {
            const isOpen = group.classList.toggle('open');

            button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            localStorage.setItem(key, isOpen ? '1' : '0');
        });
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