<?php
require_once '../config.php';

$pageTitle = "Pengumuman Sekolah";

// Get filter parameters
$category = $_GET['category'] ?? 'all';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
$where = ["a.publish_date <= NOW()"];
$params = [];

if ($category != 'all') {
    $where[] = "a.category = ?";
    $params[] = $category;
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Get total count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM announcements a $whereClause");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Get announcements
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name as author_name 
    FROM announcements a 
    LEFT JOIN users u ON a.author_id = u.id 
    $whereClause
    ORDER BY a.is_pinned DESC, a.publish_date DESC 
    LIMIT " . intval($limit) . " OFFSET " . intval($offset) . "
");
$stmt->execute($params);
$announcements = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="mb-8 text-center">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Pengumuman Sekolah</h1>
        <p class="text-gray-600">Informasi terbaru dari SMA Negeri 1 Kualuh Hulu</p>
    </div>

    <!-- Category Filter -->
    <div class="mb-8">
        <div class="flex flex-wrap gap-2 justify-center">
            <a href="pengumuman.php" 
               class="px-4 py-2 rounded-lg <?php echo $category == 'all' ? 'bg-[#1F7A4D] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                Semua
            </a>
            <a href="pengumuman.php?category=akademik" 
               class="px-4 py-2 rounded-lg <?php echo $category == 'akademik' ? 'bg-[#1F7A4D] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                Akademik
            </a>
            <a href="pengumuman.php?category=penting" 
               class="px-4 py-2 rounded-lg <?php echo $category == 'penting' ? 'bg-[#1F7A4D] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                Penting
            </a>
            <a href="pengumuman.php?category=non-akademik" 
               class="px-4 py-2 rounded-lg <?php echo $category == 'non-akademik' ? 'bg-[#1F7A4D] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                Non-Akademik
            </a>
            <a href="pengumuman.php?category=umum" 
               class="px-4 py-2 rounded-lg <?php echo $category == 'umum' ? 'bg-[#1F7A4D] text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                Umum
            </a>
        </div>
    </div>

    <!-- Announcements List -->
    <div class="space-y-6">
        <?php if ($announcements): ?>
            <?php foreach($announcements as $ann): ?>
                <div class="bg-white rounded-xl shadow overflow-hidden hover:shadow-lg transition-shadow duration-300">
                    <div class="p-6">
                        <div class="flex flex-col md:flex-row md:items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-start">
                                    <?php if ($ann['is_pinned']): ?>
                                        <div class="flex-shrink-0 mt-1 mr-3">
                                            <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded text-xs font-medium">
                                                <i class="fas fa-thumbtack mr-1"></i>Pinned
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <h2 class="text-xl font-bold text-gray-800">
                                                <?php echo $ann['title']; ?>
                                            </h2>
                                            
                                            <span class="text-sm text-gray-500 ml-4">
                                                <?php echo date('d M Y', strtotime($ann['publish_date'])); ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mt-2 flex items-center text-sm text-gray-600">
                                            <span class="flex items-center mr-4">
                                                <i class="fas fa-user mr-1"></i>
                                                <?php echo $ann['author_name']; ?>
                                            </span>
                                            
                                            <span class="flex items-center">
                                                <i class="fas fa-tag mr-1"></i>
                                                <?php 
                                                    switch($ann['category']) {
                                                        case 'akademik': echo 'Akademik'; break;
                                                        case 'non-akademik': echo 'Non-Akademik'; break;
                                                        case 'penting': echo 'Penting'; break;
                                                        default: echo 'Umum';
                                                    }
                                                ?>
                                            </span>
                                        </div>
                                        
                                        <div class="mt-4 text-gray-700">
                                            <?php 
                                            $content = strip_tags($ann['content']);
                                            if (strlen($content) > 200) {
                                                echo substr($content, 0, 200) . '...';
                                                echo '<button onclick="showFullContent(' . $ann['id'] . ')" class="text-[#1F7A4D] hover:text-[#145233] ml-1">Baca selengkapnya</button>';
                                            } else {
                                                echo $content;
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Full Content Modal -->
                <div id="modal-<?php echo $ann['id']; ?>" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
                    <div class="flex items-center justify-center min-h-screen p-4">
                        <div class="bg-white rounded-xl shadow-lg w-full max-w-4xl max-h-[90vh] overflow-hidden">
                            <div class="px-6 py-4 border-b flex justify-between items-center">
                                <h3 class="text-lg font-semibold text-gray-800"><?php echo $ann['title']; ?></h3>
                                <button onclick="hideModal(<?php echo $ann['id']; ?>)" class="text-gray-500 hover:text-gray-700">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div class="p-6 overflow-y-auto max-h-[calc(90vh-80px)]">
                                <div class="mb-4 text-sm text-gray-600">
                                    <div class="flex items-center space-x-4">
                                        <span class="flex items-center">
                                            <i class="fas fa-user mr-1"></i>
                                            <?php echo $ann['author_name']; ?>
                                        </span>
                                        <span class="flex items-center">
                                            <i class="fas fa-calendar mr-1"></i>
                                            <?php echo date('d F Y H:i', strtotime($ann['publish_date'])); ?>
                                        </span>
                                        <span class="flex items-center">
                                            <i class="fas fa-tag mr-1"></i>
                                            <?php echo $ann['category']; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="prose max-w-none">
                                    <?php echo nl2br($ann['content']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-bullhorn text-4xl text-gray-300 mb-4"></i>
                <p class="text-gray-500 text-lg">Tidak ada pengumuman</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="mt-8 flex justify-center">
            <nav class="flex items-center space-x-2">
                <?php if ($page > 1): ?>
                    <a href="pengumuman.php?page=<?php echo $page-1; ?><?php echo $category != 'all' ? "&category=$category" : ''; ?>" 
                       class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php 
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                
                for ($i = $start; $i <= $end; $i++): 
                ?>
                    <a href="pengumuman.php?page=<?php echo $i; ?><?php echo $category != 'all' ? "&category=$category" : ''; ?>" 
                       class="px-3 py-2 border rounded-lg <?php echo $i == $page ? 'bg-[#1F7A4D] text-white border-[#1F7A4D]' : 'border-gray-300 hover:bg-gray-50'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                    <a href="pengumuman.php?page=<?php echo $page+1; ?><?php echo $category != 'all' ? "&category=$category" : ''; ?>" 
                       class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    <?php endif; ?>
</div>

<script>
function showFullContent(id) {
    document.getElementById('modal-' + id).classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function hideModal(id) {
    document.getElementById('modal-' + id).classList.add('hidden');
    document.body.style.overflow = 'auto';
}

// Close modal with ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('[id^="modal-"]').forEach(modal => {
            modal.classList.add('hidden');
        });
        document.body.style.overflow = 'auto';
    }
});
</script>

<?php include '../includes/footer.php'; ?>