<?php
require_once '../config.php';
requireLogin();
checkRole(['siswa']);

$pageTitle = "Nilai Akademik";

// Get student data
$stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Get academic years
$tahunAjaran = $pdo->query("SELECT DISTINCT tahun_ajaran FROM grades ORDER BY tahun_ajaran DESC")->fetchAll();

// Get selected year and semester
$selectedYear = $_GET['tahun'] ?? date('Y') . '/' . (date('Y') + 1);
$selectedSemester = $_GET['semester'] ?? 1;

// Get grades
$stmt = $pdo->prepare("
    SELECT g.*, mp.nama as mapel_nama, mp.kkm
    FROM grades g
    LEFT JOIN mata_pelajaran mp ON g.mata_pelajaran_id = mp.id
    WHERE g.student_id = ? 
    AND g.tahun_ajaran = ?
    AND g.semester = ?
    ORDER BY mp.nama
");
$stmt->execute([$student['id'], $selectedYear, $selectedSemester]);
$grades = $stmt->fetchAll();

// Calculate statistics
$totalMapel = count($grades);
$totalNilai = 0;
$mapelTuntas = 0;
$mapelRemedial = 0;

foreach ($grades as $grade) {
    $totalNilai += $grade['nilai_akhir'];
    if ($grade['nilai_akhir'] >= $grade['kkm']) {
        $mapelTuntas++;
    } else {
        $mapelRemedial++;
    }
}

$rataRata = $totalMapel > 0 ? $totalNilai / $totalMapel : 0;

include '../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
    <!-- Stats Overview -->
    <div class="lg:col-span-4">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
                <div class="flex items-center">
                    <div class="p-3 bg-blue-100 rounded-lg mr-4">
                        <i class="fas fa-book text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Total Mapel</p>
                        <p class="text-2xl font-bold"><?php echo $totalMapel; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
                <div class="flex items-center">
                    <div class="p-3 bg-green-100 rounded-lg mr-4">
                        <i class="fas fa-chart-line text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Rata-rata Nilai</p>
                        <p class="text-2xl font-bold"><?php echo number_format($rataRata, 2); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
                <div class="flex items-center">
                    <div class="p-3 bg-yellow-100 rounded-lg mr-4">
                        <i class="fas fa-check-circle text-yellow-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Tuntas</p>
                        <p class="text-2xl font-bold"><?php echo $mapelTuntas; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-xl p-5 shadow border-l-4 border-red-500">
                <div class="flex items-center">
                    <div class="p-3 bg-red-100 rounded-lg mr-4">
                        <i class="fas fa-exclamation-circle text-red-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">Remedial</p>
                        <p class="text-2xl font-bold"><?php echo $mapelRemedial; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="bg-white rounded-xl shadow p-4 mb-6">
    <form method="GET" class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tahun Ajaran</label>
            <select name="tahun" class="px-4 py-2 border border-gray-300 rounded-lg">
                <?php foreach($tahunAjaran as $tahun): ?>
                    <option value="<?php echo $tahun['tahun_ajaran']; ?>" 
                        <?php echo $selectedYear == $tahun['tahun_ajaran'] ? 'selected' : ''; ?>>
                        <?php echo $tahun['tahun_ajaran']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Semester</label>
            <select name="semester" class="px-4 py-2 border border-gray-300 rounded-lg">
                <option value="1" <?php echo $selectedSemester == 1 ? 'selected' : ''; ?>>Semester 1</option>
                <option value="2" <?php echo $selectedSemester == 2 ? 'selected' : ''; ?>>Semester 2</option>
            </select>
        </div>
        
        <div class="md:mt-6">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <i class="fas fa-filter mr-2"></i>Filter
            </button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Grades Table -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-list-alt text-blue-500 mr-2"></i>Detail Nilai
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mata Pelajaran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tugas</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">UTS</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">UAS</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Akhir</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($grades): ?>
                            <?php foreach($grades as $grade): 
                                $statusClass = $grade['nilai_akhir'] >= $grade['kkm'] ? 'success' : 'danger';
                                $statusText = $grade['nilai_akhir'] >= $grade['kkm'] ? 'Tuntas' : 'Remedial';
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-medium text-gray-900"><?php echo $grade['mapel_nama']; ?></div>
                                    <div class="text-sm text-gray-500">KKM: <?php echo $grade['kkm']; ?></div>
                                </td>
                                
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium"><?php echo number_format($grade['nilai_tugas'], 1); ?></span>
                                </td>
                                
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium"><?php echo number_format($grade['nilai_uts'], 1); ?></span>
                                </td>
                                
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium"><?php echo number_format($grade['nilai_uas'], 1); ?></span>
                                </td>
                                
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-semibold text-lg">
                                        <?php echo number_format($grade['nilai_akhir'], 1); ?>
                                    </span>
                                </td>
                                
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 rounded-full text-xs font-medium 
                                        <?php echo $statusClass == 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo $statusText; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-clipboard-list text-3xl mb-3 text-gray-300"></i>
                                    <p>Tidak ada data nilai untuk semester ini</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Print Button -->
        <div class="mt-4 flex justify-end">
            <button onclick="printNilai()" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                <i class="fas fa-print mr-2"></i>Cetak Rapor
            </button>
        </div>
    </div>
    
    <!-- Right Column -->
    <div class="space-y-6">
        <!-- Grade Distribution -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-chart-pie text-purple-500 mr-2"></i>Distribusi Nilai
                </h2>
            </div>
            <div class="p-6">
                <div id="gradeDistribution" class="h-64 flex items-center justify-center">
                    <!-- Chart will be rendered here -->
                    <div class="text-center">
                        <i class="fas fa-chart-bar text-3xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500 text-sm">Data tidak tersedia</p>
                    </div>
                </div>
                
                <div class="mt-4 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">90-100 (Sangat Baik)</span>
                        <span class="font-medium">
                            <?php 
                                $count = array_filter($grades, function($g) { return $g['nilai_akhir'] >= 90; });
                                echo count($count);
                            ?>
                        </span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">80-89 (Baik)</span>
                        <span class="font-medium">
                            <?php 
                                $count = array_filter($grades, function($g) { return $g['nilai_akhir'] >= 80 && $g['nilai_akhir'] < 90; });
                                echo count($count);
                            ?>
                        </span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">70-79 (Cukup)</span>
                        <span class="font-medium">
                            <?php 
                                $count = array_filter($grades, function($g) { return $g['nilai_akhir'] >= 70 && $g['nilai_akhir'] < 80; });
                                echo count($count);
                            ?>
                        </span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">&lt; 70 (Perlu Bimbingan)</span>
                        <span class="font-medium">
                            <?php 
                                $count = array_filter($grades, function($g) { return $g['nilai_akhir'] < 70; });
                                echo count($count);
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Academic Progress -->
        <div class="bg-white rounded-xl shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-chart-line text-blue-500 mr-2"></i>Perkembangan Akademik
                </h2>
            </div>
            <div class="p-4">
                <div id="progressChart" class="h-48">
                    <!-- Progress chart -->
                    <div class="text-center py-8">
                        <i class="fas fa-line-chart text-2xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500 text-sm">Grafik perkembangan nilai</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Top 5 Subjects -->
        <?php if ($grades): ?>
            <div class="bg-white rounded-xl shadow">
                <div class="px-6 py-4 border-b">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-trophy text-yellow-500 mr-2"></i>5 Terbaik
                    </h2>
                </div>
                <div class="p-4">
                    <div class="space-y-3">
                        <?php 
                        usort($grades, function($a, $b) {
                            return $b['nilai_akhir'] <=> $a['nilai_akhir'];
                        });
                        
                        $top5 = array_slice($grades, 0, 5);
                        $rank = 1;
                        
                        foreach($top5 as $grade):
                        ?>
                        <div class="flex items-center justify-between p-2 border rounded-lg">
                            <div class="flex items-center">
                                <div class="h-8 w-8 rounded-full 
                                    <?php 
                                        if ($rank == 1) echo 'bg-yellow-100 text-yellow-800';
                                        elseif ($rank == 2) echo 'bg-gray-100 text-gray-800';
                                        elseif ($rank == 3) echo 'bg-orange-100 text-orange-800';
                                        else echo 'bg-blue-100 text-blue-800';
                                    ?> 
                                    flex items-center justify-center mr-3 text-sm font-bold">
                                    <?php echo $rank; ?>
                                </div>
                                <span class="text-sm"><?php echo $grade['mapel_nama']; ?></span>
                            </div>
                            <span class="font-bold"><?php echo number_format($grade['nilai_akhir'], 1); ?></span>
                        </div>
                        <?php 
                            $rank++;
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function printNilai() {
    const printContent = `
        <html>
            <head>
                <title>Rapor <?php echo $_SESSION['full_name']; ?></title>
                <style>
                    body { font-family: Arial, sans-serif; }
                    .header { text-align: center; margin-bottom: 30px; }
                    .header h1 { margin: 0; }
                    .info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    .info-table td { padding: 8px; border: 1px solid #ddd; }
                    .grades-table { width: 100%; border-collapse: collapse; }
                    .grades-table th, .grades-table td { 
                        padding: 10px; 
                        border: 1px solid #ddd;
                        text-align: center;
                    }
                    .grades-table th { background-color: #f8f9fa; }
                    .footer { margin-top: 30px; text-align: center; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>RAPOR SISWA</h1>
                    <h2>SMA Negeri 1 Kualuh Hulu</h2>
                    <h3>Tahun Ajaran <?php echo $selectedYear; ?> - Semester <?php echo $selectedSemester; ?></h3>
                </div>
                
                <table class="info-table">
                    <tr>
                        <td width="30%">Nama Siswa</td>
                        <td width="70%"><?php echo $_SESSION['full_name']; ?></td>
                    </tr>
                    <tr>
                        <td>NIS</td>
                        <td><?php echo $student['nis']; ?></td>
                    </tr>
                    <tr>
                        <td>Kelas</td>
                        <td><?php echo $student['kelas_id']; ?></td>
                    </tr>
                </table>
                
                <table class="grades-table">
                    <thead>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <th>Tugas</th>
                            <th>UTS</th>
                            <th>UAS</th>
                            <th>Nilai Akhir</th>
                            <th>KKM</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($grades as $grade): ?>
                        <tr>
                            <td><?php echo $grade['mapel_nama']; ?></td>
                            <td><?php echo number_format($grade['nilai_tugas'], 1); ?></td>
                            <td><?php echo number_format($grade['nilai_uts'], 1); ?></td>
                            <td><?php echo number_format($grade['nilai_uas'], 1); ?></td>
                            <td><?php echo number_format($grade['nilai_akhir'], 1); ?></td>
                            <td><?php echo $grade['kkm']; ?></td>
                            <td><?php echo $grade['nilai_akhir'] >= $grade['kkm'] ? 'Tuntas' : 'Remedial'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="footer">
                    <p>Dicetak pada: <?php echo date('d F Y H:i:s'); ?></p>
                    <p>Portal Siswa SMA Negeri 1 Kualuh Hulu</p>
                </div>
            </body>
        </html>
    `;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printContent);
    printWindow.document.close();
    printWindow.print();
}
</script>

<?php include '../includes/footer.php'; ?>