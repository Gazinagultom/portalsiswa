<?php
require_once '../config.php';
requireLogin();
checkRole(['siswa']);

$pageTitle = "Tugas & Pengumpulan";

// Get student data
$stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Get filter parameters
$status = $_GET['status'] ?? 'all';
$deadline = $_GET['deadline'] ?? 'all';

// Build query
$where = ["t.kelas_id = ?"];
$params = [$student['kelas_id']];

if ($status != 'all') {
    if ($status == 'submitted') {
        $where[] = "ts.student_id IS NOT NULL";
    } elseif ($status == 'not_submitted') {
        $where[] = "ts.student_id IS NULL";
    } elseif ($status == 'graded') {
        $where[] = "ts.score IS NOT NULL";
    }
}

if ($deadline != 'all') {
    if ($deadline == 'today') {
        $where[] = "DATE(t.deadline) = CURDATE()";
    } elseif ($deadline == 'week') {
        $where[] = "t.deadline BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
    } elseif ($deadline == 'overdue') {
        $where[] = "t.deadline < CURDATE()";
    }
}

$whereClause = implode(" AND ", $where);

// Get tasks
$stmt = $pdo->prepare("
    SELECT t.*, 
           mp.nama as mapel_nama,
           u.full_name as guru_nama,
           ts.id as submission_id,
           ts.submitted_at,
           ts.score,
           ts.status as submission_status,
           ts.feedback
    FROM tasks t
    LEFT JOIN mata_pelajaran mp ON t.mata_pelajaran_id = mp.id
    LEFT JOIN teachers tr ON t.teacher_id = tr.id
    LEFT JOIN users u ON tr.user_id = u.id
    LEFT JOIN task_submissions ts ON t.id = ts.task_id AND ts.student_id = ?
    WHERE $whereClause
    ORDER BY t.deadline ASC
");
$params = array_merge([$student['id']], $params);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Tugas & Pengumpulan</h1>
    
    <div class="flex space-x-2">
        <button onclick="showSubmitModal()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
            <i class="fas fa-upload mr-2"></i>Kumpulkan Tugas
        </button>
    </div>
</div>

<!-- Stats Overview -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
        <div class="flex items-center">
            <div class="p-3 bg-blue-100 rounded-lg mr-4">
                <i class="fas fa-tasks text-blue-600 text-xl"></i>
            </div>
            <div>
                <?php 
                $totalTasks = count(array_filter($tasks, function($t) { return true; }));
                ?>
                <p class="text-sm text-gray-500">Total Tugas</p>
                <p class="text-2xl font-bold"><?php echo $totalTasks; ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
        <div class="flex items-center">
            <div class="p-3 bg-green-100 rounded-lg mr-4">
                <i class="fas fa-check-circle text-green-600 text-xl"></i>
            </div>
            <div>
                <?php 
                $submitted = count(array_filter($tasks, function($t) { return $t['submitted_at'] != null; }));
                ?>
                <p class="text-sm text-gray-500">Terkumpul</p>
                <p class="text-2xl font-bold"><?php echo $submitted; ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
        <div class="flex items-center">
            <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                <i class="fas fa-clock text-yellow-600 text-xl"></i>
            </div>
            <div>
                <?php 
                $pending = count(array_filter($tasks, function($t) { 
                    return $t['submitted_at'] == null && strtotime($t['deadline']) > time(); 
                }));
                ?>
                <p class="text-sm text-gray-500">Belum Dikumpulkan</p>
                <p class="text-2xl font-bold"><?php echo $pending; ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl p-5 shadow border-l-4 border-red-500">
        <div class="flex items-center">
            <div class="p-3 bg-red-100 rounded-lg mr-4">
                <i class="fas fa-exclamation-circle text-red-600 text-xl"></i>
            </div>
            <div>
                <?php 
                $overdue = count(array_filter($tasks, function($t) { 
                    return $t['submitted_at'] == null && strtotime($t['deadline']) < time(); 
                }));
                ?>
                <p class="text-sm text-gray-500">Terlambat</p>
                <p class="text-2xl font-bold"><?php echo $overdue; ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow p-4 mb-6">
    <form method="GET" class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg">
                <option value="all" <?php echo $status == 'all' ? 'selected' : ''; ?>>Semua Status</option>
                <option value="submitted" <?php echo $status == 'submitted' ? 'selected' : ''; ?>>Sudah Dikumpulkan</option>
                <option value="not_submitted" <?php echo $status == 'not_submitted' ? 'selected' : ''; ?>>Belum Dikumpulkan</option>
                <option value="graded" <?php echo $status == 'graded' ? 'selected' : ''; ?>>Sudah Dinilai</option>
            </select>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Batas Waktu</label>
            <select name="deadline" class="px-4 py-2 border border-gray-300 rounded-lg">
                <option value="all" <?php echo $deadline == 'all' ? 'selected' : ''; ?>>Semua</option>
                <option value="today" <?php echo $deadline == 'today' ? 'selected' : ''; ?>>Hari Ini</option>
                <option value="week" <?php echo $deadline == 'week' ? 'selected' : ''; ?>>Minggu Ini</option>
                <option value="overdue" <?php echo $deadline == 'overdue' ? 'selected' : ''; ?>>Terlambat</option>
            </select>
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
            <i class="fas fa-list-ul text-blue-500 mr-2"></i>Daftar Tugas
        </h2>
    </div>
    
    <div class="divide-y divide-gray-200">
        <?php if ($tasks): ?>
            <?php foreach($tasks as $task): 
                $isOverdue = strtotime($task['deadline']) < time() && !$task['submitted_at'];
                $isSubmitted = $task['submitted_at'] != null;
                $isGraded = $task['score'] != null;
            ?>
            <div class="p-6 hover:bg-gray-50">
                <div class="flex flex-col md:flex-row md:items-start justify-between">
                    <div class="flex-1">
                        <div class="flex items-start">
                            <div class="flex-shrink-0 mt-1">
                                <div class="h-10 w-10 rounded-lg 
                                    <?php 
                                        if ($isOverdue) echo 'bg-red-100 text-red-600';
                                        elseif ($isSubmitted && $isGraded) echo 'bg-green-100 text-green-600';
                                        elseif ($isSubmitted) echo 'bg-blue-100 text-blue-600';
                                        else echo 'bg-yellow-100 text-yellow-600';
                                    ?> 
                                    flex items-center justify-center">
                                    <i class="fas fa-<?php 
                                        if ($isOverdue) echo 'exclamation-triangle';
                                        elseif ($isSubmitted && $isGraded) echo 'check-circle';
                                        elseif ($isSubmitted) echo 'paper-plane';
                                        else echo 'clock';
                                    ?>"></i>
                                </div>
                            </div>
                            
                            <div class="ml-4 flex-1">
                                <div class="flex flex-col md:flex-row md:items-center justify-between">
                                    <h3 class="text-lg font-semibold text-gray-800"><?php echo $task['title']; ?></h3>
                                    
                                    <div class="flex items-center space-x-2 mt-2 md:mt-0">
                                        <?php if ($isOverdue): ?>
                                            <span class="px-3 py-1 bg-red-100 text-red-800 text-xs rounded-full">
                                                <i class="fas fa-exclamation-circle mr-1"></i>Terlambat
                                            </span>
                                        <?php elseif ($isSubmitted && $isGraded): ?>
                                            <span class="px-3 py-1 bg-green-100 text-green-800 text-xs rounded-full">
                                                <i class="fas fa-check-circle mr-1"></i>Dinilai: <?php echo $task['score']; ?>
                                            </span>
                                        <?php elseif ($isSubmitted): ?>
                                            <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">
                                                <i class="fas fa-paper-plane mr-1"></i>Terkirim
                                            </span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 bg-yellow-100 text-yellow-800 text-xs rounded-full">
                                                <i class="fas fa-clock mr-1"></i>Belum Dikumpulkan
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="mt-2 text-sm text-gray-600">
                                    <div class="flex flex-wrap gap-4">
                                        <span class="flex items-center">
                                            <i class="fas fa-book mr-2 text-gray-400"></i>
                                            <?php echo $task['mapel_nama']; ?>
                                        </span>
                                        
                                        <span class="flex items-center">
                                            <i class="fas fa-user mr-2 text-gray-400"></i>
                                            <?php echo $task['guru_nama']; ?>
                                        </span>
                                        
                                        <span class="flex items-center <?php echo $isOverdue ? 'text-red-600' : ''; ?>">
                                            <i class="fas fa-calendar-alt mr-2"></i>
                                            Batas: <?php echo date('d M Y H:i', strtotime($task['deadline'])); ?>
                                        </span>
                                    </div>
                                    
                                    <?php if ($task['description']): ?>
                                        <div class="mt-3 text-gray-700">
                                            <?php echo nl2br($task['description']); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($task['attachment']): ?>
                                        <div class="mt-3">
                                            <a href="<?= APP_URL ?>/assets/uploads/tasks/<?php echo $task['attachment']; ?>" 
                                               class="inline-flex items-center text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-paperclip mr-2"></i>
                                                Lampiran: <?php echo $task['attachment']; ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($task['submitted_at']): ?>
                                        <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                                            <div class="flex justify-between items-center">
                                                <div>
                                                    <span class="font-medium">Dikumpulkan:</span>
                                                    <span class="text-gray-600 ml-2">
                                                        <?php echo date('d M Y H:i', strtotime($task['submitted_at'])); ?>
                                                    </span>
                                                    
                                                    <?php if ($task['submission_file']): ?>
                                                        <div class="mt-1">
                                                            <a href="<?= APP_URL ?>/assets/uploads/tasks/<?php echo $task['submission_file']; ?>" 
                                                               class="text-sm text-blue-600 hover:text-blue-800">
                                                                <i class="fas fa-download mr-1"></i>
                                                                <?php echo $task['submission_file']; ?>
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <?php if ($task['score'] !== null): ?>
                                                    <div class="text-right">
                                                        <div class="text-lg font-bold <?php echo $task['score'] >= 75 ? 'text-green-600' : 'text-red-600'; ?>">
                                                            Nilai: <?php echo $task['score']; ?>
                                                        </div>
                                                        <?php if ($task['feedback']): ?>
                                                            <div class="text-sm text-gray-600">Feedback: <?php echo $task['feedback']; ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 md:mt-0 md:ml-4">
                        <?php if (!$isSubmitted && !$isOverdue): ?>
                            <button onclick="showSubmitModal(<?php echo $task['id']; ?>, '<?php echo addslashes($task['title']); ?>')" 
                                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                <i class="fas fa-upload mr-2"></i>Kumpulkan
                            </button>
                        <?php elseif ($isSubmitted && !$isOverdue && !$isGraded): ?>
                            <button onclick="showSubmitModal(<?php echo $task['id']; ?>, '<?php echo addslashes($task['title']); ?>', true)" 
                                    class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700">
                                <i class="fas fa-edit mr-2"></i>Edit
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="p-12 text-center text-gray-500">
                <i class="fas fa-tasks text-4xl mb-4 text-gray-300"></i>
                <p class="text-lg">Tidak ada tugas</p>
                <p class="text-sm mt-2">Semua tugas sudah dikumpulkan atau belum ada tugas yang diberikan</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Submission Modal -->
<div id="submitModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl">
            <div class="px-6 py-4 border-b">
                <h3 class="text-lg font-semibold text-gray-800" id="modalTitle">Kumpulkan Tugas</h3>
            </div>
            
            <form id="submitForm" method="POST" action="submit-task.php" enctype="multipart/form-data" class="p-6">
                <input type="hidden" id="taskId" name="task_id">
                <input type="hidden" id="isEdit" name="is_edit" value="0">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Judul Tugas</label>
                        <input type="text" id="taskTitle" readonly 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">File Tugas *</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg">
                            <div class="space-y-1 text-center">
                                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="flex text-sm text-gray-600">
                                    <label for="taskFile" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                        <span>Upload file</span>
                                        <input id="taskFile" name="task_file" type="file" class="sr-only" accept=".pdf,.doc,.docx,.zip,.rar">
                                    </label>
                                    <p class="pl-1">atau drag & drop</p>
                                </div>
                                <p class="text-xs text-gray-500">PDF, DOC, ZIP maksimal 5MB</p>
                                <div id="fileName" class="text-sm text-gray-500 mt-2"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catatan (Opsional)</label>
                        <textarea id="taskNote" name="note" rows="3" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Tambahkan catatan atau penjelasan..."></textarea>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6 pt-4 border-t">
                    <button type="button" onclick="hideSubmitModal()" 
                            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-paper-plane mr-2"></i>Kirim Tugas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentTaskId = null;

function showSubmitModal(taskId = null, taskTitle = '', isEdit = false) {
    const modal = document.getElementById('submitModal');
    const modalTitle = document.getElementById('modalTitle');
    const taskTitleInput = document.getElementById('taskTitle');
    const taskIdInput = document.getElementById('taskId');
    const isEditInput = document.getElementById('isEdit');
    
    if (taskId) {
        currentTaskId = taskId;
        taskIdInput.value = taskId;
        taskTitleInput.value = taskTitle;
        isEditInput.value = isEdit ? '1' : '0';
        modalTitle.textContent = isEdit ? 'Edit Pengumpulan Tugas' : 'Kumpulkan Tugas';
    } else {
        currentTaskId = null;
        taskIdInput.value = '';
        taskTitleInput.value = '';
        isEditInput.value = '0';
        modalTitle.textContent = 'Kumpulkan Tugas';
    }
    
    // Reset form
    document.getElementById('taskFile').value = '';
    document.getElementById('fileName').textContent = '';
    document.getElementById('taskNote').value = '';
    
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function hideSubmitModal() {
    const modal = document.getElementById('submitModal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
}

// File input change handler
document.getElementById('taskFile').addEventListener('change', function(e) {
    const fileName = this.files[0]?.name || 'Belum ada file dipilih';
    document.getElementById('fileName').textContent = fileName;
});

// Form submission
document.getElementById('submitForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const fileInput = document.getElementById('taskFile');
    const file = fileInput.files[0];
    
    if (!file && document.getElementById('isEdit').value === '0') {
        alert('Silakan pilih file untuk dikumpulkan');
        return;
    }
    
    // Validate file size (max 5MB)
    if (file && file.size > 5 * 1024 * 1024) {
        alert('Ukuran file maksimal 5MB');
        return;
    }
    
    // Validate file type
    const allowedTypes = ['.pdf', '.doc', '.docx', '.zip', '.rar'];
    if (file) {
        const fileType = '.' + file.name.split('.').pop().toLowerCase();
        if (!allowedTypes.includes(fileType)) {
            alert('Format file tidak diizinkan. Gunakan PDF, DOC, DOCX, ZIP, atau RAR');
            return;
        }
    }
    
    // Submit form
    const formData = new FormData(this);
    
    // Show loading
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Mengirim...';
    submitBtn.disabled = true;
    
    fetch('actions/submit_task.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Tugas berhasil dikumpulkan!');
            hideSubmitModal();
            location.reload();
        } else {
            alert('Error: ' + data.error);
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        alert('Terjadi kesalahan: ' + error);
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    });
});
</script>

<?php include '../includes/footer.php'; ?>