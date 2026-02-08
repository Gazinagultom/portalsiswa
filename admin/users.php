<?php
require_once '../config.php';
requireLogin();
checkRole(['admin']);

$pageTitle = "Manajemen Pengguna";
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once '../includes/functions.php';
    
    if ($action == 'create') {
        $username = sanitize($_POST['username']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $full_name = sanitize($_POST['full_name']);
        $role = sanitize($_POST['role']);
        
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->rowCount() > 0) {
            $error = "Username atau email sudah terdaftar";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$username, $email, $password_hash, $full_name, $role])) {
                $userId = $pdo->lastInsertId();
                
                // Create student/teacher record if needed
                if ($role == 'siswa') {
                    $nis = sanitize($_POST['nis']);
                    $stmt = $pdo->prepare("INSERT INTO students (user_id, nis, tahun_ajaran, jenis_kelamin) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$userId, $nis, date('Y') . '/' . (date('Y') + 1), 'L']);
                } elseif ($role == 'guru') {
                    $nip = sanitize($_POST['nip']);
                    $stmt = $pdo->prepare("INSERT INTO teachers (user_id, nip) VALUES (?, ?)");
                    $stmt->execute([$userId, $nip]);
                }
                
                // Log activity
                $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['user_id'], 'create', "Menambahkan user baru: $full_name ($role)"]);
                
                header('Location: users.php?success=User berhasil ditambahkan');
                exit();
            } else {
                $error = "Gagal menambahkan user";
            }
        }
    } elseif ($action == 'edit' && $id) {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $role = sanitize($_POST['role']);
        
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?");
        if ($stmt->execute([$full_name, $email, $role, $id])) {
            // Update password if provided
            if (!empty($_POST['password'])) {
                $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$password_hash, $id]);
            }
            // Update student/teacher data if needed
            if ($role == 'siswa' && isset($_POST['nis'])) {
                $nis = sanitize($_POST['nis']);
                $stmt = $pdo->prepare("UPDATE students SET nis = ? WHERE user_id = ?");
                $stmt->execute([$nis, $id]);
            } elseif ($role == 'guru' && isset($_POST['nip'])) {
                $nip = sanitize($_POST['nip']);
                $stmt = $pdo->prepare("UPDATE teachers SET nip = ? WHERE user_id = ?");
                $stmt->execute([$nip, $id]);
            }
            
            // Log activity
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], 'update', "Mengupdate user: $full_name"]);
            
            header('Location: users.php?success=User berhasil diupdate');
            exit();
        }
    }
}

// Handle GET actions (Delete & Reset Password)
if ($action == 'delete' && $id) {
    // Get user info before deletion for logging
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if ($user) {
        try {
            $pdo->beginTransaction();

            // 1. Get role specific IDs to clean up their relations
            $stmt = $pdo->prepare("SELECT id FROM teachers WHERE user_id = ?");
            $stmt->execute([$id]);
            $teacher = $stmt->fetch();

            $stmt = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
            $stmt->execute([$id]);
            $student = $stmt->fetch();

            // 2. Handle Teacher Dependencies
            if ($teacher) {
                $teacherId = $teacher['id'];
                // Delete schedules
                $pdo->prepare("DELETE FROM academic_schedules WHERE teacher_id = ?")->execute([$teacherId]);
                // Delete materials
                $pdo->prepare("DELETE FROM learning_materials WHERE teacher_id = ?")->execute([$teacherId]);
                // Delete tasks (submissions will cascade delete due to database constraint)
                $pdo->prepare("DELETE FROM tasks WHERE teacher_id = ?")->execute([$teacherId]);
            }

            // 3. Handle Student Dependencies
            if ($student) {
                $studentId = $student['id'];
                // Delete attendance
                $pdo->prepare("DELETE FROM attendances WHERE student_id = ?")->execute([$studentId]);
                // Delete grades
                $pdo->prepare("DELETE FROM grades WHERE student_id = ?")->execute([$studentId]);
                // Delete task submissions
                $pdo->prepare("DELETE FROM task_submissions WHERE student_id = ?")->execute([$studentId]);
            }

            // 4. Handle User Direct Dependencies
            // Delete announcements made by user
            $pdo->prepare("DELETE FROM announcements WHERE author_id = ?")->execute([$id]);
            // Delete notifications for user
            $pdo->prepare("DELETE FROM notifications WHERE user_id = ?")->execute([$id]);
            
            // 5. Delete User (Cascades to teachers/students tables)
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);

            // Log activity
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], 'delete', "Menghapus user: {$user['full_name']}"]);
            
            $pdo->commit();
            header('Location: users.php?success=User berhasil dihapus');
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Gagal menghapus user: " . $e->getMessage();
        }
    }
} elseif ($action == 'reset_password' && $id) {
    $new_password = '123456'; // Default password
    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    if ($stmt->execute([$password_hash, $id])) {
        header('Location: users.php?success=Password berhasil direset ke default');
        exit();
    }
}


include '../includes/header.php';

// Show success/error messages
if (isset($_GET['success'])) {
    echo '<div class="mb-4 bg-green-50 border-l-4 border-green-500 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-700">' . $_GET['success'] . '</p>
                </div>
            </div>
        </div>';
}

if (isset($error)) {
    echo '<div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700">' . $error . '</p>
                </div>
            </div>
        </div>';
}
?>

<?php if ($action == 'create' || ($action == 'edit' && $id)): ?>
    <!-- Form Create/Edit User -->
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-xl font-semibold text-gray-800">
                    <i class="fas fa-user-edit text-blue-500 mr-2"></i>
                    <?php echo $action == 'create' ? 'Tambah User Baru' : 'Edit User'; ?>
                </h2>
            </div>
            
            <div class="p-6">
                <?php
                $userData = [];
                if ($action == 'edit' && $id) {
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$id]);
                    $userData = $stmt->fetch();
                    
                    // Get additional data based on role
                    if ($userData['role'] == 'siswa') {
                        $stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
                        $stmt->execute([$id]);
                        $extraData = $stmt->fetch();
                    } elseif ($userData['role'] == 'guru') {
                        $stmt = $pdo->prepare("SELECT * FROM teachers WHERE user_id = ?");
                        $stmt->execute([$id]);
                        $extraData = $stmt->fetch();
                    }
                }
                ?>
                
                <form method="POST" action="users.php?action=<?php echo $action; ?><?php echo $id ? "&id=$id" : ''; ?>">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                                <input type="text" name="full_name" required 
                                    value="<?php echo $userData['full_name'] ?? ''; ?>"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                                <select name="role" id="roleSelect" required 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Pilih Role</option>
                                    <option value="admin" <?php echo (($userData['role'] ?? '') == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                    <option value="guru" <?php echo (($userData['role'] ?? '') == 'guru') ? 'selected' : ''; ?>>Guru</option>
                                    <option value="siswa" <?php echo (($userData['role'] ?? '') == 'siswa') ? 'selected' : ''; ?>>Siswa</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Username *</label>
                                <input type="text" name="username" required 
                                    value="<?php echo $userData['username'] ?? ''; ?>"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    <?php echo ($action == 'edit') ? 'readonly' : ''; ?>>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                                <input type="email" name="email" required 
                                    value="<?php echo $userData['email'] ?? ''; ?>"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>
                        
                        <?php if ($action == 'create'): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password *</label>
                                <input type="password" name="password" required 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        <?php elseif ($action == 'edit'): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru (Opsional)</label>
                                <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <p class="text-xs text-gray-500 mt-1">Isi hanya jika ingin mereset password user ini.</p>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Additional fields based on role -->
                        <div id="siswaFields" style="display: <?php echo (($userData['role'] ?? '') == 'siswa') ? 'block' : 'none'; ?>;">
                            <div class="border-t pt-4 mt-4">
                                <h3 class="text-lg font-medium mb-3">Data Siswa</h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">NIS *</label>
                                        <input type="text" name="nis" 
                                            value="<?php echo $extraData['nis'] ?? ''; ?>"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                                        <select name="jenis_kelamin" 
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                            <option value="L" <?php echo (($extraData['jenis_kelamin'] ?? '') == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                                            <option value="P" <?php echo (($extraData['jenis_kelamin'] ?? '') == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div id="guruFields" style="display: <?php echo (($userData['role'] ?? '') == 'guru') ? 'block' : 'none'; ?>;">
                            <div class="border-t pt-4 mt-4">
                                <h3 class="text-lg font-medium mb-3">Data Guru</h3>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">NIP *</label>
                                    <input type="text" name="nip" 
                                        value="<?php echo $extraData['nip'] ?? ''; ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-3 pt-4 border-t">
                            <a href="users.php" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                Batal
                            </a>
                            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                <i class="fas fa-save mr-2"></i>
                                <?php echo $action == 'create' ? 'Simpan' : 'Update'; ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    document.getElementById('roleSelect').addEventListener('change', function() {
        const role = this.value;
        
        // Hide all extra fields
        document.getElementById('siswaFields').style.display = 'none';
        document.getElementById('guruFields').style.display = 'none';
        
        // Show relevant fields
        if (role === 'siswa') {
            document.getElementById('siswaFields').style.display = 'block';
        } else if (role === 'guru') {
            document.getElementById('guruFields').style.display = 'block';
        }
    });
    </script>
    
<?php else: ?>
    <!-- User List -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Manajemen Pengguna</h1>
        <a href="users.php?action=create" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
            <i class="fas fa-user-plus mr-2"></i>Tambah User
        </a>
    </div>
    
    <!-- Filters -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-center md:space-x-4 space-y-4 md:space-y-0">
            <div class="flex-1">
                <input type="text" name="search" placeholder="Cari nama atau username..." 
                    value="<?php echo $_GET['search'] ?? ''; ?>"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            
            <div>
                <select name="role" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="">Semua Role</option>
                    <option value="admin" <?php echo ($_GET['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="guru" <?php echo ($_GET['role'] ?? '') == 'guru' ? 'selected' : ''; ?>>Guru</option>
                    <option value="siswa" <?php echo ($_GET['role'] ?? '') == 'siswa' ? 'selected' : ''; ?>>Siswa</option>
                </select>
            </div>
            
            <div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-search mr-2"></i>Cari
                </button>
            </div>
        </form>
    </div>
    
    <!-- Users Table -->
    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Login Terakhir</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php
                    // Build query with filters
                    $where = [];
                    $params = [];
                    
                    if (isset($_GET['search']) && !empty($_GET['search'])) {
                        $where[] = "(u.full_name LIKE ? OR u.username LIKE ?)";
                        $search = "%{$_GET['search']}%";
                        $params[] = $search;
                        $params[] = $search;
                    }
                    
                    if (isset($_GET['role']) && !empty($_GET['role'])) {
                        $where[] = "u.role = ?";
                        $params[] = $_GET['role'];
                    }
                    
                    $whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";
                    
                    $stmt = $pdo->prepare("
                        SELECT u.*, 
                               s.nis,
                               t.nip,
                               CASE 
                                   WHEN s.id IS NOT NULL THEN 'Siswa'
                                   WHEN t.id IS NOT NULL THEN 'Guru'
                                   ELSE 'Admin'
                               END as user_type
                        FROM users u
                        LEFT JOIN students s ON u.id = s.user_id
                        LEFT JOIN teachers t ON u.id = t.user_id
                        $whereClause
                        ORDER BY u.created_at DESC
                    ");
                    
                    $stmt->execute($params);
                    $users = $stmt->fetchAll();
                    
                    if ($users):
                        foreach($users as $user):
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center mr-3">
                                    <span class="text-blue-600 font-semibold">
                                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                    </span>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900"><?php echo $user['full_name']; ?></div>
                                    <div class="text-sm text-gray-500">@<?php echo $user['username']; ?></div>
                                </div>
                            </div>
                        </td>
                        
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-xs font-medium 
                                <?php 
                                    switch($user['role']) {
                                        case 'admin': echo 'bg-red-100 text-red-800'; break;
                                        case 'guru': echo 'bg-green-100 text-green-800'; break;
                                        case 'siswa': echo 'bg-blue-100 text-blue-800'; break;
                                        default: echo 'bg-gray-100 text-gray-800';
                                    }
                                ?>">
                                <?php 
                                    switch($user['role']) {
                                        case 'admin': echo 'Administrator'; break;
                                        case 'guru': echo 'Guru'; break;
                                        case 'siswa': echo 'Siswa'; break;
                                    }
                                ?>
                            </span>
                            <?php if ($user['nis']): ?>
                                <div class="text-xs text-gray-500 mt-1">NIS: <?php echo $user['nis']; ?></div>
                            <?php elseif ($user['nip']): ?>
                                <div class="text-xs text-gray-500 mt-1">NIP: <?php echo $user['nip']; ?></div>
                            <?php endif; ?>
                        </td>
                        
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">
                                <?php echo $user['last_login'] ? date('d M Y', strtotime($user['last_login'])) : 'Belum login'; ?>
                            </div>
                            <div class="text-sm text-gray-500">
                                <?php echo $user['last_login'] ? date('H:i', strtotime($user['last_login'])) : ''; ?>
                            </div>
                        </td>
                        
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                Aktif
                            </span>
                        </td>
                        
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <div class="flex space-x-2">
                                <a href="users.php?action=edit&id=<?php echo $user['id']; ?>" 
                                   class="text-blue-600 hover:text-blue-900">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <a href="users.php?action=reset_password&id=<?php echo $user['id']; ?>" 
                                   onclick="return confirm('Reset password ke default (123456)?')"
                                   class="text-yellow-600 hover:text-yellow-900">
                                    <i class="fas fa-key"></i>
                                </a>
                                
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <?php
                                    $confirmMsg = "Yakin ingin menghapus user ini?";
                                    if ($user['role'] == 'guru') {
                                        $confirmMsg = "PERINGATAN: Menghapus Guru ini akan MENGHAPUS PERMANEN:\\n- Jadwal Mengajar\\n- Materi Pelajaran\\n- Tugas\\n\\nData yang dihapus TIDAK BISA dikembalikan. Yakin ingin melanjutkan?";
                                    } elseif ($user['role'] == 'siswa') {
                                        $confirmMsg = "PERINGATAN: Menghapus Siswa ini akan MENGHAPUS PERMANEN:\\n- Riwayat Absensi\\n- Nilai-nilai\\n- Tugas yang dikumpulkan\\n\\nData yang dihapus TIDAK BISA dikembalikan. Yakin ingin melanjutkan?";
                                    }
                                    ?>
                                    <a href="users.php?action=delete&id=<?php echo $user['id']; ?>" 
                                       onclick="return confirm('<?php echo $confirmMsg; ?>')"
                                       class="text-red-600 hover:text-red-900"
                                       title="Hapus User">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-users text-3xl mb-3 text-gray-300"></i>
                            <p>Tidak ada data user</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>