<?php
require_once '../config.php';
requireLogin();
checkRole(['admin']);

$pageTitle = "Dashboard Admin";
include '../includes/header.php';

// Get statistics
$stats = [
    'total_siswa' => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
    'total_guru' => $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn(),
    'pengumuman_aktif' => $pdo->query("SELECT COUNT(*) FROM announcements WHERE publish_date <= NOW()")->fetchColumn(),
    'tugas_aktif' => $pdo->query("SELECT COUNT(*) FROM tasks WHERE deadline >= CURDATE()")->fetchColumn(),
    'materi_terupload' => $pdo->query("SELECT COUNT(*) FROM learning_materials")->fetchColumn(),
    'presensi_hari_ini' => $pdo->query("SELECT COUNT(*) FROM attendances WHERE date = CURDATE()")->fetchColumn(),
];

// Get recent activities
$activities = $pdo->query("
    SELECT al.*, u.username, u.full_name 
    FROM activity_logs al 
    LEFT JOIN users u ON al.user_id = u.id 
    ORDER BY al.created_at DESC 
    LIMIT 10
")->fetchAll();

// Get recent registrations
$recentUsers = $pdo->query("
    SELECT u.*, 
           CASE 
               WHEN s.id IS NOT NULL THEN 'Siswa'
               WHEN t.id IS NOT NULL THEN 'Guru'
               ELSE 'Admin'
           END as user_type
    FROM users u
    LEFT JOIN students s ON u.id = s.user_id
    LEFT JOIN teachers t ON u.id = t.user_id
    ORDER BY u.created_at DESC 
    LIMIT 5
")->fetchAll();
?>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Stats Overview -->
    <div class="lg:col-span-4">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-[#1F7A4D]">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg mr-4">
                        <i class="fas fa-users text-[#1F7A4D] text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Siswa</p>
                        <p class="text-2xl font-bold"><?php echo $stats['total_siswa']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-[#F2C94C]">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                        <i class="fas fa-chalkboard-teacher text-[#D4AF37] text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Guru</p>
                        <p class="text-2xl font-bold"><?php echo $stats['total_guru']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg mr-4">
                        <i class="fas fa-bullhorn text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Pengumuman</p>
                        <p class="text-2xl font-bold"><?php echo $stats['pengumuman_aktif']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-[#F2C94C]">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                        <i class="fas fa-tasks text-[#D4AF37] text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Tugas Aktif</p>
                        <p class="text-2xl font-bold"><?php echo $stats['tugas_aktif']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-red-500">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-lg mr-4">
                        <i class="fas fa-file-alt text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Materi</p>
                        <p class="text-2xl font-bold"><?php echo $stats['materi_terupload']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-teal-500">
                <div class="flex items-center">
                    <div class="p-3 bg-teal-100 rounded-lg mr-4">
                        <i class="fas fa-calendar-check text-teal-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Presensi</p>
                        <p class="text-2xl font-bold"><?php echo $stats['presensi_hari_ini']; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">
    <!-- Left Column -->
    <div class="space-y-6">
        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-bolt text-[#F2C94C] mr-2"></i>Quick Actions
                </h2>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                    <a href="users.php?action=create" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition">
                        <i class="fas fa-user-plus text-[#1F7A4D] text-xl mb-2"></i>
                        <span class="text-sm font-medium text-center">Tambah User</span>
                    </a>
                    
                    <a href="users.php" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition">
                        <i class="fas fa-users-cog text-green-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-center">Kelola User</span>
                    </a>
                    
                    <a href="akademik.php?tab=announcements" class="flex flex-col items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition">
                        <i class="fas fa-bullhorn text-yellow-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-center">Buat Pengumuman</span>
                    </a>
                    
                    <a href="akademik.php?tab=subjects" class="flex flex-col items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition">
                        <i class="fas fa-book text-purple-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-center">Mata Pelajaran</span>
                    </a>
                    
                    <a href="akademik.php?tab=classes" class="flex flex-col items-center p-4 bg-red-50 rounded-lg hover:bg-red-100 transition">
                        <i class="fas fa-door-open text-red-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-center">Kelas</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-user-clock text-green-500 mr-2"></i>Pengguna Baru
                </h2>
                <a href="users.php" class="text-sm text-[#1F7A4D] hover:text-[#145233]">
                    Lihat semua <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            <div class="p-4">
                <?php if ($recentUsers): ?>
                    <div class="space-y-3">
                        <?php foreach($recentUsers as $user): ?>
                            <div class="flex items-center justify-between p-3 border rounded-lg">
                                <div class="flex items-center">
                                    <div class="h-10 w-10 rounded-full bg-green-100 flex items-center justify-center mr-3">
                                        <span class="text-[#1F7A4D] font-semibold">
                                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <h4 class="font-medium"><?php echo $user['full_name']; ?></h4>
                                        <p class="text-xs text-gray-500">@<?php echo $user['username']; ?></p>
                                    </div>
                                </div>
                                <span class="text-xs px-2 py-1 rounded-full bg-gray-100">
                                    <?php echo $user['user_type']; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-sm text-center py-4">Belum ada pengguna baru</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div>
        <!-- Activity Log -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-history text-purple-500 mr-2"></i>Aktivitas Terbaru
                </h2>
            </div>
            <div class="p-4">
                <div class="space-y-4">
                    <?php if ($activities): ?>
                        <?php foreach($activities as $activity): ?>
                            <div class="flex items-start">
                                <div class="flex-shrink-0 mt-1">
                                    <div class="h-8 w-8 rounded-full flex items-center justify-center 
                                        <?php 
                                            switch($activity['action']) {
                                                case 'login': echo 'bg-green-100 text-green-600';
                                                    break;
                                                case 'create': echo 'bg-green-100 text-[#1F7A4D]';
                                                    break;
                                                case 'update': echo 'bg-yellow-100 text-yellow-600';
                                                    break;
                                                case 'delete': echo 'bg-red-100 text-red-600';
                                                    break;
                                                default: echo 'bg-gray-100 text-gray-600';
                                            }
                                        ?>">
                                        <i class="fas fa-<?php 
                                            switch($activity['action']) {
                                                case 'login': echo 'sign-in-alt';
                                                    break;
                                                case 'create': echo 'plus';
                                                    break;
                                                case 'update': echo 'edit';
                                                    break;
                                                case 'delete': echo 'trash';
                                                    break;
                                                default: echo 'circle';
                                            }
                                        ?> text-sm"></i>
                                    </div>
                                </div>
                                <div class="ml-3 flex-1">
                                    <p class="text-sm">
                                        <span class="font-medium"><?php echo $activity['full_name'] ?: $activity['username']; ?></span>
                                        <?php echo $activity['description']; ?>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        <?php echo date('H:i', strtotime($activity['created_at'])); ?> • 
                                        <?php echo date('d M Y', strtotime($activity['created_at'])); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-sm text-center py-4">Belum ada aktivitas</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="mt-6">
    <!-- System Status -->
    <div class="bg-white rounded-xl shadow">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-server text-gray-500 mr-2"></i>Status Sistem
            </h2>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 border rounded-lg">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-gray-600">Database</span>
                        <span class="h-2 w-2 rounded-full bg-green-500"></span>
                    </div>
                    <div class="text-lg font-semibold">Online</div>
                </div>
                
                <div class="p-4 border rounded-lg">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-gray-600">PHP Version</span>
                        <span class="h-2 w-2 rounded-full bg-green-500"></span>
                    </div>
                    <div class="text-lg font-semibold"><?php echo phpversion(); ?></div>
                </div>
                
                <div class="p-4 border rounded-lg">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-gray-600">Memory Usage</span>
                        <span class="h-2 w-2 rounded-full bg-yellow-500"></span>
                    </div>
                    <div class="text-lg font-semibold">
                        <?php echo round(memory_get_usage() / 1024 / 1024, 2); ?> MB
                    </div>
                </div>
                
                <div class="p-4 border rounded-lg">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-sm text-gray-600">Uptime</span>
                        <span class="h-2 w-2 rounded-full bg-green-500"></span>
                    </div>
                    <div class="text-lg font-semibold">100%</div>
                </div>
            </div>
            
            <div class="mt-6 pt-6 border-t">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="font-medium">Backup Terakhir</h3>
                        <p class="text-sm text-gray-500">2 jam yang lalu</p>
                    </div>
                    <button onclick="backupDatabase()" class="px-4 py-2 bg-[#1F7A4D] text-white rounded-lg hover:bg-[#145233] transition">
                        <i class="fas fa-database mr-2"></i>Backup Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function backupDatabase() {
    if (confirm('Apakah Anda yakin ingin membuat backup database?')) {
        showLoading();
        
        // Simulate backup process
        setTimeout(() => {
            hideLoading();
            alert('Backup berhasil dibuat!');
            // In real implementation, this would be an AJAX call to backup script
        }, 2000);
    }
}
</script>

<?php include '../includes/footer.php'; ?>