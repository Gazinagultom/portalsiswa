<?php
require_once '../config.php';
requireLogin();
checkRole(['guru']);

$pageTitle = "Buat & Kelola Tugas";

// Get teacher data
$stmt = $pdo->prepare("SELECT t.* FROM teachers t WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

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

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_task'])) {
        $title = sanitize($_POST['title']);
        $kelas_id = intval($_POST['kelas_id']);
        $mapel_id = intval($_POST['mapel_id']);
        $description = $_POST['description'];
        $deadline = $_POST['deadline'];
        
        // Handle file upload
        $fileName = null;
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {
            require_once '../includes/functions.php';
            
            $uploadResult = uploadFile($_FILES['attachment'], 'task');
            
            if (isset($uploadResult['error'])) {
                $error = $uploadResult['error'];
            } else {
                $fileName = $uploadResult['filename'];
            }
        }
        
        if (!isset($error)) {
            $stmt = $pdo->prepare("
                INSERT INTO tasks (teacher_id, kelas_id, mata_pelajaran_id, title, description, deadline, attachment)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$teacher['id'], $kelas_id, $mapel_id, $title, $description, $deadline, $fileName])) {
                $taskId = $pdo->lastInsertId();
                
                // Create notification for students
                $stmt = $pdo->prepare("
                    SELECT s.user_id 
                    FROM students s 
                    WHERE s.kelas_id = ?
                ");
                $stmt->execute([$kelas_id]);
                $students = $stmt->fetchAll();
                
                foreach ($students as $student) {
                    $stmt = $pdo->prepare("
                        INSERT INTO notifications (user_id, message, type, data)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $student['user_id'],
                        "Tugas baru: $title",
                        'task',
                        json_encode(['task_id' => $taskId])
                    ]);
                }
                
                // Log activity
                $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'create',
                    "Membuat tugas baru: $title"
                ]);
                
                $success = "Tugas berhasil dibuat dan dikirim ke siswa";
            }
        }
    }
    
    if (isset($_POST['grade_task'])) {
        $submissionId = intval($_POST['submission_id']);
        $score = floatval($_POST['score']);
        $feedback = sanitize($_POST['feedback'] ?? '');
        
        $stmt = $pdo->prepare("
            UPDATE task_submissions 
            SET score = ?, feedback = ?, status = 'dinilai'
            WHERE id = ?
        ");
        
        if ($stmt->execute([$score, $feedback, $submissionId])) {
            // Get submission info for notification
            $stmt = $pdo->prepare("
                SELECT ts.*, u.full_name as student_name
                FROM task_submissions ts
                LEFT JOIN students s ON ts.student_id = s.id
                LEFT JOIN users u ON s.user_id = u.id
                WHERE ts.id = ?
            ");
            $stmt->execute([$submissionId]);
            $submission = $stmt->fetch();
            
            // Create notification for student
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, message, type, data)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $submission['student_id'],
                "Tugas Anda telah dinilai: $score",
                'grade',
                json_encode(['submission_id' => $submissionId, 'score' => $score])
            ]);
            
            $success = "Nilai berhasil disimpan";
        }
    }
    
    if (isset($_POST['delete_task'])) {
        $taskId = intval($_POST['task_id']);
        
        // Check if task belongs to this teacher
        $stmt = $pdo->prepare("SELECT id FROM tasks WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$taskId, $teacher['id']]);
        
        if ($stmt->fetch()) {
            // Delete task submissions first
            $stmt = $pdo->prepare("DELETE FROM task_submissions WHERE task_id = ?");
            $stmt->execute([$taskId]);
            
            // Delete task
            $stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
            if ($stmt->execute([$taskId])) {
                $success = "Tugas berhasil dihapus";
            }
        }
    }
}

// Get filter parameters
$filterClass = $_GET['class'] ?? 'all';
$filterStatus = $_GET['status'] ?? 'active';

// Get teacher's tasks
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
           COUNT(ts.id) as submission_count,
           COUNT(CASE WHEN ts.score IS NOT NULL THEN 1 END) as graded_count
    FROM tasks t
    LEFT JOIN kelas k ON t.kelas_id = k.id
    LEFT JOIN mata_pelajaran mp ON t.mata_pelajaran_id = mp.id
    LEFT JOIN task_submissions ts ON t.id = ts.task_id
    $whereClause
    GROUP BY t.id
    ORDER BY t.deadline ASC
");
$stmt->execute($params);
$tasks = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Buat & Kelola Tugas</h1>
        <p class="text-gray-600">Buat tugas baru dan kelola pengumpulan siswa</p>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo count($tasks); ?></div>
                <p class="text-sm text-gray-500">Total Tugas</p>
            </div>
        </div>
        
        <?php
        $activeTasks = 0;
        $pendingGrading = 0;
        $totalSubmissions = 0;
        
        foreach ($tasks as $task) {
            if (strtotime($task['deadline']) >= time()) {
                $activeTasks++;
            }
            $pendingGrading += ($task['submission_count'] - $task['graded_count']);
            $totalSubmissions += $task['submission_count'];
        }
        ?>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo $activeTasks; ?></div>
                <p class="text-sm text-gray-500">Tugas Aktif</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-yellow-600"><?php echo $pendingGrading; ?></div>
                <p class="text-sm text-gray-500">Perlu Dinilai</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo $totalSubmissions; ?></div>
                <p class="text-sm text-gray-500">Total Pengumpulan</p>
            </div>
        </div>
    </div>

    <!-- Create Task Form -->
    <div class="bg-white rounded-xl shadow mb-6">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-plus-circle text-blue-500 mr-2"></i>Buat Tugas Baru
            </h2>
        </div>
        
        <div class="p-6">
            <?php if (isset($success)): ?>
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-green-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700"><?php echo $success; ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700"><?php echo $error; ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Judul Tugas *</label>
                        <input type="text" name="title" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Contoh: Tugas Matematika - Aljabar">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kelas *</label>
                        <select name="kelas_id" id="kelasSelect" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih Kelas</option>
                            <?php foreach($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo $class['nama']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mata Pelajaran *</label>
                        <select name="mapel_id" id="mapelSelect" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            disabled>
                            <option value="">Pilih Kelas terlebih dahulu</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Batas Waktu *</label>
                        <input type="datetime-local" name="deadline" required
                            min="<?php echo date('Y-m-d\TH:i'); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi Tugas</label>
                    <textarea name="description" id="taskDescription" rows="4"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Jelaskan detail tugas yang harus dikerjakan siswa..."></textarea>
                    <div class="mt-2 flex justify-end">
                        <button type="button" onclick="formatText('bold')" class="px-3 py-1 border rounded text-sm mr-2">
                            <i class="fas fa-bold"></i>
                        </button>
                        <button type="button" onclick="formatText('italic')" class="px-3 py-1 border rounded text-sm mr-2">
                            <i class="fas fa-italic"></i>
                        </button>
                        <button type="button" onclick="formatText('list')" class="px-3 py-1 border rounded text-sm">
                            <i class="fas fa-list-ul"></i>
                        </button>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Lampiran (Opsional)</label>
                    <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg">
                        <div class="space-y-1 text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="flex text-sm text-gray-600">
                                <label for="attachment" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                    <span>Upload file</span>
                                    <input id="attachment" name="attachment" type="file" class="sr-only" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar">
                                </label>
                                <p class="pl-1">atau drag & drop</p>
                            </div>
                            <p class="text-xs text-gray-500">PDF, DOC, PPT, ZIP maksimal 10MB</p>
                            <div id="fileName" class="text-sm text-gray-500 mt-2"></div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end">
                    <button type="submit" name="create_task"
                        class="px-8 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-semibold">
                        <i class="fas fa-paper-plane mr-2"></i>Buat Tugas
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
            <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                    <select name="class" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="all" <?php echo $filterClass == 'all' ? 'selected' : ''; ?>>Semua Kelas</option>
                        <?php foreach($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" 
                                <?php echo $filterClass == $class['id'] ? 'selected' : ''; ?>>
                                <?php echo $class['nama']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="active" <?php echo $filterStatus == 'active' ? 'selected' : ''; ?>>Tugas Aktif</option>
                        <option value="completed" <?php echo $filterStatus == 'completed' ? 'selected' : ''; ?>>Selesai</option>
                        <option value="all" <?php echo $filterStatus == 'all' ? 'selected' : ''; ?>>Semua</option>
                    </select>
                </div>
            </div>
            
            <div class="md:mt-6">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Tasks List -->
    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-tasks text-green-500 mr-2"></i>Daftar Tugas
                <span class="text-sm font-normal text-gray-500 ml-2">
                    (<?php echo count($tasks); ?> tugas)
                </span>
            </h2>
        </div>
        
        <div class="p-6">
            <?php if ($tasks): ?>
                <div class="space-y-4">
                    <?php foreach($tasks as $task): 
                        $isActive = strtotime($task['deadline']) >= time();
                        $submissionRate = $task['submission_count'] > 0 ? ($task['graded_count'] / $task['submission_count']) * 100 : 0;
                    ?>
                    <div class="border rounded-xl p-6 hover:shadow-lg transition-shadow">
                        <div class="flex flex-col md:flex-row md:items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <div class="h-12 w-12 rounded-lg <?php echo $isActive ? 'bg-blue-100' : 'bg-gray-100'; ?> 
                                                flex items-center justify-center mr-4">
                                            <i class="fas fa-tasks <?php echo $isActive ? 'text-blue-600' : 'text-gray-400'; ?> text-xl"></i>
                                        </div>
                                    </div>
                                    
                                    <div class="flex-1">
                                        <div class="flex flex-col md:flex-row md:items-center justify-between">
                                            <div>
                                                <h3 class="font-bold text-lg text-gray-800"><?php echo $task['title']; ?></h3>
                                                <div class="flex items-center text-sm text-gray-600 mt-1">
                                                    <span class="mr-4">
                                                        <i class="fas fa-book mr-1"></i><?php echo $task['mapel_nama']; ?>
                                                    </span>
                                                    <span>
                                                        <i class="fas fa-door-open mr-1"></i><?php echo $task['kelas_nama']; ?>
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-2 md:mt-0">
                                                <span class="px-3 py-1 rounded-full text-xs font-medium 
                                                    <?php echo $isActive ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                    <?php echo $isActive ? 'Aktif' : 'Selesai'; ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-4 text-gray-700">
                                            <?php if ($task['description']): ?>
                                                <p class="mb-3"><?php echo nl2br($task['description']); ?></p>
                                            <?php endif; ?>
                                            
                                            <div class="flex flex-wrap gap-4 text-sm">
                                                <span class="flex items-center">
                                                    <i class="fas fa-calendar-alt mr-2 text-gray-400"></i>
                                                    <span class="<?php echo !$isActive ? 'text-red-600' : ''; ?>">
                                                        Batas: <?php echo date('d M Y H:i', strtotime($task['deadline'])); ?>
                                                    </span>
                                                </span>
                                                
                                                <?php if ($task['attachment']): ?>
                                                    <span class="flex items-center">
                                                        <i class="fas fa-paperclip mr-2 text-gray-400"></i>
                                                        <a href="<?= APP_URL ?>/assets/uploads/tasks/<?php echo $task['attachment']; ?>" 
                                                           class="text-blue-600 hover:text-blue-800">
                                                            Lampiran
                                                        </a>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Submission Stats -->
                                        <div class="mt-6">
                                            <div class="flex justify-between items-center mb-2">
                                                <span class="text-sm font-medium text-gray-700">
                                                    Pengumpulan: <?php echo $task['submission_count']; ?> siswa
                                                </span>
                                                <span class="text-sm text-gray-600">
                                                    Dinilai: <?php echo $task['graded_count']; ?>/<?php echo $task['submission_count']; ?>
                                                </span>
                                            </div>
                                            
                                            <!-- Progress Bar -->
                                            <div class="w-full bg-gray-200 rounded-full h-2 mb-4">
                                                <div class="bg-blue-600 h-2 rounded-full transition-all" 
                                                     style="width: <?php echo $submissionRate; ?>%"></div>
                                            </div>
                                        </div>
                                        
                                        <!-- Action Buttons -->
                                        <div class="mt-6 flex flex-wrap gap-3">
                                            <a href="?view=submissions&task_id=<?php echo $task['id']; ?>" 
                                               class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition">
                                                <i class="fas fa-eye mr-2"></i>Lihat Pengumpulan
                                            </a>
                                            
                                            <a href="?edit=<?php echo $task['id']; ?>" 
                                               class="px-4 py-2 bg-yellow-600 text-white text-sm rounded-lg hover:bg-yellow-700 transition">
                                                <i class="fas fa-edit mr-2"></i>Edit
                                            </a>
                                            
                                            <form method="POST" action="" style="display: inline;"
                                                  onsubmit="return confirm('Hapus tugas ini? Semua pengumpulan akan dihapus!');">
                                                <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                                                <button type="submit" name="delete_task" 
                                                        class="px-4 py-2 bg-red-600 text-white text-sm rounded-lg hover:bg-red-700 transition">
                                                    <i class="fas fa-trash mr-2"></i>Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                    <p class="text-gray-500 text-lg">Belum ada tugas. Buat tugas baru untuk memulai.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Load mata pelajaran when class is selected
document.getElementById('kelasSelect').addEventListener('change', function() {
    const kelasId = this.value;
    const mapelSelect = document.getElementById('mapelSelect');
    
    if (kelasId) {
        fetch(`../api/get_mapel_by_class.php?kelas_id=${kelasId}`)
            .then(response => response.json())
            .then(data => {
                mapelSelect.innerHTML = '<option value="">Pilih Mata Pelajaran</option>';
                data.forEach(mapel => {
                    mapelSelect.innerHTML += `<option value="${mapel.id}">${mapel.nama}</option>`;
                });
                mapelSelect.disabled = false;
            });
    } else {
        mapelSelect.innerHTML = '<option value="">Pilih Kelas terlebih dahulu</option>';
        mapelSelect.disabled = true;
    }
});

// File upload handler
document.getElementById('attachment').addEventListener('change', function() {
    const fileName = this.files[0]?.name || '';
    document.getElementById('fileName').textContent = fileName ? 'File: ' + fileName : '';
});

// Text formatting
function formatText(type) {
    const textarea = document.getElementById('taskDescription');
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    const selectedText = text.substring(start, end);
    
    let formattedText = selectedText;
    
    switch(type) {
        case 'bold':
            formattedText = '**' + selectedText + '**';
            break;
        case 'italic':
            formattedText = '*' + selectedText + '*';
            break;
        case 'list':
            formattedText = '\n• ' + selectedText;
            break;
    }
    
    textarea.value = text.substring(0, start) + formattedText + text.substring(end);
    textarea.focus();
}
</script>

<?php include '../includes/footer.php'; ?>
