<?php
require_once '../config.php';
requireLogin();
checkRole(['admin']);

$pageTitle = "Manajemen Akademik";

$tab = $_GET['tab'] ?? 'announcements';
$action = $_GET['action'] ?? null;
$id = $_GET['id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once '../includes/functions.php';
    
    switch($tab) {
        case 'announcements':
            if ($action == 'create' || $action == 'edit') {
                $title = sanitize($_POST['title']);
                $content = $_POST['content'];
                $category = sanitize($_POST['category']);
                $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;
                $publish_date = $_POST['publish_date'] ?? date('Y-m-d H:i:s');
                
                if ($action == 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO announcements (title, content, category, author_id, is_pinned, publish_date)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $result = $stmt->execute([
                        $title, $content, $category, $_SESSION['user_id'], $is_pinned, $publish_date
                    ]);
                    $success = "Pengumuman berhasil dibuat";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE announcements 
                        SET title = ?, content = ?, category = ?, is_pinned = ?, publish_date = ?
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([
                        $title, $content, $category, $is_pinned, $publish_date, $id
                    ]);
                    $success = "Pengumuman berhasil diupdate";
                }
                
                if ($result) {
                    header("Location: akademik.php?tab=announcements&success=" . urlencode($success));
                    exit();
                }
            }
            break;
            
        case 'subjects':
            if ($action == 'create' || $action == 'edit') {
                $kode = sanitize($_POST['kode']);
                $nama = sanitize($_POST['nama']);
                $tingkat = intval($_POST['tingkat']);
                $semester = intval($_POST['semester']);
                $kkm = intval($_POST['kkm']);
                
                if ($action == 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO mata_pelajaran (kode, nama, tingkat, semester, kkm)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $result = $stmt->execute([$kode, $nama, $tingkat, $semester, $kkm]);
                    $success = "Mata pelajaran berhasil ditambahkan";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE mata_pelajaran 
                        SET kode = ?, nama = ?, tingkat = ?, semester = ?, kkm = ?
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([$kode, $nama, $tingkat, $semester, $kkm, $id]);
                    $success = "Mata pelajaran berhasil diupdate";
                }
                
                if ($result) {
                    header("Location: akademik.php?tab=subjects&success=" . urlencode($success));
                    exit();
                }
            }
            break;
            
        case 'classes':
            if ($action == 'create' || $action == 'edit') {
                $nama = sanitize($_POST['nama']);
                $tingkat = intval($_POST['tingkat']);
                $wali_kelas_id = !empty($_POST['wali_kelas_id']) ? intval($_POST['wali_kelas_id']) : null;
                $tahun_ajaran = sanitize($_POST['tahun_ajaran']);
                $kapasitas = intval($_POST['kapasitas']);
                
                if ($action == 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO kelas (nama, tingkat, wali_kelas_id, tahun_ajaran, kapasitas)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $result = $stmt->execute([$nama, $tingkat, $wali_kelas_id, $tahun_ajaran, $kapasitas]);
                    $success = "Kelas berhasil ditambahkan";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE kelas 
                        SET nama = ?, tingkat = ?, wali_kelas_id = ?, tahun_ajaran = ?, kapasitas = ?
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([$nama, $tingkat, $wali_kelas_id, $tahun_ajaran, $kapasitas, $id]);
                    $success = "Kelas berhasil diupdate";
                }
                
                if ($result) {
                    header("Location: akademik.php?tab=classes&success=" . urlencode($success));
                    exit();
                }
            }
            break;
            
        case 'schedules':
            if ($action == 'create' || $action == 'edit') {
                $kelas_id = intval($_POST['kelas_id']);
                $mata_pelajaran_id = intval($_POST['mata_pelajaran_id']);
                $teacher_id = intval($_POST['teacher_id']);
                $day = intval($_POST['day']);
                $time_start = $_POST['time_start'];
                $time_end = $_POST['time_end'];
                $ruangan = sanitize($_POST['ruangan']);
                $semester = intval($_POST['semester']);
                $tahun_ajaran = sanitize($_POST['tahun_ajaran']);
                
                if ($action == 'create') {
                    $stmt = $pdo->prepare("
                        INSERT INTO academic_schedules 
                        (kelas_id, mata_pelajaran_id, teacher_id, day, time_start, time_end, ruangan, semester, tahun_ajaran)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $result = $stmt->execute([
                        $kelas_id, $mata_pelajaran_id, $teacher_id, $day, 
                        $time_start, $time_end, $ruangan, $semester, $tahun_ajaran
                    ]);
                    $success = "Jadwal berhasil ditambahkan";
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE academic_schedules 
                        SET kelas_id = ?, mata_pelajaran_id = ?, teacher_id = ?, day = ?, 
                            time_start = ?, time_end = ?, ruangan = ?, semester = ?, tahun_ajaran = ?
                        WHERE id = ?
                    ");
                    $result = $stmt->execute([
                        $kelas_id, $mata_pelajaran_id, $teacher_id, $day, 
                        $time_start, $time_end, $ruangan, $semester, $tahun_ajaran, $id
                    ]);
                    $success = "Jadwal berhasil diupdate";
                }
                
                if ($result) {
                    header("Location: akademik.php?tab=schedules&success=" . urlencode($success));
                    exit();
                }
            }
            break;
    }
}

// Handle deletions
if (isset($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);
    
    switch($tab) {
        case 'announcements':
            $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
            $stmt->execute([$deleteId]);
            $success = "Pengumuman berhasil dihapus";
            break;
            
        case 'subjects':
            $stmt = $pdo->prepare("DELETE FROM mata_pelajaran WHERE id = ?");
            $stmt->execute([$deleteId]);
            $success = "Mata pelajaran berhasil dihapus";
            break;
            
        case 'classes':
            $stmt = $pdo->prepare("DELETE FROM kelas WHERE id = ?");
            $stmt->execute([$deleteId]);
            $success = "Kelas berhasil dihapus";
            break;
            
        case 'schedules':
            $stmt = $pdo->prepare("DELETE FROM academic_schedules WHERE id = ?");
            $stmt->execute([$deleteId]);
            $success = "Jadwal berhasil dihapus";
            break;
    }
    
    header("Location: akademik.php?tab=$tab&success=" . urlencode($success));
    exit();
}

include '../includes/header.php';

// Show success message
if (isset($_GET['success'])) {
    echo '<div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-700">' . $_GET['success'] . '</p>
                </div>
            </div>
        </div>';
}
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Manajemen Akademik</h1>
        <p class="text-gray-600">Kelola data akademik sekolah</p>
    </div>

    <!-- Tabs -->
    <div class="mb-6">
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex space-x-8">
                <a href="akademik.php?tab=announcements" 
                   class="<?php echo $tab == 'announcements' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                          whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    <i class="fas fa-bullhorn mr-2"></i>Pengumuman
                </a>
                
                <a href="akademik.php?tab=subjects" 
                   class="<?php echo $tab == 'subjects' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                          whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    <i class="fas fa-book mr-2"></i>Mata Pelajaran
                </a>
                
                <a href="akademik.php?tab=classes" 
                   class="<?php echo $tab == 'classes' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                          whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    <i class="fas fa-door-open mr-2"></i>Kelas
                </a>
                
                <a href="akademik.php?tab=schedules" 
                   class="<?php echo $tab == 'schedules' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                          whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    <i class="fas fa-calendar-alt mr-2"></i>Jadwal
                </a>
                
                <a href="akademik.php?tab=academic_years" 
                   class="<?php echo $tab == 'academic_years' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                          whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                    <i class="fas fa-calendar mr-2"></i>Tahun Ajaran
                </a>
            </nav>
        </div>
    </div>

    <!-- Content based on tab -->
    <div class="bg-white rounded-xl shadow">
        <?php if ($action == 'create' || ($action == 'edit' && $id)): ?>
            <!-- Form for create/edit -->
            <?php include "../akademik/form_$tab.php"; ?>
        <?php else: ?>
            <!-- List view with add button -->
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <h2 class="text-lg font-semibold text-gray-800">
                    <?php 
                    switch($tab) {
                        case 'announcements': echo '<i class="fas fa-bullhorn text-blue-500 mr-2"></i>Pengumuman'; break;
                        case 'subjects': echo '<i class="fas fa-book text-green-500 mr-2"></i>Mata Pelajaran'; break;
                        case 'classes': echo '<i class="fas fa-door-open text-yellow-500 mr-2"></i>Kelas'; break;
                        case 'schedules': echo '<i class="fas fa-calendar-alt text-purple-500 mr-2"></i>Jadwal'; break;
                        case 'academic_years': echo '<i class="fas fa-calendar text-red-500 mr-2"></i>Tahun Ajaran'; break;
                    }
                    ?>
                </h2>
                
                <a href="akademik.php?tab=<?php echo $tab; ?>&action=create" 
                   class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i>Tambah Baru
                </a>
            </div>
            
            <div class="p-6">
                <?php 
                switch($tab) {
                    case 'announcements': include "../akademik/list_announcements.php"; break;
                    case 'subjects': include "../akademik/list_subjects.php"; break;
                    case 'classes': include "../akademik/list_classes.php"; break;
                    case 'schedules': include "../akademik/list_schedules.php"; break;
                    case 'academic_years': include "../akademik/list_academic_years.php"; break;
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>