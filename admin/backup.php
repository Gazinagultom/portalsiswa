<?php
// Include necessary files
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$pageTitle = 'Backup Database';

// Handle backup creation
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_backup') {
        try {
            $result = createDatabaseBackup();

            if ($result['success']) {
                $message = 'Backup berhasil dibuat: ' . $result['filename'];
                $messageType = 'success';
                
                // Log activity
                logActivity($_SESSION['user_id'], 'CREATE_BACKUP', 'Database backup created: ' . $result['filename']);
            } else {
                $message = 'Gagal membuat backup: ' . ($result['error'] ?? 'Unknown error');
                $messageType = 'error';
            }
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($_POST['action'] === 'delete_backup') {
        $backupFile = $_POST['file'] ?? '';
        $backupDir = __DIR__ . '/../assets/backups';
        $fullPath = $backupDir . '/' . basename($backupFile);

        if (file_exists($fullPath) && strpos($fullPath, $backupDir) === 0) {
            if (unlink($fullPath)) {
                $message = 'Backup berhasil dihapus.';
                $messageType = 'success';
                logActivity($_SESSION['user_id'], 'DELETE_BACKUP', 'Backup deleted: ' . $backupFile);
            } else {
                $message = 'Gagal menghapus backup.';
                $messageType = 'error';
            }
        } else {
            $message = 'File backup tidak valid.';
            $messageType = 'error';
        }
    }
}

// Handle download
if (isset($_GET['download'])) {
    $backupFile = $_GET['download'];
    $backupDir = __DIR__ . '/../assets/backups';
    $fullPath = $backupDir . '/' . basename($backupFile);

    if (file_exists($fullPath) && strpos($fullPath, $backupDir) === 0) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($fullPath) . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        logActivity($_SESSION['user_id'], 'DOWNLOAD_BACKUP', 'Backup downloaded: ' . $backupFile);
        exit;
    }
}

// Get list of backups
$backupDir = __DIR__ . '/../assets/backups';
$backups = [];
if (is_dir($backupDir)) {
    $files = array_diff(scandir($backupDir, SCANDIR_SORT_DESCENDING), ['.', '..']);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $backups[] = [
                'name' => $file,
                'size' => filesize($backupDir . '/' . $file),
                'date' => filectime($backupDir . '/' . $file)
            ];
        }
    }
}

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
        <div class="max-w-6xl mx-auto p-4 md:p-6">
            <!-- Page Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800 mb-2">
                    <i class="fas fa-database mr-2 text-blue-600"></i>Backup Database
                </h1>
                <p class="text-gray-600">Kelola backup database dan restore data</p>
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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Create Backup Card -->
                <div class="lg:col-span-1 bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-plus-circle text-blue-600 mr-2"></i>Buat Backup Baru
                    </h2>
                    <p class="text-gray-600 text-sm mb-4">
                        Buat backup database lengkap untuk keamanan data.
                    </p>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="create_backup">
                        <button type="submit" class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-download mr-2"></i>Buat Backup Sekarang
                        </button>
                    </form>
                </div>

                <!-- Database Info Card -->
                <div class="lg:col-span-2 bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-info-circle text-green-600 mr-2"></i>Informasi Database
                    </h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-gray-600 text-sm">Nama Database</p>
                            <p class="text-xl font-semibold text-gray-800"><?php echo DB_NAME; ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600 text-sm">Host</p>
                            <p class="text-xl font-semibold text-gray-800"><?php echo DB_HOST; ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600 text-sm">Total Backups</p>
                            <p class="text-xl font-semibold text-gray-800"><?php echo count($backups); ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600 text-sm">Total Ukuran</p>
                            <p class="text-xl font-semibold text-gray-800">
                                <?php 
                                $totalSize = array_sum(array_column($backups, 'size'));
                                echo formatBytes($totalSize);
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Backups List -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-history mr-2 text-purple-600"></i>Daftar Backup
                    </h2>
                </div>

                <?php if (empty($backups)): ?>
                    <div class="p-6 text-center text-gray-500">
                        <i class="fas fa-inbox text-4xl mb-4 text-gray-400"></i>
                        <p>Belum ada backup. Buat backup pertama Anda sekarang.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-100 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">Nama File</th>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">Tanggal Dibuat</th>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">Ukuran</th>
                                    <th class="px-6 py-3 text-center text-sm font-semibold text-gray-800">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($backups as $backup): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <i class="fas fa-file-download text-blue-600 mr-3"></i>
                                                <span class="text-gray-800 font-medium"><?php echo $backup['name']; ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            <?php echo date('d M Y H:i:s', $backup['date']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                                                <?php echo formatBytes($backup['size']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex justify-center space-x-2">
                                                <a href="?download=<?php echo urlencode($backup['name']); ?>" 
                                                   class="bg-green-600 text-white px-3 py-2 rounded hover:bg-green-700 transition text-sm"
                                                   title="Download backup">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <button type="button" 
                                                        class="bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 transition text-sm"
                                                        onclick="confirmDelete('<?php echo $backup['name']; ?>')"
                                                        title="Hapus backup">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <!-- Delete Confirmation Modal -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_backup">
        <input type="hidden" name="file" id="deleteFile">
    </form>

    <script>
        function confirmDelete(filename) {
            if (confirm('Apakah Anda yakin ingin menghapus backup ini? Tindakan ini tidak dapat dibatalkan.')) {
                document.getElementById('deleteFile').value = filename;
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>
