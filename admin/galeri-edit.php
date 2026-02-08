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

$pageTitle = "Edit Album: " . htmlspecialchars($album['title']);
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Edit Album</h1>
        <a href="galeri.php" class="text-gray-600 hover:text-gray-800 transition">
            <i class="fas fa-arrow-left mr-2"></i> Kembali
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl mx-auto">
        <form action="process-galeri.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit_album">
            <input type="hidden" name="id" value="<?php echo $album['id']; ?>">
            
            <div class="mb-6">
                <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Judul Album</label>
                <input type="text" id="title" name="title" required
                    value="<?php echo htmlspecialchars($album['title']); ?>"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D] transition">
            </div>
            
            <div class="mb-6">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                <textarea id="description" name="description" rows="4"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D] transition"><?php echo htmlspecialchars($album['description']); ?></textarea>
            </div>
            
            <div class="mb-8">
                <label for="cover_image" class="block text-sm font-medium text-gray-700 mb-2">Foto Sampul</label>
                
                <?php if ($album['cover_image']): ?>
                    <div class="mb-4">
                        <p class="text-sm text-gray-500 mb-2">Foto Saat Ini:</p>
                        <img src="../assets/uploads/gallery/<?php echo $album['cover_image']; ?>" alt="Current Cover" class="h-32 rounded-lg shadow-sm object-cover">
                    </div>
                <?php endif; ?>

                <div class="flex items-center justify-center w-full">
                    <label for="cover_image" class="flex flex-col items-center justify-center w-full h-32 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100 transition">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2"></i>
                            <p class="text-sm text-gray-500"><span class="font-semibold">Klik untuk ganti foto</span></p>
                        </div>
                        <input id="cover_image" name="cover_image" type="file" class="hidden" accept="image/*" onchange="previewImage(this)" />
                    </label>
                </div>
                <!-- Preview for new image -->
                <div id="image-preview" class="mt-4 hidden text-center">
                    <p class="text-sm text-green-600 mb-2">Foto Baru:</p>
                    <img src="" alt="Preview" class="max-h-48 mx-auto rounded-lg shadow-sm">
                </div>
            </div>
            
            <div class="flex justify-end">
                <button type="submit" class="bg-[#1F7A4D] text-white px-6 py-3 rounded-lg hover:bg-[#145233] transition font-medium shadow-md">
                    <i class="fas fa-save mr-2"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(input) {
    const preview = document.getElementById('image-preview');
    const previewImg = preview.querySelector('img');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.classList.remove('hidden');
        }
        
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.classList.add('hidden');
    }
}
</script>

</div>
</body>
</html>
