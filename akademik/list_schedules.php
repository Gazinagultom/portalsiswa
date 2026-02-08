<?php
// Get schedules with class and subject info
$stmt = $pdo->query("
    SELECT s.id, k.nama as kelas_nama, m.nama as mapel_nama
    FROM academic_schedules s
    LEFT JOIN kelas k ON s.kelas_id = k.id
    LEFT JOIN mata_pelajaran m ON s.mata_pelajaran_id = m.id
    ORDER BY k.tingkat, k.nama
");
$schedules = $stmt->fetchAll();
?>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kelas</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mata Pelajaran</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php if ($schedules): ?>
                <?php foreach($schedules as $schedule): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($schedule['kelas_nama'] ?? '-'); ?></div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-600"><?php echo htmlspecialchars($schedule['mapel_nama'] ?? '-'); ?></div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm space-x-2">
                        <a href="?tab=schedules&action=edit&id=<?php echo $schedule['id']; ?>" class="text-blue-600 hover:text-blue-800">Edit</a>
                        <a href="?tab=schedules&action=delete&id=<?php echo $schedule['id']; ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Yakin?')">Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="px-6 py-4 text-center text-gray-500">Tidak ada data</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
