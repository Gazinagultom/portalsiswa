<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $pageTitle ?? 'Beranda'; ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/images/logo.png">
    
    <style>
        /* :root moved to style.css */
        
        body {
            font-family: 'Inter', sans-serif;
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Poppins', sans-serif;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.375rem;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #1e3a8a;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-[#1F7A4D] shadow-sm sticky top-0 z-40">
        <div class="w-full px-3 md:px-4 py-3 md:py-4">
            <div class="flex justify-between items-center gap-3">
                <!-- Mobile Sidebar Toggle -->
                <button id="mobileMenuBtn" class="md:hidden text-white hover:text-gray-200 transition">
                    <i class="fas fa-bars text-xl"></i>
                </button>

                <!-- Logo (Responsive) -->
                <div class="flex items-center space-x-2 md:space-x-3 flex-shrink-0">
                    <img src="<?= APP_URL ?>/assets/images/logo.png" alt="Logo" class="h-10 w-10 md:h-12 md:w-12 bg-white rounded-full p-1">
                    <div class="hidden sm:block">
                        <h1 class="text-base md:text-xl font-bold text-white whitespace-nowrap">SMA N 1 Kualuh Hulu</h1>
                        <p class="text-xs md:text-sm text-gray-100 hidden md:block">Portal Siswa Terpadu</p>
                    </div>
                </div>
                
                <!-- Navigation (Desktop Only) -->
                <nav class="hidden lg:flex space-x-4 xl:space-x-6 flex-1 justify-center">
                    <a href="<?= APP_URL ?>/public/home.php" class="text-white hover:text-[#F2C94C] font-medium text-sm transition">Beranda</a>
                    <a href="<?= APP_URL ?>/public/pengumuman.php" class="text-white hover:text-[#F2C94C] font-medium text-sm transition">Pengumuman</a>
                    <a href="<?= APP_URL ?>/public/profil.php" class="text-white hover:text-[#F2C94C] font-medium text-sm transition">Profil</a>
                    <a href="<?= APP_URL ?>/public/galeri.php" class="text-white hover:text-[#F2C94C] font-medium text-sm transition">Galeri</a>
                </nav>
                
                <!-- User Menu -->
                <div class="flex items-center gap-2 md:gap-4">
                    <?php if (isLoggedIn()): ?>
                        <div class="relative group">
                            <button class="flex items-center gap-1 md:gap-2 focus:outline-none hover:bg-[#145233] px-2 py-1 rounded-lg transition">
                                <div class="h-7 w-7 md:h-8 md:w-8 rounded-full bg-white flex items-center justify-center flex-shrink-0">
                                    <span class="text-[#1F7A4D] font-semibold text-xs md:text-sm">
                                        <?php echo substr($_SESSION['full_name'], 0, 1); ?>
                                    </span>
                                </div>
                                <span class="hidden sm:inline text-sm md:text-base text-white"><?php echo substr($_SESSION['full_name'], 0, 15); ?></span>
                                <i class="fas fa-chevron-down text-xs md:text-sm text-gray-200 hidden sm:inline"></i>
                            </button>
                            
                            <div class="absolute right-0 top-full pt-2 w-48 hidden group-hover:block z-50">
                                <div class="bg-white rounded-lg shadow-lg py-2">
                                    <a href="<?= APP_URL ?>/<?php echo $_SESSION['role']; ?>/dashboard.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100 text-sm">
                                        <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                                    </a>
                                    <div class="border-t my-1"></div>
                                    <a href="<?= APP_URL ?>/logout.php" class="block px-4 py-2 text-red-600 hover:bg-gray-100 text-sm">
                                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?= APP_URL ?>/login.php" class="bg-[#F2C94C] text-[#1F7A4D] hover:bg-[#e0b000] font-semibold text-sm md:text-base px-3 md:px-5 py-1.5 md:py-2 rounded-lg transition shadow-sm">
                            <i class="fas fa-sign-in-alt mr-1 md:mr-2"></i><span class="hidden sm:inline">Login</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <?php include __DIR__ . '/sidebar.php'; ?>