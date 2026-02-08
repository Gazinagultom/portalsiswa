<?php if (isLoggedIn()): ?>

<!-- Wrapper untuk sidebar + content -->
<div class="flex min-h-screen bg-gray-50" id="mainWrapper">
    <!-- Desktop Sidebar -->
    <aside id="desktopSidebar" class="hidden md:flex md:w-64 md:bg-gradient-to-b md:from-gray-900 md:via-gray-800 md:to-gray-900 md:text-white md:flex-col md:fixed md:left-0 md:top-16 md:h-[calc(100vh-4rem)] md:overflow-hidden md:z-40 md:shadow-lg">
        <!-- User Profile Section -->
        <div class="px-4 py-3 border-b border-gray-700 flex-shrink-0">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-full bg-gradient-to-br from-[#1F7A4D] to-[#145233] flex items-center justify-center flex-shrink-0 text-sm font-bold shadow-lg">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-semibold text-sm truncate"><?php echo $_SESSION['full_name']; ?></h3>
                    <p class="text-xs text-gray-400">
                        <?php 
                        switch($_SESSION['role']) {
                            case 'admin': echo 'Administrator'; break;
                            case 'guru': echo 'Guru'; break;
                            case 'siswa': echo 'Siswa'; break;
                        }
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <nav class="flex-1 overflow-y-auto p-3 space-y-1.5">
            <?php if ($_SESSION['role'] == 'siswa'): ?>
                <a href="<?= APP_URL ?>/siswa/dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt mr-3"></i>Dashboard</a>
                <a href="<?= APP_URL ?>/siswa/jadwal.php" class="nav-link"><i class="fas fa-calendar-alt mr-3"></i>Jadwal Pelajaran</a>
                <a href="<?= APP_URL ?>/siswa/nilai.php" class="nav-link"><i class="fas fa-chart-line mr-3"></i>Nilai Akademik</a>
                <a href="<?= APP_URL ?>/siswa/tugas.php" class="nav-link"><i class="fas fa-tasks mr-3"></i>Tugas</a>
                <a href="<?= APP_URL ?>/siswa/materi.php" class="nav-link"><i class="fas fa-book-open mr-3"></i>Materi</a>
                <a href="<?= APP_URL ?>/siswa/presensi.php" class="nav-link"><i class="fas fa-clipboard-check mr-3"></i>Presensi</a>
                <div class="pt-4 border-t border-gray-700">
                    <a href="<?= APP_URL ?>/siswa/profil-siswa.php" class="nav-link"><i class="fas fa-user mr-3"></i>Profil</a>
                </div>
            <?php elseif ($_SESSION['role'] == 'guru'): ?>
                <a href="<?= APP_URL ?>/guru/dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt mr-3"></i>Dashboard</a>
                <a href="<?= APP_URL ?>/guru/input-nilai.php" class="nav-link"><i class="fas fa-edit mr-3"></i>Input Nilai</a>
                <a href="<?= APP_URL ?>/guru/materi.php" class="nav-link"><i class="fas fa-file-upload mr-3"></i>Materi</a>
                <a href="<?= APP_URL ?>/guru/tugas.php" class="nav-link"><i class="fas fa-tasks mr-3"></i>Tugas</a>
                <a href="<?= APP_URL ?>/guru/jadwal-guru.php" class="nav-link"><i class="fas fa-calendar-alt mr-3"></i>Jadwal</a>
                <a href="<?= APP_URL ?>/guru/presensi.php" class="nav-link"><i class="fas fa-clipboard-check mr-3"></i>Presensi</a>
                <div class="pt-4 border-t border-gray-700">
                    <a href="<?= APP_URL ?>/guru/profil-guru.php" class="nav-link"><i class="fas fa-user mr-3"></i>Profil</a>
                </div>
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt mr-3"></i>Dashboard</a>
                <a href="<?= APP_URL ?>/admin/users.php" class="nav-link"><i class="fas fa-users mr-3"></i>Users</a>
                <a href="<?= APP_URL ?>/admin/roles.php" class="nav-link"><i class="fas fa-lock mr-3"></i>Roles</a>
                <a href="<?= APP_URL ?>/admin/akademik.php" class="nav-link"><i class="fas fa-book mr-3"></i>Akademik</a>
                <a href="<?= APP_URL ?>/admin/logs.php" class="nav-link"><i class="fas fa-history mr-3"></i>Logs</a>
                <a href="<?= APP_URL ?>/admin/backup.php" class="nav-link"><i class="fas fa-database mr-3"></i>Backup</a>
                <a href="<?= APP_URL ?>/admin/maintenance_mode.php" class="nav-link"><i class="fas fa-tools mr-3"></i>Maintenance</a>
                <a href="<?= APP_URL ?>/admin/galeri.php" class="nav-link"><i class="fas fa-images mr-3"></i>Manajemen Galeri</a>
            <?php endif; ?>
            
            <div class="pt-4 border-t border-gray-700">
                <a href="<?= APP_URL ?>/logout.php" class="nav-link text-red-400 hover:text-red-300"><i class="fas fa-sign-out-alt mr-3"></i>Logout</a>
            </div>
        </nav>
    </aside>


        <!-- Mobile Overlay -->
    <div id="mobileSidebarOverlay" class="fixed inset-0 bg-black/50 z-20 md:hidden opacity-0 invisible transition-opacity duration-300 ease-out" onclick="toggleSidebar(false)"></div>

    <!-- Mobile Sidebar -->
    <div id="mobileSidebar" class="fixed left-0 top-16 h-[calc(100vh-4rem)] w-64 bg-gradient-to-b from-gray-900 via-gray-800 to-gray-900 text-white z-30 md:hidden overflow-hidden -translate-x-full transition-transform duration-300 ease-out shadow-2xl">
        <!-- Mobile User Profile Section -->
        <div class="px-4 py-3 border-b border-gray-700 flex-shrink-0 bg-gray-800/50">
            <div class="flex items-center gap-3">
                <div class="h-9 w-9 rounded-full bg-gradient-to-br from-[#1F7A4D] to-[#145233] flex items-center justify-center flex-shrink-0 text-xs font-bold">
                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-semibold text-sm truncate"><?php echo $_SESSION['full_name']; ?></h3>
                    <p class="text-xs text-gray-400">
                        <?php 
                        switch($_SESSION['role']) {
                            case 'admin': echo 'Admin'; break;
                            case 'guru': echo 'Guru'; break;
                            case 'siswa': echo 'Siswa'; break;
                        }
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <nav class="h-[calc(100%-3.5rem)] overflow-y-auto p-3 space-y-1">
            <?php if ($_SESSION['role'] == 'siswa'): ?>
                <a href="<?= APP_URL ?>/siswa/dashboard.php" class="mobile-nav-link"><i class="fas fa-tachometer-alt mr-2"></i><span>Dashboard</span></a>
                <a href="<?= APP_URL ?>/siswa/jadwal.php" class="mobile-nav-link"><i class="fas fa-calendar-alt mr-2"></i><span>Jadwal</span></a>
                <a href="<?= APP_URL ?>/siswa/nilai.php" class="mobile-nav-link"><i class="fas fa-chart-line mr-2"></i><span>Nilai</span></a>
                <a href="<?= APP_URL ?>/siswa/tugas.php" class="mobile-nav-link"><i class="fas fa-tasks mr-2"></i><span>Tugas</span></a>
                <a href="<?= APP_URL ?>/siswa/materi.php" class="mobile-nav-link"><i class="fas fa-book-open mr-2"></i><span>Materi</span></a>
                <a href="<?= APP_URL ?>/siswa/presensi.php" class="mobile-nav-link"><i class="fas fa-clipboard-check mr-2"></i><span>Presensi</span></a>
                <div class="pt-3 border-t border-gray-700 mt-3">
                    <a href="<?= APP_URL ?>/siswa/profil-siswa.php" class="mobile-nav-link"><i class="fas fa-user mr-2"></i><span>Profil</span></a>
                </div>
            <?php elseif ($_SESSION['role'] == 'guru'): ?>
                <a href="<?= APP_URL ?>/guru/dashboard.php" class="mobile-nav-link"><i class="fas fa-tachometer-alt mr-2"></i><span>Dashboard</span></a>
                <a href="<?= APP_URL ?>/guru/input-nilai.php" class="mobile-nav-link"><i class="fas fa-edit mr-2"></i><span>Nilai</span></a>
                <a href="<?= APP_URL ?>/guru/materi.php" class="mobile-nav-link"><i class="fas fa-file-upload mr-2"></i><span>Materi</span></a>
                <a href="<?= APP_URL ?>/guru/tugas.php" class="mobile-nav-link"><i class="fas fa-tasks mr-2"></i><span>Tugas</span></a>
                <a href="<?= APP_URL ?>/guru/jadwal-guru.php" class="mobile-nav-link"><i class="fas fa-calendar-alt mr-2"></i><span>Jadwal</span></a>
                <a href="<?= APP_URL ?>/guru/presensi.php" class="mobile-nav-link"><i class="fas fa-clipboard-check mr-2"></i><span>Presensi</span></a>
                <div class="pt-3 border-t border-gray-700 mt-3">
                    <a href="<?= APP_URL ?>/guru/profil-guru.php" class="mobile-nav-link"><i class="fas fa-user mr-2"></i><span>Profil</span></a>
                </div>
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                <a href="<?= APP_URL ?>/admin/dashboard.php" class="mobile-nav-link"><i class="fas fa-tachometer-alt mr-2"></i><span>Dashboard</span></a>
                <a href="<?= APP_URL ?>/admin/users.php" class="mobile-nav-link"><i class="fas fa-users mr-2"></i><span>Users</span></a>
                <a href="<?= APP_URL ?>/admin/roles.php" class="mobile-nav-link"><i class="fas fa-lock mr-2"></i><span>Roles</span></a>
                <a href="<?= APP_URL ?>/admin/akademik.php" class="mobile-nav-link"><i class="fas fa-book mr-2"></i><span>Akademik</span></a>
                <a href="<?= APP_URL ?>/admin/logs.php" class="mobile-nav-link"><i class="fas fa-history mr-2"></i><span>Logs</span></a>
                <a href="<?= APP_URL ?>/admin/backup.php" class="mobile-nav-link"><i class="fas fa-database mr-2"></i><span>Backup</span></a>
                <a href="<?= APP_URL ?>/admin/maintenance_mode.php" class="mobile-nav-link"><i class="fas fa-tools mr-2"></i><span>Maintenance</span></a>
                <a href="<?= APP_URL ?>/admin/galeri.php" class="mobile-nav-link"><i class="fas fa-images mr-2"></i><span>Galeri</span></a>
            <?php endif; ?>
            
            <div class="pt-3 border-t border-gray-700 mt-3">
                <a href="<?= APP_URL ?>/logout.php" class="mobile-nav-link text-red-400 hover:text-red-300 hover:bg-red-900/20"><i class="fas fa-sign-out-alt mr-2"></i><span>Logout</span></a>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <main class="flex-1 md:ml-64 w-full p-3 sm:p-4 md:p-6 transition-all duration-300">
        <div class="flex flex-col min-h-[calc(100vh-4rem)]">
<?php endif; ?>

<!-- Sidebar Styles -->
<style>
    /* Base navigation links - Desktop */
    .nav-link {
        display: flex;
        align-items: center;
        padding: 0.625rem 0.875rem;
        border-radius: 0.5rem;
        color: #e5e7eb;
        transition: all 0.2s ease;
        cursor: pointer;
        font-size: 0.95rem;
        font-weight: 500;
        position: relative;
        overflow: hidden;
    }

    .nav-link::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 3px;
        background: #F2C94C;
        transform: scaleY(0);
        transform-origin: center;
        transition: transform 0.2s ease;
    }

    .nav-link:hover {
        background-color: rgba(60, 80, 120, 0.5);
        color: white;
        padding-left: 1.25rem;
    }

    .nav-link:hover::before {
        transform: scaleY(1);
    }

    .nav-link.active {
        background: linear-gradient(90deg, rgba(31, 122, 77, 0.2), transparent);
        color: #F2C94C;
        font-weight: 600;
    }

    .nav-link.active::before {
        transform: scaleY(1);
    }

    /* Mobile navigation links */
    .mobile-nav-link {
        display: flex;
        align-items: center;
        padding: 0.5rem 0.75rem;
        color: #e5e7eb;
        font-size: 0.875rem;
        border-radius: 0.375rem;
        transition: all 0.2s ease;
        cursor: pointer;
        font-weight: 500;
        position: relative;
    }

    .mobile-nav-link::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #F2C94C;
        transform: scaleY(0);
        transform-origin: center;
        transition: transform 0.2s ease;
    }

    .mobile-nav-link:hover {
        background-color: rgba(60, 80, 120, 0.5);
        color: white;
        padding-left: 1rem;
    }

    .mobile-nav-link:hover::before {
        transform: scaleY(1);
    }

    .mobile-nav-link.active {
        background: linear-gradient(90deg, rgba(31, 122, 77, 0.3), transparent);
        color: #F2C94C;
        font-weight: 600;
    }

    .mobile-nav-link.active::before {
        transform: scaleY(1);
    }

    /* Icon styling */
    .nav-link i,
    .mobile-nav-link i {
        width: 1.25rem;
        text-align: center;
        flex-shrink: 0;
    }

    /* Sidebar container */
    #desktopSidebar,
    #mobileSidebar {
        will-change: transform;
        -webkit-backface-visibility: hidden;
        backface-visibility: hidden;
    }

    /* Desktop sidebar styling */
    #desktopSidebar nav {
        display: flex;
        flex-direction: column;
    }

    #desktopSidebar nav > div:last-child {
        margin-top: auto;
        padding-top: 0.75rem;
        border-top: 1px solid #374151;
        flex-shrink: 0;
    }

    /* Scrollbar styling untuk desktop sidebar */
    #desktopSidebar::-webkit-scrollbar {
        width: 6px;
    }

    #desktopSidebar::-webkit-scrollbar-track {
        background: transparent;
    }

    #desktopSidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.15);
        border-radius: 3px;
    }

    #desktopSidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.25);
    }

    /* Mobile sidebar scrollbar */
    #mobileSidebar::-webkit-scrollbar {
        width: 4px;
    }

    #mobileSidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
    }

    #mobileSidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 2px;
    }

    #mobileSidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    /* Mobile overlay animation */
    #mobileSidebarOverlay {
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    #mobileSidebarOverlay.invisible {
        pointer-events: none;
    }

    /* Mobile responsiveness */
    @media (max-width: 640px) {
        #mobileSidebar {
            width: 75vw;
            max-width: 280px;
        }

        .nav-link {
            padding: 0.5rem 0.75rem;
            font-size: 0.9rem;
        }

        .mobile-nav-link span {
            display: inline;
        }

        main {
            padding: 0.75rem !important;
        }
    }

    @media (min-width: 641px) and (max-width: 767px) {
        #mobileSidebar {
            width: 64px;
        }

        .mobile-nav-link span {
            display: none;
        }

        .mobile-nav-link {
            justify-content: center;
            padding: 0.625rem;
        }
    }

    /* Desktop layout - push content ke kanan saat sidebar ada */
    @media (min-width: 768px) {
        main {
            margin-left: 16rem;
            width: calc(100% - 16rem);
        }

        #desktopSidebar nav {
            overflow-y: auto;
        }

        /* Ensure sidebar stays on top of content on scroll */
        #desktopSidebar {
            box-shadow: 2px 0 8px rgba(0, 0, 0, 0.15);
        }

        #mobileSidebar,
        #mobileSidebarOverlay {
            display: none !important;
        }
    }

    @media (max-width: 767px) {
        main {
            margin-left: 0;
            width: 100%;
        }

        #desktopSidebar {
            display: none !important;
        }

        body {
            overflow-x: hidden;
        }

        #mobileSidebar {
            touch-action: pan-y;
        }

        #mobileSidebar nav {
            overflow-y: auto;
        }
    }

    /* Animation smooth */
    @media (prefers-reduced-motion: no-preference) {
        .nav-link,
        .mobile-nav-link,
        #mobileSidebar,
        #mobileSidebarOverlay {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
    }
</style>

<!-- Sidebar JavaScript -->
<script>
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileSidebar = document.getElementById('mobileSidebar');
    const mobileSidebarOverlay = document.getElementById('mobileSidebarOverlay');

    // Toggle sidebar (global function)
    window.toggleSidebar = function(show) {
        if (!mobileSidebar || !mobileSidebarOverlay) {
            return;
        }

        // Auto toggle if no parameter
        if (show === undefined) {
            show = mobileSidebar.classList.contains('-translate-x-full');
        }

        if (show) {
            // Show sidebar
            mobileSidebar.classList.remove('-translate-x-full');
            mobileSidebarOverlay.classList.remove('opacity-0', 'invisible');
            document.body.style.overflow = 'hidden';
        } else {
            // Hide sidebar
            mobileSidebar.classList.add('-translate-x-full');
            mobileSidebarOverlay.classList.add('opacity-0', 'invisible');
            document.body.style.overflow = '';
        }
    };

    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        // Menu button handler
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                window.toggleSidebar();
            });
        }

        // Overlay click to close
        if (mobileSidebarOverlay) {
            mobileSidebarOverlay.addEventListener('click', function(e) {
                e.stopPropagation();
                window.toggleSidebar(false);
            });
        }

        // Close when clicking links
        if (mobileSidebar) {
            const links = mobileSidebar.querySelectorAll('a');
            links.forEach(link => {
                link.addEventListener('click', function() {
                    setTimeout(() => window.toggleSidebar(false), 100);
                });
            });
        }

        // ESC key to close
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && mobileSidebar) {
                const isOpen = !mobileSidebar.classList.contains('-translate-x-full');
                if (isOpen) {
                    window.toggleSidebar(false);
                }
            }
        });

        // Close on resize to desktop
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                if (window.innerWidth >= 768 && mobileSidebar) {
                    const isOpen = !mobileSidebar.classList.contains('-translate-x-full');
                    if (isOpen) {
                        window.toggleSidebar(false);
                    }
                }
            }, 250);
        });

        // Touch swipe gestures
        let touchStartX = 0, touchStartY = 0;

        document.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
        }, { passive: true });

        document.addEventListener('touchend', (e) => {
            if (!mobileSidebar) return;

            const touchEndX = e.changedTouches[0].clientX;
            const touchEndY = e.changedTouches[0].clientY;
            const diffX = touchStartX - touchEndX;
            const diffY = Math.abs(touchStartY - touchEndY);
            const isOpen = !mobileSidebar.classList.contains('-translate-x-full');

            // Swipe right to close (minimum 50px swipe)
            if (isOpen && diffX > 50 && diffY < 100) {
                window.toggleSidebar(false);
            }

            // Swipe from left edge to open
            if (!isOpen && touchStartX < 30 && (touchEndX - touchStartX) > 100 && diffY < 100) {
                window.toggleSidebar(true);
            }
        }, { passive: true });

        // Set active menu based on current URL
        const currentPath = window.location.pathname;
        document.querySelectorAll('.nav-link, .mobile-nav-link').forEach(link => {
            const href = link.getAttribute('href');
            if (href && currentPath.includes(href.split('<?= APP_URL ?>/')[1])) {
                link.classList.add('active');
            }
        });

        // Add touch device detection
        const isTouchDevice = () => {
            return (('ontouchstart' in window) ||
                    (navigator.maxTouchPoints > 0) ||
                    (navigator.msMaxTouchPoints > 0));
        };

        if (isTouchDevice()) {
            document.documentElement.classList.add('touch-device');
        }
    });
</script>
