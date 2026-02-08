<?php
require_once '../config.php';
require_once '../includes/functions.php';

// Cek login dan role admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$id = $_GET['id'] ?? null;
if (!$id) redirect('galeri.php');

// Fetch album data
$stmt = $pdo->prepare("SELECT * FROM albums WHERE id = ?");
$stmt->execute([$id]);
$album = $stmt->fetch();

if (!$album) redirect('galeri.php');

// Fetch photos
$stmt = $pdo->prepare("SELECT * FROM gallery_photos WHERE album_id = ? ORDER BY created_at DESC");
$stmt->execute([$id]);
$photos = $stmt->fetchAll();

$pageTitle = "Kelola Foto: " . htmlspecialchars($album['title']);
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="p-6">
    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 mb-1">Kelola Foto</h1>
            <p class="text-gray-500">Album: <span class="font-semibold text-[#1F7A4D]"><?php echo htmlspecialchars($album['title']); ?></span></p>
        </div>
        <div class="flex gap-2">
            <a href="galeri.php" class="bg-gray-100 text-gray-600 px-4 py-2 rounded-lg hover:bg-gray-200 transition">
                <i class="fas fa-arrow-left mr-2"></i> Kembali
            </a>
            <button onclick="document.getElementById('uploadModal').classList.remove('hidden')" class="bg-[#1F7A4D] text-white px-4 py-2 rounded-lg hover:bg-[#145233] transition shadow-md">
                <i class="fas fa-cloud-upload-alt mr-2"></i> Upload Foto
            </button>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm">
            <p><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        </div>
    <?php endif; ?>

    <!-- Photos Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <?php if (empty($photos)): ?>
            <div class="col-span-full text-center py-12 bg-white rounded-xl shadow-sm border border-gray-100 border-dashed">
                <i class="fas fa-images text-4xl text-gray-300 mb-4"></i>
                <p class="text-gray-500">Belum ada foto dalam album ini.</p>
                <button onclick="document.getElementById('uploadModal').classList.remove('hidden')" class="text-[#1F7A4D] font-medium mt-2 hover:underline">
                    Upload foto sekarang
                </button>
            </div>
        <?php else: ?>
            <?php foreach ($photos as $photo): ?>
                <div class="group relative aspect-square bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shadow-sm">
                    <img src="../assets/uploads/gallery/<?php echo $photo['image_path']; ?>" alt="Foto" class="w-full h-full object-cover">
                    
                    <!-- Overlay Actions -->
                    <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                        <a href="../assets/uploads/gallery/<?php echo $photo['image_path']; ?>" target="_blank" class="p-2 bg-white/20 text-white rounded-full hover:bg-white/40 backdrop-blur-sm" title="Lihat">
                            <i class="fas fa-eye"></i>
                        </a>
                        <!-- Delete Button -->
                        <!-- Notice: Using process-galeri.php for delete action -->
                        <a href="process-galeri.php?action=delete_photo&id=<?php echo $photo['id']; ?>&album_id=<?php echo $album['id']; ?>" 
                           onclick="return confirm('Hapus foto ini?')"
                           class="p-2 bg-red-500/80 text-white rounded-full hover:bg-red-600 backdrop-blur-sm" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>

                    <!-- Caption (if any) -->
                    <?php if ($photo['caption']): ?>
                        <div class="absolute bottom-0 left-0 right-0 bg-black/60 text-white text-xs p-1 truncate text-center backdrop-blur-sm">
                            <?php echo htmlspecialchars($photo['caption']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Upload Modal -->
<div id="uploadModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-lg w-full overflow-hidden transform transition-all">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50">
            <h3 class="text-lg font-bold text-gray-800">Upload Foto</h3>
            <button onclick="document.getElementById('uploadModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form action="process-galeri.php" method="POST" enctype="multipart/form-data" class="p-6">
            <input type="hidden" name="action" value="upload_photos">
            <input type="hidden" name="album_id" value="<?php echo $album['id']; ?>">
            
            <div class="mb-6">
                <div class="flex items-center justify-center w-full">
                    <label for="photos" class="flex flex-col items-center justify-center w-full h-48 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100 transition">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <i class="fas fa-cloud-upload-alt text-4xl text-[#1F7A4D] mb-3"></i>
                            <p class="mb-2 text-sm text-gray-500"><span class="font-semibold text-gray-700">Klik untuk pilih foto</span></p>
                            <p class="text-xs text-gray-500">Bisa pilih banyak foto sekaligus (Multiple)</p>
                        </div>
                        <input id="photos" name="photos[]" type="file" class="hidden" multiple accept="image/*" onchange="updateFileCount(this)" required />
                    </label>
                </div>
                <p id="file-count" class="text-center text-sm text-gray-600 mt-2 hidden">0 file dipilih</p>
            </div>
            
            <div class="flex justify-end gap-3">
                <button type="button" onclick="document.getElementById('uploadModal').classList.add('hidden')" class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg transition">
                    Batal
                </button>
                <button type="submit" class="px-6 py-2 bg-[#1F7A4D] text-white rounded-lg hover:bg-[#145233] transition font-medium shadow-md">
                    Upload Foto
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function updateFileCount(input) {
    const count = input.files ? input.files.length : 0;
    const text = document.getElementById('file-count');
    if (count > 0) {
        text.textContent = count + " file dipilih";
        text.classList.remove('hidden');
    } else {
        text.classList.add('hidden');
    }
}
</script>

</div>
</body>
</html>
