<?php
require_once '../config.php';
$pageTitle = "Beranda";
include '../includes/header.php';

// Get announcements
require_once '../includes/functions.php';
$announcements = getAnnouncements(5);
?>

<!-- Hero Section -->
<section class="mb-12">
    <div class="relative rounded-2xl overflow-hidden shadow-lg border border-gray-100 bg-[#1F7A4D]" style="background-image: url('../assets/images/hero_bg.jpg'); background-size: cover; background-position: center;">
        <div class="absolute inset-0 bg-black/50 z-0"></div>
        <div class="relative z-10 px-8 py-16 md:py-24 text-center text-white">
            <div class="max-w-3xl mx-auto">
                <h1 class="text-4xl md:text-5xl font-bold mb-4 text-white drop-shadow-md">Selamat Datang di Portal Siswa</h1>
                <p class="text-xl mb-8 text-gray-100 drop-shadow-md">SMA Negeri 1 Kualuh Hulu - Unggul dalam Prestasi, Berkarakter, dan Berbudaya</p>
                <div class="flex flex-wrap justify-center gap-4">
                    <?php if (!isLoggedIn()): ?>
                        <a href="../login.php" class="bg-[#F2C94C] text-[#1F7A4D] px-6 py-3 rounded-lg font-semibold hover:bg-[#e0b000] transition shadow-md border-2 border-transparent">
                            <i class="fas fa-sign-in-alt mr-2"></i>Login Sekarang
                        </a>
                    <?php endif; ?>
                    <a href="pengumuman.php" class="border-2 border-white text-white px-6 py-3 rounded-lg font-semibold hover:bg-white hover:text-[#1F7A4D] transition">
                        <i class="fas fa-bullhorn mr-2"></i>Lihat Pengumuman
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Section -->
<section class="mb-12">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
        <div class="bg-white p-6 rounded-xl shadow text-center">
            <div class="text-3xl font-bold text-[#1F7A4D] mb-2">1,245</div>
            <p class="text-gray-600">Siswa Aktif</p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow text-center">
            <div class="text-3xl font-bold text-green-600 mb-2">68</div>
            <p class="text-gray-600">Guru & Staff</p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow text-center">
            <div class="text-3xl font-bold text-purple-600 mb-2">24</div>
            <p class="text-gray-600">Kelas</p>
        </div>
        <div class="bg-white p-6 rounded-xl shadow text-center">
            <div class="text-3xl font-bold text-yellow-600 mb-2">156</div>
            <p class="text-gray-600">Prestasi</p>
        </div>
    </div>
</section>

<!-- Main Content -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Left Column -->
    <div class="lg:col-span-2">
        <!-- Pengumuman Terbaru -->
        <div class="bg-white rounded-xl shadow mb-8">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-bullhorn text-[#1F7A4D] mr-2"></i>Pengumuman Terbaru
                </h2>
                <a href="pengumuman.php" class="text-sm text-[#1F7A4D] hover:text-[#145233]">
                    Lihat semua <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="p-6">
                <?php if ($announcements): ?>
                    <div class="space-y-4">
                        <?php foreach($announcements as $ann): ?>
                            <div class="p-4 border rounded-lg hover:bg-gray-50 transition">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0 mt-1">
                                        <div class="h-10 w-10 rounded-lg bg-green-100 flex items-center justify-center">
                                            <i class="fas fa-<?php 
                                                switch($ann['category']) {
                                                    case 'akademik': echo 'graduation-cap'; break;
                                                    case 'penting': echo 'exclamation-triangle'; break;
                                                    default: echo 'info-circle';
                                                }
                                            ?> text-[#1F7A4D]"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4 flex-1">
                                        <h3 class="font-semibold text-lg mb-1"><?php echo $ann['title']; ?></h3>
                                        <p class="text-gray-600 text-sm mb-2"><?php echo substr(strip_tags($ann['content']), 0, 150); ?>...</p>
                                        <div class="flex justify-between items-center text-sm text-gray-500">
                                            <span>
                                                <i class="far fa-user mr-1"></i><?php echo $ann['author_name']; ?>
                                            </span>
                                            <span>
                                                <i class="far fa-calendar mr-1"></i>
                                                <?php echo date('d M Y', strtotime($ann['publish_date'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if ($ann['is_pinned']): ?>
                                        <div class="flex-shrink-0 ml-4">
                                            <span class="bg-yellow-100 text-yellow-800 text-xs px-2 py-1 rounded">
                                                <i class="fas fa-thumbtack mr-1"></i>Pinned
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-bullhorn text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">Belum ada pengumuman</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Kalender Akademik -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-calendar-alt text-green-500 mr-2"></i>Kalender Akademik
                </h2>
            </div>
            <div class="p-6">
                <div id="calendar" class="space-y-3">
                    <?php
                    $month = date('n');
                    $year = date('Y');
                    $daysInMonth = date('t', strtotime("$year-$month-01"));
                    ?>
                    <div class="text-center mb-4">
                        <h3 class="text-lg font-semibold"><?php echo date('F Y'); ?></h3>
                    </div>
                    <div class="grid grid-cols-7 gap-2">
                        <?php foreach(['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $day): ?>
                            <div class="text-center font-medium text-gray-600 py-2"><?php echo $day; ?></div>
                        <?php endforeach; ?>
                        
                        <?php
                        $firstDay = date('w', strtotime("$year-$month-01"));
                        for ($i = 0; $i < $firstDay; $i++):
                        ?>
                            <div class="p-2"></div>
                        <?php endfor; ?>
                        
                        <?php for ($day = 1; $day <= $daysInMonth; $day++): 
                            $date = "$year-$month-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                            $isToday = ($date == date('Y-m-d'));
                        ?>
                            <div class="text-center p-2 <?php echo $isToday ? 'bg-green-100 rounded-lg' : ''; ?>">
                                <div class="font-medium <?php echo $isToday ? 'text-[#1F7A4D]' : 'text-gray-700'; ?>">
                                    <?php echo $day; ?>
                                </div>
                                <?php if ($day % 5 == 0): ?>
                                    <div class="text-xs text-red-600 mt-1">UTS</div>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="space-y-6">
        <!-- Link Cepat -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-bolt text-yellow-500 mr-2"></i>Layanan Cepat
                </h2>
            </div>
            <div class="p-4">
                <div class="space-y-3">
                    <a href="profil.php" class="flex items-center p-3 border rounded-lg hover:bg-green-50 transition">
                        <div class="h-10 w-10 rounded-lg bg-green-100 flex items-center justify-center mr-3">
                            <i class="fas fa-school text-[#1F7A4D]"></i>
                        </div>
                        <span class="font-medium">Profil Sekolah</span>
                    </a>
                    
                    <a href="galeri.php" class="flex items-center p-3 border rounded-lg hover:bg-green-50 transition">
                        <div class="h-10 w-10 rounded-lg bg-green-100 flex items-center justify-center mr-3">
                            <i class="fas fa-images text-green-600"></i>
                        </div>
                        <span class="font-medium">Galeri Kegiatan</span>
                    </a>
                    
                    <a href="kontak.php" class="flex items-center p-3 border rounded-lg hover:bg-purple-50 transition">
                        <div class="h-10 w-10 rounded-lg bg-purple-100 flex items-center justify-center mr-3">
                            <i class="fas fa-map-marker-alt text-purple-600"></i>
                        </div>
                        <span class="font-medium">Lokasi & Kontak</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Prestasi Terbaru -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-trophy text-purple-500 mr-2"></i>Prestasi Terbaru
                </h2>
            </div>
            <div class="p-4">
                <div class="space-y-3">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="h-10 w-10 rounded-full bg-yellow-100 flex items-center justify-center">
                                <i class="fas fa-medal text-yellow-600"></i>
                            </div>
                        </div>
                        <div class="ml-3">
                            <h4 class="font-medium">Juara 1 Olimpiade Matematika</h4>
                            <p class="text-sm text-gray-500">Provinsi Sumatera Utara</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                                <i class="fas fa-trophy text-green-600"></i>
                            </div>
                        </div>
                        <div class="ml-3">
                            <h4 class="font-medium">Juara Umum Lomba Pidato</h4>
                            <p class="text-sm text-gray-500">Tingkat Kabupaten</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Informasi Sekolah -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-xl font-bold text-gray-800">
                    <i class="fas fa-info-circle text-blue-500 mr-2"></i>Informasi Sekolah
                </h2>
            </div>
            <div class="p-4">
                <div class="space-y-2">
                    <div class="flex items-center text-sm">
                        <i class="fas fa-clock text-gray-400 mr-2 w-5"></i>
                        <span>Jam Sekolah: 07:00 - 14:00 WIB</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-phone text-gray-400 mr-2 w-5"></i>
                        <span>(0621) 123456</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-envelope text-gray-400 mr-2 w-5"></i>
                        <span>info@sman1kualuh.sch.id</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-map-marker-alt text-gray-400 mr-2 w-5"></i>
                        <span>Jl. Pendidikan No. 1, Kualuh Hulu</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>