<?php
// Include necessary files
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$pageTitle = 'Roles & Permissions';

// Define all available permissions
$all_permissions = [
    'user_management' => [
        'create_user' => 'Buat Pengguna Baru',
        'edit_user' => 'Edit Data Pengguna',
        'delete_user' => 'Hapus Pengguna',
        'view_user' => 'Lihat Data Pengguna',
        'export_user' => 'Export Data Pengguna',
    ],
    'akademik_management' => [
        'manage_classes' => 'Kelola Kelas',
        'manage_subjects' => 'Kelola Mata Pelajaran',
        'manage_schedules' => 'Kelola Jadwal',
        'manage_announcements' => 'Kelola Pengumuman',
        'manage_academic_years' => 'Kelola Tahun Akademik',
    ],
    'nilai_management' => [
        'input_nilai' => 'Input Nilai',
        'view_nilai' => 'Lihat Nilai',
        'export_nilai' => 'Export Nilai',
        'manage_grade_criteria' => 'Kelola Kriteria Penilaian',
    ],
    'attendance_management' => [
        'input_attendance' => 'Input Presensi',
        'view_attendance' => 'Lihat Presensi',
        'export_attendance' => 'Export Presensi',
        'manage_attendance_rules' => 'Kelola Aturan Presensi',
    ],
    'task_management' => [
        'create_task' => 'Buat Tugas',
        'edit_task' => 'Edit Tugas',
        'delete_task' => 'Hapus Tugas',
        'grade_task' => 'Beri Nilai Tugas',
        'view_task_submissions' => 'Lihat Pengumpulan Tugas',
    ],
    'material_management' => [
        'upload_material' => 'Upload Materi',
        'edit_material' => 'Edit Materi',
        'delete_material' => 'Hapus Materi',
        'view_material' => 'Lihat Materi',
    ],
    'system_management' => [
        'manage_backups' => 'Kelola Backup',
        'view_logs' => 'Lihat Log Aktivitas',
        'manage_maintenance' => 'Kelola Mode Pemeliharaan',
        'manage_settings' => 'Kelola Pengaturan Sistem',
        'manage_roles' => 'Kelola Roles & Permissions',
    ],
];

// Define default roles
$default_roles = [
    'admin' => [
        'display_name' => 'Administrator',
        'description' => 'Akses penuh ke semua fitur sistem',
        'permissions' => array_merge(...array_values($all_permissions))
    ],
    'guru' => [
        'display_name' => 'Guru',
        'description' => 'Mengelola kelas, nilai, dan materi pembelajaran',
        'permissions' => [
            'input_nilai', 'view_nilai', 'export_nilai',
            'input_attendance', 'view_attendance', 'export_attendance',
            'create_task', 'edit_task', 'delete_task', 'grade_task', 'view_task_submissions',
            'upload_material', 'edit_material', 'delete_material', 'view_material',
            'view_user', 'manage_classes', 'manage_schedules'
        ]
    ],
    'siswa' => [
        'display_name' => 'Siswa',
        'description' => 'Mengakses jadwal, nilai, materi, dan tugas',
        'permissions' => [
            'view_nilai', 'view_attendance', 'view_task_submissions', 'view_material'
        ]
    ],
];

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_permissions') {
        $role = $_POST['role'] ?? '';
        $permissions = isset($_POST['permissions']) ? array_keys($_POST['permissions']) : [];
        
        // Get all permission keys
        $all_perms = [];
        foreach ($all_permissions as $group) {
            foreach ($group as $perm => $label) {
                $all_perms[$perm] = $label;
            }
        }
        
        // Validate role and permissions
        if (in_array($role, array_keys($default_roles))) {
            // Validate permissions
            $valid = true;
            foreach ($permissions as $perm) {
                if (!isset($all_perms[$perm])) {
                    $valid = false;
                    break;
                }
            }
            
            if ($valid) {
                // Store in session or database for demo
                // In production, you would save this to database
                $_SESSION['role_permissions'][$role] = $permissions;
                
                $message = 'Permissions untuk role ' . $default_roles[$role]['display_name'] . ' berhasil diperbarui.';
                $messageType = 'success';
                logActivity($_SESSION['user_id'], 'UPDATE_ROLE_PERMISSIONS', 'Updated permissions for role: ' . $role);
            } else {
                $message = 'Ada permission yang tidak valid.';
                $messageType = 'error';
            }
        } else {
            $message = 'Role tidak valid.';
            $messageType = 'error';
        }
    }
}

// Get current permissions for each role
$current_permissions = $_SESSION['role_permissions'] ?? [];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - <?php echo $pageTitle; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="bg-gray-50">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="flex-1">
        <div class="max-w-7xl mx-auto p-4 md:p-6">
            <!-- Page Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-user-shield mr-2 text-blue-600"></i>Roles & Permissions
                </h1>
                <p class="text-gray-600">Kelola role dan permission untuk setiap pengguna</p>
            </div>

            <!-- Alert Messages -->
            <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-800' : 'bg-red-50 border border-red-200 text-red-800'; ?>">
                    <div class="flex items-center">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> mr-3"></i>
                        <?php echo $message; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Roles Overview -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <?php foreach ($default_roles as $role_key => $role_data): 
                    $perm_count = isset($current_permissions[$role_key]) ? count($current_permissions[$role_key]) : count($role_data['permissions']);
                ?>
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-600">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800"><?php echo $role_data['display_name']; ?></h3>
                            <span class="inline-block bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-xs font-semibold">
                                <?php echo strtoupper($role_key); ?>
                            </span>
                        </div>
                        <p class="text-gray-600 text-sm mb-4"><?php echo $role_data['description']; ?></p>
                        <div class="pt-4 border-t border-gray-200">
                            <p class="text-sm text-gray-700">
                                <strong>Permissions:</strong> <span class="text-blue-600 font-semibold"><?php echo $perm_count; ?></span>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Roles and Permissions Management -->
            <div class="space-y-8">
                <?php foreach ($default_roles as $role_key => $role_data): 
                    $current_perms = $current_permissions[$role_key] ?? $role_data['permissions'];
                ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <!-- Role Header -->
                        <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-6">
                            <h2 class="text-2xl font-bold"><?php echo $role_data['display_name']; ?></h2>
                            <p class="text-blue-100 mt-1"><?php echo $role_data['description']; ?></p>
                        </div>

                        <!-- Permissions Form -->
                        <form method="POST" class="p-6">
                            <input type="hidden" name="action" value="update_permissions">
                            <input type="hidden" name="role" value="<?php echo $role_key; ?>">

                            <div class="mb-6">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                                    <i class="fas fa-tasks mr-2 text-purple-600"></i>Permissions
                                </h3>

                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                    <?php foreach ($all_permissions as $group_name => $permissions): 
                                        $group_label = ucwords(str_replace('_', ' ', $group_name));
                                    ?>
                                        <div class="bg-gray-50 rounded-lg p-4">
                                            <h4 class="font-semibold text-gray-800 mb-3 text-sm">
                                                <i class="fas fa-layer-group mr-2 text-orange-600"></i><?php echo $group_label; ?>
                                            </h4>
                                            <div class="space-y-2">
                                                <?php foreach ($permissions as $perm_key => $perm_label): ?>
                                                    <label class="flex items-center cursor-pointer">
                                                        <input type="checkbox" 
                                                               name="permissions[<?php echo $perm_key; ?>]" 
                                                               value="1"
                                                               <?php echo in_array($perm_key, $current_perms) ? 'checked' : ''; ?>
                                                               class="w-4 h-4 text-blue-600 rounded focus:ring-2 focus:ring-blue-500">
                                                        <span class="ml-2 text-sm text-gray-700">
                                                            <?php echo $perm_label; ?>
                                                        </span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Summary -->
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                                <p class="text-sm text-blue-800">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    <strong>Total Permissions:</strong> <span class="font-semibold" id="perm_count_<?php echo $role_key; ?>">
                                        <?php echo count($current_perms); ?>
                                    </span>
                                </p>
                            </div>

                            <!-- Submit Button -->
                            <div class="flex gap-4">
                                <button type="submit" class="flex-1 bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition font-semibold">
                                    <i class="fas fa-save mr-2"></i>Simpan Permissions
                                </button>
                                <button type="button" class="flex-1 bg-gray-600 text-white py-2 px-4 rounded-lg hover:bg-gray-700 transition font-semibold"
                                        onclick="resetForm(this)">
                                    <i class="fas fa-redo mr-2"></i>Reset
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Permission Legend -->
            <div class="mt-8 bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-book mr-2 text-green-600"></i>Penjelasan Permission Groups
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">User Management</h4>
                        <p class="text-sm text-gray-600">Mengelola data pengguna sistem termasuk create, edit, dan delete user.</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">Akademik Management</h4>
                        <p class="text-sm text-gray-600">Mengelola data akademik seperti kelas, mata pelajaran, dan jadwal pembelajaran.</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">Nilai Management</h4>
                        <p class="text-sm text-gray-600">Mengelola input dan pengelolaan nilai siswa serta kriteria penilaian.</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">Attendance Management</h4>
                        <p class="text-sm text-gray-600">Mengelola presensi siswa dan aturan-aturan yang berkaitan dengan kehadiran.</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">Task Management</h4>
                        <p class="text-sm text-gray-600">Membuat, mengedit, dan menilai tugas serta melihat pengumpulan tugas siswa.</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">Material Management</h4>
                        <p class="text-sm text-gray-600">Mengelola materi pembelajaran termasuk upload, edit, dan hapus materi.</p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-700 mb-2">System Management</h4>
                        <p class="text-sm text-gray-600">Mengelola backup, log aktivitas, mode pemeliharaan, dan pengaturan sistem.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script>
        // Count permissions in real-time
        document.querySelectorAll('form').forEach(form => {
            const checkboxes = form.querySelectorAll('input[type="checkbox"]');
            const permCountSpan = form.querySelector('[id^="perm_count_"]');
            
            if (permCountSpan) {
                checkboxes.forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        const count = form.querySelectorAll('input[type="checkbox"]:checked').length;
                        permCountSpan.textContent = count;
                    });
                });
            }
        });

        // Reset form
        function resetForm(button) {
            const form = button.closest('form');
            const roleKey = form.querySelector('input[name="role"]').value;
            location.reload();
        }

        // Select All / Deselect All for each group
        document.querySelectorAll('.bg-gray-50').forEach(group => {
            const checkboxes = group.querySelectorAll('input[type="checkbox"]');
            const groupTitle = group.querySelector('h4');
            
            if (checkboxes.length > 0) {
                const selectAllBtn = document.createElement('div');
                selectAllBtn.className = 'mt-3 pt-3 border-t border-gray-200 flex gap-2';
                selectAllBtn.innerHTML = `
                    <button type="button" class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded hover:bg-blue-200 transition select-all-btn">Select All</button>
                    <button type="button" class="text-xs bg-gray-100 text-gray-700 px-2 py-1 rounded hover:bg-gray-200 transition deselect-all-btn">Deselect All</button>
                `;
                group.appendChild(selectAllBtn);
                
                selectAllBtn.querySelector('.select-all-btn').addEventListener('click', function(e) {
                    e.preventDefault();
                    checkboxes.forEach(cb => cb.checked = true);
                    updatePermCount();
                });
                
                selectAllBtn.querySelector('.deselect-all-btn').addEventListener('click', function(e) {
                    e.preventDefault();
                    checkboxes.forEach(cb => cb.checked = false);
                    updatePermCount();
                });
            }
        });

        function updatePermCount() {
            document.querySelectorAll('form').forEach(form => {
                const permCountSpan = form.querySelector('[id^="perm_count_"]');
                if (permCountSpan) {
                    const count = form.querySelectorAll('input[type="checkbox"]:checked').length;
                    permCountSpan.textContent = count;
                }
            });
        }
    </script>
</body>
</html>
