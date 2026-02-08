<?php
require_once '../../config.php';
requireLogin();
checkRole(['siswa']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Get student data
$stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    echo json_encode(['error' => 'Data siswa tidak ditemukan']);
    exit();
}

$taskId = $_POST['task_id'] ?? null;
$isEdit = $_POST['is_edit'] ?? '0';
$note = $_POST['note'] ?? '';

if (!$taskId) {
    echo json_encode(['error' => 'ID tugas tidak valid']);
    exit();
}

// Check if task exists and deadline not passed
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND kelas_id = ?");
$stmt->execute([$taskId, $student['kelas_id']]);
$task = $stmt->fetch();

if (!$task) {
    echo json_encode(['error' => 'Tugas tidak ditemukan']);
    exit();
}

// Check deadline
if (strtotime($task['deadline']) < time()) {
    echo json_encode(['error' => 'Batas waktu pengumpulan telah lewat']);
    exit();
}

// Handle file upload
$fileName = null;
if (isset($_FILES['task_file']) && $_FILES['task_file']['error'] == 0) {
    require_once '../../includes/functions.php';
    
    $uploadResult = uploadFile($_FILES['task_file'], 'task');
    
    if (isset($uploadResult['error'])) {
        echo json_encode(['error' => $uploadResult['error']]);
        exit();
    }
    
    $fileName = $uploadResult['filename'];
}

try {
    $pdo->beginTransaction();
    
    if ($isEdit == '1') {
        // Update existing submission
        if ($fileName) {
            // Delete old file if exists
            $stmt = $pdo->prepare("SELECT submission_file FROM task_submissions WHERE task_id = ? AND student_id = ?");
            $stmt->execute([$taskId, $student['id']]);
            $oldSubmission = $stmt->fetch();
            
            if ($oldSubmission && $oldSubmission['submission_file']) {
                $oldFilePath = UPLOAD_PATH . 'tasks/' . $oldSubmission['submission_file'];
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }
            
            $stmt = $pdo->prepare("
                UPDATE task_submissions 
                SET submission_file = ?, submitted_at = NOW(), status = 'terkirim'
                WHERE task_id = ? AND student_id = ?
            ");
            $stmt->execute([$fileName, $taskId, $student['id']]);
        } else {
            $stmt = $pdo->prepare("
                UPDATE task_submissions 
                SET submitted_at = NOW(), status = 'terkirim'
                WHERE task_id = ? AND student_id = ?
            ");
            $stmt->execute([$taskId, $student['id']]);
        }
    } else {
        // Insert new submission
        $stmt = $pdo->prepare("
            INSERT INTO task_submissions (task_id, student_id, submission_file, submitted_at, status) 
            VALUES (?, ?, ?, NOW(), 'terkirim')
        ");
        $stmt->execute([$taskId, $student['id'], $fileName]);
    }
    
    // Log activity
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'],
        'create',
        "Mengumpulkan tugas: " . $task['title']
    ]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Tugas berhasil dikumpulkan']);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['error' => 'Gagal mengumpulkan tugas: ' . $e->getMessage()]);
}
?>
