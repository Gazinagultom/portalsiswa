<?php
require_once '../config.php';
requireLogin();
checkRole(['siswa']);

$pageTitle = "Profil Siswa";

// Get student data
$stmt = $pdo->prepare("
    SELECT s.*, k.nama as kelas_nama, u.email 
    FROM students s 
    LEFT JOIN kelas k ON s.kelas_id = k.id
    LEFT JOIN users u ON s.user_id = u.id
    WHERE s.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $alamat = sanitize($_POST['alamat'] ?? '');
    $telepon = sanitize($_POST['telepon'] ?? '');
    $nama_ayah = sanitize($_POST['nama_ayah'] ?? '');
    $nama_ibu = sanitize($_POST['nama_ibu'] ?? '');
    $pekerjaan_ortu = sanitize($_POST['pekerjaan_ortu'] ?? '');
    
    // Handle avatar upload
    $avatar = $student['avatar'] ?? null;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        require_once '../includes/functions.php';
        
        $uploadResult = uploadFile($_FILES['avatar'], 'avatar');
        
        if (isset($uploadResult['error'])) {
            $error = $uploadResult['error'];
        } else {
            // Delete old avatar if exists
            if ($avatar) {
                $oldFilePath = UPLOAD_PATH . 'avatars/' . $avatar;
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }
            
            $avatar = $uploadResult['filename'];
            
            // Update user avatar
            $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            $stmt->execute([$avatar, $_SESSION['user_id']]);
            $_SESSION['avatar'] = $avatar;
        }
    }
    
    // Update student data
    $stmt = $pdo->prepare("
        UPDATE students 
        SET alamat = ?, telepon = ?, nama_ayah = ?, nama_ibu = ?, pekerjaan_ortu = ?
        WHERE user_id = ?
    ");
    
    if ($stmt->execute([$alamat, $telepon, $nama_ayah, $nama_ibu, $pekerjaan_ortu, $_SESSION['user_id']])) {
        $success = "Profil berhasil diperbarui";
        // Refresh student data
        $stmtRefresh = $pdo->prepare("SELECT s.*, k.nama as kelas_nama, u.email FROM students s LEFT JOIN kelas k ON s.kelas_id = k.id LEFT JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
        $stmtRefresh->execute([$_SESSION['user_id']]);
        $student = $stmtRefresh->fetch();
    } else {
        $error = "Gagal memperbarui profil";
    }
}

include '../includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <!-- Profile Header -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-2xl p-6 text-white mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div class="flex items-center mb-4 md:mb-0">
                <div class="relative">
                    <div class="h-24 w-24 rounded-full border-4 border-white overflow-hidden bg-white">
                        <?php if ($student['avatar'] || $_SESSION['avatar']): ?>
                            <?php $avatar = $student['avatar'] ?: $_SESSION['avatar']; ?>
                            <img src="<?= APP_URL ?>/assets/uploads/avatars/<?php echo $avatar; ?>" 
                                 alt="Avatar" class="h-full w-full object-cover">
                        <?php else: ?>
                            <div class="h-full w-full bg-blue-100 flex items-center justify-center">
                                <span class="text-blue-600 text-2xl font-bold">
                                    <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <label for="avatarUpload" class="absolute bottom-0 right-0 bg-white text-blue-600 rounded-full p-2 cursor-pointer hover:bg-gray-100">
                        <i class="fas fa-camera text-sm"></i>
                    </label>
                </div>
                <div class="ml-6">
                    <h1 class="text-2xl font-bold"><?php echo $_SESSION['full_name']; ?></h1>
                    <p class="text-blue-100"><?php echo $student['kelas_nama']; ?> • NIS: <?php echo $student['nis']; ?></p>
                    <p class="text-sm opacity-90 mt-1"><?php echo $student['email']; ?></p>
                </div>
            </div>
            
            <div class="text-right">
                <div class="inline-block bg-white text-blue-600 px-4 py-2 rounded-lg font-semibold">
                    Status: <span class="text-green-600">Aktif</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column - Personal Data -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-user-circle text-blue-500 mr-2"></i>Data Pribadi
                    </h2>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data" class="p-6">
                    <input type="file" id="avatarUpload" name="avatar" class="hidden" accept="image/*">
                    
                    <div class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                                <input type="text" value="<?php echo $_SESSION['full_name']; ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">NIS</label>
                                <input type="text" value="<?php echo $student['nis']; ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Kelas</label>
                                <input type="text" value="<?php echo $student['kelas_nama']; ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tahun Ajaran</label>
                                <input type="text" value="<?php echo $student['tahun_ajaran']; ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Kelamin</label>
                                <input type="text" 
                                    value="<?php echo $student['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tempat, Tanggal Lahir</label>
                                <input type="text" 
                                    value="<?php echo ($student['tempat_lahir'] ?? '-') . ', ' . ($student['tanggal_lahir'] ? date('d/m/Y', strtotime($student['tanggal_lahir'])) : '-'); ?>" 
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50" readonly>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Alamat</label>
                            <textarea name="alamat" rows="3" 
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Masukkan alamat lengkap"><?php echo $student['alamat'] ?? ''; ?></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nomor Telepon</label>
                            <input type="text" name="telepon" 
                                value="<?php echo $student['telepon'] ?? ''; ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Masukkan nomor telepon">
                        </div>
                        
                        <div class="border-t pt-6">
                            <h3 class="text-lg font-medium text-gray-800 mb-4">Data Orang Tua</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Ayah</label>
                                    <input type="text" name="nama_ayah" 
                                        value="<?php echo $student['nama_ayah'] ?? ''; ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Nama lengkap ayah">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Ibu</label>
                                    <input type="text" name="nama_ibu" 
                                        value="<?php echo $student['nama_ibu'] ?? ''; ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Nama lengkap ibu">
                                </div>
                                
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pekerjaan Orang Tua</label>
                                    <input type="text" name="pekerjaan_ortu" 
                                        value="<?php echo $student['pekerjaan_ortu'] ?? ''; ?>"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                        placeholder="Pekerjaan orang tua">
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end pt-6 border-t">
                            <button type="submit" 
                                class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                                <i class="fas fa-save mr-2"></i>Simpan Perubahan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Right Column - Academic Info -->
        <div class="space-y-6">
            <!-- Academic Summary -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-graduation-cap text-green-500 mr-2"></i>Ringkasan Akademik
                    </h2>
                </div>
                <div class="p-6">
                    <?php
                    // Get academic summary
                    $stmt = $pdo->prepare("
                        SELECT 
                            COUNT(*) as total_mapel,
                            AVG(nilai_akhir) as rata_rata,
                            SUM(CASE WHEN nilai_akhir >= kkm THEN 1 ELSE 0 END) as mapel_tuntas
                        FROM grades g
                        LEFT JOIN mata_pelajaran mp ON g.mata_pelajaran_id = mp.id
                        WHERE g.student_id = ?
                    ");
                    $stmt->execute([$student['id']]);
                    $summary = $stmt->fetch();
                    ?>
                    
                    <div class="space-y-4">
                        <div class="text-center p-4 bg-blue-50 rounded-lg">
                            <div class="text-3xl font-bold text-blue-600">
                                <?php echo number_format($summary['rata_rata'] ?? 0, 2); ?>
                            </div>
                            <p class="text-sm text-gray-600 mt-1">Rata-rata Nilai</p>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-3 bg-green-50 rounded-lg">
                                <div class="text-xl font-bold text-green-600">
                                    <?php echo $summary['mapel_tuntas'] ?? 0; ?>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">Mapel Tuntas</p>
                            </div>
                            
                            <div class="text-center p-3 bg-yellow-50 rounded-lg">
                                <div class="text-xl font-bold text-yellow-600">
                                    <?php echo ($summary['total_mapel'] ?? 0) - ($summary['mapel_tuntas'] ?? 0); ?>
                                </div>
                                <p class="text-xs text-gray-600 mt-1">Perlu Remedial</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Attendance Summary -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-calendar-check text-purple-500 mr-2"></i>Kehadiran Bulan Ini
                    </h2>
                </div>
                <div class="p-6">
                    <?php
                    $currentMonth = date('m');
                    $currentYear = date('Y');
                    
                    $stmt = $pdo->prepare("
                        SELECT 
                            COUNT(CASE WHEN status = 'H' THEN 1 END) as hadir,
                            COUNT(CASE WHEN status = 'I' THEN 1 END) as izin,
                            COUNT(CASE WHEN status = 'S' THEN 1 END) as sakit,
                            COUNT(CASE WHEN status = 'A' THEN 1 END) as alpha
                        FROM attendances 
                        WHERE student_id = ? 
                        AND MONTH(date) = ? 
                        AND YEAR(date) = ?
                    ");
                    $stmt->execute([$student['id'], $currentMonth, $currentYear]);
                    $attendance = $stmt->fetch();
                    
                    $total = array_sum($attendance);
                    $attendanceRate = $total > 0 ? ($attendance['hadir'] / $total) * 100 : 0;
                    ?>
                    
                    <div class="text-center mb-4">
                        <div class="inline-block">
                            <div class="text-3xl font-bold text-green-600">
                                <?php echo number_format($attendanceRate, 1); ?>%
                            </div>
                            <p class="text-sm text-gray-600">Presentase Kehadiran</p>
                        </div>
                    </div>
                    
                    <div class="space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="flex items-center">
                                <span class="h-3 w-3 bg-green-500 rounded-full mr-2"></span>
                                Hadir
                            </span>
                            <span class="font-medium"><?php echo $attendance['hadir'] ?? 0; ?> hari</span>
                        </div>
                        
                        <div class="flex justify-between text-sm">
                            <span class="flex items-center">
                                <span class="h-3 w-3 bg-yellow-500 rounded-full mr-2"></span>
                                Izin
                            </span>
                            <span class="font-medium"><?php echo $attendance['izin'] ?? 0; ?> hari</span>
                        </div>
                        
                        <div class="flex justify-between text-sm">
                            <span class="flex items-center">
                                <span class="h-3 w-3 bg-blue-500 rounded-full mr-2"></span>
                                Sakit
                            </span>
                            <span class="font-medium"><?php echo $attendance['sakit'] ?? 0; ?> hari</span>
                        </div>
                        
                        <div class="flex justify-between text-sm">
                            <span class="flex items-center">
                                <span class="h-3 w-3 bg-red-500 rounded-full mr-2"></span>
                                Alpha
                            </span>
                            <span class="font-medium"><?php echo $attendance['alpha'] ?? 0; ?> hari</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Account Security -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-shield-alt text-red-500 mr-2"></i>Keamanan Akun
                    </h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <p class="text-sm font-medium mb-1">Email Terverifikasi</p>
                            <p class="text-xs text-gray-600">
                                <?php echo $student['email']; ?>
                                <span class="text-green-600 ml-2">
                                    <i class="fas fa-check-circle"></i> Terverifikasi
                                </span>
                            </p>
                        </div>
                        
                        <div class="p-3 bg-gray-50 rounded-lg">
                            <p class="text-sm font-medium mb-1">Terakhir Login</p>
                            <p class="text-xs text-gray-600">
                                <?php 
                                $stmt = $pdo->prepare("SELECT last_login FROM users WHERE id = ?");
                                $stmt->execute([$_SESSION['user_id']]);
                                $lastLogin = $stmt->fetchColumn();
                                echo $lastLogin ? date('d M Y H:i', strtotime($lastLogin)) : 'Belum ada data';
                                ?>
                            </p>
                        </div>
                        
                        <button onclick="showChangePasswordModal()" 
                                class="w-full px-4 py-2 border border-red-300 text-red-600 rounded-lg hover:bg-red-50">
                            <i class="fas fa-key mr-2"></i>Ubah Password
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Password Modal -->
<div id="changePasswordModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-md">
            <div class="px-6 py-4 border-b">
                <h3 class="text-lg font-semibold text-gray-800">Ubah Password</h3>
            </div>
            
            <form id="changePasswordForm" class="p-6">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password Saat Ini</label>
                        <input type="password" id="currentPassword" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
                        <input type="password" id="newPassword" required minlength="6"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru</label>
                        <input type="password" id="confirmPassword" required minlength="6"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6 pt-4 border-t">
                    <button type="button" onclick="hideChangePasswordModal()" 
                            class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Avatar upload preview
document.getElementById('avatarUpload').addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const avatarImg = document.querySelector('.rounded-full img');
            if (avatarImg) {
                avatarImg.src = e.target.result;
            } else {
                const avatarDiv = document.querySelector('.rounded-full .bg-blue-100');
                if (avatarDiv) {
                    avatarDiv.innerHTML = `<img src="${e.target.result}" alt="Avatar" class="h-full w-full object-cover">`;
                }
            }
        }
        
        reader.readAsDataURL(this.files[0]);
    }
});

// Change password modal
function showChangePasswordModal() {
    document.getElementById('changePasswordModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function hideChangePasswordModal() {
    document.getElementById('changePasswordModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
}

// Change password form
document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    // Validation
    if (newPassword.length < 6) {
        alert('Password baru minimal 6 karakter');
        return;
    }
    
    if (newPassword !== confirmPassword) {
        alert('Konfirmasi password tidak cocok');
        return;
    }
    
    // Submit via AJAX
    fetch('change-password.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            current_password: currentPassword,
            new_password: newPassword
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Password berhasil diubah!');
            hideChangePasswordModal();
            document.getElementById('changePasswordForm').reset();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(error => {
        alert('Terjadi kesalahan: ' + error);
    });
});
</script>

<?php include '../includes/footer.php'; ?>