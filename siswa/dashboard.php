<?php
require_once '../config.php';
requireLogin();
checkRole(['siswa']);

$pageTitle = "Dashboard Siswa";

// Get student data
$stmt = $pdo->prepare("SELECT s.*, k.nama as kelas_nama FROM students s 
                       LEFT JOIN kelas k ON s.kelas_id = k.id 
                       WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: ../auth/logout.php');
    exit();
}

// Get dashboard stats
require_once '../includes/functions.php';
$stats = getDashboardStats($student['id'], 'siswa');

// Get today's schedule - PERBAIKAN: Menggunakan nama kolom yang benar dari database
$today = date('N'); // 1 (Monday) through 7 (Sunday)
$stmt = $pdo->prepare("SELECT a.*, mp.nama as mapel_nama, u.full_name as guru_nama 
                       FROM academic_schedules a
                       LEFT JOIN mata_pelajaran mp ON a.mata_pelajaran_id = mp.id
                       LEFT JOIN teachers t ON a.teacher_id = t.id
                       LEFT JOIN users u ON t.user_id = u.id
                       WHERE a.kelas_id = ? AND a.day = ?
                       ORDER BY a.time_start");
$stmt->execute([$student['kelas_id'], $today]);
$schedule = $stmt->fetchAll();

// Get recent announcements
$stmt = $pdo->prepare("SELECT a.*, u.full_name as author_name 
                       FROM announcements a
                       LEFT JOIN users u ON a.author_id = u.id
                       WHERE a.publish_date <= NOW()
                       ORDER BY a.is_pinned DESC, a.publish_date DESC
                       LIMIT 5");
$stmt->execute();
$announcements = $stmt->fetchAll();

// Get upcoming tasks
$stmt = $pdo->prepare("SELECT t.*, mp.nama as mapel_nama, u.full_name as guru_nama 
                       FROM tasks t
                       LEFT JOIN mata_pelajaran mp ON t.mata_pelajaran_id = mp.id
                       LEFT JOIN teachers tr ON t.teacher_id = tr.id
                       LEFT JOIN users u ON tr.user_id = u.id
                       WHERE t.kelas_id = ? AND t.deadline >= CURDATE()
                       ORDER BY t.deadline ASC
                       LIMIT 5");
$stmt->execute([$student['kelas_id']]);
$tasks = $stmt->fetchAll();

// Get attendance for this month
$stmt = $pdo->prepare("SELECT COUNT(*) as total_hadir 
                       FROM attendances 
                       WHERE student_id = ? 
                       AND MONTH(date) = MONTH(CURDATE()) 
                       AND YEAR(date) = YEAR(CURDATE())
                       AND status = 'H'");
$stmt->execute([$student['id']]);
$attendance_count = $stmt->fetchColumn();

// Get average grade
$stmt = $pdo->prepare("SELECT AVG(nilai_akhir) as rata_nilai 
                       FROM grades 
                       WHERE student_id = ? 
                       AND semester = ? 
                       AND tahun_ajaran = ?");
$stmt->execute([$student['id'], $student['semester_aktif'], $student['tahun_ajaran']]);
$average_grade = $stmt->fetchColumn();

// Get active tasks count
$stmt = $pdo->prepare("SELECT COUNT(*) as total_tugas 
                       FROM tasks t
                       WHERE t.kelas_id = ? 
                       AND t.deadline >= CURDATE()
                       AND NOT EXISTS (
                           SELECT 1 FROM task_submissions ts 
                           WHERE ts.task_id = t.id 
                           AND ts.student_id = ?
                       )");
$stmt->execute([$student['kelas_id'], $student['id']]);
$active_tasks = $stmt->fetchColumn();

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Welcome Card -->
        <div class="bg-gradient-to-r from-[#1F7A4D] to-[#145233] text-white rounded-2xl p-6 shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold mb-2">Selamat Datang, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
                    <p class="text-green-100">
                        <?php echo htmlspecialchars($student['kelas_nama']); ?> • 
                        Semester <?php echo htmlspecialchars($student['semester_aktif']); ?> • 
                        NIS: <?php echo htmlspecialchars($student['nis']); ?>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-sm opacity-90">Hari ini</p>
                    <p class="text-2xl font-bold"><?php echo date('d F Y'); ?></p>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
                <div class="flex items-center">
                    <div class="p-3 bg-purple-100 rounded-lg mr-4">
                        <i class="fas fa-tasks text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Tugas Aktif</p>
                        <p class="text-2xl font-bold"><?php echo $active_tasks ?: 0; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg mr-4">
                        <i class="fas fa-calendar-check text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Kehadiran Bulan Ini</p>
                        <p class="text-2xl font-bold"><?php echo $attendance_count ?: 0; ?> hari</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                        <i class="fas fa-chart-line text-yellow-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Rata-rata Nilai</p>
                        <p class="text-2xl font-bold"><?php echo number_format($average_grade ?: 0, 2); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Schedule -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-calendar-day text-[#1F7A4D] mr-2"></i>Jadwal Hari Ini
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    <?php 
                    $days = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                    echo $days[$today] . ', ' . date('d F Y');
                    ?>
                </p>
            </div>
            <div class="p-6">
                <?php if (!empty($schedule)): ?>
                    <div class="space-y-4">
                        <?php foreach($schedule as $jadwal): ?>
                            <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-green-50 transition duration-200">
                                <div class="flex items-center">
                                    <div class="h-12 w-12 bg-green-100 rounded-lg flex items-center justify-center mr-4">
                                        <i class="fas fa-book text-[#1F7A4D] text-lg"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($jadwal['mapel_nama']); ?></h3>
                                        <p class="text-sm text-gray-600 mt-1">
                                            <i class="fas fa-user-graduate mr-1"></i>
                                            <?php echo htmlspecialchars($jadwal['guru_nama']); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-medium text-gray-800">
                                        <i class="far fa-clock mr-1"></i>
                                        <?php echo date('H:i', strtotime($jadwal['time_start'])); ?> - 
                                        <?php echo date('H:i', strtotime($jadwal['time_end'])); ?>
                                    </p>
                                    <p class="text-sm text-gray-600 mt-1">
                                        <i class="fas fa-door-open mr-1"></i>
                                        <?php echo htmlspecialchars($jadwal['ruangan'] ?: 'Belum ditentukan'); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-calendar-times text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">Tidak ada jadwal pelajaran hari ini</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="space-y-6">
        <!-- Quick Links -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-link text-green-500 mr-2"></i>Menu Cepat
                </h2>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-2 gap-3">
                    <a href="jadwal.php" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-200">
                        <i class="fas fa-calendar-alt text-[#1F7A4D] text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700">Jadwal</span>
                    </a>
                    <a href="nilai.php" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-200">
                        <i class="fas fa-chart-bar text-green-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700">Nilai</span>
                    </a>
                    <a href="tugas.php" class="flex flex-col items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition duration-200">
                        <i class="fas fa-tasks text-yellow-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700">Tugas</span>
                    </a>
                    <a href="profil-siswa.php" class="flex flex-col items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition duration-200">
                        <i class="fas fa-user text-purple-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700">Profil</span>
                    </a>
                    <a href="presensi.php" class="flex flex-col items-center p-4 bg-red-50 rounded-lg hover:bg-red-100 transition duration-200">
                        <i class="fas fa-clipboard-check text-red-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700">Presensi</span>
                    </a>
                    <a href="materi.php" class="flex flex-col items-center p-4 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition duration-200">
                        <i class="fas fa-book-open text-indigo-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700">Materi</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Upcoming Tasks -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-clock text-red-500 mr-2"></i>Tugas Mendatang
                </h2>
            </div>
            <div class="p-4">
                <?php if (!empty($tasks)): ?>
                    <div class="space-y-3">
                        <?php foreach($tasks as $task): 
                            $deadline_date = strtotime($task['deadline']);
                            $days_left = ceil(($deadline_date - time()) / (60 * 60 * 24));
                            $bg_color = $days_left <= 1 ? 'bg-red-100 text-red-800' : 
                                       ($days_left <= 3 ? 'bg-orange-100 text-orange-800' : 
                                       'bg-yellow-100 text-yellow-800');
                        ?>
                            <div class="p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition duration-200">
                                <div class="flex justify-between items-start mb-1">
                                    <div class="flex-1">
                                        <h4 class="font-medium text-sm text-gray-800 truncate"><?php echo htmlspecialchars($task['title']); ?></h4>
                                        <p class="text-xs text-gray-500">
                                            <i class="fas fa-book mr-1"></i>
                                            <?php echo htmlspecialchars($task['mapel_nama']); ?>
                                        </p>
                                    </div>
                                    <span class="text-xs <?php echo $bg_color; ?> px-2 py-1 rounded whitespace-nowrap ml-2">
                                        <?php echo $days_left <= 0 ? 'Hari ini' : ($days_left == 1 ? 'Besok' : $days_left . ' hari'); ?>
                                    </span>
                                </div>
                                <div class="flex justify-between items-center mt-2">
                                    <p class="text-xs text-gray-500">
                                        <i class="fas fa-user-graduate mr-1"></i>
                                        <?php echo htmlspecialchars($task['guru_nama']); ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        <i class="far fa-calendar-alt mr-1"></i>
                                        <?php echo date('d M', $deadline_date); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="tugas.php" class="block text-center mt-4 text-sm text-[#1F7A4D] hover:text-[#145233] font-medium">
                        Lihat semua tugas <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                <?php else: ?>
                    <div class="text-center py-6">
                        <i class="fas fa-check-circle text-gray-300 text-3xl mb-2"></i>
                        <p class="text-gray-500 text-sm">Tidak ada tugas mendatang</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Announcements -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-bullhorn text-purple-500 mr-2"></i>Pengumuman Terbaru
                </h2>
            </div>
            <div class="p-4">
                <?php if (!empty($announcements)): ?>
                    <div class="space-y-3">
                        <?php foreach($announcements as $ann): 
                            $category_colors = [
                                'akademik' => 'bg-blue-100 text-blue-800',
                                'non-akademik' => 'bg-green-100 text-green-800',
                                'penting' => 'bg-red-100 text-red-800',
                                'umum' => 'bg-gray-100 text-gray-800'
                            ];
                            $color_class = $category_colors[$ann['category']] ?? 'bg-gray-100 text-gray-800';
                        ?>
                            <div class="p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition duration-200">
                                <div class="flex items-start">
                                    <div class="p-2 bg-purple-100 rounded mr-3 flex-shrink-0">
                                        <i class="fas fa-info-circle text-purple-600"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-start mb-1">
                                            <h4 class="font-medium text-sm text-gray-800 truncate"><?php echo htmlspecialchars($ann['title']); ?></h4>
                                            <?php if ($ann['is_pinned']): ?>
                                                <i class="fas fa-thumbtack text-yellow-500 ml-2 flex-shrink-0"></i>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-xs text-gray-500 mb-2 truncate">
                                            <?php echo strip_tags(htmlspecialchars_decode(substr($ann['content'], 0, 60))); ?>...
                                        </p>
                                        <div class="flex justify-between items-center">
                                            <span class="text-xs <?php echo $color_class; ?> px-2 py-1 rounded">
                                                <?php echo ucfirst($ann['category']); ?>
                                            </span>
                                            <span class="text-xs text-gray-500">
                                                <?php echo date('d M', strtotime($ann['publish_date'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-6">
                        <i class="fas fa-bullhorn text-gray-300 text-3xl mb-2"></i>
                        <p class="text-gray-500 text-sm">Tidak ada pengumuman</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>