<?php
require_once 'config.php';

echo "Setting up test data...\n";

try {
    // 1. Setup Kelas
    $stmt = $pdo->prepare("SELECT id FROM kelas WHERE nama = 'X-IPA-1'");
    $stmt->execute();
    $kelas = $stmt->fetch();
    
    if (!$kelas) {
        $stmt = $pdo->prepare("INSERT INTO kelas (nama, tingkat, tahun_ajaran) VALUES ('X-IPA-1', 10, '2025/2026')");
        $stmt->execute();
        $kelasId = $pdo->lastInsertId();
        echo "Created Kelas: X-IPA-1\n";
    } else {
        $kelasId = $kelas['id'];
        echo "Kelas exists: X-IPA-1\n";
    }

    // 2. Setup Mapel
    $stmt = $pdo->prepare("SELECT id FROM mata_pelajaran WHERE nama = 'Matematika'");
    $stmt->execute();
    $mapel = $stmt->fetch();
    
    if (!$mapel) {
        $stmt = $pdo->prepare("INSERT INTO mata_pelajaran (kode, nama, tingkat, semester) VALUES ('MAT10', 'Matematika', 10, 1)");
        $stmt->execute();
        $mapelId = $pdo->lastInsertId();
        echo "Created Mapel: Matematika\n";
    } else {
        $mapelId = $mapel['id'];
        echo "Mapel exists: Matematika\n";
    }

    // 3. Setup Guru User
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'guru_test'");
    $stmt->execute();
    $guruUser = $stmt->fetch();
    
    if (!$guruUser) {
        $passHash = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role) VALUES ('guru_test', 'guru@test.com', ?, 'Pak Guru Test', 'guru')");
        $stmt->execute([$passHash]);
        $guruUserId = $pdo->lastInsertId();
        
        // Link to teachers table
        $stmt = $pdo->prepare("INSERT INTO teachers (user_id, nip, jabatan, status) VALUES (?, '12345678', 'Guru Tetap', 'aktif')");
        $stmt->execute([$guruUserId]);
        $teacherId = $pdo->lastInsertId();
        
        echo "Created User: guru_test\n";
    } else {
        $guruUserId = $guruUser['id'];
        // Get teacher id
        $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
        $stmt->execute([$guruUserId]);
        $teacher = $stmt->fetch();
        $teacherId = $teacher['id'];
        echo "User exists: guru_test\n";
    }

    // 4. Setup Siswa User
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'siswa_test'");
    $stmt->execute();
    $siswaUser = $stmt->fetch();
    
    if (!$siswaUser) {
        $passHash = password_hash('password', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role) VALUES ('siswa_test', 'siswa@test.com', ?, 'Andi Siswa', 'siswa')");
        $stmt->execute([$passHash]);
        $siswaUserId = $pdo->lastInsertId();
        
        // Link to students table
        $stmt = $pdo->prepare("INSERT INTO students (user_id, nis, kelas_id, tahun_ajaran, jenis_kelamin) VALUES (?, '998877', ?, '2025/2026', 'L')");
        $stmt->execute([$siswaUserId, $kelasId]);
        
        echo "Created User: siswa_test\n";
    } else {
        echo "User exists: siswa_test\n";
    }

    // 5. Setup Academic Schedule (Important for teachers to see subjects and students to see materials)
    // Teacher teaches Mapel in Kelas
    $stmt = $pdo->prepare("SELECT id FROM academic_schedules WHERE teacher_id = ? AND kelas_id = ? AND mata_pelajaran_id = ?");
    $stmt->execute([$teacherId, $kelasId, $mapelId]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO academic_schedules (kelas_id, mata_pelajaran_id, teacher_id, day, time_start, time_end, semester, tahun_ajaran) 
                              VALUES (?, ?, ?, 1, '08:00:00', '10:00:00', 1, '2025/2026')");
        $stmt->execute([$kelasId, $mapelId, $teacherId]);
        echo "Created Academic Schedule\n";
    } else {
        echo "Schedule exists\n";
    }

    echo "Data setup completed successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
