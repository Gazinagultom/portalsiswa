<?php
// Include necessary files
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$pageTitle = 'Mode Pemeliharaan';

// Connect to database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$message = '';
$messageType = '';
$maintenance_enabled = false;
$maintenance_message = '';

// Get current maintenance status
try {
    $result = $conn->query("SELECT * FROM settings WHERE key_name = 'maintenance_mode' LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $setting = $result->fetch_assoc();
        $maintenance_enabled = $setting['value'] === '1' || $setting['value'] === 'true';
        $maintenance_message = $setting['description'] ?? '';
    }
} catch (Exception $e) {
    // Settings table doesn't exist yet - create it
    $create_table = "CREATE TABLE IF NOT EXISTS settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        key_name VARCHAR(255) UNIQUE NOT NULL,
        value LONGTEXT,
        description LONGTEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($create_table);
    
    // Insert default maintenance_mode setting
    $conn->query("INSERT IGNORE INTO settings (key_name, value, description) VALUES ('maintenance_mode', '0', 'Sistem sedang dalam pemeliharaan. Mohon kembali lagi nanti.')");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $mode_enabled = isset($_POST['maintenance_enabled']) ? 1 : 0;
    $custom_message = $_POST['maintenance_message'] ?? 'Sistem sedang dalam pemeliharaan. Mohon kembali lagi nanti.';

    if ($action === 'update_maintenance') {
        // Update or insert maintenance mode setting
        $custom_message = $conn->real_escape_string($custom_message);
        
        try {
            // Ensure table exists
            $create_table = "CREATE TABLE IF NOT EXISTS settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                key_name VARCHAR(255) UNIQUE NOT NULL,
                value LONGTEXT,
                description LONGTEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            )";
            $conn->query($create_table);
            
            $check = $conn->query("SELECT id FROM settings WHERE key_name = 'maintenance_mode'");
            
            if ($check && $check->num_rows > 0) {
                // Update existing
                $query = "UPDATE settings SET value = '$mode_enabled', description = '$custom_message', updated_at = NOW() WHERE key_name = 'maintenance_mode'";
            } else {
                // Insert new
                $query = "INSERT INTO settings (key_name, value, description, created_at, updated_at) VALUES ('maintenance_mode', '$mode_enabled', '$custom_message', NOW(), NOW())";
            }

            if ($conn->query($query)) {
                $message = $mode_enabled ? 'Mode pemeliharaan diaktifkan.' : 'Mode pemeliharaan dinonaktifkan.';
                $messageType = 'success';
                $maintenance_enabled = $mode_enabled;
                $maintenance_message = $custom_message;
                
                // Log activity
                logActivity($_SESSION['user_id'], 'UPDATE_MAINTENANCE_MODE', 
                           'Maintenance mode ' . ($mode_enabled ? 'enabled' : 'disabled'));
            } else {
                $message = 'Gagal memperbarui mode pemeliharaan.';
                $messageType = 'error';
            }
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

$conn->close();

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
        <div class="max-w-4xl mx-auto p-4 md:p-6">
            <!-- Page Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-tools mr-2 text-yellow-600"></i>Mode Pemeliharaan
                </h1>
                <p class="text-gray-600">Kelola mode pemeliharaan sistem dan akses pengguna</p>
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

            <!-- Status Card -->
            <div class="bg-white rounded-lg shadow-md p-8 mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800 mb-2">Status Sistem</h2>
                        <p class="text-gray-600 mb-4">Mode pemeliharaan saat ini: 
                            <span class="font-semibold <?php echo $maintenance_enabled ? 'text-red-600' : 'text-green-600'; ?>">
                                <?php echo $maintenance_enabled ? 'AKTIF' : 'NONAKTIF'; ?>
                            </span>
                        </p>
                        <?php if ($maintenance_enabled): ?>
                            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mt-4">
                                <p class="text-sm text-yellow-800">
                                    <i class="fas fa-exclamation-triangle mr-2"></i>
                                    <strong>Perhatian:</strong> Pengguna regular tidak dapat mengakses sistem saat mode pemeliharaan aktif.
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="text-right">
                        <div class="inline-flex items-center justify-center w-24 h-24 rounded-full <?php echo $maintenance_enabled ? 'bg-red-100' : 'bg-green-100'; ?>">
                            <i class="fas fa-<?php echo $maintenance_enabled ? 'lock' : 'unlock'; ?> text-5xl <?php echo $maintenance_enabled ? 'text-red-600' : 'text-green-600'; ?>"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Form -->
            <div class="bg-white rounded-lg shadow-md p-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-cog mr-2"></i>Pengaturan Pemeliharaan
                </h2>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="update_maintenance">

                    <!-- Toggle Switch -->
                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <div>
                            <h3 class="font-semibold text-gray-800">Aktifkan Mode Pemeliharaan</h3>
                            <p class="text-sm text-gray-600 mt-1">
                                Ketika aktif, hanya admin yang dapat mengakses sistem.
                            </p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="maintenance_enabled" 
                                   <?php echo $maintenance_enabled ? 'checked' : ''; ?>
                                   class="sr-only peer" value="1">
                            <div class="w-14 h-7 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <!-- Custom Message -->
                    <div>
                        <label for="maintenance_message" class="block text-sm font-semibold text-gray-800 mb-2">
                            <i class="fas fa-comment-alt mr-2 text-blue-600"></i>Pesan Pemeliharaan
                        </label>
                        <p class="text-gray-600 text-sm mb-3">
                            Pesan ini akan ditampilkan kepada pengguna ketika mode pemeliharaan aktif.
                        </p>
                        <textarea name="maintenance_message" id="maintenance_message" rows="5"
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                  placeholder="Contoh: Kami sedang melakukan pemeliharaan sistem. Layanan akan kembali normal dalam beberapa jam. Terima kasih atas kesabaran Anda.">
<?php echo htmlspecialchars($maintenance_message); ?></textarea>
                    </div>

                    <!-- Preview -->
                    <div>
                        <h3 class="font-semibold text-gray-800 mb-3">
                            <i class="fas fa-eye mr-2"></i>Pratinjau Pesan
                        </h3>
                        <div class="bg-gradient-to-b from-blue-600 to-blue-800 rounded-lg p-8 text-center text-white min-h-96 flex flex-col items-center justify-center">
                            <i class="fas fa-tools text-6xl mb-4 opacity-80"></i>
                            <h2 class="text-3xl font-bold mb-4">Sistem Dalam Pemeliharaan</h2>
                            <p class="text-lg mb-8 max-w-md">
                                <?php echo htmlspecialchars($maintenance_message) ?: 'Sistem sedang dalam pemeliharaan. Mohon kembali lagi nanti.'; ?>
                            </p>
                            <p class="text-sm opacity-75">
                                Kami akan kembali segera
                            </p>
                        </div>
                    </div>

                    <!-- Info Box -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                        <h4 class="font-semibold text-blue-900 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>Informasi Penting
                        </h4>
                        <ul class="text-sm text-blue-800 space-y-1">
                            <li>✓ Admin akan selalu dapat mengakses sistem</li>
                            <li>✓ Pengguna lain akan melihat halaman pemeliharaan</li>
                            <li>✓ Semua fitur backend tetap berfungsi untuk admin</li>
                            <li>✓ Nonaktifkan mode ini ketika pemeliharaan selesai</li>
                        </ul>
                    </div>

                    <!-- Submit Button -->
                    <div class="flex gap-4 pt-4 border-t border-gray-200">
                        <button type="submit" class="flex-1 bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 transition font-semibold">
                            <i class="fas fa-save mr-2"></i>Simpan Pengaturan
                        </button>
                        <button type="reset" class="flex-1 bg-gray-600 text-white py-3 px-4 rounded-lg hover:bg-gray-700 transition font-semibold">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </button>
                    </div>
                </form>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white rounded-lg shadow-md p-8 mt-6">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">
                    <i class="fas fa-history mr-2"></i>Riwayat Pemeliharaan
                </h2>
                <div class="space-y-4">
                    <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-semibold text-gray-800">Mode pemeliharaan diperbaharui</p>
                                <p class="text-sm text-gray-600">oleh Admin • <?php echo date('d M Y H:i'); ?></p>
                            </div>
                            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-medium">
                                Update Terbaru
                            </span>
                        </div>
                    </div>
                    <p class="text-center text-gray-500 text-sm py-4">
                        Tidak ada riwayat sebelumnya
                    </p>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script>
        // Update preview message in real-time
        const textarea = document.getElementById('maintenance_message');
        const preview = document.querySelector('[data-preview]') || 
                       document.querySelector('.bg-gradient-to-b');

        if (textarea && preview) {
            textarea.addEventListener('input', function() {
                const previewText = preview.querySelector('p.text-lg');
                if (previewText) {
                    previewText.textContent = this.value || 'Sistem sedang dalam pemeliharaan. Mohon kembali lagi nanti.';
                }
            });
        }

        // Confirm toggle change
        const toggleCheckbox = document.querySelector('input[name="maintenance_enabled"]');
        if (toggleCheckbox) {
            toggleCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    if (!confirm('Apakah Anda yakin ingin mengaktifkan mode pemeliharaan? Pengguna regular tidak akan dapat mengakses sistem.')) {
                        this.checked = false;
                    }
                } else {
                    if (!confirm('Apakah Anda yakin ingin menonaktifkan mode pemeliharaan?')) {
                        this.checked = true;
                    }
                }
            });
        }
    </script>
</body>
</html>
