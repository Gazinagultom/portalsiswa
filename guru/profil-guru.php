<?php
require_once '../config.php';
requireLogin();
checkRole(['guru']);

$pageTitle = "Profil Guru";

// Get teacher data
$stmt = $pdo->prepare("
    SELECT t.*, u.* 
    FROM teachers t
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullName = sanitize($_POST['full_name']);
    
    $stmt = $pdo->prepare("
        UPDATE users SET full_name = ? WHERE id = ?
    ");
    $stmt->execute([$fullName, $_SESSION['user_id']]);
    
    $success = "Profil berhasil diperbarui";
    
    // Refresh data
    $stmt = $pdo->prepare("
        SELECT t.*, u.* 
        FROM teachers t
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $teacher = $stmt->fetch();
}

// Handle avatar upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_avatar'])) {
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        require_once '../includes/functions.php';
        
        $uploadResult = uploadFile($_FILES['avatar'], 'avatar');
        
        if (isset($uploadResult['error'])) {
            $error = $uploadResult['error'];
        } else {
            // Delete old avatar if exists
            if ($teacher['avatar'] && file_exists("../assets/uploads/avatars/" . $teacher['avatar'])) {
                unlink("../assets/uploads/avatars/" . $teacher['avatar']);
            }
            
            $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->execute([$uploadResult['filename'], $_SESSION['user_id']]);
            
            $success = "Foto profil berhasil diperbarui";
            
            // Refresh data
            $stmt = $pdo->prepare("
                SELECT t.*, u.* 
                FROM teachers t
                LEFT JOIN users u ON t.user_id = u.id
                WHERE t.user_id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $teacher = $stmt->fetch();
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Verify current password
    if (!password_verify($currentPassword, $teacher['password'])) {
        $errorPassword = "Password saat ini tidak sesuai";
    } elseif ($newPassword !== $confirmPassword) {
        $errorPassword = "Password baru tidak cocok";
    } elseif (strlen($newPassword) < 6) {
        $errorPassword = "Password minimal 6 karakter";
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashedPassword, $_SESSION['user_id']]);
        
        $successPassword = "Password berhasil diubah";
    }
}

// Get teaching statistics
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT ac.kelas_id) as total_classes,
           COUNT(DISTINCT ac.mata_pelajaran_id) as total_subjects,
           COUNT(DISTINCT s.id) as total_students
    FROM academic_schedules ac
    LEFT JOIN students s ON ac.kelas_id = s.kelas_id
    WHERE ac.teacher_id = ?
");
$stmt->execute([$teacher['id']]);
$stats = $stmt->fetch();

// Get classes assigned
$stmt = $pdo->prepare("
    SELECT DISTINCT k.id, k.nama, k.tingkat, COUNT(s.id) as jumlah_siswa
    FROM academic_schedules ac
    LEFT JOIN kelas k ON ac.kelas_id = k.id
    LEFT JOIN students s ON k.id = s.kelas_id
    WHERE ac.teacher_id = ?
    GROUP BY k.id, k.nama, k.tingkat
");
$stmt->execute([$teacher['id']]);
$classes = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Profil Saya</h1>
        <p class="text-gray-600">Kelola informasi pribadi dan pengaturan akun</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Profile Card -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <div class="px-6 py-8 text-center bg-gradient-to-b from-blue-500 to-blue-600">
                    <div class="relative inline-block mb-4">
                        <img src="<?php echo $teacher['avatar'] ? APP_URL . '/assets/uploads/avatars/' . htmlspecialchars($teacher['avatar']) : 'https://via.placeholder.com/120'; ?>" 
                             alt="<?php echo htmlspecialchars($teacher['full_name']); ?>"
                             class="w-32 h-32 rounded-full border-4 border-white object-cover">
                    </div>
                    <h2 class="text-2xl font-bold text-white"><?php echo htmlspecialchars($teacher['full_name']); ?></h2>
                    <p class="text-blue-100 mt-1">Guru</p>
                </div>
                
                <div class="p-6 space-y-4 border-t">
                    <div>
                        <p class="text-xs text-gray-500 uppercase tracking-wide">Email</p>
                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($teacher['email']); ?></p>
                    </div>
                    
                    <div class="pt-4 border-t">
                        <button onclick="document.getElementById('avatarForm').style.display = 'block'"
                                class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">
                            <i class="fas fa-camera mr-2"></i>Ubah Foto
                        </button>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="mt-6 bg-white rounded-xl shadow p-6 space-y-4">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-chart-bar text-purple-500 mr-2"></i>Statistik
                </h3>
                
                <div class="text-center py-2 border-b">
                    <div class="text-2xl font-bold text-blue-600"><?php echo $stats['total_classes'] ?? 0; ?></div>
                    <p class="text-xs text-gray-500">Kelas yang Diampu</p>
                </div>
                
                <div class="text-center py-2 border-b">
                    <div class="text-2xl font-bold text-green-600"><?php echo $stats['total_students'] ?? 0; ?></div>
                    <p class="text-xs text-gray-500">Total Siswa</p>
                </div>
                
                <div class="text-center py-2">
                    <div class="text-2xl font-bold text-yellow-600"><?php echo $stats['total_subjects'] ?? 0; ?></div>
                    <p class="text-xs text-gray-500">Mata Pelajaran</p>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Edit Profile -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-user-edit text-blue-500 mr-2"></i>Informasi Pribadi
                    </h2>
                </div>
                
                <form method="POST" action="" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($teacher['full_name']); ?>" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" disabled
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50">
                        </div>
                    </div>
                    
                    </div>
                    
                    <button type="submit" name="update_profile"
                            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Simpan Perubahan
                    </button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-lock text-red-500 mr-2"></i>Ubah Password
                    </h2>
                </div>
                
                <form method="POST" action="" class="p-6 space-y-4">
                    <?php if (isset($successPassword)): ?>
                        <div class="bg-green-50 border-l-4 border-green-500 p-4 rounded">
                            <p class="text-sm text-green-700"><?php echo $successPassword; ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($errorPassword)): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded">
                            <p class="text-sm text-red-700"><?php echo $errorPassword; ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password Saat Ini</label>
                        <input type="password" name="current_password" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password Baru</label>
                        <input type="password" name="new_password" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                               placeholder="Minimal 6 karakter">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <button type="submit" name="change_password"
                            class="px-6 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                        <i class="fas fa-key mr-2"></i>Ubah Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Classes Assigned -->
    <?php if ($classes): ?>
    <div class="bg-white rounded-xl shadow">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-chalkboard-user text-green-500 mr-2"></i>Kelas yang Diampu
            </h2>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tingkat</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Siswa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($classes as $class): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($class['nama']); ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-600">Kelas <?php echo htmlspecialchars($class['tingkat']); ?></div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-blue-600"><?php echo $class['jumlah_siswa']; ?> siswa</div>
                        </td>
                        <td class="px-6 py-4">
                            <a href="../guru/input-nilai.php?class_id=<?php echo $class['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                <i class="fas fa-file-alt mr-1"></i>Lihat Nilai
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Avatar Upload Modal -->
<div id="avatarForm" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl max-w-md w-full mx-4">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-camera text-blue-500 mr-2"></i>Ubah Foto Profil
            </h2>
        </div>
        
        <form method="POST" action="" enctype="multipart/form-data" class="p-6 space-y-4">
            <div class="flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg">
                <div class="space-y-1 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="flex text-sm text-gray-600">
                        <label for="avatar" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500">
                            <span>Pilih file</span>
                            <input id="avatar" name="avatar" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.gif" required>
                        </label>
                        <p class="pl-1">atau drag & drop</p>
                    </div>
                    <p class="text-xs text-gray-500">PNG, JPG, GIF maksimal 2MB</p>
                </div>
            </div>
            
            <div class="flex space-x-3">
                <button type="button" onclick="document.getElementById('avatarForm').style.display = 'none'"
                        class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                    Batal
                </button>
                <button type="submit" name="update_avatar"
                        class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-upload mr-2"></i>Unggah
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Close modal when clicking outside
document.getElementById('avatarForm').addEventListener('click', function(e) {
    if (e.target === this) {
        this.style.display = 'none';
    }
});
</script>

<?php include '../includes/footer.php'; ?>
