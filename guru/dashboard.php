<?php
require_once '../config.php';
requireLogin();
checkRole(['guru']);

$pageTitle = "Dashboard Guru";

// Get teacher data
$stmt = $pdo->prepare("SELECT t.*, u.full_name FROM teachers t 
                       LEFT JOIN users u ON t.user_id = u.id 
                       WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

if (!$teacher) {
    header('Location: ../auth/logout.php');
    exit();
}

// Get dashboard stats
require_once '../includes/functions.php';
$stats = getDashboardStats($teacher['id'], 'guru');

// Get today's schedule - PERBAIKAN: Mengganti alias 'as' dengan 'a'
$today = date('N');
$stmt = $pdo->prepare("
    SELECT a.*, 
           mp.nama as mapel_nama,
           k.nama as kelas_nama,
           a.time_start,
           a.time_end,
           a.ruangan
    FROM academic_schedules a
    LEFT JOIN mata_pelajaran mp ON a.mata_pelajaran_id = mp.id
    LEFT JOIN kelas k ON a.kelas_id = k.id
    WHERE a.teacher_id = ? AND a.day = ?
    ORDER BY a.time_start
");
$stmt->execute([$teacher['id'], $today]);
$schedule = $stmt->fetchAll();

// Get submissions to grade
$stmt = $pdo->prepare("
    SELECT ts.*, 
           t.title as task_title,
           t.deadline,
           s.nis,
           u.full_name as student_name,
           k.nama as kelas_nama
    FROM task_submissions ts
    LEFT JOIN tasks t ON ts.task_id = t.id
    LEFT JOIN students s ON ts.student_id = s.id
    LEFT JOIN users u ON s.user_id = u.id
    LEFT JOIN kelas k ON s.kelas_id = k.id
    WHERE t.teacher_id = ? AND ts.score IS NULL AND ts.submitted_at IS NOT NULL
    ORDER BY ts.submitted_at DESC
    LIMIT 5
");
$stmt->execute([$teacher['id']]);
$submissions = $stmt->fetchAll();

// Get total classes count
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT kelas_id) as jumlah_kelas 
    FROM academic_schedules 
    WHERE teacher_id = ?
");
$stmt->execute([$teacher['id']]);
$totalClasses = $stmt->fetchColumn();

// Get total tasks
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_tugas 
    FROM tasks 
    WHERE teacher_id = ?
");
$stmt->execute([$teacher['id']]);
$totalTasks = $stmt->fetchColumn();

// Get tasks to grade count
$stmt = $pdo->prepare("
    SELECT COUNT(*) as tugas_perlu_dinilai 
    FROM task_submissions ts
    LEFT JOIN tasks t ON ts.task_id = t.id
    WHERE t.teacher_id = ? AND ts.score IS NULL AND ts.submitted_at IS NOT NULL
");
$stmt->execute([$teacher['id']]);
$tasksToGrade = $stmt->fetchColumn();

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left Column -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Welcome Card -->
        <div class="bg-gradient-to-r from-green-600 to-green-800 text-white rounded-2xl p-6 shadow-lg">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold mb-2">Selamat Datang, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</h1>
                    <p class="text-green-100">
                        <?php echo htmlspecialchars($teacher['jabatan'] ?: 'Guru'); ?>
                        <?php echo $teacher['mata_pelajaran'] ? "• " . htmlspecialchars($teacher['mata_pelajaran']) : ''; ?>
                        <?php echo $teacher['nip'] ? "• NIP: " . htmlspecialchars($teacher['nip']) : ''; ?>
                    </p>
                </div>
                <div class="mt-4 md:mt-0 text-right">
                    <p class="text-sm opacity-90">Hari ini</p>
                    <p class="text-2xl font-bold"><?php echo date('d F Y'); ?></p>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-[#1F7A4D]">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg mr-4">
                        <i class="fas fa-chalkboard-teacher text-[#1F7A4D] text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Jumlah Kelas</p>
                        <p class="text-2xl font-bold"><?php echo $totalClasses ?: ($stats['jumlah_kelas'] ?? 0); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                        <i class="fas fa-tasks text-yellow-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Tugas</p>
                        <p class="text-2xl font-bold"><?php echo $totalTasks ?: ($stats['total_tugas'] ?? 0); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-red-500">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-lg mr-4">
                        <i class="fas fa-check-double text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Perlu Dinilai</p>
                        <p class="text-2xl font-bold"><?php echo $tasksToGrade ?: ($stats['tugas_perlu_dinilai'] ?? 0); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Schedule -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-calendar-day text-[#1F7A4D] mr-2"></i>Jadwal Mengajar Hari Ini
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    <?php 
                    $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    echo $hariIndo[date('w')] . ', ' . date('d F Y'); 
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
                                        <i class="fas fa-chalkboard text-[#1F7A4D] text-xl"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-medium text-lg text-gray-800"><?php echo htmlspecialchars($jadwal['mapel_nama']); ?></h3>
                                        <p class="text-gray-600">
                                            <i class="fas fa-users mr-1"></i>
                                            <?php echo htmlspecialchars($jadwal['kelas_nama']); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-medium text-lg text-gray-800">
                                        <i class="far fa-clock mr-1"></i>
                                        <?php echo date('H:i', strtotime($jadwal['time_start'])); ?> - 
                                        <?php echo date('H:i', strtotime($jadwal['time_end'])); ?>
                                    </p>
                                    <p class="text-gray-600">
                                        <i class="fas fa-door-closed mr-1"></i>
                                        <?php echo htmlspecialchars($jadwal['ruangan'] ?: 'Belum ditentukan'); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-calendar-times text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">Tidak ada jadwal mengajar hari ini</p>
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
                    <i class="fas fa-bolt text-yellow-500 mr-2"></i>Menu Cepat
                </h2>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-2 gap-3">
                    <a href="input-nilai.php" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-200">
                        <i class="fas fa-edit text-[#1F7A4D] text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700 text-center">Input Nilai</span>
                    </a>
                    
                    <a href="materi.php" class="flex flex-col items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-200">
                        <i class="fas fa-file-upload text-green-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700 text-center">Upload Materi</span>
                    </a>
                    
                    <a href="presensi.php" class="flex flex-col items-center p-4 bg-yellow-50 rounded-lg hover:bg-yellow-100 transition duration-200">
                        <i class="fas fa-clipboard-check text-yellow-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700 text-center">Presensi</span>
                    </a>
                    
                    <a href="tasks.php" class="flex flex-col items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition duration-200">
                        <i class="fas fa-tasks text-purple-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700 text-center">Buat Tugas</span>
                    </a>
                    
                    <a href="jadwal-guru.php" class="flex flex-col items-center p-4 bg-red-50 rounded-lg hover:bg-red-100 transition duration-200">
                        <i class="fas fa-calendar-alt text-red-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700 text-center">Jadwal</span>
                    </a>
                    
                    <a href="profil-guru.php" class="flex flex-col items-center p-4 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition duration-200">
                        <i class="fas fa-user text-indigo-600 text-xl mb-2"></i>
                        <span class="text-sm font-medium text-gray-700 text-center">Profil</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Submissions to Grade -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-check-double text-red-500 mr-2"></i>Tugas Perlu Dinilai
                </h2>
                <span class="bg-red-100 text-red-800 text-xs px-2 py-1 rounded-full">
                    <?php echo count($submissions); ?>
                </span>
            </div>
            <div class="p-4">
                <?php if (!empty($submissions)): ?>
                    <div class="space-y-3">
                        <?php foreach($submissions as $submission): 
                            $daysAgo = floor((time() - strtotime($submission['submitted_at'])) / (60 * 60 * 24));
                            $bgColor = $daysAgo >= 3 ? 'bg-red-100 text-red-800' : 
                                      ($daysAgo >= 1 ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800');
                        ?>
                            <div class="p-3 border border-gray-200 rounded-lg hover:bg-gray-50 transition duration-200">
                                <div class="flex justify-between items-start mb-2">
                                    <div class="flex-1">
                                        <h4 class="font-medium text-sm text-gray-800 truncate"><?php echo htmlspecialchars($submission['task_title']); ?></h4>
                                        <p class="text-xs text-gray-500 mt-1">
                                            <i class="fas fa-user-graduate mr-1"></i>
                                            <?php echo htmlspecialchars($submission['student_name']); ?>
                                        </p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            <i class="fas fa-users mr-1"></i>
                                            <?php echo htmlspecialchars($submission['kelas_nama']); ?>
                                            • <i class="fas fa-hashtag ml-1 mr-1"></i>
                                            <?php echo htmlspecialchars($submission['nis']); ?>
                                        </p>
                                    </div>
                                    <span class="text-xs <?php echo $bgColor; ?> px-2 py-1 rounded whitespace-nowrap ml-2">
                                        <?php echo $daysAgo == 0 ? 'Hari ini' : ($daysAgo == 1 ? '1 hari' : $daysAgo . ' hari'); ?>
                                    </span>
                                </div>
                                <div class="flex justify-end">
                                    <button onclick="gradeSubmission(<?php echo $submission['id']; ?>)" 
                                            class="text-xs bg-[#1F7A4D] text-white px-3 py-1 rounded hover:bg-[#145233] focus:outline-none focus:ring-2 focus:ring-[#1F7A4D] focus:ring-offset-2 transition duration-200">
                                        <i class="fas fa-check mr-1"></i>Nilai Sekarang
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <a href="grade-tasks.php" class="block text-center mt-4 text-sm text-[#1F7A4D] hover:text-[#145233] font-medium">
                        Lihat semua tugas <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                <?php else: ?>
                    <div class="text-center py-6">
                        <i class="fas fa-check-circle text-gray-300 text-3xl mb-2"></i>
                        <p class="text-gray-500 text-sm">Tidak ada tugas perlu dinilai</p>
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
                <?php
                // Get recent announcements
                $stmt = $pdo->prepare("SELECT a.*, u.full_name as author_name 
                                       FROM announcements a
                                       LEFT JOIN users u ON a.author_id = u.id
                                       WHERE a.publish_date <= NOW()
                                       ORDER BY a.is_pinned DESC, a.publish_date DESC
                                       LIMIT 3");
                $stmt->execute();
                $announcements = $stmt->fetchAll();
                
                if (!empty($announcements)): 
                ?>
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
                                        <div class="flex justify-between items-center mt-2">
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

<script>
function gradeSubmission(submissionId) {
    window.location.href = 'grade-tasks.php?id=' + submissionId;
}

// Auto-refresh notifications
setInterval(() => {
    // Check for new submissions
    fetch('../api/check-new-submissions.php')
        .then(response => response.json())
        .then(data => {
            if (data.newSubmissions > 0) {
                // Show notification
                showNotification('Ada ' + data.newSubmissions + ' tugas baru perlu dinilai');
            }
        });
}, 30000); // Check every 30 seconds

function showNotification(message) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = 'fixed top-4 right-4 bg-[#1F7A4D] text-white p-4 rounded-lg shadow-lg z-50 animate-fade-in';
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas fa-bell mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    // Remove notification after 5 seconds
    setTimeout(() => {
        notification.remove();
    }, 5000);
}
</script>

<style>
@keyframes fade-in {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.animate-fade-in {
    animation: fade-in 0.3s ease-out;
}
</style>

<?php include '../includes/footer.php'; ?>