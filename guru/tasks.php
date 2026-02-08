<?php
require_once '../config.php';
requireLogin();
checkRole(['guru']);

$pageTitle = "Manajemen Tugas & Nilai";

// Get teacher data
$stmt = $pdo->prepare("SELECT t.* FROM teachers t WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

// Get action parameter
$action = $_GET['action'] ?? 'list';
$taskId = intval($_GET['task_id'] ?? 0);

// Handle grading submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_grade'])) {
    $submissionId = intval($_POST['submission_id']);
    $score = floatval($_POST['score']);
    $feedback = sanitize($_POST['feedback'] ?? '');
    
    // Validate score
    if ($score < 0 || $score > 100) {
        $error = "Nilai harus antara 0 dan 100";
    } else {
        $stmt = $pdo->prepare("
            UPDATE task_submissions 
            SET score = ?, feedback = ?, status = 'dinilai', graded_at = NOW()
            WHERE id = ?
        ");
        
        if ($stmt->execute([$score, $feedback, $submissionId])) {
            // Get submission info for notification
            $stmt = $pdo->prepare("
                SELECT ts.*, s.user_id, u.full_name
                FROM task_submissions ts
                LEFT JOIN students s ON ts.student_id = s.id
                LEFT JOIN users u ON s.user_id = u.id
                WHERE ts.id = ?
            ");
            $stmt->execute([$submissionId]);
            $submission = $stmt->fetch();
            
            // Create notification
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, message, type, data)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $submission['user_id'],
                "Tugas Anda telah dinilai: $score",
                'grade',
                json_encode(['submission_id' => $submissionId, 'score' => $score])
            ]);
            
            $success = "Nilai berhasil disimpan untuk " . $submission['full_name'];
        }
    }
}

// Get filter parameters
$filterClass = $_GET['class'] ?? 'all';
$filterStatus = $_GET['status'] ?? 'all';
$searchStudent = sanitize($_GET['search'] ?? '');

// Get teacher's classes
$stmt = $pdo->prepare("
    SELECT DISTINCT k.* 
    FROM academic_schedules ac
    LEFT JOIN kelas k ON ac.kelas_id = k.id
    WHERE ac.teacher_id = ?
    ORDER BY k.tingkat, k.nama
");
$stmt->execute([$teacher['id']]);
$classes = $stmt->fetchAll();

if ($action == 'view_submissions') {
    // Get task details
    $stmt = $pdo->prepare("
        SELECT t.*, k.nama as kelas_nama, mp.nama as mapel_nama
        FROM tasks t
        LEFT JOIN kelas k ON t.kelas_id = k.id
        LEFT JOIN mata_pelajaran mp ON t.mata_pelajaran_id = mp.id
        WHERE t.id = ? AND t.teacher_id = ?
    ");
    $stmt->execute([$taskId, $teacher['id']]);
    $task = $stmt->fetch();
    
    if (!$task) {
        header('Location: tasks.php');
        exit;
    }
    
    // Get submissions
    $where = ["ts.task_id = ?"];
    $params = [$taskId];
    
    if ($filterStatus != 'all') {
        if ($filterStatus == 'submitted') {
            $where[] = "ts.submitted_at IS NOT NULL";
        } elseif ($filterStatus == 'graded') {
            $where[] = "ts.score IS NOT NULL";
        } elseif ($filterStatus == 'ungraded') {
            $where[] = "ts.submitted_at IS NOT NULL AND ts.score IS NULL";
        }
    }
    
    if ($searchStudent) {
        $where[] = "(u.full_name LIKE ? OR s.nis LIKE ?)";
        $params[] = "%$searchStudent%";
        $params[] = "%$searchStudent%";
    }
    
    $whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";
    
    $stmt = $pdo->prepare("
        SELECT ts.*, s.nis, s.kelas_id, u.full_name
        FROM task_submissions ts
        LEFT JOIN students s ON ts.student_id = s.id
        LEFT JOIN users u ON s.user_id = u.id
        $whereClause
        ORDER BY u.full_name ASC
    ");
    $stmt->execute($params);
    $submissions = $stmt->fetchAll();
    
    // Calculate statistics
    $totalSubmissions = count($submissions);
    $submitted = 0;
    $graded = 0;
    $avgScore = 0;
    $totalScore = 0;
    
    foreach ($submissions as $sub) {
        if ($sub['submitted_at']) $submitted++;
        if ($sub['score'] !== null) {
            $graded++;
            $totalScore += $sub['score'];
        }
    }
    
    if ($graded > 0) {
        $avgScore = $totalScore / $graded;
    }
    
    include '../includes/header.php';
    ?>
    
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <a href="tasks.php" class="text-blue-600 hover:text-blue-800 mb-2 inline-block">
                <i class="fas fa-arrow-left mr-2"></i>Kembali
            </a>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($task['title']); ?></h1>
            <p class="text-gray-600">Kelola pengumpulan dan penilaian</p>
        </div>

        <!-- Task Info -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600"><?php echo $totalSubmissions; ?></div>
                    <p class="text-sm text-gray-500">Total Siswa</p>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600"><?php echo $submitted; ?></div>
                    <p class="text-sm text-gray-500">Sudah Dikumpulkan</p>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-yellow-600"><?php echo ($totalSubmissions - $submitted); ?></div>
                    <p class="text-sm text-gray-500">Belum Dikumpulkan</p>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-purple-600"><?php echo number_format($avgScore, 2); ?></div>
                    <p class="text-sm text-gray-500">Rata-rata Nilai</p>
                </div>
            </div>
        </div>

        <!-- Search & Filter -->
        <div class="bg-white rounded-xl shadow p-4 mb-6">
            <form method="GET" class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
                <input type="hidden" name="action" value="view_submissions">
                <input type="hidden" name="task_id" value="<?php echo $taskId; ?>">
                
                <div class="flex-1">
                    <input type="text" name="search" placeholder="Cari nama atau NIS siswa..." 
                           value="<?php echo htmlspecialchars($searchStudent); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $filterStatus == 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="submitted" <?php echo $filterStatus == 'submitted' ? 'selected' : ''; ?>>Sudah Dikumpulkan</option>
                    <option value="ungraded" <?php echo $filterStatus == 'ungraded' ? 'selected' : ''; ?>>Belum Dinilai</option>
                    <option value="graded" <?php echo $filterStatus == 'graded' ? 'selected' : ''; ?>>Sudah Dinilai</option>
                </select>
                
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-search mr-2"></i>Cari
                </button>
            </form>
        </div>

        <?php if (isset($success)): ?>
            <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded">
                <p class="text-sm text-green-700"><?php echo $success; ?></p>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                <p class="text-sm text-red-700"><?php echo $error; ?></p>
            </div>
        <?php endif; ?>

        <!-- Submissions Table -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Siswa</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">NIS</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tgl Pengumpulan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nilai</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($submissions): ?>
                            <?php foreach ($submissions as $sub): 
                                $isLate = $sub['submitted_at'] && strtotime($sub['submitted_at']) > strtotime($task['deadline']);
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($sub['full_name']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600"><?php echo htmlspecialchars($sub['nis']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if (!$sub['submitted_at']): ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            Belum Dikumpulkan
                                        </span>
                                    <?php elseif ($isLate): ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            Terlambat
                                        </span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            Tepat Waktu
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-600">
                                        <?php echo $sub['submitted_at'] ? date('d M Y H:i', strtotime($sub['submitted_at'])) : '-'; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($sub['score'] !== null): ?>
                                        <div class="text-sm font-bold <?php echo $sub['score'] >= 75 ? 'text-green-600' : ($sub['score'] >= 60 ? 'text-yellow-600' : 'text-red-600'); ?>">
                                            <?php echo number_format($sub['score'], 2); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-sm text-gray-500">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <button onclick="openGradingModal(<?php echo $sub['id']; ?>, '<?php echo htmlspecialchars($sub['full_name']); ?>', <?php echo $sub['score'] ?? 'null'; ?>, '<?php echo htmlspecialchars($sub['feedback'] ?? ''); ?>')"
                                            class="text-blue-600 hover:text-blue-800 font-medium text-sm">
                                        <i class="fas fa-edit mr-1"></i>Nilai
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                    Tidak ada data
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Grading Modal -->
    <div id="gradingModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-edit text-blue-500 mr-2"></i>Beri Nilai
                </h2>
            </div>
            
            <form method="POST" action="" class="p-6 space-y-4">
                <input type="hidden" name="submission_id" id="submissionId">
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Siswa</label>
                    <div id="studentName" class="text-gray-800 font-medium"></div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nilai (0-100) *</label>
                    <input type="number" id="scoreInput" name="score" min="0" max="100" step="0.01" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Umpan Balik</label>
                    <textarea name="feedback" id="feedbackInput" rows="4"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                              placeholder="Berikan komentar untuk siswa..."></textarea>
                </div>
                
                <div class="flex space-x-3">
                    <button type="button" onclick="closeGradingModal()"
                            class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" name="submit_grade"
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Simpan Nilai
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openGradingModal(submissionId, studentName, score, feedback) {
        document.getElementById('submissionId').value = submissionId;
        document.getElementById('studentName').textContent = studentName;
        document.getElementById('scoreInput').value = score || '';
        document.getElementById('feedbackInput').value = feedback || '';
        document.getElementById('gradingModal').classList.remove('hidden');
    }
    
    function closeGradingModal() {
        document.getElementById('gradingModal').classList.add('hidden');
    }
    
    // Close modal when clicking outside
    document.getElementById('gradingModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeGradingModal();
        }
    });
    </script>

    <?php
    include '../includes/footer.php';
    
} else {
    // Main task list view
    
    // Get all tasks for this teacher
    $where = ["t.teacher_id = ?"];
    $params = [$teacher['id']];
    
    if ($filterClass != 'all') {
        $where[] = "t.kelas_id = ?";
        $params[] = $filterClass;
    }
    
    if ($filterStatus == 'active') {
        $where[] = "t.deadline >= CURDATE()";
    } elseif ($filterStatus == 'completed') {
        $where[] = "t.deadline < CURDATE()";
    }
    
    $whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";
    
    $stmt = $pdo->prepare("
        SELECT t.*, 
               k.nama as kelas_nama,
               mp.nama as mapel_nama,
               COUNT(ts.id) as total_submissions,
               COUNT(CASE WHEN ts.submitted_at IS NOT NULL THEN 1 END) as submitted_count,
               COUNT(CASE WHEN ts.score IS NOT NULL THEN 1 END) as graded_count,
               AVG(ts.score) as avg_score
        FROM tasks t
        LEFT JOIN kelas k ON t.kelas_id = k.id
        LEFT JOIN mata_pelajaran mp ON t.mata_pelajaran_id = mp.id
        LEFT JOIN task_submissions ts ON t.id = ts.task_id
        $whereClause
        GROUP BY t.id
        ORDER BY t.deadline DESC
    ");
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();
    
    include '../includes/header.php';
    ?>

    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-800">Manajemen Tugas & Nilai</h1>
            <p class="text-gray-600">Kelola semua tugas dan penilaian Anda</p>
        </div>

        <!-- Quick Stats -->
        <?php
        $totalTasks = count($tasks);
        $activeTasks = 0;
        $totalSubmissions = 0;
        $totalGraded = 0;
        
        foreach ($tasks as $t) {
            if (strtotime($t['deadline']) >= time()) $activeTasks++;
            $totalSubmissions += $t['total_submissions'];
            $totalGraded += $t['graded_count'];
        }
        ?>
        
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600"><?php echo $totalTasks; ?></div>
                    <p class="text-sm text-gray-500">Total Tugas</p>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600"><?php echo $activeTasks; ?></div>
                    <p class="text-sm text-gray-500">Tugas Aktif</p>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-yellow-600"><?php echo $totalSubmissions; ?></div>
                    <p class="text-sm text-gray-500">Total Pengumpulan</p>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
                <div class="text-center">
                    <div class="text-2xl font-bold text-purple-600"><?php echo $totalGraded; ?></div>
                    <p class="text-sm text-gray-500">Sudah Dinilai</p>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl shadow p-4 mb-6">
            <form method="GET" class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
                <select name="class" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $filterClass == 'all' ? 'selected' : ''; ?>>Semua Kelas</option>
                    <?php foreach($classes as $class): ?>
                        <option value="<?php echo $class['id']; ?>" <?php echo $filterClass == $class['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['nama']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $filterStatus == 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="active" <?php echo $filterStatus == 'active' ? 'selected' : ''; ?>>Tugas Aktif</option>
                    <option value="completed" <?php echo $filterStatus == 'completed' ? 'selected' : ''; ?>>Tugas Selesai</option>
                </select>
                
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </form>
        </div>

        <!-- Tasks List -->
        <div class="space-y-4">
            <?php if ($tasks): ?>
                <?php foreach ($tasks as $task):
                    $isActive = strtotime($task['deadline']) >= time();
                    $submissionRate = $task['total_submissions'] > 0 ? ($task['submitted_count'] / $task['total_submissions']) * 100 : 0;
                    $gradingRate = $task['submitted_count'] > 0 ? ($task['graded_count'] / $task['submitted_count']) * 100 : 0;
                ?>
                <div class="bg-white rounded-xl shadow p-6 hover:shadow-lg transition-shadow">
                    <div class="flex flex-col md:flex-row md:items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-start mb-4">
                                <div class="h-12 w-12 rounded-lg <?php echo $isActive ? 'bg-blue-100' : 'bg-gray-100'; ?> flex items-center justify-center mr-4">
                                    <i class="fas fa-tasks <?php echo $isActive ? 'text-blue-600' : 'text-gray-400'; ?> text-xl"></i>
                                </div>
                                
                                <div class="flex-1">
                                    <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($task['title']); ?></h3>
                                    <div class="flex items-center text-sm text-gray-600 mt-1">
                                        <span class="mr-4">
                                            <i class="fas fa-book mr-1"></i><?php echo htmlspecialchars($task['mapel_nama']); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-door-open mr-1"></i><?php echo htmlspecialchars($task['kelas_nama']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="text-sm text-gray-600 mb-4">
                                <i class="fas fa-calendar-alt mr-2"></i>
                                Deadline: <span class="<?php echo !$isActive ? 'text-red-600' : ''; ?>">
                                    <?php echo date('d M Y H:i', strtotime($task['deadline'])); ?>
                                </span>
                            </div>
                            
                            <!-- Progress Bars -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                                        <span>Pengumpulan</span>
                                        <span><?php echo $task['submitted_count']; ?>/<?php echo $task['total_submissions']; ?></span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-green-600 h-2 rounded-full transition-all" style="width: <?php echo $submissionRate; ?>%"></div>
                                    </div>
                                </div>
                                
                                <div>
                                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                                        <span>Penilaian</span>
                                        <span><?php echo $task['graded_count']; ?>/<?php echo $task['submitted_count']; ?></span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-blue-600 h-2 rounded-full transition-all" style="width: <?php echo $gradingRate; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Stats -->
                            <div class="flex flex-wrap gap-4 text-sm">
                                <div class="flex items-center">
                                    <span class="text-gray-600">Rata-rata Nilai:</span>
                                    <span class="font-bold ml-2 <?php echo $task['avg_score'] && $task['avg_score'] >= 75 ? 'text-green-600' : ($task['avg_score'] && $task['avg_score'] >= 60 ? 'text-yellow-600' : 'text-gray-500'); ?>">
                                        <?php echo $task['avg_score'] ? number_format($task['avg_score'], 2) : '-'; ?>
                                    </span>
                                </div>
                                
                                <div class="flex items-center">
                                    <span class="text-gray-600">Status:</span>
                                    <span class="ml-2 px-2 py-1 rounded-full text-xs font-medium <?php echo $isActive ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                        <?php echo $isActive ? 'Aktif' : 'Selesai'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-4 md:mt-0 md:ml-4 flex flex-col space-y-2">
                            <a href="?action=view_submissions&task_id=<?php echo $task['id']; ?>" 
                               class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 text-center transition">
                                <i class="fas fa-eye mr-2"></i>Lihat Pengumpulan
                            </a>
                            
                            <a href="tugas.php?edit=<?php echo $task['id']; ?>" 
                               class="px-4 py-2 bg-yellow-600 text-white text-sm rounded-lg hover:bg-yellow-700 text-center transition">
                                <i class="fas fa-edit mr-2"></i>Edit
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow p-12 text-center">
                    <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                    <p class="text-gray-500 text-lg">Tidak ada tugas ditemukan</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php
    include '../includes/footer.php';
}
?>
