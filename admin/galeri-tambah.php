<?php
require_once '../config.php';
require_once '../includes/functions.php';

// Cek login dan role admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$pageTitle = "Tambah Album Baru";
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Tambah Album Baru</h1>
        <a href="galeri.php" class="text-gray-600 hover:text-gray-800 transition">
            <i class="fas fa-arrow-left mr-2"></i> Kembali
        </a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-2xl mx-auto">
        <form action="process-galeri.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_album">
            
            <div class="mb-6">
                <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Judul Album</label>
                <input type="text" id="title" name="title" required
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D] transition"
                    placeholder="Contoh: Kegiatan Porseni 2024">
            </div>
            
            <div class="mb-6">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                <textarea id="description" name="description" rows="4"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D] transition"
                    placeholder="Deskripsi singkat tentang album ini..."></textarea>
            </div>
            
            <div class="mb-8">
                <label for="cover_image" class="block text-sm font-medium text-gray-700 mb-2">Foto Sampul</label>
                <div class="flex items-center justify-center w-full">
                    <label for="cover_image" class="flex flex-col items-center justify-center w-full h-64 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100 transition">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-4"></i>
                            <p class="mb-2 text-sm text-gray-500"><span class="font-semibold">Klik untuk upload</span></p>
                            <p class="text-xs text-gray-500">PNG, JPG or WEBP (MAX. 2MB)</p>
                        </div>
                        <input id="cover_image" name="cover_image" type="file" class="hidden" accept="image/*" onchange="previewImage(this)" />
                    </label>
                </div>
                <div id="image-preview" class="mt-4 hidden text-center">
                    <img src="" alt="Preview" class="max-h-48 mx-auto rounded-lg shadow-sm">
                </div>
            </div>
            
            <div class="flex justify-end">
                <button type="submit" class="bg-[#1F7A4D] text-white px-6 py-3 rounded-lg hover:bg-[#145233] transition font-medium shadow-md">
                    <i class="fas fa-save mr-2"></i> Simpan Album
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
