<?php
require_once '../config.php';
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['kelas_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing kelas_id']);
    exit;
}

$kelas_id = intval($_GET['kelas_id']);
$user_id = $_SESSION['user_id'];

// Get teacher ID
$stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
$stmt->execute([$user_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    http_response_code(403);
    echo json_encode(['error' => 'Not a teacher']);
    exit;
}

// Get subjects for this teacher in this class
try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT m.id, m.nama 
        FROM academic_schedules s
        JOIN mata_pelajaran m ON s.mata_pelajaran_id = m.id
        WHERE s.teacher_id = ? AND s.kelas_id = ?
        ORDER BY m.nama
    ");
    $stmt->execute([$teacher['id'], $kelas_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($subjects);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
