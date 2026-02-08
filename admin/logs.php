<?php
// Include necessary files
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$pageTitle = 'Log Aktivitas';

// Handle export to CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    $query = "SELECT * FROM activity_logs ORDER BY created_at DESC";
    $result = $conn->query($query);
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="activity_logs_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
    
    fputcsv($output, ['User ID', 'Nama User', 'Aksi', 'Deskripsi', 'IP Address', 'User Agent', 'Tanggal']);
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, [
                $row['user_id'],
                $row['user_id'], // You can join with users table if needed
                $row['action'],
                $row['description'],
                $row['ip_address'],
                $row['user_agent'],
                $row['created_at']
            ]);
        }
    }
    
    fclose($output);
    $conn->close();
    exit;
}

// Connect to database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Filter parameters
$filter_action = $_GET['filter_action'] ?? '';
$filter_user = $_GET['filter_user'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;

// Build query
$where = "WHERE 1=1";
if ($filter_action) {
    $filter_action = $conn->real_escape_string($filter_action);
    $where .= " AND action = '$filter_action'";
}
if ($filter_user) {
    $filter_user = $conn->real_escape_string($filter_user);
    $where .= " AND user_id = '$filter_user'";
}
if ($search) {
    $search = $conn->real_escape_string($search);
    $where .= " AND (description LIKE '%$search%' OR ip_address LIKE '%$search%')";
}

// Get total logs
$total_result = $conn->query("SELECT COUNT(*) as count FROM activity_logs $where");
$total_rows = $total_result->fetch_assoc()['count'];
$total_pages = ceil($total_rows / $per_page);

// Validate page
if ($page < 1) $page = 1;
if ($page > $total_pages && $total_pages > 0) $page = $total_pages;

$offset = ($page - 1) * $per_page;

// Get logs
$query = "SELECT al.*, u.full_name FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.id 
          $where 
          ORDER BY al.created_at DESC 
          LIMIT $offset, $per_page";
$result = $conn->query($query);
$logs = [];
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}

// Get unique actions for filter
$actions_result = $conn->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");
$actions = [];
while ($row = $actions_result->fetch_assoc()) {
    $actions[] = $row['action'];
}

// Get unique users for filter
$users_result = $conn->query("SELECT DISTINCT user_id, full_name FROM activity_logs al 
                              LEFT JOIN users u ON al.user_id = u.id ORDER BY full_name");
$users = [];
while ($row = $users_result->fetch_assoc()) {
    $users[] = $row;
}

$conn->close();

// Get action icon and color
function getActionIcon($action) {
    $icons = [
        'LOGIN' => ['icon' => 'sign-in-alt', 'color' => 'blue'],
        'LOGOUT' => ['icon' => 'sign-out-alt', 'color' => 'gray'],
        'CREATE' => ['icon' => 'plus-circle', 'color' => 'green'],
        'UPDATE' => ['icon' => 'edit', 'color' => 'yellow'],
        'DELETE' => ['icon' => 'trash', 'color' => 'red'],
        'CREATE_BACKUP' => ['icon' => 'download', 'color' => 'purple'],
        'DELETE_BACKUP' => ['icon' => 'trash', 'color' => 'red'],
        'DOWNLOAD_BACKUP' => ['icon' => 'cloud-download-alt', 'color' => 'blue'],
    ];
    return $icons[$action] ?? ['icon' => 'circle', 'color' => 'gray'];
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
        <div class="max-w-7xl mx-auto p-4 md:p-6">
            <!-- Page Header -->
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">
                        <i class="fas fa-history mr-2 text-blue-600"></i>Log Aktivitas
                    </h1>
                    <p class="text-gray-600">Pantau semua aktivitas pengguna dalam sistem</p>
                </div>
                <a href="?export=csv" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                    <i class="fas fa-download mr-2"></i>Export CSV
                </a>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-filter mr-2"></i>Filter
                </h3>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cari</label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Cari deskripsi atau IP..." 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Aksi</label>
                        <select name="filter_action" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Aksi</option>
                            <?php foreach ($actions as $action): ?>
                                <option value="<?php echo $action; ?>" <?php echo $filter_action === $action ? 'selected' : ''; ?>>
                                    <?php echo $action; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pengguna</label>
                        <select name="filter_user" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Pengguna</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['user_id']; ?>" <?php echo $filter_user == $user['user_id'] ? 'selected' : ''; ?>>
                                    <?php echo $user['full_name'] ?? 'Unknown'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                            <i class="fas fa-search mr-2"></i>Filter
                        </button>
                        <a href="logs.php" class="flex-1 bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition text-center">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-gray-600 text-sm font-medium mb-2">Total Log</h3>
                    <p class="text-3xl font-bold text-blue-600"><?php echo $total_rows; ?></p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-gray-600 text-sm font-medium mb-2">Total Pengguna</h3>
                    <p class="text-3xl font-bold text-green-600"><?php echo count($users); ?></p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-gray-600 text-sm font-medium mb-2">Jenis Aksi</h3>
                    <p class="text-3xl font-bold text-purple-600"><?php echo count($actions); ?></p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-gray-600 text-sm font-medium mb-2">Halaman</h3>
                    <p class="text-3xl font-bold text-orange-600"><?php echo $page; ?> / <?php echo max(1, $total_pages); ?></p>
                </div>
            </div>

            <!-- Logs Table -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <?php if (empty($logs)): ?>
                    <div class="p-6 text-center text-gray-500">
                        <i class="fas fa-inbox text-4xl mb-4 text-gray-400"></i>
                        <p>Tidak ada log yang sesuai dengan filter.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-100 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">Aksi</th>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">Pengguna</th>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">Deskripsi</th>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">IP Address</th>
                                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-800">Tanggal & Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($logs as $log): 
                                    $action_info = getActionIcon($log['action']);
                                    $color_class = [
                                        'blue' => 'text-blue-600 bg-blue-50',
                                        'green' => 'text-green-600 bg-green-50',
                                        'red' => 'text-red-600 bg-red-50',
                                        'yellow' => 'text-yellow-600 bg-yellow-50',
                                        'purple' => 'text-purple-600 bg-purple-50',
                                        'gray' => 'text-gray-600 bg-gray-50'
                                    ][$action_info['color']] ?? 'text-gray-600 bg-gray-50';
                                ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <i class="fas fa-<?php echo $action_info['icon']; ?> mr-3 <?php echo $color_class; ?> p-2 rounded-full"></i>
                                                <span class="font-medium text-gray-800"><?php echo $log['action']; ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div>
                                                <p class="font-medium text-gray-800"><?php echo $log['full_name'] ?? 'Unknown'; ?></p>
                                                <p class="text-sm text-gray-600">ID: <?php echo $log['user_id']; ?></p>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600">
                                            <?php echo htmlspecialchars($log['description']); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="bg-gray-100 px-3 py-1 rounded text-sm text-gray-700">
                                                <?php echo $log['ip_address']; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-gray-600 text-sm">
                                            <?php echo date('d M Y H:i:s', strtotime($log['created_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="px-6 py-4 border-t border-gray-200 flex justify-between items-center">
                            <div class="text-sm text-gray-600">
                                Menampilkan <?php echo $offset + 1; ?> - <?php echo min($offset + $per_page, $total_rows); ?> dari <?php echo $total_rows; ?> log
                            </div>
                            <div class="flex gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="?page=1<?php echo $filter_action ? '&filter_action=' . urlencode($filter_action) : ''; ?><?php echo $filter_user ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                                       class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-100 transition">
                                        <i class="fas fa-chevron-left mr-1"></i>Pertama
                                    </a>
                                    <a href="?page=<?php echo $page - 1; ?><?php echo $filter_action ? '&filter_action=' . urlencode($filter_action) : ''; ?><?php echo $filter_user ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                                       class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-100 transition">
                                        Sebelumnya
                                    </a>
                                <?php endif; ?>
                                
                                <span class="px-3 py-1">
                                    Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>
                                </span>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?><?php echo $filter_action ? '&filter_action=' . urlencode($filter_action) : ''; ?><?php echo $filter_user ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                                       class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-100 transition">
                                        Selanjutnya
                                    </a>
                                    <a href="?page=<?php echo $total_pages; ?><?php echo $filter_action ? '&filter_action=' . urlencode($filter_action) : ''; ?><?php echo $filter_user ? '&filter_user=' . urlencode($filter_user) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                                       class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-100 transition">
                                        Terakhir<i class="fas fa-chevron-right ml-1"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
