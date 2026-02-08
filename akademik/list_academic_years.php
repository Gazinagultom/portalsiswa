<?php
require_once '../config.php';
require_once '../includes/functions.php';
requireLogin();
checkRole(['admin']);

$pageTitle = "Data Tahun Ajaran";

// Get unique academic years
$stmt = $pdo->query("
    SELECT DISTINCT tahun_ajaran FROM kelas ORDER BY tahun_ajaran DESC
");
$academic_years = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php require_once '../includes/header.php'; ?>
    <?php require_once '../includes/sidebar.php'; ?>
    
    <section class="p-4 md:p-6 bg-white rounded-lg shadow">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($pageTitle); ?></h1>
            <p class="mt-2 text-gray-600">Kelola data tahun ajaran yang tersedia di sistem</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tahun Ajaran</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if ($academic_years): ?>
                        <?php foreach($academic_years as $year): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($year['tahun_ajaran']); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                                <a href="?tab=academic_years&action=edit&tahun_ajaran=<?php echo urlencode($year['tahun_ajaran']); ?>" class="text-blue-600 hover:text-blue-800">Edit</a>
                                <a href="?tab=academic_years&action=delete&tahun_ajaran=<?php echo urlencode($year['tahun_ajaran']); ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Yakin?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="px-6 py-4 text-center text-gray-500">Tidak ada data</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    </main>
    <?php require_once '../includes/footer.php'; ?>
</body>
</html>
        </tbody>
    </table>
</div>
