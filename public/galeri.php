<?php
require_once '../config.php';
require_once '../includes/functions.php';

$pageTitle = "Galeri Sekolah";
include '../includes/header.php';

// Fetch albums with cover image and photo count
try {
    $stmt = $pdo->query("SELECT a.*, u.full_name as author_name, 
                        (SELECT COUNT(*) FROM gallery_photos WHERE album_id = a.id) as photo_count 
                        FROM albums a 
                        LEFT JOIN users u ON a.created_by = u.id 
                        ORDER BY a.created_at DESC");
    $albums = $stmt->fetchAll();
} catch (PDOException $e) {
    $albums = [];
    error_log("Error fetching albums: " . $e->getMessage());
}

// Fetch recent photos for the "Foto Terbaru" section
try {
    $stmt = $pdo->query("SELECT p.*, a.title as album_title 
                        FROM gallery_photos p 
                        JOIN albums a ON p.album_id = a.id 
                        ORDER BY p.created_at DESC LIMIT 12");
    $recentPhotos = $stmt->fetchAll();
} catch (PDOException $e) {
    $recentPhotos = [];
    error_log("Error fetching recent photos: " . $e->getMessage());
}

// Prepare data for JS modal
$galleryData = [];
foreach ($albums as $album) {
    // Fetch photos for each album
    $stmt = $pdo->prepare("SELECT * FROM gallery_photos WHERE album_id = ? ORDER BY sort_order ASC, created_at DESC");
    $stmt->execute([$album['id']]);
    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $galleryData[$album['id']] = [
        'title' => $album['title'],
        'description' => $album['description'],
        'photos' => array_map(function($photo) {
            return [
                'id' => $photo['id'],
                'url' => APP_URL . '/assets/uploads/gallery/' . $photo['image_path'],
                'caption' => $photo['caption'] ?: '',
                'date' => date('d M Y', strtotime($photo['created_at']))
            ];
        }, $photos)
    ];
}
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Hero Section -->
    <div class="relative rounded-2xl overflow-hidden mb-12 shadow-lg">
        <div class="absolute inset-0 bg-gradient-to-r from-[#1F7A4D] to-[#145233] opacity-90"></div>
        <div class="relative z-10 px-8 py-12 md:py-16 text-white text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-4 drop-shadow-md">Galeri Sekolah</h1>
            <p class="text-xl opacity-90 drop-shadow-sm">Momen berharga dan kegiatan di SMA Negeri 1 Kualuh Hulu</p>
        </div>
    </div>

    <!-- Albums Grid -->
    <div class="mb-12">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 border-l-4 border-[#1F7A4D] pl-3">Album Foto</h2>
        
        <?php if (empty($albums)): ?>
            <div class="bg-gray-50 rounded-xl p-8 text-center border border-gray-100">
                <div class="inline-block p-4 bg-white rounded-full shadow-sm mb-4">
                    <i class="fas fa-images text-4xl text-gray-300"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900">Belum ada album</h3>
                <p class="text-gray-500 mt-1">Galeri foto akan segera diupdate.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach($albums as $album): ?>
                <div class="bg-white rounded-xl shadow-sm hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 overflow-hidden border border-gray-100 flex flex-col h-full group">
                    <div class="relative h-56 overflow-hidden">
                        <?php if ($album['cover_image']): ?>
                            <img src="<?php echo APP_URL . '/assets/uploads/gallery/' . $album['cover_image']; ?>" 
                                 alt="<?php echo htmlspecialchars($album['title']); ?>" 
                                 class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                        <?php else: ?>
                            <div class="w-full h-full bg-gray-200 flex items-center justify-center">
                                <i class="fas fa-image text-gray-400 text-4xl"></i>
                            </div>
                        <?php endif; ?>
                        
                        <div class="absolute inset-0 bg-black/20 group-hover:bg-black/10 transition-colors"></div>
                        
                        <div class="absolute top-4 right-4 bg-black/60 backdrop-blur-sm text-white px-3 py-1 rounded-full text-xs font-medium">
                            <i class="fas fa-camera mr-1"></i><?php echo $album['photo_count']; ?> foto
                        </div>
                    </div>
                    
                    <div class="p-6 flex-1 flex flex-col">
                        <div class="flex-1">
                            <h3 class="font-bold text-lg text-gray-800 mb-2 group-hover:text-[#1F7A4D] transition-colors"><?php echo htmlspecialchars($album['title']); ?></h3>
                            <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?php echo htmlspecialchars($album['description']); ?></p>
                        </div>
                        
                        <div class="flex justify-between items-center text-sm text-gray-500 pt-4 border-t border-gray-50 mt-4">
                            <span>
                                <i class="far fa-calendar mr-1"></i>
                                <?php echo date('d M Y', strtotime($album['created_at'])); ?>
                            </span>
                            <button onclick="openGallery(<?php echo $album['id']; ?>)" 
                                    class="text-[#1F7A4D] hover:text-[#145233] font-semibold flex items-center bg-green-50 px-3 py-1.5 rounded-lg hover:bg-green-100 transition">
                                Lihat Album <i class="fas fa-arrow-right ml-2 text-xs"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Recent Photos -->
    <div class="mb-12">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800 border-l-4 border-[#F2C94C] pl-3">Foto Terbaru</h2>
        </div>
        
        <?php if (empty($recentPhotos)): ?>
            <p class="text-gray-500 italic">Belum ada foto terbaru.</p>
        <?php else: ?>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
                <?php foreach($recentPhotos as $index => $photo): ?>
                <div class="aspect-square overflow-hidden rounded-xl cursor-pointer hover:opacity-90 transition-opacity relative group shadow-sm border border-gray-100">
                    <img src="<?php echo APP_URL . '/assets/uploads/gallery/' . $photo['image_path']; ?>" 
                         alt="<?php echo htmlspecialchars($photo['caption']); ?>" 
                         class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                         onclick="openPhotoFromRecent(<?php echo $index; ?>)">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-2">
                        <p class="text-white text-xs truncate w-full"><?php echo htmlspecialchars($photo['caption'] ?: $photo['album_title']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- Gallery Modal -->
<div id="galleryModal" class="fixed inset-0 bg-black/95 hidden z-50 backdrop-blur-sm transition-opacity duration-300">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl w-full max-w-6xl max-h-[90vh] overflow-hidden flex flex-col shadow-2xl">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <div>
                    <h3 class="text-xl font-bold text-gray-800" id="modalTitle"></h3>
                    <p class="text-sm text-gray-500 mt-0.5" id="modalDescription"></p>
                </div>
                <button onclick="closeGallery()" class="text-gray-400 hover:text-red-500 transition p-2 rounded-full hover:bg-red-50">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="p-6 overflow-y-auto flex-1 bg-gray-50/50 custom-scrollbar">
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4" id="modalGallery">
                    <!-- Photos will be loaded here -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Single Photo Modal (Lightbox) -->
<div id="photoModal" class="fixed inset-0 bg-black/95 hidden z-[60] backdrop-blur-md">
    <div class="absolute top-4 right-4 z-20">
        <button onclick="closePhotoModal()" class="text-white/70 hover:text-white bg-white/10 hover:bg-white/20 rounded-full p-2 transition">
            <i class="fas fa-times text-2xl"></i>
        </button>
    </div>

    <div class="flex items-center justify-center h-screen w-full p-4 relative">
        <button onclick="prevPhoto()" class="absolute left-4 z-10 text-white/70 hover:text-white bg-black/20 hover:bg-black/40 p-3 rounded-full transition hidden md:block">
            <i class="fas fa-chevron-left text-2xl"></i>
        </button>
        
        <div class="max-w-5xl max-h-[85vh] relative group">
            <img id="lightboxImage" src="" alt="" class="max-w-full max-h-[80vh] object-contain rounded-lg shadow-2xl">
            <div class="absolute bottom-0 left-0 right-0 p-4 bg-gradient-to-t from-black/80 to-transparent text-white rounded-b-lg">
                <h4 id="lightboxCaption" class="font-semibold text-lg"></h4>
                <p id="lightboxDate" class="text-sm opacity-80"></p>
            </div>
        </div>

        <button onclick="nextPhoto()" class="absolute right-4 z-10 text-white/70 hover:text-white bg-black/20 hover:bg-black/40 p-3 rounded-full transition hidden md:block">
            <i class="fas fa-chevron-right text-2xl"></i>
        </button>
    </div>
</div>

<script>
// Pass PHP data to JS
const galleryData = <?php echo json_encode($galleryData); ?>;
const recentPhotosData = <?php echo json_encode(array_map(function($p) {
    return [
        'id' => $p['id'],
        'url' => APP_URL . '/assets/uploads/gallery/' . $p['image_path'],
        'caption' => $p['caption'] ?: $p['album_title'],
        'date' => date('d M Y', strtotime($p['created_at']))
    ];
}, $recentPhotos)); ?>;

let currentViewerPhotos = [];
let currentPhotoIndex = 0;

function openGallery(albumId) {
    const album = galleryData[albumId];
    if (!album) return;
    
    document.getElementById('modalTitle').textContent = album.title;
    document.getElementById('modalDescription').textContent = album.description;
    
    const galleryContainer = document.getElementById('modalGallery');
    galleryContainer.innerHTML = '';
    
    if (album.photos.length === 0) {
        galleryContainer.innerHTML = '<div class="col-span-full text-center py-10 text-gray-400">Belum ada foto di album ini.</div>';
    } else {
        album.photos.forEach((photo, index) => {
            const div = document.createElement('div');
            div.className = 'group relative aspect-square rounded-lg overflow-hidden cursor-pointer shadow-sm border border-gray-200';
            div.onclick = () => openLightbox(album.photos, index);
            div.innerHTML = `
                <img src="${photo.url}" alt="${photo.caption}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition-colors flex items-center justify-center opacity-0 group-hover:opacity-100">
                    <i class="fas fa-search-plus text-white text-2xl drop-shadow-lg"></i>
                </div>
            `;
            galleryContainer.appendChild(div);
        });
    }
    
    document.getElementById('galleryModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function openPhotoFromRecent(index) {
    openLightbox(recentPhotosData, index);
}

function openLightbox(photos, index) {
    currentViewerPhotos = photos;
    currentPhotoIndex = index;
    updateLightbox();
    document.getElementById('photoModal').classList.remove('hidden');
}

function updateLightbox() {
    if (currentViewerPhotos.length === 0) return;
    
    const photo = currentViewerPhotos[currentPhotoIndex];
    document.getElementById('lightboxImage').src = photo.url;
    document.getElementById('lightboxCaption').textContent = photo.caption;
    document.getElementById('lightboxDate').textContent = photo.date;
}

function closeGallery() {
    document.getElementById('galleryModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
}

function closePhotoModal() {
    document.getElementById('photoModal').classList.add('hidden');
    // Check if gallery modal is open, if so don't enable scroll
    if (document.getElementById('galleryModal').classList.contains('hidden')) {
        document.body.style.overflow = 'auto';
    }
}

function nextPhoto() {
    if (currentViewerPhotos.length > 0) {
        currentPhotoIndex = (currentPhotoIndex + 1) % currentViewerPhotos.length;
        updateLightbox();
    }
}

function prevPhoto() {
    if (currentViewerPhotos.length > 0) {
        currentPhotoIndex = (currentPhotoIndex - 1 + currentViewerPhotos.length) % currentViewerPhotos.length;
        updateLightbox();
    }
}

// Keyboard navigation
document.addEventListener('keydown', function(e) {
    if (document.getElementById('photoModal').classList.contains('hidden')) return;
    
    if (e.key === 'ArrowRight') nextPhoto();
    if (e.key === 'ArrowLeft') prevPhoto();
    if (e.key === 'Escape') closePhotoModal();
});
</script>

<style>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: #f1f1f1;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>

<?php include '../includes/footer.php'; ?>