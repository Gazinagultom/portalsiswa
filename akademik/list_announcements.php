<?php
// Get announcements
$stmt = $pdo->query("
    SELECT a.*, u.full_name as author_name 
    FROM announcements a 
    LEFT JOIN users u ON a.author_id = u.id 
    ORDER BY a.is_pinned DESC, a.publish_date DESC
");
$announcements = $stmt->fetchAll();
?>

<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Judul</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Penulis</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php if ($announcements): ?>
                <?php foreach($announcements as $ann): 
                    $isPublished = strtotime($ann['publish_date']) <= time();
                ?>
                <tr class="hover:bg-gray-50 <?php echo $ann['is_pinned'] ? 'bg-yellow-50' : ''; ?>">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <?php if ($ann['is_pinned']): ?>
                                <i class="fas fa-thumbtack text-yellow-500 mr-2" title="Pinned"></i>
                            <?php endif; ?>
                            <div>
                                <div class="font-medium text-gray-900"><?php echo $ann['title']; ?></div>
                                <div class="text-sm text-gray-500 truncate max-w-xs">
                                    <?php echo substr(strip_tags($ann['content']), 0, 60) . '...'; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs rounded-full 
                            <?php 
                                switch($ann['category']) {
                                    case 'akademik': echo 'bg-blue-100 text-blue-800'; break;
                                    case 'non-akademik': echo 'bg-green-100 text-green-800'; break;
                                    case 'penting': echo 'bg-red-100 text-red-800'; break;
                                    default: echo 'bg-gray-100 text-gray-800';
                                }
                            ?>">
                            <?php echo ucfirst($ann['category']); ?>
                        </span>
                    </td>
                    
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        <?php echo $ann['author_name']; ?>
                    </td>
                    
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">
                            <?php echo date('d M Y', strtotime($ann['publish_date'])); ?>
                        </div>
                        <div class="text-sm text-gray-500">
                            <?php echo date('H:i', strtotime($ann['publish_date'])); ?>
                        </div>
                    </td>
                    
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs rounded-full 
                            <?php echo $isPublished ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                            <?php echo $isPublished ? 'Published' : 'Scheduled'; ?>
                        </span>
                    </td>
                    
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <div class="flex space-x-2">
                            <a href="akademik.php?tab=announcements&action=edit&id=<?php echo $ann['id']; ?>" 
                               class="text-blue-600 hover:text-blue-900">
                                <i class="fas fa-edit"></i>
                            </a>
                            
                            <a href="akademik.php?tab=announcements&delete=<?php echo $ann['id']; ?>" 
                               onclick="return confirm('Yakin ingin menghapus pengumuman ini?')"
                               class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i>
                            </a>
                            
                            <a href="<?= APP_URL ?>/public/pengumuman.php#modal-<?php echo $ann['id']; ?>" 
                               target="_blank"
                               class="text-green-600 hover:text-green-900">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                        <i class="fas fa-bullhorn text-3xl mb-3 text-gray-300"></i>
                        <p>Belum ada pengumuman</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="mt-4 text-sm text-gray-500">
    Total: <?php echo count($announcements); ?> pengumuman
</div>