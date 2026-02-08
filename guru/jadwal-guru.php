<?php
require_once '../config.php';
requireLogin();
checkRole(['guru']);

$pageTitle = "Jadwal Mengajar";

// Get teacher data
$stmt = $pdo->prepare("SELECT t.* FROM teachers t WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

// Get view type and date parameters
$view = $_GET['view'] ?? 'weekly';
$weekOffset = intval($_GET['week'] ?? 0);
$dayView = $_GET['day'] ?? date('Y-m-d');

// Calculate week start and end
$today = new DateTime();
$today->modify('+' . ($weekOffset * 7) . ' days');
$weekStart = clone $today;
$weekStart->modify('monday this week');
$weekEnd = clone $weekStart;
$weekEnd->modify('friday this week');

// Get teacher's class schedules
$stmt = $pdo->prepare("
    SELECT ac.*, k.nama as kelas_nama, k.tingkat, mp.nama as mapel_nama
    FROM academic_schedules ac
    LEFT JOIN kelas k ON ac.kelas_id = k.id
    LEFT JOIN mata_pelajaran mp ON ac.mata_pelajaran_id = mp.id
    WHERE ac.teacher_id = ?
");
$stmt->execute([$teacher['id']]);
$schedules = $stmt->fetchAll();

// Get student count for each class
$studentCounts = [];
foreach ($schedules as $schedule) {
    if (!isset($studentCounts[$schedule['kelas_id']])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM students WHERE kelas_id = ?");
        $stmt->execute([$schedule['kelas_id']]);
        $result = $stmt->fetch();
        $studentCounts[$schedule['kelas_id']] = $result['total'];
    }
}

// Get today's schedule
$todaySchedules = array_filter($schedules, function($s) {
    return $s['day'] == date('N');
});

// Organize schedules by day of week for weekly view
$schedulesByDay = [];
for ($day = 1; $day <= 5; $day++) {
    $schedulesByDay[$day] = array_filter($schedules, function($s) use ($day) {
        return $s['day'] == $day;
    });
    usort($schedulesByDay[$day], function($a, $b) {
        return strtotime($a['time_start']) - strtotime($b['time_start']);
    });
}

// Get attendance records for the week/day
if ($view == 'weekly') {
    $attendanceRecords = [];
    foreach ($schedules as $schedule) {
        $stmt = $pdo->prepare("
            SELECT a.*, u.full_name, s.nis
            FROM attendances a
            LEFT JOIN students s ON a.student_id = s.id
            LEFT JOIN users u ON s.user_id = u.id
            WHERE s.kelas_id = ? 
            AND a.date BETWEEN ? AND ?
            ORDER BY a.date, u.full_name
        ");
        $stmt->execute([
            $schedule['kelas_id'],
            $weekStart->format('Y-m-d'),
            $weekEnd->format('Y-m-d')
        ]);
        $attendanceRecords[$schedule['id']] = $stmt->fetchAll();
    }
}

include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Jadwal Mengajar</h1>
        <p class="text-gray-600">Kelola jadwal kelas dan presensi siswa</p>
    </div>

    <!-- Quick Stats -->
    <?php
    $totalClasses = count(array_unique(array_column($schedules, 'kelas_id')));
    $totalStudents = array_sum($studentCounts);
    $todayClasses = count($todaySchedules);
    ?>
    
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo $totalClasses; ?></div>
                <p class="text-sm text-gray-500">Total Kelas</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo $totalStudents; ?></div>
                <p class="text-sm text-gray-500">Total Siswa</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-yellow-600"><?php echo count($schedules); ?></div>
                <p class="text-sm text-gray-500">Total Jadwal</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo $todayClasses; ?></div>
                <p class="text-sm text-gray-500">Kelas Hari Ini</p>
            </div>
        </div>
    </div>

    <!-- View Selector -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <div class="flex items-center space-x-4">
            <div class="flex space-x-2">
                <a href="?view=weekly" class="px-4 py-2 rounded-lg <?php echo $view == 'weekly' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700'; ?>">
                    <i class="fas fa-calendar mr-2"></i>Mingguan
                </a>
                <a href="?view=daily" class="px-4 py-2 rounded-lg <?php echo $view == 'daily' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700'; ?>">
                    <i class="fas fa-list mr-2"></i>Harian
                </a>
            </div>
            
            <?php if ($view == 'weekly'): ?>
                <div class="ml-auto flex items-center space-x-2">
                    <a href="?view=weekly&week=<?php echo $weekOffset - 1; ?>" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <span class="text-sm font-medium px-4">
                        <?php echo $weekStart->format('d M'); ?> - <?php echo $weekEnd->format('d M Y'); ?>
                    </span>
                    <a href="?view=weekly&week=<?php echo $weekOffset + 1; ?>" class="px-3 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($view == 'weekly'): ?>
    <!-- Weekly View -->
    <div class="grid grid-cols-1 gap-6">
        <?php
        $dayNames = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        
        for ($day = 1; $day <= 5; $day++):
            $currentDate = clone $weekStart;
            $currentDate->modify('+' . ($day - 1) . ' days');
            $daySchedules = $schedulesByDay[$day];
            $isToday = $currentDate->format('Y-m-d') == date('Y-m-d');
        ?>
        <div class="bg-white rounded-xl shadow overflow-hidden <?php echo $isToday ? 'border-2 border-blue-500' : ''; ?>">
            <div class="px-6 py-4 border-b <?php echo $isToday ? 'bg-blue-50' : 'bg-gray-50'; ?>">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-calendar-day <?php echo $isToday ? 'text-blue-600' : 'text-gray-600'; ?> mr-2"></i>
                    <?php echo $dayNames[$day]; ?>, <?php echo $currentDate->format('d M Y'); ?>
                    <?php if ($isToday): ?>
                        <span class="ml-2 px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Hari Ini</span>
                    <?php endif; ?>
                </h2>
            </div>
            
            <div class="p-6">
                <?php if ($daySchedules): ?>
                    <div class="space-y-4">
                        <?php foreach ($daySchedules as $schedule): ?>
                        <div class="border rounded-lg p-4 hover:shadow-lg transition-shadow">
                            <div class="flex flex-col md:flex-row md:items-start justify-between mb-3">
                                <div class="flex-1">
                                    <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($schedule['mapel_nama']); ?></h3>
                                    <div class="flex items-center text-sm text-gray-600 mt-1">
                                        <span class="mr-4">
                                            <i class="fas fa-door-open mr-1"></i><?php echo htmlspecialchars($schedule['kelas_nama']); ?>
                                        </span>
                                        <span class="mr-4">
                                            <i class="fas fa-clock mr-1"></i><?php echo $schedule['time_start']; ?> - <?php echo $schedule['time_end']; ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-users mr-1"></i><?php echo $studentCounts[$schedule['kelas_id']] ?? 0; ?> siswa
                                        </span>
                                    </div>
                                </div>
                                
                                <?php if ($isToday): ?>
                                    <div class="mt-3 md:mt-0">
                                        <button onclick="openAttendanceModal(<?php echo $schedule['id']; ?>, '<?php echo htmlspecialchars($schedule['mapel_nama']); ?>', '<?php echo htmlspecialchars($schedule['kelas_nama']); ?>')"
                                                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm">
                                            <i class="fas fa-clipboard-check mr-2"></i>Presensi
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($schedule['ruangan']): ?>
                                <div class="text-sm text-gray-600">
                                    <i class="fas fa-door mr-1"></i>Ruang: <?php echo htmlspecialchars($schedule['ruangan']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-calendar-times text-gray-300 text-3xl mb-3"></i>
                        <p class="text-gray-500">Tidak ada jadwal pada hari ini</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endfor; ?>
    </div>

    <?php else: ?>
    <!-- Daily View -->
    <div class="bg-white rounded-xl shadow">
        <div class="px-6 py-4 border-b">
            <div class="flex items-center space-x-4">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-list text-blue-500 mr-2"></i>Jadwal Lengkap
                </h2>
                <input type="date" id="dayPicker" value="<?php echo date('Y-m-d'); ?>" 
                       class="px-4 py-2 border border-gray-300 rounded-lg"
                       onchange="window.location.href='?view=daily&day=' + this.value">
            </div>
        </div>
        
        <div class="p-6">
            <div class="space-y-4">
                <?php
                // Sort all schedules by start time
                $allSchedules = $schedules;
                usort($allSchedules, function($a, $b) {
                    return strtotime($a['start_time']) - strtotime($b['start_time']);
                });
                
                if ($allSchedules):
                    foreach ($allSchedules as $schedule):
                        $dayName = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][$schedule['day_of_week']];
                ?>
                <div class="border rounded-lg p-4 hover:shadow-lg transition-shadow">
                    <div class="flex flex-col md:flex-row md:items-start justify-between">
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($schedule['mapel_nama']); ?></h3>
                            
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-2">
                                <div class="text-sm text-gray-600">
                                    <span class="font-medium">Kelas:</span> <?php echo htmlspecialchars($schedule['kelas_nama']); ?>
                                </div>
                                <div class="text-sm text-gray-600">
                                    <span class="font-medium">Hari:</span> <?php echo $dayName; ?>
                                </div>
                                <div class="text-sm text-gray-600">
                                    <span class="font-medium">Jam:</span> <?php echo $schedule['start_time']; ?> - <?php echo $schedule['end_time']; ?>
                                </div>
                                <div class="text-sm text-gray-600">
                                    <span class="font-medium">Siswa:</span> <?php echo $studentCounts[$schedule['kelas_id']] ?? 0; ?>
                                </div>
                            </div>
                            
                            <?php if ($schedule['ruangan']): ?>
                                <div class="text-sm text-gray-600 mt-2">
                                    <span class="font-medium">Ruang:</span> <?php echo htmlspecialchars($schedule['ruangan']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-4 md:mt-0">
                            <a href="?action=view_class&schedule_id=<?php echo $schedule['id']; ?>" 
                               class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm inline-block">
                                <i class="fas fa-eye mr-2"></i>Lihat Daftar
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                    <div class="text-center py-12">
                        <i class="fas fa-calendar-times text-gray-300 text-5xl mb-4"></i>
                        <p class="text-gray-500 text-lg">Tidak ada jadwal mengajar</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Classes List -->
    <div class="mt-8 bg-white rounded-xl shadow">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-chalkboard-user text-purple-500 mr-2"></i>Daftar Kelas
            </h2>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kelas</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Pelajaran</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Siswa</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jadwal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php
                    $displayedClasses = [];
                    foreach ($schedules as $schedule):
                        $classKey = $schedule['kelas_id'];
                        if (in_array($classKey, $displayedClasses)) continue;
                        $displayedClasses[] = $classKey;
                        
                        // Get all schedules for this class
                        $classSchedules = array_filter($schedules, function($s) use ($classKey) {
                            return $s['kelas_id'] == $classKey;
                        });
                        
                        $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                        $scheduleText = implode(', ', array_map(function($s) use ($dayNames) {
                            return $dayNames[$s['day']] . ' ' . substr($s['time_start'], 0, 5);
                        }, $classSchedules));
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($schedule['kelas_nama']); ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-600"><?php echo htmlspecialchars($schedule['mapel_nama']); ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-bold text-blue-600"><?php echo $studentCounts[$classKey] ?? 0; ?> siswa</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-600"><?php echo $scheduleText; ?></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <a href="?action=view_class&schedule_id=<?php echo $schedule['id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 font-medium text-sm">
                                <i class="fas fa-eye mr-1"></i>Lihat
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Attendance Modal -->
<div id="attendanceModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full mx-4 max-h-96 overflow-y-auto">
        <div class="sticky top-0 px-6 py-4 border-b bg-white">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-clipboard-check text-green-500 mr-2"></i>Presensi
            </h2>
            <p class="text-sm text-gray-600 mt-1">
                <span id="attendanceClass"></span> | <span id="attendanceMapel"></span>
            </p>
        </div>
        
        <div class="p-6">
            <form id="attendanceForm" method="POST" action="../api/save-attendance.php" class="space-y-4">
                <input type="hidden" name="schedule_id" id="scheduleId">
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                    <p class="text-sm text-blue-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        Tandai status kehadiran setiap siswa. Kosongkan = Hadir.
                    </p>
                </div>
                
                <div id="studentList" class="space-y-2 max-h-64 overflow-y-auto">
                    <!-- Students will be loaded here -->
                </div>
                
                <div class="flex space-x-3">
                    <button type="button" onclick="closeAttendanceModal()"
                            class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        <i class="fas fa-save mr-2"></i>Simpan Presensi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAttendanceModal(scheduleId, mapel, kelas) {
    document.getElementById('scheduleId').value = scheduleId;
    document.getElementById('attendanceMapel').textContent = mapel;
    document.getElementById('attendanceClass').textContent = kelas;
    document.getElementById('attendanceModal').classList.remove('hidden');
    
    // Load students for this class
    loadClassStudents(scheduleId);
}

function closeAttendanceModal() {
    document.getElementById('attendanceModal').classList.add('hidden');
}

function loadClassStudents(scheduleId) {
    fetch(`../api/get-class-students.php?schedule_id=${scheduleId}`)
        .then(response => response.json())
        .then(data => {
            const studentList = document.getElementById('studentList');
            studentList.innerHTML = '';
            
            if (data.students && data.students.length > 0) {
                data.students.forEach(student => {
                    const html = `
                        <div class="flex items-center p-2 border rounded-lg hover:bg-gray-50">
                            <input type="checkbox" name="absent[]" value="${student.id}" 
                                   id="student_${student.id}"
                                   class="rounded">
                            <label for="student_${student.id}" class="flex-1 ml-3 cursor-pointer">
                                <div class="text-sm font-medium text-gray-900">${student.full_name}</div>
                                <div class="text-xs text-gray-500">${student.nis}</div>
                            </label>
                        </div>
                    `;
                    studentList.innerHTML += html;
                });
            } else {
                studentList.innerHTML = '<p class="text-center text-gray-500 py-4">Tidak ada siswa</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Gagal memuat daftar siswa');
        });
}

// Close modal when clicking outside
document.getElementById('attendanceModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAttendanceModal();
    }
});

// Handle form submission
document.getElementById('attendanceForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('../api/save-attendance.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Presensi berhasil disimpan!');
            closeAttendanceModal();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan');
    });
});
</script>

<?php include '../includes/footer.php'; ?>
