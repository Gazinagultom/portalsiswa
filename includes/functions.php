<?php
// Fungsi Autentikasi
function login($username, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['avatar'] = $user['avatar'];
        
        // Update last login
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
        
        return true;
    }
    return false;
}

// Fungsi Dashboard
function getDashboardStats($userId, $role) {
    global $pdo;
    $stats = [];
    
    switch($role) {
        case 'siswa':
            $stmt = $pdo->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM tasks WHERE deadline >= CURDATE()) as tugas_aktif,
                    (SELECT COUNT(*) FROM attendances WHERE student_id = ? AND MONTH(date) = MONTH(CURDATE())) as presensi_bulan,
                    (SELECT AVG(nilai_akhir) FROM grades WHERE student_id = ?) as rata_nilai
            ");
            $stmt->execute([$userId, $userId]);
            $stats = $stmt->fetch();
            break;
            
        case 'guru':
            $stmt = $pdo->prepare("
                SELECT 
                    (SELECT COUNT(*) FROM tasks WHERE teacher_id = ?) as total_tugas,
                    (SELECT COUNT(*) FROM task_submissions WHERE score IS NULL) as tugas_perlu_dinilai,
                    (SELECT COUNT(DISTINCT kelas_id) FROM academic_schedules WHERE teacher_id = ?) as jumlah_kelas
            ");
            $stmt->execute([$userId, $userId]);
            $stats = $stmt->fetch();
            break;
            
        case 'admin':
            $stats = [
                'total_siswa' => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
                'total_guru' => $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn(),
                'pengumuman_aktif' => $pdo->query("SELECT COUNT(*) FROM announcements WHERE publish_date <= NOW()")->fetchColumn(),
            ];
            break;
    }
    
    return $stats;
}

// Fungsi Pengumuman
function getAnnouncements($limit = 5, $category = null) {
    global $pdo;
    
    $sql = "SELECT a.*, u.full_name as author_name 
            FROM announcements a 
            LEFT JOIN users u ON a.author_id = u.id 
            WHERE a.publish_date <= NOW()";
    
    if ($category) {
        $sql .= " AND a.category = ?";
        $params = [$category];
    } else {
        $params = [];
    }
    
    $sql .= " ORDER BY a.is_pinned DESC, a.publish_date DESC LIMIT " . intval($limit);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Fungsi Upload File
function uploadFile($file, $type = 'avatar') {
    $allowedTypes = [
        'avatar' => ['jpg', 'jpeg', 'png', 'gif'],
        'material' => ['pdf', 'doc', 'docx', 'ppt', 'pptx'],
        'task' => ['pdf', 'doc', 'docx', 'zip', 'rar']
    ];
    
    $maxSize = [
        'avatar' => 2 * 1024 * 1024, // 2MB
        'material' => 10 * 1024 * 1024, // 10MB
        'task' => 5 * 1024 * 1024 // 5MB
    ];
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($extension, $allowedTypes[$type])) {
        return ['error' => 'Format file tidak diizinkan'];
    }
    
    if ($file['size'] > $maxSize[$type]) {
        return ['error' => 'Ukuran file terlalu besar'];
    }
    
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $uploadPath = UPLOAD_PATH . $type . 's/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['error' => 'Gagal mengupload file'];
}

// Fungsi Notifikasi
function addNotification($userId, $message, $type = 'info') {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, is_read) VALUES (?, ?, ?, 0)");
    return $stmt->execute([$userId, $message, $type]);
}

// Fungsi Format Bytes
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

// Fungsi Activity Logging
function logActivity($userId, $action, $description = '') {
    global $pdo;
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$userId, $action, $description, $ip, $userAgent]);
    } catch (Exception $e) {
        return false;
    }
}

// Fungsi Backup Database (PHP Implementation)
function createDatabaseBackup() {
    global $pdo;
    
    // Create backup directory if not exists
    $backupDir = dirname(__DIR__) . '/assets/backups';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    // Generate backup filename
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $backupFile = $backupDir . '/' . $filename;
    
    try {
        $handle = fopen($backupFile, 'w+');
        
        // Write SQL header
        fwrite($handle, "-- Database Backup: " . DB_NAME . "\n");
        fwrite($handle, "-- Backup Date: " . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");
        
        // Get all tables
        $tables = [];
        $result = $pdo->query("SHOW TABLES");
        while ($row = $result->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }
        
        // Loop through tables
        foreach ($tables as $table) {
            // Drop table
            fwrite($handle, "DROP TABLE IF EXISTS `$table`;\n");
            
            // Create table
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
            fwrite($handle, $create['Create Table'] . ";\n\n");
            
            // Insert data
            $rows = $pdo->query("SELECT * FROM `$table`");
            while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                
                // Prepare values
                $values = array_map(function($value) use ($pdo) {
                    if ($value === null) return 'NULL';
                    return $pdo->quote($value);
                }, array_values($row));
                
                fwrite($handle, "INSERT INTO `$table` VALUES(" . implode(', ', $values) . ");\n");
            }
            fwrite($handle, "\n");
        }
        
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);
        
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $backupFile
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}
?>