<?php
require_once '../config.php';
requireLogin();
checkRole(['guru']);

$pageTitle = "Presensi Siswa";

// Get teacher data
$stmt = $pdo->prepare("SELECT t.* FROM teachers t WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

// Get date parameters
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$kelas_id = $_GET['kelas'] ?? null;

// Get teacher's classes for today
$today = date('N'); // 1 (Monday) through 7 (Sunday)
$stmt = $pdo->prepare("
    SELECT DISTINCT k.* 
    FROM academic_schedules ac
    LEFT JOIN kelas k ON ac.kelas_id = k.id
    WHERE ac.teacher_id = ? AND ac.day = ?
    ORDER BY ac.time_start
");
$stmt->execute([$teacher['id'], $today]);
$todayClasses = $stmt->fetchAll();

// Get all teacher's classes
$stmt = $pdo->prepare("
    SELECT DISTINCT k.* 
    FROM academic_schedules ac
    LEFT JOIN kelas k ON ac.kelas_id = k.id
    WHERE ac.teacher_id = ?
    ORDER BY k.tingkat, k.nama
");
$stmt->execute([$teacher['id']]);
$allClasses = $stmt->fetchAll();

// Get attendance for selected date and class
$attendance = [];
if ($kelas_id && $selectedDate) {
    // Get students in class
    $stmt = $pdo->prepare("
        SELECT s.*, u.full_name,
               a.status as attendance_status,
               a.keterangan,
               a.id as attendance_id
        FROM students s
        LEFT JOIN users u ON s.user_id = u.id
        LEFT JOIN attendances a ON s.id = a.student_id 
            AND a.date = ?
        WHERE s.kelas_id = ?
        ORDER BY u.full_name
    ");
    $stmt->execute([$selectedDate, $kelas_id]);
    $attendance = $stmt->fetchAll();
}

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_attendance'])) {
    $date = $_POST['date'];
    $kelas_id = $_POST['kelas_id'];
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($_POST['attendance'] as $studentId => $data) {
        $status = $data['status'];
        $keterangan = sanitize($data['keterangan'] ?? '');
        
        // Check if attendance exists
        $stmt = $pdo->prepare("
            SELECT id FROM attendances 
            WHERE student_id = ? AND date = ?
        ");
        $stmt->execute([$studentId, $date]);
        
        if ($stmt->rowCount() > 0) {
            // Update existing attendance
            $stmt = $pdo->prepare("
                UPDATE attendances 
                SET status = ?, keterangan = ?
                WHERE student_id = ? AND date = ?
            ");
            $result = $stmt->execute([$status, $keterangan, $studentId, $date]);
        } else {
            // Insert new attendance
            $stmt = $pdo->prepare("
                INSERT INTO attendances 
                (student_id, date, status, keterangan)
                VALUES (?, ?, ?, ?)
            ");
            $result = $stmt->execute([$studentId, $date, $status, $keterangan]);
        }
        
        if ($result) {
            $successCount++;
            
            // Log activity
            $stmt = $pdo->prepare("
                SELECT full_name FROM users WHERE id = (
                    SELECT user_id FROM students WHERE id = ?
                )
            ");
            $stmt->execute([$studentId]);
            $studentName = $stmt->fetchColumn();
            
            $statusText = '';
            switch($status) {
                case 'H': $statusText = 'Hadir'; break;
                case 'I': $statusText = 'Izin'; break;
                case 'S': $statusText = 'Sakit'; break;
                case 'A': $statusText = 'Alpha'; break;
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                'update',
                "Input presensi $studentName: $statusText ($date)"
            ]);
        } else {
            $errorCount++;
        }
    }
    
    if ($successCount > 0) {
        $success = "Berhasil menyimpan presensi untuk $successCount siswa";
        if ($errorCount > 0) {
            $success .= " ($errorCount gagal)";
        }
        
        // Refresh attendance data
        $stmt->execute([$date, $kelas_id]);
        $attendance = $stmt->fetchAll();
    } else {
        $error = "Gagal menyimpan presensi";
    }
}

include '../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Presensi Siswa</h1>
        <p class="text-gray-600">Input dan kelola kehadiran siswa</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($success)): ?>
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-green-500"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-green-700"><?php echo $success; ?></p>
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

    <!-- Today's Classes -->
    <?php if ($todayClasses): ?>
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">
                <i class="fas fa-calendar-day text-blue-500 mr-2"></i>Kelas Hari Ini
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php foreach($todayClasses as $class): ?>
                    <a href="presensi.php?date=<?php echo date('Y-m-d'); ?>&kelas=<?php echo $class['id']; ?>" 
                       class="bg-white border rounded-xl p-4 hover:shadow-lg transition-shadow">
                        <div class="flex items-center">
                            <div class="h-12 w-12 rounded-lg bg-blue-100 flex items-center justify-center mr-4">
                                <i class="fas fa-door-open text-blue-600 text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-800"><?php echo $class['nama']; ?></h3>
                                <p class="text-sm text-gray-500">Input presensi hari ini</p>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Attendance Form -->
    <div class="bg-white rounded-xl shadow mb-6">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-clipboard-check text-green-500 mr-2"></i>Input Presensi
            </h2>
        </div>
        
        <div class="p-6">
            <form method="GET" class="mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
                        <input type="date" name="date" value="<?php echo $selectedDate; ?>" 
                            max="<?php echo date('Y-m-d'); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                        <select name="kelas" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">Pilih Kelas</option>
                            <?php foreach($allClasses as $class): ?>
                                <option value="<?php echo $class['id']; ?>" 
                                    <?php echo $kelas_id == $class['id'] ? 'selected' : ''; ?>>
                                    <?php echo $class['nama']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="md:mt-6">
                        <button type="submit" 
                            class="w-full px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-search mr-2"></i>Cari Data
                        </button>
                    </div>
                </div>
            </form>
            
            <?php if ($kelas_id && $selectedDate): ?>
                <!-- Class Info -->
                <?php 
                $classInfo = null;
                foreach($allClasses as $class) {
                    if ($class['id'] == $kelas_id) {
                        $classInfo = $class;
                        break;
                    }
                }
                ?>
                
                <?php if ($classInfo): ?>
                    <div class="bg-gradient-to-r from-green-500 to-green-700 text-white rounded-xl p-6 mb-6">
                        <div class="flex flex-col md:flex-row md:items-center justify-between">
                            <div>
                                <h2 class="text-xl font-bold"><?php echo $classInfo['nama']; ?></h2>
                                <p class="text-green-100">
                                    Presensi Tanggal: <?php echo date('d F Y', strtotime($selectedDate)); ?>
                                </p>
                            </div>
                            <div class="mt-4 md:mt-0 text-right">
                                <div class="text-2xl font-bold" id="attendanceCount">
                                    <?php echo count($attendance); ?> Siswa
                                </div>
                                <p class="text-green-100">Total siswa dalam kelas</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Attendance Form -->
                <?php if ($attendance): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="date" value="<?php echo $selectedDate; ?>">
                        <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>">
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIS</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Siswa</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi Cepat</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php $no = 1; foreach($attendance as $student): 
                                        $currentStatus = $student['attendance_status'] ?? 'H';
                                    ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo $no++; ?>
                                        </td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="font-medium"><?php echo $student['nis']; ?></span>
                                        </td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900"><?php echo $student['full_name']; ?></div>
                                        </td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex flex-wrap gap-2">
                                                <label class="inline-flex items-center">
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                        value="H" <?php echo $currentStatus == 'H' ? 'checked' : ''; ?>
                                                        class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300">
                                                    <span class="ml-2 text-sm text-gray-700">Hadir</span>
                                                </label>
                                                
                                                <label class="inline-flex items-center">
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                        value="I" <?php echo $currentStatus == 'I' ? 'checked' : ''; ?>
                                                        class="h-4 w-4 text-yellow-600 focus:ring-yellow-500 border-gray-300">
                                                    <span class="ml-2 text-sm text-gray-700">Izin</span>
                                                </label>
                                                
                                                <label class="inline-flex items-center">
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                        value="S" <?php echo $currentStatus == 'S' ? 'checked' : ''; ?>
                                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                                    <span class="ml-2 text-sm text-gray-700">Sakit</span>
                                                </label>
                                                
                                                <label class="inline-flex items-center">
                                                    <input type="radio" name="attendance[<?php echo $student['id']; ?>][status]" 
                                                        value="A" <?php echo $currentStatus == 'A' ? 'checked' : ''; ?>
                                                        class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300">
                                                    <span class="ml-2 text-sm text-gray-700">Alpha</span>
                                                </label>
                                            </div>
                                        </td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <input type="text" 
                                                name="attendance[<?php echo $student['id']; ?>][keterangan]" 
                                                value="<?php echo htmlspecialchars($student['keterangan'] ?? ''); ?>"
                                                placeholder="Keterangan (opsional)"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </td>
                                        
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex space-x-2">
                                                <button type="button" onclick="setAllStatus('H')" 
                                                    class="px-3 py-1 bg-green-100 text-green-800 text-xs rounded hover:bg-green-200">
                                                    Hadir
                                                </button>
                                                <button type="button" onclick="setAllStatus('I')" 
                                                    class="px-3 py-1 bg-yellow-100 text-yellow-800 text-xs rounded hover:bg-yellow-200">
                                                    Izin
                                                </button>
                                                <button type="button" onclick="setAllStatus('S')" 
                                                    class="px-3 py-1 bg-blue-100 text-blue-800 text-xs rounded hover:bg-blue-200">
                                                    Sakit
                                                </button>
                                                <button type="button" onclick="setAllStatus('A')" 
                                                    class="px-3 py-1 bg-red-100 text-red-800 text-xs rounded hover:bg-red-200">
                                                    Alpha
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="flex justify-between items-center mt-6 pt-6 border-t">
                            <div>
                                <h3 class="font-medium text-gray-800">Statistik Presensi:</h3>
                                <div class="flex space-x-4 mt-2">
                                    <div class="text-center">
                                        <div id="countHadir" class="text-2xl font-bold text-green-600">0</div>
                                        <p class="text-xs text-gray-500">Hadir</p>
                                    </div>
                                    <div class="text-center">
                                        <div id="countIzin" class="text-2xl font-bold text-yellow-600">0</div>
                                        <p class="text-xs text-gray-500">Izin</p>
                                    </div>
                                    <div class="text-center">
                                        <div id="countSakit" class="text-2xl font-bold text-blue-600">0</div>
                                        <p class="text-xs text-gray-500">Sakit</p>
                                    </div>
                                    <div class="text-center">
                                        <div id="countAlpha" class="text-2xl font-bold text-red-600">0</div>
                                        <p class="text-xs text-gray-500">Alpha</p>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" name="save_attendance" 
                                class="px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 font-medium">
                                <i class="fas fa-save mr-2"></i>Simpan Presensi
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="text-center py-12">
                        <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 text-lg">Tidak ada siswa dalam kelas ini</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-12">
                    <i class="fas fa-calendar-alt text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">Silakan pilih tanggal dan kelas</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Attendance Reports -->
    <?php if ($kelas_id): ?>
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-chart-bar text-purple-500 mr-2"></i>Laporan Presensi
                </h2>
            </div>
            
            <div class="p-6">
                <?php
                // Get attendance statistics for the last 30 days
                $startDate = date('Y-m-d', strtotime('-30 days'));
                $endDate = date('Y-m-d');
                
                $stmt = $pdo->prepare("
                    SELECT 
                        DATE_FORMAT(date, '%Y-%m-%d') as tanggal,
                        COUNT(CASE WHEN status = 'H' THEN 1 END) as hadir,
                        COUNT(CASE WHEN status = 'I' THEN 1 END) as izin,
                        COUNT(CASE WHEN status = 'S' THEN 1 END) as sakit,
                        COUNT(CASE WHEN status = 'A' THEN 1 END) as alpha,
                        COUNT(*) as total
                    FROM attendances a
                    LEFT JOIN students s ON a.student_id = s.id
                    WHERE s.kelas_id = ? 
                    AND a.date BETWEEN ? AND ?
                    GROUP BY a.date
                    ORDER BY a.date DESC
                    LIMIT 30
                ");
                $stmt->execute([$kelas_id, $startDate, $endDate]);
                $attendanceStats = $stmt->fetchAll();
                ?>
                
                <?php if ($attendanceStats): ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hadir</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Izin</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sakit</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alpha</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach($attendanceStats as $stat): 
                                    $attendanceRate = $stat['total'] > 0 ? ($stat['hadir'] / $stat['total']) * 100 : 0;
                                ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php echo date('d M Y', strtotime($stat['tanggal'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-medium text-green-600"><?php echo $stat['hadir']; ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-medium text-yellow-600"><?php echo $stat['izin']; ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-medium text-blue-600"><?php echo $stat['sakit']; ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="font-medium text-red-600"><?php echo $stat['alpha']; ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                                <div class="bg-green-600 h-2 rounded-full" 
                                                     style="width: <?php echo $attendanceRate; ?>%"></div>
                                            </div>
                                            <span class="text-sm font-medium">
                                                <?php echo number_format($attendanceRate, 1); ?>%
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4 text-center">
                        <a href="export-attendance.php?kelas=<?php echo $kelas_id; ?>&start=<?php echo $startDate; ?>&end=<?php echo $endDate; ?>" 
                           class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            <i class="fas fa-file-export mr-2"></i>Export ke Excel
                        </a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-chart-line text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">Belum ada data presensi untuk 30 hari terakhir</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Update attendance statistics
function updateAttendanceStats() {
    let hadir = 0, izin = 0, sakit = 0, alpha = 0;
    
    document.querySelectorAll('input[type="radio"]:checked').forEach(radio => {
        switch(radio.value) {
            case 'H': hadir++; break;
            case 'I': izin++; break;
            case 'S': sakit++; break;
            case 'A': alpha++; break;
        }
    });
    
    document.getElementById('countHadir').textContent = hadir;
    document.getElementById('countIzin').textContent = izin;
    document.getElementById('countSakit').textContent = sakit;
    document.getElementById('countAlpha').textContent = alpha;
}

// Set all students to same status
function setAllStatus(status) {
    document.querySelectorAll('input[type="radio"]').forEach(radio => {
        if (radio.value === status) {
            radio.checked = true;
        }
    });
    updateAttendanceStats();
}

// Update stats when radio buttons change
document.addEventListener('change', function(e) {
    if (e.target.type === 'radio' && e.target.name.includes('attendance')) {
        updateAttendanceStats();
    }
});

// Initialize stats on page load
document.addEventListener('DOMContentLoaded', function() {
    if (<?php echo $kelas_id && $selectedDate ? 'true' : 'false'; ?>) {
        updateAttendanceStats();
    }
});
</script>

<?php include '../includes/footer.php'; ?>