<?php
require_once '../config.php';
requireLogin();
checkRole(['siswa']);

$pageTitle = "Presensi & Kehadiran";

// Get student data
$stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Get filter parameters
$month = $_GET['month'] ?? date('n');
$year = $_GET['year'] ?? date('Y');

// Calculate date range
$startDate = date('Y-m-01', strtotime("$year-$month-01"));
$endDate = date('Y-m-t', strtotime("$year-$month-01"));

// Get attendance data
$stmt = $pdo->prepare("
    SELECT * FROM attendances 
    WHERE student_id = ? 
    AND date BETWEEN ? AND ?
    ORDER BY date
");
$stmt->execute([$student['id'], $startDate, $endDate]);
$attendance = $stmt->fetchAll();

// Calculate statistics
$totalDays = date('t', strtotime("$year-$month-01"));
$present = 0;
$sick = 0;
$permission = 0;
$absent = 0;

$attendanceMap = [];
foreach ($attendance as $record) {
    $attendanceMap[$record['date']] = $record['status'];
    
    switch ($record['status']) {
        case 'H': $present++; break;
        case 'S': $sick++; break;
        case 'I': $permission++; break;
        case 'A': $absent++; break;
    }
}

$attendanceRate = ($present / $totalDays) * 100;

// Get attendance summary for current year
$currentYear = date('Y');
$stmt = $pdo->prepare("
    SELECT 
        MONTH(date) as month,
        COUNT(CASE WHEN status = 'H' THEN 1 END) as present,
        COUNT(CASE WHEN status = 'S' THEN 1 END) as sick,
        COUNT(CASE WHEN status = 'I' THEN 1 END) as permission,
        COUNT(CASE WHEN status = 'A' THEN 1 END) as absent
    FROM attendances 
    WHERE student_id = ? 
    AND YEAR(date) = ?
    GROUP BY MONTH(date)
    ORDER BY month
");
$stmt->execute([$student['id'], $currentYear]);
$yearlySummary = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Presensi & Kehadiran</h1>
        <p class="text-gray-600">Rekap kehadiran dan statistik presensi Anda</p>
    </div>

    <!-- Monthly Stats -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-green-600"><?php echo $present; ?></div>
                <p class="text-sm text-gray-500">Hadir</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-blue-600"><?php echo $sick; ?></div>
                <p class="text-sm text-gray-500">Sakit</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-yellow-600"><?php echo $permission; ?></div>
                <p class="text-sm text-gray-500">Izin</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-red-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-red-600"><?php echo $absent; ?></div>
                <p class="text-sm text-gray-500">Alpha</p>
            </div>
        </div>
        
        <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
            <div class="text-center">
                <div class="text-2xl font-bold text-purple-600"><?php echo number_format($attendanceRate, 1); ?>%</div>
                <p class="text-sm text-gray-500">Kehadiran</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow p-4 mb-6">
        <form method="GET" class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
            <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Bulan</label>
                    <select name="month" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tahun</label>
                    <select name="year" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                            <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            
            <div class="md:mt-6">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Attendance Calendar -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-calendar-alt text-blue-500 mr-2"></i>
                        Kalender Presensi <?php echo date('F Y', strtotime("$year-$month-01")); ?>
                    </h2>
                </div>
                
                <div class="p-6">
                    <!-- Calendar Header -->
                    <div class="grid grid-cols-7 gap-2 mb-4">
                        <?php foreach (['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $day): ?>
                            <div class="text-center font-medium text-gray-600 py-2"><?php echo $day; ?></div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Calendar Days -->
                    <div class="grid grid-cols-7 gap-2">
                        <?php
                        $firstDay = date('w', strtotime("$year-$month-01"));
                        $daysInMonth = date('t', strtotime("$year-$month-01"));
                        
                        // Empty cells for days before first day of month
                        for ($i = 0; $i < $firstDay; $i++): ?>
                            <div class="p-2"></div>
                        <?php endfor; ?>
                        
                        <!-- Days of month -->
                        <?php for ($day = 1; $day <= $daysInMonth; $day++):
                            $date = date('Y-m-d', strtotime("$year-$month-" . str_pad($day, 2, '0', STR_PAD_LEFT)));
                            $isToday = $date == date('Y-m-d');
                            $status = $attendanceMap[$date] ?? null;
                            $isWeekend = date('N', strtotime($date)) >= 6;
                            
                            // Determine color based on status
                            $bgColor = 'bg-gray-50';
                            $textColor = 'text-gray-700';
                            $statusIcon = '';
                            
                            if ($status) {
                                switch ($status) {
                                    case 'H': 
                                        $bgColor = 'bg-green-100'; 
                                        $textColor = 'text-green-800';
                                        $statusIcon = 'fa-check';
                                        break;
                                    case 'S': 
                                        $bgColor = 'bg-blue-100'; 
                                        $textColor = 'text-blue-800';
                                        $statusIcon = 'fa-plus-square';
                                        break;
                                    case 'I': 
                                        $bgColor = 'bg-yellow-100'; 
                                        $textColor = 'text-yellow-800';
                                        $statusIcon = 'fa-envelope';
                                        break;
                                    case 'A': 
                                        $bgColor = 'bg-red-100'; 
                                        $textColor = 'text-red-800';
                                        $statusIcon = 'fa-times';
                                        break;
                                }
                            } elseif ($isWeekend) {
                                $bgColor = 'bg-gray-100';
                                $textColor = 'text-gray-400';
                            }
                        ?>
                        <div class="relative">
                            <div class="<?php echo $bgColor; ?> <?php echo $textColor; ?> p-3 rounded-lg text-center">
                                <div class="font-medium"><?php echo $day; ?></div>
                                <?php if ($statusIcon): ?>
                                    <div class="mt-1">
                                        <i class="fas <?php echo $statusIcon; ?> text-sm"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($status && isset($attendance[$date])): ?>
                                <div class="absolute top-0 right-0 mt-1 mr-1">
                                    <div class="tooltip" data-tooltip="<?php echo $attendance[$date]['keterangan'] ?? 'Tidak ada keterangan'; ?>">
                                        <i class="fas fa-info-circle text-gray-400 text-xs"></i>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- Legend -->
                    <div class="mt-6 pt-6 border-t">
                        <h3 class="font-medium text-gray-700 mb-3">Keterangan:</h3>
                        <div class="flex flex-wrap gap-3">
                            <div class="flex items-center">
                                <div class="h-4 w-4 bg-green-100 border border-green-300 rounded mr-2"></div>
                                <span class="text-sm text-gray-600">Hadir</span>
                            </div>
                            <div class="flex items-center">
                                <div class="h-4 w-4 bg-blue-100 border border-blue-300 rounded mr-2"></div>
                                <span class="text-sm text-gray-600">Sakit</span>
                            </div>
                            <div class="flex items-center">
                                <div class="h-4 w-4 bg-yellow-100 border border-yellow-300 rounded mr-2"></div>
                                <span class="text-sm text-gray-600">Izin</span>
                            </div>
                            <div class="flex items-center">
                                <div class="h-4 w-4 bg-red-100 border border-red-300 rounded mr-2"></div>
                                <span class="text-sm text-gray-600">Alpha</span>
                            </div>
                            <div class="flex items-center">
                                <div class="h-4 w-4 bg-gray-100 border border-gray-300 rounded mr-2"></div>
                                <span class="text-sm text-gray-600">Libur</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="space-y-6">
            <!-- Attendance Summary -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-chart-pie text-purple-500 mr-2"></i>Ringkasan Kehadiran
                    </h2>
                </div>
                
                <div class="p-6">
                    <!-- Pie Chart Placeholder -->
                    <div class="h-48 flex items-center justify-center mb-4">
                        <div class="relative">
                            <!-- Pie chart would be rendered here with Chart.js -->
                            <div class="text-center">
                                <div class="text-4xl font-bold text-blue-600"><?php echo number_format($attendanceRate, 1); ?>%</div>
                                <p class="text-sm text-gray-500">Presentase Kehadiran</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Total Hari Sekolah</span>
                            <span class="font-medium"><?php echo $totalDays; ?> hari</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Kehadiran Optimal</span>
                            <span class="font-medium text-green-600">≥ 90%</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Status Saat Ini</span>
                            <span class="font-medium <?php echo $attendanceRate >= 90 ? 'text-green-600' : ($attendanceRate >= 75 ? 'text-yellow-600' : 'text-red-600'); ?>">
                                <?php 
                                if ($attendanceRate >= 90) echo 'Baik';
                                elseif ($attendanceRate >= 75) echo 'Cukup';
                                else echo 'Perhatian';
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Permission Form -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-envelope text-yellow-500 mr-2"></i>Ajukan Izin
                    </h2>
                </div>
                
                <div class="p-6">
                    <form id="permissionForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Izin</label>
                            <input type="date" id="permissionDate" required 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Izin</label>
                            <select id="permissionType" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                                <option value="S">Sakit</option>
                                <option value="I">Izin Pribadi</option>
                                <option value="L">Izin Keluarga</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label>
                            <textarea id="permissionNote" rows="3" required
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg"
                                      placeholder="Alasan izin..."></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Bukti (Opsional)</label>
                            <input type="file" id="permissionFile" 
                                   accept=".jpg,.jpeg,.png,.pdf"
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                            <p class="text-xs text-gray-500 mt-1">Maksimal 2MB. Format: JPG, PNG, PDF</p>
                        </div>
                        
                        <button type="submit" 
                                class="w-full px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700">
                            <i class="fas fa-paper-plane mr-2"></i>Ajukan Izin
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Recent Permissions -->
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-history text-gray-500 mr-2"></i>Izin Terbaru
                    </h2>
                </div>
                
                <div class="p-4">
                    <div class="space-y-3">
                        <?php
                        // Get recent permissions
                        $stmt = $pdo->prepare("
                            SELECT * FROM attendances 
                            WHERE student_id = ? 
                            AND status IN ('I', 'S')
                            ORDER BY date DESC 
                            LIMIT 3
                        ");
                        $stmt->execute([$student['id']]);
                        $permissions = $stmt->fetchAll();
                        
                        if ($permissions):
                            foreach($permissions as $perm):
                        ?>
                        <div class="p-3 border rounded-lg">
                            <div class="flex justify-between items-start">
                                <div>
                                    <div class="font-medium">
                                        <?php echo date('d M Y', strtotime($perm['date'])); ?>
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        <?php 
                                        switch($perm['status']) {
                                            case 'S': echo 'Sakit'; break;
                                            case 'I': echo 'Izin'; break;
                                        }
                                        ?>
                                    </div>
                                </div>
                                <span class="text-xs px-2 py-1 rounded-full 
                                    <?php echo $perm['status'] == 'S' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                    <?php echo $perm['status'] == 'S' ? 'Sakit' : 'Izin'; ?>
                                </span>
                            </div>
                            <?php if ($perm['keterangan']): ?>
                                <p class="text-sm text-gray-600 mt-2"><?php echo $perm['keterangan']; ?></p>
                            <?php endif; ?>
                        </div>
                        <?php 
                            endforeach;
                        else:
                        ?>
                        <p class="text-gray-500 text-sm text-center py-4">Belum ada pengajuan izin</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Yearly Chart -->
    <div class="mt-8 bg-white rounded-xl shadow">
        <div class="px-6 py-4 border-b">
            <h2 class="text-lg font-semibold text-gray-800">
                <i class="fas fa-chart-line text-green-500 mr-2"></i>Statistik Kehadiran <?php echo $currentYear; ?>
            </h2>
        </div>
        
        <div class="p-6">
            <?php if ($yearlySummary): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bulan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hadir</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sakit</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Izin</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alpha</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php 
                            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                            
                            // Create array for all months
                            $allMonths = [];
                            for ($m = 1; $m <= 12; $m++) {
                                $found = false;
                                foreach ($yearlySummary as $summary) {
                                    if ($summary['month'] == $m) {
                                        $allMonths[$m] = $summary;
                                        $found = true;
                                        break;
                                    }
                                }
                                if (!$found) {
                                    $allMonths[$m] = [
                                        'month' => $m,
                                        'present' => 0,
                                        'sick' => 0,
                                        'permission' => 0,
                                        'absent' => 0
                                    ];
                                }
                            }
                            
                            foreach ($allMonths as $summary): 
                                $totalDays = cal_days_in_month(CAL_GREGORIAN, $summary['month'], $currentYear);
                                $attendanceRate = $totalDays > 0 ? ($summary['present'] / $totalDays) * 100 : 0;
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php echo $months[$summary['month'] - 1]; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium text-green-600"><?php echo $summary['present']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium text-blue-600"><?php echo $summary['sick']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium text-yellow-600"><?php echo $summary['permission']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium text-red-600"><?php echo $summary['absent']; ?></span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                            <div class="bg-green-600 h-2 rounded-full" 
                                                 style="width: <?php echo min($attendanceRate, 100); ?>%"></div>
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
                    <button onclick="printAttendanceReport()" 
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-print mr-2"></i>Cetak Laporan
                    </button>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <i class="fas fa-chart-line text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Belum ada data kehadiran untuk tahun ini</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Submit permission form
document.getElementById('permissionForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData();
    formData.append('date', document.getElementById('permissionDate').value);
    formData.append('type', document.getElementById('permissionType').value);
    formData.append('note', document.getElementById('permissionNote').value);
    
    const fileInput = document.getElementById('permissionFile');
    if (fileInput.files[0]) {
        if (fileInput.files[0].size > 2 * 1024 * 1024) {
            alert('Ukuran file maksimal 2MB');
            return;
        }
        formData.append('file', fileInput.files[0]);
    }
    
    fetch('submit-permission.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Izin berhasil diajukan!');
            this.reset();
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(error => {
        alert('Terjadi kesalahan: ' + error);
    });
});

// Print attendance report
function printAttendanceReport() {
    const printWindow = window.open('', '_blank');
    const monthName = <?php echo json_encode(date('F', strtotime("$year-$month-01"))); ?>;
    
    printWindow.document.write(`
        <html>
            <head>
                <title>Laporan Kehadiran - <?php echo $_SESSION['full_name']; ?></title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    .header { text-align: center; margin-bottom: 30px; }
                    .header h1 { margin: 0; color: #1e40af; }
                    .summary { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; margin-bottom: 20px; }
                    .summary-item { text-align: center; padding: 10px; border-radius: 8px; }
                    .calendar { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; margin-bottom: 20px; }
                    .calendar-day { padding: 10px; text-align: center; border-radius: 5px; }
                    .present { background-color: #d1fae5; color: #065f46; }
                    .sick { background-color: #dbeafe; color: #1e40af; }
                    .permission { background-color: #fef3c7; color: #92400e; }
                    .absent { background-color: #fee2e2; color: #991b1b; }
                    .weekend { background-color: #f3f4f6; color: #6b7280; }
                    .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>LAPORAN KEHADIRAN</h1>
                    <h2>SMA Negeri 1 Kualuh Hulu</h2>
                    <h3>${monthName} <?php echo $year; ?></h3>
                </div>
                
                <div class="summary">
                    <div class="summary-item" style="background-color: #d1fae5;">
                        <div style="font-size: 24px; font-weight: bold;"><?php echo $present; ?></div>
                        <div>Hadir</div>
                    </div>
                    <div class="summary-item" style="background-color: #dbeafe;">
                        <div style="font-size: 24px; font-weight: bold;"><?php echo $sick; ?></div>
                        <div>Sakit</div>
                    </div>
                    <div class="summary-item" style="background-color: #fef3c7;">
                        <div style="font-size: 24px; font-weight: bold;"><?php echo $permission; ?></div>
                        <div>Izin</div>
                    </div>
                    <div class="summary-item" style="background-color: #fee2e2;">
                        <div style="font-size: 24px; font-weight: bold;"><?php echo $absent; ?></div>
                        <div>Alpha</div>
                    </div>
                    <div class="summary-item" style="background-color: #ede9fe;">
                        <div style="font-size: 24px; font-weight: bold;"><?php echo number_format($attendanceRate, 1); ?>%</div>
                        <div>Kehadiran</div>
                    </div>
                </div>
                
                <div class="calendar">
                    <?php
                    $daysInMonth = date('t', strtotime("$year-$month-01"));
                    for ($day = 1; $day <= $daysInMonth; $day++):
                        $date = date('Y-m-d', strtotime("$year-$month-" . str_pad($day, 2, '0', STR_PAD_LEFT)));
                        $status = $attendanceMap[$date] ?? null;
                        $isWeekend = date('N', strtotime($date)) >= 6;
                        
                        $class = '';
                        if ($status) {
                            switch ($status) {
                                case 'H': $class = 'present'; break;
                                case 'S': $class = 'sick'; break;
                                case 'I': $class = 'permission'; break;
                                case 'A': $class = 'absent'; break;
                            }
                        } elseif ($isWeekend) {
                            $class = 'weekend';
                        }
                    ?>
                    <div class="calendar-day ${class}">
                        ${<?php echo $day; ?>}
                    </div>
                    <?php endfor; ?>
                </div>
                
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

// Initialize date picker with tomorrow as default
document.getElementById('permissionDate').value = new Date(Date.now() + 86400000).toISOString().split('T')[0];

// Tooltip functionality
document.querySelectorAll('.tooltip').forEach(element => {
    element.addEventListener('mouseenter', function() {
        const tooltip = document.createElement('div');
        tooltip.className = 'fixed z-50 px-2 py-1 text-xs text-white bg-gray-800 rounded shadow-lg';
        tooltip.textContent = this.dataset.tooltip;
        document.body.appendChild(tooltip);
        
        const rect = this.getBoundingClientRect();
        tooltip.style.left = (rect.left + window.scrollX) + 'px';
        tooltip.style.top = (rect.top + window.scrollY - tooltip.offsetHeight - 5) + 'px';
        
        this._tooltip = tooltip;
    });
    
    element.addEventListener('mouseleave', function() {
        if (this._tooltip) {
            this._tooltip.remove();
            delete this._tooltip;
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>