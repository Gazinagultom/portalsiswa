<?php
require_once '../config.php';
requireLogin();
checkRole(['siswa']);

$pageTitle = "Materi Pembelajaran";

// Get student data
$stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Get filter parameters
$mapel = $_GET['mapel'] ?? 'all';
$semester = $_GET['semester'] ?? 'all';
$type = $_GET['type'] ?? 'all';

// Get student's subjects
$stmt = $pdo->prepare("
    SELECT DISTINCT mp.* 
    FROM academic_schedules ac
    LEFT JOIN mata_pelajaran mp ON ac.mata_pelajaran_id = mp.id
    WHERE ac.kelas_id = ?
    ORDER BY mp.nama
");
$stmt->execute([$student['kelas_id']]);
$subjects = $stmt->fetchAll();

// Build query for materials
$where = ["lm.is_published = 1"];
$params = [];

// Only show materials for subjects the student takes
$where[] = "lm.mata_pelajaran_id IN (SELECT mata_pelajaran_id FROM academic_schedules WHERE kelas_id = ?)";
$params[] = $student['kelas_id'];

if ($mapel != 'all') {
    $where[] = "lm.mata_pelajaran_id = ?";
    $params[] = $mapel;
}

if ($semester != 'all') {
    $where[] = "mp.semester = ?";
    $params[] = $semester;
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Get learning materials
$stmt = $pdo->prepare("
    SELECT lm.*, 
           mp.nama as mapel_nama,
           mp.semester,
           u.full_name as guru_nama
    FROM learning_materials lm
    LEFT JOIN mata_pelajaran mp ON lm.mata_pelajaran_id = mp.id
    LEFT JOIN teachers t ON lm.teacher_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    $whereClause
    ORDER BY lm.created_at DESC
");
$stmt->execute($params);
$materials = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Materi Pembelajaran</h1>
        <p class="text-gray-600">Download materi pelajaran dari guru</p>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo count($materials); ?></div>
                <p class="text-sm text-gray-500">Total Materi</p>
            </div>
        </div>
        
        <?php
        // Count by file type
        $pdfCount = 0;
        $docCount = 0;
        $pptCount = 0;
        $otherCount = 0;
        
        foreach($materials as $material) {
            $ext = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
            if ($ext == 'pdf') $pdfCount++;
            elseif (in_array($ext, ['doc', 'docx'])) $docCount++;
            elseif (in_array($ext, ['ppt', 'pptx'])) $pptCount++;
            else $otherCount++;
        }
        ?>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-red-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-red-600"><?php echo $pdfCount; ?></div>
                <p class="text-sm text-gray-500">File PDF</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo $docCount; ?></div>
                <p class="text-sm text-gray-500">Dokumen</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo $pptCount; ?></div>
                <p class="text-sm text-gray-500">Presentasi</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <form method="GET" class="space-y-4 md:space-y-0 md:flex md:items-center md:space-x-4">
            <div class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Mata Pelajaran</label>
                    <select name="mapel" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="all" <?php echo $mapel == 'all' ? 'selected' : ''; ?>>Semua Mapel</option>
                        <?php foreach($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>" 
                                <?php echo $mapel == $subject['id'] ? 'selected' : ''; ?>>
                                <?php echo $subject['nama']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Semester</label>
                    <select name="semester" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="all" <?php echo $semester == 'all' ? 'selected' : ''; ?>>Semua Semester</option>
                        <option value="1" <?php echo $semester == '1' ? 'selected' : ''; ?>>Semester 1</option>
                        <option value="2" <?php echo $semester == '2' ? 'selected' : ''; ?>>Semester 2</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis File</label>
                    <select name="type" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="all" <?php echo $type == 'all' ? 'selected' : ''; ?>>Semua Jenis</option>
                        <option value="pdf" <?php echo $type == 'pdf' ? 'selected' : ''; ?>>PDF</option>
                        <option value="doc" <?php echo $type == 'doc' ? 'selected' : ''; ?>>Dokumen</option>
                        <option value="ppt" <?php echo $type == 'ppt' ? 'selected' : ''; ?>>Presentasi</option>
                    </select>
                </div>
            </div>
            
            <div class="md:mt-6">
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Materials List -->
    <div class="bg-white rounded-xl shadow overflow-hidden">
        <div class="px-6 py-4 border-b flex justify-between items-center">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-book-open text-blue-500 mr-2"></i>Daftar Materi
            </h2>
            
            <div class="flex items-center space-x-2">
                <span class="text-sm text-gray-500">
                    <?php echo count($materials); ?> materi ditemukan
                </span>
            </div>
        </div>
        
        <div class="p-6">
            <?php if ($materials): ?>
                <div class="space-y-4">
                    <?php foreach($materials as $material): 
                        $fileExt = strtolower(pathinfo($material['file_path'], PATHINFO_EXTENSION));
                        $fileIcon = 'fa-file';
                        $fileColor = 'text-gray-600';
                        $fileType = 'File';
                        
                        switch($fileExt) {
                            case 'pdf':
                                $fileIcon = 'fa-file-pdf';
                                $fileColor = 'text-red-600';
                                $fileType = 'PDF';
                                break;
                            case 'doc':
                            case 'docx':
                                $fileIcon = 'fa-file-word';
                                $fileColor = 'text-blue-600';
                                $fileType = 'Dokumen';
                                break;
                            case 'ppt':
                            case 'pptx':
                                $fileIcon = 'fa-file-powerpoint';
                                $fileColor = 'text-orange-600';
                                $fileType = 'Presentasi';
                                break;
                            case 'xls':
                            case 'xlsx':
                                $fileIcon = 'fa-file-excel';
                                $fileColor = 'text-green-600';
                                $fileType = 'Spreadsheet';
                                break;
                            case 'zip':
                            case 'rar':
                                $fileIcon = 'fa-file-archive';
                                $fileColor = 'text-yellow-600';
                                $fileType = 'Archive';
                                break;
                        }
                        
                        $fileSize = $material['file_size'];
                        $fileSizeFormatted = $fileSize >= 1048576 
                            ? round($fileSize / 1048576, 2) . ' MB'
                            : round($fileSize / 1024, 2) . ' KB';
                    ?>
                    <div class="border rounded-xl p-4 hover:shadow-lg transition-shadow">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="h-14 w-14 rounded-lg bg-gray-100 flex items-center justify-center">
                                    <i class="fas <?php echo $fileIcon; ?> <?php echo $fileColor; ?> text-2xl"></i>
                                </div>
                            </div>
                            
                            <div class="ml-4 flex-1">
                                <div class="flex flex-col md:flex-row md:items-center justify-between">
                                    <div>
                                        <h3 class="font-bold text-lg text-gray-800"><?php echo $material['title']; ?></h3>
                                        <div class="flex items-center text-sm text-gray-600 mt-1">
                                            <span class="flex items-center mr-4">
                                                <i class="fas fa-book mr-1"></i>
                                                <?php echo $material['mapel_nama']; ?>
                                            </span>
                                            <span class="flex items-center">
                                                <i class="fas fa-user mr-1"></i>
                                                <?php echo $material['guru_nama']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-2 md:mt-0 text-right">
                                        <span class="inline-block px-3 py-1 bg-gray-100 text-gray-800 text-xs rounded-full">
                                            Semester <?php echo $material['semester']; ?>
                                        </span>
                                        <div class="text-sm text-gray-500 mt-1">
                                            <?php echo date('d M Y', strtotime($material['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if ($material['description']): ?>
                                    <p class="text-gray-700 mt-3 text-sm">
                                        <?php echo nl2br($material['description']); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <div class="flex justify-between items-center mt-4">
                                    <div class="text-sm text-gray-500">
                                        <span class="flex items-center">
                                            <i class="fas <?php echo $fileIcon; ?> mr-2 <?php echo $fileColor; ?>"></i>
                                            <?php echo $fileType; ?> • <?php echo $fileSizeFormatted; ?>
                                        </span>
                                    </div>
                                    
                                    <div class="flex space-x-2">
                                        <a href="<?= APP_URL ?>/assets/uploads/materials/<?php echo $material['file_path']; ?>" 
                                           target="_blank"
                                           class="px-3 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm">
                                            <i class="fas fa-eye mr-1"></i>Preview
                                        </a>
                                        
                                        <a href="<?= APP_URL ?>/assets/uploads/materials/<?php echo $material['file_path']; ?>" 
                                           download
                                           class="px-3 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm">
                                            <i class="fas fa-download mr-1"></i>Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-book text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">Belum ada materi pembelajaran</p>
                    <p class="text-gray-400 text-sm mt-2">Guru akan mengupload materi pembelajaran di sini</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Downloads -->
    <div class="mt-8 bg-white rounded-xl shadow">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-history text-purple-500 mr-2"></i>Download Terakhir
            </h2>
        </div>
        
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Materi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mata Pelajaran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Download</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ukuran</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-medium text-gray-900">Materi Aljabar Kelas 10</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-gray-700">Matematika</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-gray-700">15 Mar 2024</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="text-gray-700">2.4 MB</span>
                            </td>
                        </tr>
                        <!-- Add more recent downloads -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
// File preview in modal
function previewFile(url, title) {
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center p-4';
    modal.innerHTML = `
        <div class="bg-white rounded-xl w-full max-w-4xl max-h-[90vh] overflow-hidden">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800">${title}</h3>
                <button onclick="this.parentNode.parentNode.parentNode.remove()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-6 h-[calc(90vh-80px)]">
                <iframe src="${url}" class="w-full h-full border-0"></iframe>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

// Quick download all
function downloadAllMaterials() {
    if (!confirm('Download semua materi? Ini mungkin memakan waktu beberapa saat.')) {
        return;
    }
    
    const materials = <?php echo json_encode(array_column($materials, 'file_path')); ?>;
    let downloaded = 0;
    
    materials.forEach((file, index) => {
        setTimeout(() => {
            const link = document.createElement('a');
            link.href = `<?= APP_URL ?>/assets/uploads/materials/${file}`;
            link.download = file;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            downloaded++;
            if (downloaded === materials.length) {
                alert('Semua materi berhasil didownload!');
            }
        }, index * 1000); // Stagger downloads
    });
}

// Search within materials
function searchMaterials() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const materials = document.querySelectorAll('.border.rounded-xl');
    
    materials.forEach(material => {
        const title = material.querySelector('h3').textContent.toLowerCase();
        const description = material.querySelector('p.text-gray-700')?.textContent.toLowerCase() || '';
        const mapel = material.querySelector('span:first-child').textContent.toLowerCase();
        
        if (title.includes(searchTerm) || description.includes(searchTerm) || mapel.includes(searchTerm)) {
            material.style.display = 'block';
        } else {
            material.style.display = 'none';
        }
    });
}

// Initialize search
document.addEventListener('DOMContentLoaded', function() {
    // Add search input if not exists
    if (!document.getElementById('searchInput')) {
        const header = document.querySelector('.px-6.py-4.border-b');
        if (header) {
            const searchDiv = document.createElement('div');
            searchDiv.className = 'mt-4 md:mt-0';
            searchDiv.innerHTML = `
                <div class="relative">
                    <input type="text" id="searchInput" 
                           placeholder="Cari materi..." 
                           class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg w-full md:w-64"
                           onkeyup="searchMaterials()">
                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                </div>
            `;
            header.appendChild(searchDiv);
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>