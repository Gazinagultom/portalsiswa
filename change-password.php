<?php
require_once 'config.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

$currentPassword = $input['current_password'] ?? '';
$newPassword = $input['new_password'] ?? '';

if (empty($currentPassword) || empty($newPassword)) {
    echo json_encode(['error' => 'Data tidak lengkap']);
    exit();
}

if (strlen($newPassword) < 6) {
    echo json_encode(['error' => 'Password baru minimal 6 karakter']);
    exit();
}

// Verify current password
$stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
    echo json_encode(['error' => 'Password saat ini salah']);
    exit();
}

// Update password
$newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
if ($stmt->execute([$newPasswordHash, $_SESSION['user_id']])) {
    // Log activity
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], 'update', 'Mengubah password akun']);
    
    echo json_encode(['success' => true, 'message' => 'Password berhasil diubah']);
} else {
    echo json_encode(['error' => 'Gagal mengubah password']);
}
?>