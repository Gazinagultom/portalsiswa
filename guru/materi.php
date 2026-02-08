<?php
require_once '../config.php';
requireLogin();
checkRole(['guru']);

$pageTitle = "Materi Pembelajaran";

// Get teacher data
$stmt = $pdo->prepare("SELECT t.* FROM teachers t WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_material'])) {
    $title = sanitize($_POST['title']);
    $mapel_id = intval($_POST['mapel_id']);
    $description = sanitize($_POST['description'] ?? '');
    
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] == 0) {
        require_once '../includes/functions.php';
        
        $uploadResult = uploadFile($_FILES['material_file'], 'material');
        
        if (isset($uploadResult['error'])) {
            $error = $uploadResult['error'];
        } else {
            $fileName = $uploadResult['filename'];
            $fileType = $_FILES['material_file']['type'];
            $fileSize = $_FILES['material_file']['size'];
            
            $stmt = $pdo->prepare("
                INSERT INTO learning_materials 
                (teacher_id, mata_pelajaran_id, title, description, file_path, file_type, file_size)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$teacher['id'], $mapel_id, $title, $description, $fileName, $fileType, $fileSize])) {
                $success = "Materi berhasil diupload";
                
                // Log activity
                $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
                $stmt->execute([
                    $_SESSION['user_id'],
                    'create',
                    "Upload materi: $title"
                ]);
            } else {
                $error = "Gagal menyimpan data materi";
            }
        }
    } else {
        $error = "Silakan pilih file untuk diupload";
    }
}

// Handle material deletion
if (isset($_GET['delete'])) {
    $materialId = intval($_GET['delete']);
    
    // Get material info
    $stmt = $pdo->prepare("SELECT * FROM learning_materials WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$materialId, $teacher['id']]);
    $material = $stmt->fetch();
    
    if ($material) {
        // Delete file
        $filePath = UPLOAD_PATH . 'materials/' . $material['file_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM learning_materials WHERE id = ?");
        if ($stmt->execute([$materialId])) {
            $success = "Materi berhasil dihapus";
            
            // Log activity
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description) VALUES (?, ?, ?)");
            $stmt->execute([
                $_SESSION['user_id'],
                'delete',
                "Hapus materi: {$material['title']}"
            ]);
        }
    }
    
    header('Location: materi.php?success=' . urlencode($success));
    exit();
}

// Get teacher's subjects
$stmt = $pdo->prepare("
    SELECT DISTINCT mp.* 
    FROM academic_schedules ac
    LEFT JOIN mata_pelajaran mp ON ac.mata_pelajaran_id = mp.id
    WHERE ac.teacher_id = ?
    ORDER BY mp.nama
");
$stmt->execute([$teacher['id']]);
$subjects = $stmt->fetchAll();

// Get uploaded materials
$filterMapel = $_GET['mapel'] ?? 'all';
$filterSemester = $_GET['semester'] ?? 'all';

$where = ["lm.teacher_id = ?"];
$params = [$teacher['id']];

if ($filterMapel != 'all') {
    $where[] = "lm.mata_pelajaran_id = ?";
    $params[] = $filterMapel;
}

if ($filterSemester != 'all') {
    $where[] = "mp.semester = ?";
    $params[] = $filterSemester;
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

$stmt = $pdo->prepare("
    SELECT lm.*, mp.nama as mapel_nama, mp.semester
    FROM learning_materials lm
    LEFT JOIN mata_pelajaran mp ON lm.mata_pelajaran_id = mp.id
    $whereClause
    ORDER BY lm.created_at DESC
");
$stmt->execute($params);
$materials = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Materi Pembelajaran</h1>
        <p class="text-gray-600">Upload dan kelola materi pembelajaran untuk siswa</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($_GET['success'])): ?>
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-700"><?php echo $_GET['success']; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-red-700"><?php echo $error; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Upload Form -->
    <div class="bg-white rounded-xl shadow mb-6">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-upload text-blue-500 mr-2"></i>Upload Materi Baru
            </h2>
        </div>
        
        <div class="p-6">
            <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Judul Materi *</label>
                        <input type="text" name="title" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            placeholder="Contoh: Materi Aljabar Kelas 10">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Mata Pelajaran *</label>
                        <select name="mapel_id" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih Mata Pelajaran</option>
                            <?php foreach($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>">
                                    <?php echo $subject['nama']; ?> (Semester <?php echo $subject['semester']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi (Opsional)</label>
                    <textarea name="description" rows="2"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        placeholder="Deskripsi singkat tentang materi..."></textarea>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">File Materi *</label>
                    <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg">
                        <div class="space-y-1 text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="flex text-sm text-gray-600">
                                <label for="materialFile" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                    <span>Upload file</span>
                                    <input id="materialFile" name="material_file" type="file" class="sr-only" accept=".pdf,.ppt,.pptx,.doc,.docx,.xls,.xlsx">
                                </label>
                                <p class="pl-1">atau drag & drop</p>
                            </div>
                            <p class="text-xs text-gray-500">
                                PDF, PPT, DOC, XLS maksimal 10MB
                            </p>
                            <div id="materialFileName" class="text-sm text-gray-500 mt-2"></div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end">
                    <button type="submit" name="upload_material"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                        <i class="fas fa-cloud-upload-alt mr-2"></i>Upload Materi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mata Pelajaran</label>
                <select name="mapel" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $filterMapel == 'all' ? 'selected' : ''; ?>>Semua Mapel</option>
                    <?php foreach($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>" 
                            <?php echo $filterMapel == $subject['id'] ? 'selected' : ''; ?>>
                            <?php echo $subject['nama']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Semester</label>
                <select name="semester" class="px-4 py-2 border border-gray-300 rounded-lg">
                    <option value="all" <?php echo $filterSemester == 'all' ? 'selected' : ''; ?>>Semua Semester</option>
                    <option value="1" <?php echo $filterSemester == '1' ? 'selected' : ''; ?>>Semester 1</option>
                    <option value="2" <?php echo $filterSemester == '2' ? 'selected' : ''; ?>>Semester 2</option>
                </select>
            </div>
            
            <div class="md:mt-6">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Materials List -->
    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-file-alt text-green-500 mr-2"></i>Daftar Materi
                <span class="text-sm font-normal text-gray-500 ml-2">
                    (<?php echo count($materials); ?> materi)
                </span>
            </h2>
        </div>
        
        <div class="p-6">
            <?php if ($materials): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach($materials as $material): 
                        $fileIcon = 'fa-file';
                        $fileColor = 'text-gray-600';
                        
                        switch(strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION))) {
                            case 'pdf':
                                $fileIcon = 'fa-file-pdf';
                                $fileColor = 'text-red-600';
                                break;
                            case 'doc':
                            case 'docx':
                                $fileIcon = 'fa-file-word';
                                $fileColor = 'text-blue-600';
                                break;
                            case 'ppt':
                            case 'pptx':
                                $fileIcon = 'fa-file-powerpoint';
                                $fileColor = 'text-orange-600';
                                break;
                            case 'xls':
                            case 'xlsx':
                                $fileIcon = 'fa-file-excel';
                                $fileColor = 'text-green-600';
                                break;
                        }
                        
                        $fileSize = $material['file_size'];
                        $fileSizeFormatted = $fileSize >= 1048576 
                            ? round($fileSize / 1048576, 2) . ' MB'
                            : round($fileSize / 1024, 2) . ' KB';
                    ?>
                    <div class="border rounded-xl overflow-hidden hover:shadow-lg transition-shadow">
                        <div class="p-4">
                            <div class="flex items-start mb-3">
                                <div class="flex-shrink-0">
                                    <div class="h-12 w-12 rounded-lg bg-gray-100 flex items-center justify-center">
                                        <i class="fas <?php echo $fileIcon; ?> <?php echo $fileColor; ?> text-xl"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <h3 class="font-semibold text-gray-800 truncate"><?php echo $material['title']; ?></h3>
                                    <p class="text-sm text-gray-500"><?php echo $material['mapel_nama']; ?></p>
                                    <p class="text-xs text-gray-400 mt-1">
                                        <i class="far fa-clock mr-1"></i>
                                        <?php echo date('d M Y', strtotime($material['created_at'])); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <?php if ($material['description']): ?>
                                <p class="text-sm text-gray-600 mb-3 line-clamp-2">
                                    <?php echo $material['description']; ?>
                                </p>
                            <?php endif; ?>
                            
                            <div class="flex items-center justify-between text-sm text-gray-500">
                                <span>
                                    <i class="fas fa-download mr-1"></i>
                                    <?php echo $fileSizeFormatted; ?>
                                </span>
                                <span>Semester <?php echo $material['semester']; ?></span>
                            </div>
                        </div>
                        
                        <div class="border-t px-4 py-3 bg-gray-50 flex justify-between">
                            <a href="<?= APP_URL ?>/assets/uploads/materials/<?php echo $material['file_path']; ?>" 
                               target="_blank" 
                               class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                <i class="fas fa-eye mr-1"></i>Preview
                            </a>
                            
                            <div class="flex space-x-2">
                                <a href="<?= APP_URL ?>/assets/uploads/materials/<?php echo $material['file_path']; ?>" 
                                   download
                                   class="text-green-600 hover:text-green-800 text-sm font-medium">
                                    <i class="fas fa-download mr-1"></i>Download
                                </a>
                                
                                <button onclick="confirmDelete(<?php echo $material['id']; ?>, '<?php echo addslashes($material['title']); ?>')" 
                                        class="text-red-600 hover:text-red-800 text-sm font-medium">
                                    <i class="fas fa-trash mr-1"></i>Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-file-upload text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">Belum ada materi yang diupload</p>
                    <p class="text-gray-400 text-sm mt-2">Upload materi pertama Anda menggunakan form di atas</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// File input change handler
document.getElementById('materialFile').addEventListener('change', function(e) {
    const fileName = this.files[0]?.name || 'Belum ada file dipilih';
    document.getElementById('materialFileName').textContent = fileName;
});

// Confirm deletion
function confirmDelete(materialId, materialTitle) {
    if (confirm(`Apakah Anda yakin ingin menghapus materi "${materialTitle}"?`)) {
        window.location.href = `materi.php?delete=${materialId}`;
    }
}

// Format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}
</script>

<?php include '../includes/footer.php'; ?>