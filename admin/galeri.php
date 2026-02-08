<?php
require_once '../config.php';
require_once '../includes/functions.php';

// Cek login dan role admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$pageTitle = "Manajemen Galeri";
include '../includes/header.php';
include '../includes/sidebar.php'; // Sidebar includes the opening of main content wrapper

// Fetch albums
try {
    $stmt = $pdo->query("SELECT a.*, u.full_name as author_name, 
                        (SELECT COUNT(*) FROM gallery_photos WHERE album_id = a.id) as photo_count 
                        FROM albums a 
                        LEFT JOIN users u ON a.created_by = u.id 
                        ORDER BY a.created_at DESC");
    $albums = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching albums: " . $e->getMessage();
}
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Manajemen Galeri</h1>
        <a href="galeri-tambah.php" class="bg-[#1F7A4D] text-white px-4 py-2 rounded-lg hover:bg-[#145233] transition flex items-center shadow-md">
            <i class="fas fa-plus mr-2"></i> Tambah Album
        </a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm" role="alert">
            <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm" role="alert">
            <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($albums)): ?>
            <div class="col-span-full text-center py-12 bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="inline-block p-4 bg-gray-50 rounded-full mb-4">
                    <i class="fas fa-images text-4xl text-gray-300"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900">Belum ada album</h3>
                <p class="text-gray-500 mt-1 mb-6">Buat album pertama Anda untuk mulai menambahkan foto.</p>
                <a href="galeri-tambah.php" class="text-[#1F7A4D] font-semibold hover:text-[#145233]">
                    Buat Album Baru &rarr;
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($albums as $album): ?>
                <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition duration-300 overflow-hidden border border-gray-100 flex flex-col h-full">
                    <div class="relative h-48 bg-gray-200">
                        <?php if ($album['cover_image']): ?>
                            <img src="../assets/uploads/gallery/<?php echo $album['cover_image']; ?>" alt="<?php echo htmlspecialchars($album['title']); ?>" class="w-full h-full object-cover">
                        <?php else: ?>
                            <div class="flex items-center justify-center h-full text-gray-400">
                                <i class="fas fa-image text-4xl"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="absolute top-2 right-2 bg-black/60 text-white text-xs px-2 py-1 rounded-full backdrop-blur-sm">
                            <i class="fas fa-camera mr-1"></i> <?php echo $album['photo_count']; ?> Foto
                        </div>
                    </div>
                    
                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-gray-800 mb-2 line-clamp-1" title="<?php echo htmlspecialchars($album['title']); ?>">
                                <?php echo htmlspecialchars($album['title']); ?>
                            </h3>
                            <p class="text-gray-500 text-sm mb-4 line-clamp-2">
                                <?php echo htmlspecialchars($album['description']); ?>
                            </p>
                        </div>
                        
                        <div class="border-t border-gray-100 pt-4 mt-auto">
                            <div class="flex justify-between items-center text-xs text-gray-400 mb-4">
                                <span><i class="far fa-calendar mr-1"></i> <?php echo date('d M Y', strtotime($album['created_at'])); ?></span>
                                <span><i class="far fa-user mr-1"></i> <?php echo htmlspecialchars($album['author_name'] ?? 'Admin'); ?></span>
                            </div>
                            
                            <div class="flex gap-2">
                                <a href="galeri-foto.php?id=<?php echo $album['id']; ?>" class="flex-1 bg-green-50 text-[#1F7A4D] text-center py-2 rounded hover:bg-green-100 transition text-sm font-medium border border-[#1F7A4D]/20">
                                    <i class="fas fa-images mr-1"></i> Kelola Foto
                                </a>
                                <a href="galeri-edit.php?id=<?php echo $album['id']; ?>" class="w-10 flex items-center justify-center bg-yellow-50 text-yellow-600 rounded hover:bg-yellow-100 transition border border-yellow-200" title="Edit Album">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="process-galeri.php?action=delete_album&id=<?php echo $album['id']; ?>" onclick="return confirm('Yakin ingin menghapus album ini beserta seluruh fotonya?')" class="w-10 flex items-center justify-center bg-red-50 text-red-600 rounded hover:bg-red-100 transition border border-red-200" title="Hapus Album">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    // Close sidebar logic moved to sidebar.php or handled globally
</script>

</div> <!-- End of main content wrapper from sidebar.php -->

</body>
</html>
