<?php
// Get announcement data if editing
$announcement = [];
if ($action == 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    $announcement = $stmt->fetch();
}
?>

<div class="max-w-4xl mx-auto">
    <div class="p-6">
        <h2 class="text-xl font-semibold text-gray-800 mb-6">
            <i class="fas fa-edit text-blue-500 mr-2"></i>
            <?php echo $action == 'create' ? 'Buat Pengumuman Baru' : 'Edit Pengumuman'; ?>
        </h2>
        
        <form method="POST" action="">
            <div class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Judul Pengumuman *</label>
                    <input type="text" name="title" required 
                        value="<?php echo $announcement['title'] ?? ''; ?>"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Masukkan judul pengumuman">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kategori *</label>
                    <select name="category" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih Kategori</option>
                        <option value="akademik" <?php echo ($announcement['category'] ?? '') == 'akademik' ? 'selected' : ''; ?>>Akademik</option>
                        <option value="non-akademik" <?php echo ($announcement['category'] ?? '') == 'non-akademik' ? 'selected' : ''; ?>>Non-Akademik</option>
                        <option value="penting" <?php echo ($announcement['category'] ?? '') == 'penting' ? 'selected' : ''; ?>>Penting</option>
                        <option value="umum" <?php echo ($announcement['category'] ?? '') == 'umum' ? 'selected' : ''; ?>>Umum</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Konten *</label>
                    <textarea name="content" id="contentEditor" rows="10" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Tulis isi pengumuman di sini..."><?php echo $announcement['content'] ?? ''; ?></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Publikasi</label>
                        <input type="datetime-local" name="publish_date" 
                            value="<?php echo isset($announcement['publish_date']) ? date('Y-m-d\TH:i', strtotime($announcement['publish_date'])) : date('Y-m-d\TH:i'); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div class="flex items-center">
                        <div class="flex items-center h-5">
                            <input id="is_pinned" name="is_pinned" type="checkbox" 
                                <?php echo ($announcement['is_pinned'] ?? 0) ? 'checked' : ''; ?>
                                class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        </div>
                        <div class="ml-3 text-sm">
                            <label for="is_pinned" class="font-medium text-gray-700">Pin pengumuman</label>
                            <p class="text-gray-500">Tampilkan di atas daftar pengumuman</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 pt-6 border-t">
                    <a href="akademik.php?tab=announcements" 
                       class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        Batal
                    </a>
                    <button type="submit" 
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>
                        <?php echo $action == 'create' ? 'Simpan' : 'Update'; ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
// Simple text editor enhancement
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('contentEditor');
    
    // Add some basic formatting buttons
    const toolbar = document.createElement('div');
    toolbar.className = 'flex space-x-2 mb-2';
    
    const buttons = [
        { icon: 'bold', title: 'Bold', tag: '**' },
        { icon: 'italic', title: 'Italic', tag: '_' },
        { icon: 'list-ul', title: 'Bullet List', tag: '- ' },
        { icon: 'list-ol', title: 'Numbered List', tag: '1. ' }
    ];
    
    buttons.forEach(btn => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'px-3 py-1 border rounded text-gray-600 hover:bg-gray-50';
        button.innerHTML = `<i class="fas fa-${btn.icon}"></i>`;
        button.title = btn.title;
        
        button.addEventListener('click', function() {
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selectedText = textarea.value.substring(start, end);
            const newText = btn.tag + selectedText + (btn.tag.length === 2 ? btn.tag : '');
            
            textarea.value = textarea.value.substring(0, start) + newText + textarea.value.substring(end);
            textarea.focus();
            textarea.setSelectionRange(start + btn.tag.length, end + btn.tag.length);
        });
        
        toolbar.appendChild(button);
    });
    
    textarea.parentNode.insertBefore(toolbar, textarea);
});
</script>