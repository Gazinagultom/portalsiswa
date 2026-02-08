<?php
require_once '../config.php';
requireLogin();
checkRole(['siswa']);

$pageTitle = "Jadwal Pelajaran";

// Get student data
$stmt = $pdo->prepare("SELECT s.*, k.nama as kelas_nama FROM students s 
                       LEFT JOIN kelas k ON s.kelas_id = k.id 
                       WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: ../auth/logout.php');
    exit();
}

// Get schedule parameters
$day = $_GET['day'] ?? date('N'); // Default to today
$week = $_GET['week'] ?? date('W'); // Current week
$semester = $_GET['semester'] ?? 1;

// Get schedule for selected day - PERBAIKAN: Mengganti alias 'as' dengan 'a'
$stmt = $pdo->prepare("
    SELECT a.*, 
           mp.nama as mapel_nama,
           mp.kode as mapel_kode,
           u.full_name as guru_nama,
           a.time_start,
           a.time_end,
           a.ruangan
    FROM academic_schedules a
    LEFT JOIN mata_pelajaran mp ON a.mata_pelajaran_id = mp.id
    LEFT JOIN teachers t ON a.teacher_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE a.kelas_id = ? 
    AND a.day = ?
    AND a.semester = ?
    ORDER BY a.time_start
");
$stmt->execute([$student['kelas_id'], $day, $semester]);
$schedule = $stmt->fetchAll();

// Prepare statement for week schedule queries
$weekStmt = $pdo->prepare("
    SELECT a.*, 
           mp.nama as mapel_nama,
           mp.kode as mapel_kode,
           u.full_name as guru_nama
    FROM academic_schedules a
    LEFT JOIN mata_pelajaran mp ON a.mata_pelajaran_id = mp.id
    LEFT JOIN teachers t ON a.teacher_id = t.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE a.kelas_id = ? 
    AND a.day = ?
    AND a.semester = ?
    ORDER BY a.time_start
");

// Get week schedule
$weekSchedule = [];
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
foreach ($days as $index => $dayName) {
    $dayNum = $index + 1;
    $weekStmt->execute([$student['kelas_id'], $dayNum, $semester]);
    $daySchedule = $weekStmt->fetchAll();
    
    $weekSchedule[$dayName] = [
        'day' => $dayNum,
        'schedule' => $daySchedule
    ];
}

include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Jadwal Pelajaran</h1>
        <p class="text-gray-600">Jadwal pembelajaran untuk <?php echo htmlspecialchars($student['kelas_nama']); ?></p>
    </div>

    <!-- Today's Schedule Card -->
    <div class="bg-gradient-to-r from-blue-500 to-blue-700 text-white rounded-2xl p-6 mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between">
            <div>
                <h2 class="text-xl font-bold mb-2">Hari Ini</h2>
                <p class="text-blue-100">
                    <?php 
                    $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    echo $hariIndo[date('w')] . ', ' . date('d F Y'); 
                    ?>
                </p>
            </div>
            <div class="mt-4 md:mt-0">
                <div class="text-3xl font-bold">
                    <?php 
                    $today = date('N');
                    $stmtToday = $pdo->prepare("SELECT COUNT(*) FROM academic_schedules 
                                               WHERE kelas_id = ? AND day = ? AND semester = ?");
                    $stmtToday->execute([$student['kelas_id'], $today, $semester]);
                    $todayClasses = $stmtToday->fetchColumn();
                    echo $todayClasses ?: 0;
                    ?>
                </div>
                <p class="text-blue-100">Mata Pelajaran</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <div class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Hari</label>
                <select id="daySelect" class="w-full md:w-auto px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="1" <?php echo $day == 1 ? 'selected' : ''; ?>>Senin</option>
                    <option value="2" <?php echo $day == 2 ? 'selected' : ''; ?>>Selasa</option>
                    <option value="3" <?php echo $day == 3 ? 'selected' : ''; ?>>Rabu</option>
                    <option value="4" <?php echo $day == 4 ? 'selected' : ''; ?>>Kamis</option>
                    <option value="5" <?php echo $day == 5 ? 'selected' : ''; ?>>Jumat</option>
                    <option value="6" <?php echo $day == 6 ? 'selected' : ''; ?>>Sabtu</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Semester</label>
                <select id="semesterSelect" class="w-full md:w-auto px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <option value="1" <?php echo $semester == 1 ? 'selected' : ''; ?>>Semester 1</option>
                    <option value="2" <?php echo $semester == 2 ? 'selected' : ''; ?>>Semester 2</option>
                </select>
            </div>
            
            <div class="md:mt-6">
                <button onclick="filterSchedule()" class="w-full md:w-auto px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
            
            <div class="md:ml-auto">
                <button onclick="printSchedule()" class="w-full md:w-auto px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-300">
                    <i class="fas fa-print mr-2"></i>Cetak Jadwal
                </button>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Daily Schedule -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-calendar-day text-blue-500 mr-2"></i>
                        Jadwal <?php echo htmlspecialchars($days[$day - 1] ?? 'Hari ini'); ?>
                    </h2>
                </div>
                
                <div class="p-6">
                    <?php if (!empty($schedule)): ?>
                        <div class="space-y-4">
                            <?php foreach($schedule as $jadwal): ?>
                                <div class="flex items-start p-4 border border-gray-200 rounded-lg hover:bg-blue-50 transition-colors duration-200">
                                    <div class="flex-shrink-0">
                                        <div class="h-14 w-14 rounded-lg bg-blue-100 flex flex-col items-center justify-center">
                                            <span class="text-xl font-bold text-blue-600">
                                                <?php echo date('H', strtotime($jadwal['time_start'])); ?>
                                            </span>
                                            <span class="text-xs text-blue-500">WIB</span>
                                        </div>
                                    </div>
                                    
                                    <div class="ml-4 flex-1">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h3 class="font-bold text-lg text-gray-800"><?php echo htmlspecialchars($jadwal['mapel_nama']); ?></h3>
                                                <p class="text-gray-600 mt-1">
                                                    <i class="fas fa-user mr-1"></i><?php echo htmlspecialchars($jadwal['guru_nama']); ?>
                                                </p>
                                            </div>
                                            <div class="text-right">
                                                <div class="font-medium text-gray-800">
                                                    <?php echo date('H:i', strtotime($jadwal['time_start'])); ?> - 
                                                    <?php echo date('H:i', strtotime($jadwal['time_end'])); ?>
                                                </div>
                                                <div class="text-sm text-gray-500 mt-1">
                                                    <i class="fas fa-door-closed mr-1"></i>
                                                    <?php echo htmlspecialchars($jadwal['ruangan'] ?: 'Belum ditentukan'); ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-3 flex items-center text-sm text-gray-500">
                                            <span class="mr-4">
                                                <i class="fas fa-book mr-1"></i><?php echo htmlspecialchars($jadwal['mapel_kode']); ?>
                                            </span>
                                            <span>
                                                <i class="fas fa-clock mr-1"></i>
                                                <?php 
                                                $start = strtotime($jadwal['time_start']);
                                                $end = strtotime($jadwal['time_end']);
                                                $duration = ($end - $start) / 3600;
                                                echo number_format($duration, 1) . ' jam';
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500">Tidak ada jadwal pelajaran untuk hari ini</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Weekly Overview -->
        <div>
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-calendar-week text-green-500 mr-2"></i>Overview Mingguan
                    </h2>
                </div>
                
                <div class="p-6">
                    <div class="space-y-3">
                        <?php foreach($weekSchedule as $dayName => $data): 
                            $classCount = count($data['schedule']);
                            $isToday = $data['day'] == date('N');
                        ?>
                        <div class="p-3 border border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors duration-200 <?php echo $isToday ? 'bg-blue-50 border-blue-200' : ''; ?>"
                             onclick="selectDay(<?php echo $data['day']; ?>)">
                            <div class="flex justify-between items-center">
                                <div class="flex items-center">
                                    <div class="h-8 w-8 rounded-full <?php echo $isToday ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600'; ?> 
                                            flex items-center justify-center mr-3">
                                        <?php echo substr($dayName, 0, 1); ?>
                                    </div>
                                    <span class="font-medium text-gray-800"><?php echo $dayName; ?></span>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold <?php echo $classCount > 0 ? 'text-green-600' : 'text-gray-400'; ?>">
                                        <?php echo $classCount; ?>
                                    </span>
                                    <span class="text-xs text-gray-500 ml-1">mapel</span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Statistics -->
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <h3 class="font-semibold text-gray-800 mb-3">Statistik Mingguan</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-3 bg-blue-50 rounded-lg">
                                <div class="text-xl font-bold text-blue-600">
                                    <?php 
                                    $totalClasses = 0;
                                    foreach($weekSchedule as $data) {
                                        $totalClasses += count($data['schedule']);
                                    }
                                    echo $totalClasses;
                                    ?>
                                </div>
                                <p class="text-xs text-gray-600">Total Mapel</p>
                            </div>
                            
                            <div class="text-center p-3 bg-green-50 rounded-lg">
                                <div class="text-xl font-bold text-green-600">
                                    <?php 
                                    $uniqueTeachers = [];
                                    foreach($weekSchedule as $data) {
                                        foreach($data['schedule'] as $jadwal) {
                                            if (isset($jadwal['guru_nama'])) {
                                                $uniqueTeachers[$jadwal['guru_nama']] = true;
                                            }
                                        }
                                    }
                                    echo count($uniqueTeachers);
                                    ?>
                                </div>
                                <p class="text-xs text-gray-600">Guru Pengajar</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Timetable View -->
    <div class="mt-8 bg-white rounded-xl shadow overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-table text-purple-500 mr-2"></i>Tabel Jadwal Lengkap
            </h2>
        </div>
        
        <div class="p-6 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jam</th>
                        <?php foreach($days as $dayName): ?>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"><?php echo $dayName; ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php
                    // Define time slots
                    $timeSlots = [
                        ['07:00', '07:45'],
                        ['07:45', '08:30'],
                        ['08:30', '09:15'],
                        ['09:15', '10:00'],
                        ['10:15', '11:00'],
                        ['11:00', '11:45'],
                        ['12:30', '13:15'],
                        ['13:15', '14:00'],
                        ['14:00', '14:45']
                    ];
                    
                    foreach($timeSlots as $slot): 
                        list($start, $end) = $slot;
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900 bg-gray-50">
                            <?php echo $start; ?> - <?php echo $end; ?>
                        </td>
                        
                        <?php foreach($days as $dayName): 
                            $dayNum = array_search($dayName, $days) + 1;
                            $hasClass = false;
                            $classInfo = null;
                            
                            if (isset($weekSchedule[$dayName]['schedule'])) {
                                foreach($weekSchedule[$dayName]['schedule'] as $jadwal) {
                                    $classStart = date('H:i', strtotime($jadwal['time_start']));
                                    $classEnd = date('H:i', strtotime($jadwal['time_end']));
                                    
                                    if ($classStart == $start && $classEnd == $end) {
                                        $hasClass = true;
                                        $classInfo = $jadwal;
                                        break;
                                    }
                                }
                            }
                        ?>
                        <td class="px-4 py-3">
                            <?php if ($hasClass && $classInfo): ?>
                                <div class="p-2 bg-blue-50 border border-blue-200 rounded text-sm">
                                    <div class="font-medium text-blue-800 truncate"><?php echo htmlspecialchars($classInfo['mapel_kode']); ?></div>
                                    <div class="text-xs text-blue-600 truncate">
                                        <?php 
                                        $guruNama = htmlspecialchars($classInfo['guru_nama']);
                                        echo explode(' ', $guruNama)[0] ?? 'Guru';
                                        ?>
                                    </div>
                                    <div class="text-xs text-blue-500"><?php echo htmlspecialchars($classInfo['ruangan'] ?: '-'); ?></div>
                                </div>
                            <?php else: ?>
                                <div class="h-full min-h-[60px] flex items-center justify-center">
                                    <span class="text-gray-300">-</span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function filterSchedule() {
    const day = document.getElementById('daySelect').value;
    const semester = document.getElementById('semesterSelect').value;
    window.location.href = `jadwal.php?day=${day}&semester=${semester}`;
}

function selectDay(day) {
    const semester = document.getElementById('semesterSelect').value;
    window.location.href = `jadwal.php?day=${day}&semester=${semester}`;
}

function printSchedule() {
    const printWindow = window.open('', '_blank');
    const dayName = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][<?php echo $day - 1; ?>];
    
    printWindow.document.write(`
        <html>
            <head>
                <title>Jadwal Pelajaran - <?php echo htmlspecialchars($_SESSION['full_name']); ?></title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    .header { text-align: center; margin-bottom: 30px; }
                    .header h1 { margin: 0; color: #1e40af; }
                    .info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    .info-table td { padding: 8px; border: 1px solid #ddd; }
                    .schedule-table { width: 100%; border-collapse: collapse; }
                    .schedule-table th, .schedule-table td { 
                        padding: 12px; 
                        border: 1px solid #ddd;
                        text-align: left;
                    }
                    .schedule-table th { background-color: #1e40af; color: white; }
                    .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>JADWAL PELAJARAN</h1>
                    <h2>SMA Negeri 1 Kualuh Hulu</h2>
                    <h3>${dayName} - Semester <?php echo $semester; ?></h3>
                </div>
                
                <table class="info-table">
                    <tr>
                        <td width="30%">Nama Siswa</td>
                        <td width="70%"><?php echo htmlspecialchars($_SESSION['full_name']); ?></td>
                    </tr>
                    <tr>
                        <td>Kelas</td>
                        <td><?php echo htmlspecialchars($student['kelas_nama']); ?></td>
                    </tr>
                    <tr>
                        <td>Tanggal Cetak</td>
                        <td>${new Date().toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</td>
                    </tr>
                </table>
                
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Mata Pelajaran</th>
                            <th>Guru</th>
                            <th>Ruangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($schedule)): ?>
                        <?php foreach($schedule as $jadwal): ?>
                        <tr>
                            <td><?php echo date('H:i', strtotime($jadwal['time_start'])); ?> - <?php echo date('H:i', strtotime($jadwal['time_end'])); ?></td>
                            <td><?php echo htmlspecialchars($jadwal['mapel_nama']); ?> (<?php echo htmlspecialchars($jadwal['mapel_kode']); ?>)</td>
                            <td><?php echo htmlspecialchars($jadwal['guru_nama']); ?></td>
                            <td><?php echo htmlspecialchars($jadwal['ruangan'] ?: '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 20px; color: #666;">Tidak ada jadwal pelajaran</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <div class="footer">
                    <p>Dicetak dari Portal Siswa SMA Negeri 1 Kualuh Hulu</p>
                    <p>© <?php echo date('Y'); ?> - www.sman1kualuh.sch.id</p>
                </div>
            </body>
        </html>
    `);
    
    printWindow.document.close();
    printWindow.print();
}

// Auto-refresh every minute to check for schedule changes
setInterval(() => {
    const now = new Date();
    const currentHour = now.getHours();
    const currentMinute = now.getMinutes();
    
    // Only refresh during school hours (7 AM - 3 PM)
    if (currentHour >= 7 && currentHour <= 15) {
        // Check if we're on the schedule page for today
        if (<?php echo $day == date('N') ? 'true' : 'false'; ?>) {
            location.reload();
        }
    }
}, 60000); // Refresh every minute
</script>

<?php include '../includes/footer.php'; ?>