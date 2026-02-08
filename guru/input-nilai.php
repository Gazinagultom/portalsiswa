<?php
require_once '../config.php';
requireLogin();

// Check if user is a teacher
if ($_SESSION['role'] !== 'guru') {
    header('Location: ../index.php');
    exit;
}

$pageTitle = "Input Nilai Siswa";

// Get teacher data
$stmt = $pdo->prepare("SELECT t.* FROM teachers t WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

// Get parameters
$kelas_id = $_GET['kelas'] ?? null;
$mapel_id = $_GET['mapel'] ?? null;
$semester = $_GET['semester'] ?? 1;
$tahun_ajaran = $_GET['tahun'] ?? date('Y') . '/' . (date('Y') + 1);

// Get teacher's classes
$stmt = $pdo->prepare("
    SELECT DISTINCT k.* 
    FROM academic_schedules ac
    LEFT JOIN kelas k ON ac.kelas_id = k.id
    WHERE ac.teacher_id = ?
    ORDER BY k.tingkat, k.nama
");
$stmt->execute([$teacher['id']]);
$classes = $stmt->fetchAll();

// Get teacher's subjects
$subjects = [];
if ($kelas_id) {
    $stmt = $pdo->prepare("
        SELECT DISTINCT mp.* 
        FROM academic_schedules ac
        LEFT JOIN mata_pelajaran mp ON ac.mata_pelajaran_id = mp.id
        WHERE ac.teacher_id = ? AND ac.kelas_id = ?
        ORDER BY mp.nama
    ");
    $stmt->execute([$teacher['id'], $kelas_id]);
    $subjects = $stmt->fetchAll();
}

// Get students in class
$students = [];
if ($kelas_id && $mapel_id) {
    $stmt = $pdo->prepare("
        SELECT s.*, u.full_name,
               g.nilai_tugas, g.nilai_uts, g.nilai_uas, g.nilai_akhir, g.id as grade_id
        FROM students s
        LEFT JOIN users u ON s.user_id = u.id
        LEFT JOIN grades g ON s.id = g.student_id 
            AND g.mata_pelajaran_id = ? 
            AND g.semester = ? 
            AND g.tahun_ajaran = ?
        WHERE s.kelas_id = ?
        ORDER BY u.full_name
    ");
    $stmt->execute([$mapel_id, $semester, $tahun_ajaran, $kelas_id]);
    $students = $stmt->fetchAll();
}

// Handle grade submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_grades'])) {
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($_POST['grades'] as $studentId => $gradeData) {
        $nilai_tugas = floatval($gradeData['tugas'] ?? 0);
        $nilai_uts = floatval($gradeData['uts'] ?? 0);
        $nilai_uas = floatval($gradeData['uas'] ?? 0);
        
        // Calculate final grade (40% tugas, 30% UTS, 30% UAS)
        $nilai_akhir = ($nilai_tugas * 0.4) + ($nilai_uts * 0.3) + ($nilai_uas * 0.3);
        
        // Determine grade letter
        $grade_letter = 'E';
        if ($nilai_akhir >= 90) $grade_letter = 'A';
        elseif ($nilai_akhir >= 80) $grade_letter = 'B';
        elseif ($nilai_akhir >= 70) $grade_letter = 'C';
        elseif ($nilai_akhir >= 60) $grade_letter = 'D';
        
        // Check if grade exists
        $stmt = $pdo->prepare("
            SELECT id FROM grades 
            WHERE student_id = ? 
            AND mata_pelajaran_id = ? 
            AND semester = ? 
            AND tahun_ajaran = ?
        ");
        $stmt->execute([$studentId, $mapel_id, $semester, $tahun_ajaran]);
        
        if ($stmt->rowCount() > 0) {
            // Update existing grade
            $stmt = $pdo->prepare("
                UPDATE grades 
                SET nilai_tugas = ?, nilai_uts = ?, nilai_uas = ?, nilai_akhir = ?, grade = ?
                WHERE student_id = ? 
                AND mata_pelajaran_id = ? 
                AND semester = ? 
                AND tahun_ajaran = ?
            ");
            $result = $stmt->execute([
                $nilai_tugas, $nilai_uts, $nilai_uas, $nilai_akhir, $grade_letter,
                $studentId, $mapel_id, $semester, $tahun_ajaran
            ]);
        } else {
            // Insert new grade
            $stmt = $pdo->prepare("
                INSERT INTO grades 
                (student_id, mata_pelajaran_id, semester, tahun_ajaran, 
                 nilai_tugas, nilai_uts, nilai_uas, nilai_akhir, grade)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([
                $studentId, $mapel_id, $semester, $tahun_ajaran,
                $nilai_tugas, $nilai_uts, $nilai_uas, $nilai_akhir, $grade_letter
            ]);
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
            
            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                'update',
                "Input nilai untuk $studentName: $nilai_akhir ($grade_letter)"
            ]);
        } else {
            $errorCount++;
        }
    }
    
    if ($successCount > 0) {
        $success = "Berhasil menyimpan nilai untuk $successCount siswa";
        if ($errorCount > 0) {
            $success .= " ($errorCount gagal)";
        }
        
        // Refresh student data
        $stmtRefresh = $pdo->prepare("
            SELECT s.*, u.full_name,
                   g.nilai_tugas, g.nilai_uts, g.nilai_uas, g.nilai_akhir, g.id as grade_id
            FROM students s
            LEFT JOIN users u ON s.user_id = u.id
            LEFT JOIN grades g ON s.id = g.student_id 
                AND g.mata_pelajaran_id = ? 
                AND g.semester = ? 
                AND g.tahun_ajaran = ?
            WHERE s.kelas_id = ?
            ORDER BY u.full_name
        ");
        $stmtRefresh->execute([$mapel_id, $semester, $tahun_ajaran, $kelas_id]);
        $students = $stmtRefresh->fetchAll();
    } else {
        $error = "Gagal menyimpan nilai";
    }
}

include '../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Input Nilai Siswa</h1>
        <p class="text-gray-600">Masukkan nilai tugas, UTS, dan UAS untuk siswa</p>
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

    <!-- Filter Form -->
    <div class="bg-white rounded-xl shadow p-6 mb-6">
        <form method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kelas</label>
                    <select name="kelas" id="kelasSelect" required 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Pilih Kelas</option>
                        <?php foreach($classes as $class): ?>
                            <option value="<?php echo $class['id']; ?>" 
                                <?php echo $kelas_id == $class['id'] ? 'selected' : ''; ?>>
                                <?php echo $class['nama']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Mata Pelajaran</label>
                    <select name="mapel" id="mapelSelect" required 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        <?php echo empty($subjects) ? 'disabled' : ''; ?>>
                        <option value="">Pilih Mapel</option>
                        <?php foreach($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>" 
                                <?php echo $mapel_id == $subject['id'] ? 'selected' : ''; ?>>
                                <?php echo $subject['nama']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Semester</label>
                    <select name="semester" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="1" <?php echo $semester == 1 ? 'selected' : ''; ?>>Semester 1</option>
                        <option value="2" <?php echo $semester == 2 ? 'selected' : ''; ?>>Semester 2</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tahun Ajaran</label>
                    <select name="tahun" 
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <?php
                        $currentYear = date('Y');
                        for($i = -2; $i <= 2; $i++):
                            $year = $currentYear + $i;
                            $yearStr = $year . '/' . ($year + 1);
                        ?>
                            <option value="<?php echo $yearStr; ?>" 
                                <?php echo $tahun_ajaran == $yearStr ? 'selected' : ''; ?>>
                                <?php echo $yearStr; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            
            <div class="flex justify-end">
                <button type="submit" 
                    class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                    <i class="fas fa-filter mr-2"></i>Filter Data
                </button>
            </div>
        </form>
    </div>

    <?php if ($kelas_id && $mapel_id): ?>
        <!-- Subject Info -->
        <?php 
        $subjectInfo = null;
        foreach($subjects as $subject) {
            if ($subject['id'] == $mapel_id) {
                $subjectInfo = $subject;
                break;
            }
        }
        ?>
        
        <?php if ($subjectInfo): ?>
            <div class="bg-gradient-to-r from-blue-500 to-blue-700 text-white rounded-xl p-6 mb-6">
                <div class="flex flex-col md:flex-row md:items-center justify-between">
                    <div>
                        <h2 class="text-xl font-bold"><?php echo $subjectInfo['nama']; ?></h2>
                        <p class="text-blue-100">Kode: <?php echo $subjectInfo['kode']; ?> • KKM: <?php echo $subjectInfo['kkm']; ?></p>
                        <p class="text-sm mt-2">Tingkat: <?php echo $subjectInfo['tingkat']; ?> • Semester: <?php echo $subjectInfo['semester']; ?></p>
                    </div>
                    <div class="mt-4 md:mt-0 text-right">
                        <div class="text-2xl font-bold">
                            <?php echo count($students); ?> Siswa
                        </div>
                        <p class="text-blue-100">Jumlah siswa dalam kelas</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Grades Form -->
        <?php if ($students): ?>
            <form method="POST" action="">
                <div class="bg-white rounded-xl shadow overflow-hidden mb-6">
                    <div class="px-6 py-4 border-b flex justify-between items-center">
                        <h2 class="text-lg font-semibold text-gray-800">
                            <i class="fas fa-edit text-blue-500 mr-2"></i>Input Nilai
                        </h2>
                        <button type="submit" name="save_grades" 
                            class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                            <i class="fas fa-save mr-2"></i>Simpan Semua Nilai
                        </button>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIS</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Siswa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nilai Tugas (40%)</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nilai UTS (30%)</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nilai UAS (30%)</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nilai Akhir</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grade</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php $no = 1; foreach($students as $student): 
                                    $nilai_akhir_calc = ($student['nilai_tugas'] * 0.4) + ($student['nilai_uts'] * 0.3) + ($student['nilai_uas'] * 0.3);
                                    
                                    // Determine grade letter
                                    $grade_letter = 'E';
                                    if ($nilai_akhir_calc >= 90) $grade_letter = 'A';
                                    elseif ($nilai_akhir_calc >= 80) $grade_letter = 'B';
                                    elseif ($nilai_akhir_calc >= 70) $grade_letter = 'C';
                                    elseif ($nilai_akhir_calc >= 60) $grade_letter = 'D';
                                    
                                    // Determine status
                                    $status_class = $nilai_akhir_calc >= $subjectInfo['kkm'] ? 'success' : 'danger';
                                    $status_text = $nilai_akhir_calc >= $subjectInfo['kkm'] ? 'Tuntas' : 'Remedial';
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
                                        <input type="number" 
                                            name="grades[<?php echo $student['id']; ?>][tugas]" 
                                            value="<?php echo number_format($student['nilai_tugas'] ?? 0, 1); ?>" 
                                            min="0" max="100" step="0.1"
                                            class="w-24 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            onchange="calculateFinalGrade(this, <?php echo $student['id']; ?>)">
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <input type="number" 
                                            name="grades[<?php echo $student['id']; ?>][uts]" 
                                            value="<?php echo number_format($student['nilai_uts'] ?? 0, 1); ?>" 
                                            min="0" max="100" step="0.1"
                                            class="w-24 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            onchange="calculateFinalGrade(this, <?php echo $student['id']; ?>)">
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <input type="number" 
                                            name="grades[<?php echo $student['id']; ?>][uas]" 
                                            value="<?php echo number_format($student['nilai_uas'] ?? 0, 1); ?>" 
                                            min="0" max="100" step="0.1"
                                            class="w-24 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            onchange="calculateFinalGrade(this, <?php echo $student['id']; ?>)">
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span id="final_<?php echo $student['id']; ?>" 
                                            class="font-bold text-lg <?php echo $status_class == 'success' ? 'text-green-600' : 'text-red-600'; ?>">
                                            <?php echo number_format($nilai_akhir_calc, 1); ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span id="grade_<?php echo $student['id']; ?>" 
                                            class="px-3 py-1 rounded-full text-xs font-medium 
                                                <?php 
                                                    switch($grade_letter) {
                                                        case 'A': echo 'bg-green-100 text-green-800'; break;
                                                        case 'B': echo 'bg-blue-100 text-blue-800'; break;
                                                        case 'C': echo 'bg-yellow-100 text-yellow-800'; break;
                                                        case 'D': echo 'bg-orange-100 text-orange-800'; break;
                                                        default: echo 'bg-red-100 text-red-800';
                                                    }
                                                ?>">
                                            <?php echo $grade_letter; ?>
                                        </span>
                                    </td>
                                    
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span id="status_<?php echo $student['id']; ?>" 
                                            class="px-3 py-1 rounded-full text-xs font-medium 
                                                <?php echo $status_class == 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>

            <!-- Statistics -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-xl p-5 shadow border-l-4 border-blue-500">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-blue-600 mb-2" id="avgTugas">0.0</div>
                        <p class="text-sm text-gray-500">Rata-rata Tugas</p>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-5 shadow border-l-4 border-green-500">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600 mb-2" id="avgUTS">0.0</div>
                        <p class="text-sm text-gray-500">Rata-rata UTS</p>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-5 shadow border-l-4 border-purple-500">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-purple-600 mb-2" id="avgUAS">0.0</div>
                        <p class="text-sm text-gray-500">Rata-rata UAS</p>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-5 shadow border-l-4 border-yellow-500">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-yellow-600 mb-2" id="avgFinal">0.0</div>
                        <p class="text-sm text-gray-500">Rata-rata Akhir</p>
                    </div>
                </div>
            </div>

            <!-- Grade Distribution -->
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">
                    <i class="fas fa-chart-bar text-blue-500 mr-2"></i>Distribusi Nilai
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div class="text-center p-4 bg-green-50 rounded-lg">
                        <div class="text-2xl font-bold text-green-600" id="countA">0</div>
                        <p class="text-sm text-gray-600">Grade A (90-100)</p>
                    </div>
                    
                    <div class="text-center p-4 bg-blue-50 rounded-lg">
                        <div class="text-2xl font-bold text-blue-600" id="countB">0</div>
                        <p class="text-sm text-gray-600">Grade B (80-89)</p>
                    </div>
                    
                    <div class="text-center p-4 bg-yellow-50 rounded-lg">
                        <div class="text-2xl font-bold text-yellow-600" id="countC">0</div>
                        <p class="text-sm text-gray-600">Grade C (70-79)</p>
                    </div>
                    
                    <div class="text-center p-4 bg-orange-50 rounded-lg">
                        <div class="text-2xl font-bold text-orange-600" id="countD">0</div>
                        <p class="text-sm text-gray-600">Grade D (60-69)</p>
                    </div>
                    
                    <div class="text-center p-4 bg-red-50 rounded-lg">
                        <div class="text-2xl font-bold text-red-600" id="countE">0</div>
                        <p class="text-sm text-gray-600">Grade E (<60)</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-xl shadow p-12 text-center">
                <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                <p class="text-gray-500 text-lg">Tidak ada siswa dalam kelas ini</p>
            </div>
        <?php endif; ?>
    <?php elseif ($kelas_id): ?>
        <div class="bg-white rounded-xl shadow p-12 text-center">
            <i class="fas fa-book text-4xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">Silakan pilih mata pelajaran</p>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl shadow p-12 text-center">
            <i class="fas fa-chalkboard-teacher text-4xl text-gray-300 mb-4"></i>
            <p class="text-gray-500 text-lg">Silakan pilih kelas untuk memulai input nilai</p>
        </div>
    <?php endif; ?>
</div>

<script>
// Update mapel dropdown when kelas changes
// Update mapel dropdown when kelas changes
document.getElementById('kelasSelect').addEventListener('change', function() {
    const kelasId = this.value;
    const urlParams = new URLSearchParams(window.location.search);
    
    if (kelasId) {
        urlParams.set('kelas', kelasId);
        urlParams.delete('mapel'); // Reset mapel selection
    } else {
        urlParams.delete('kelas');
        urlParams.delete('mapel');
    }
    
    window.location.search = urlParams.toString();
});

// Calculate final grade and update statistics
function calculateFinalGrade(input, studentId) {
    const row = input.closest('tr');
    const tugasInput = row.querySelector('input[name*="[tugas]"]');
    const utsInput = row.querySelector('input[name*="[uts]"]');
    const uasInput = row.querySelector('input[name*="[uas]"]');
    
    const tugas = parseFloat(tugasInput.value) || 0;
    const uts = parseFloat(utsInput.value) || 0;
    const uas = parseFloat(uasInput.value) || 0;
    
    // Calculate final grade (40% tugas, 30% UTS, 30% UAS)
    const finalGrade = (tugas * 0.4) + (uts * 0.3) + (uas * 0.3);
    
    // Update final grade display
    const finalElement = document.getElementById('final_' + studentId);
    finalElement.textContent = finalGrade.toFixed(1);
    
    // Determine grade letter
    let gradeLetter = 'E';
    if (finalGrade >= 90) gradeLetter = 'A';
    else if (finalGrade >= 80) gradeLetter = 'B';
    else if (finalGrade >= 70) gradeLetter = 'C';
    else if (finalGrade >= 60) gradeLetter = 'D';
    
    // Update grade letter
    const gradeElement = document.getElementById('grade_' + studentId);
    gradeElement.textContent = gradeLetter;
    
    // Update status
    const kkm = <?php echo $subjectInfo['kkm'] ?? 75; ?>;
    const status = finalGrade >= kkm ? 'Tuntas' : 'Remedial';
    const statusClass = finalGrade >= kkm ? 'success' : 'danger';
    
    const statusElement = document.getElementById('status_' + studentId);
    statusElement.textContent = status;
    statusElement.className = `px-3 py-1 rounded-full text-xs font-medium ${
        statusClass === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
    }`;
    
    // Update statistics
    updateStatistics();
}

// Update all statistics
function updateStatistics() {
    const tugasInputs = document.querySelectorAll('input[name*="[tugas]"]');
    const utsInputs = document.querySelectorAll('input[name*="[uts]"]');
    const uasInputs = document.querySelectorAll('input[name*="[uas]"]');
    const finalElements = document.querySelectorAll('[id^="final_"]');
    
    let totalTugas = 0;
    let totalUTS = 0;
    let totalUAS = 0;
    let totalFinal = 0;
    
    let countA = 0, countB = 0, countC = 0, countD = 0, countE = 0;
    
    tugasInputs.forEach((input, index) => {
        const tugas = parseFloat(input.value) || 0;
        const uts = parseFloat(utsInputs[index].value) || 0;
        const uas = parseFloat(uasInputs[index].value) || 0;
        const final = parseFloat(finalElements[index].textContent) || 0;
        
        totalTugas += tugas;
        totalUTS += uts;
        totalUAS += uas;
        totalFinal += final;
        
        // Count grades
        if (final >= 90) countA++;
        else if (final >= 80) countB++;
        else if (final >= 70) countC++;
        else if (final >= 60) countD++;
        else countE++;
    });
    
    const count = tugasInputs.length;
    
    // Update averages
    document.getElementById('avgTugas').textContent = (totalTugas / count).toFixed(1);
    document.getElementById('avgUTS').textContent = (totalUTS / count).toFixed(1);
    document.getElementById('avgUAS').textContent = (totalUAS / count).toFixed(1);
    document.getElementById('avgFinal').textContent = (totalFinal / count).toFixed(1);
    
    // Update grade counts
    document.getElementById('countA').textContent = countA;
    document.getElementById('countB').textContent = countB;
    document.getElementById('countC').textContent = countC;
    document.getElementById('countD').textContent = countD;
    document.getElementById('countE').textContent = countE;
}

// Calculate statistics on page load
document.addEventListener('DOMContentLoaded', function() {
    if (<?php echo $kelas_id && $mapel_id ? 'true' : 'false'; ?>) {
        updateStatistics();
    }
});

// Auto-calculate when inputs change
document.addEventListener('input', function(e) {
    if (e.target.name && e.target.name.includes('grades')) {
        const studentId = e.target.name.match(/\[(\d+)\]/)[1];
        calculateFinalGrade(e.target, studentId);
    }
});
</script>

<?php include '../includes/footer.php'; ?>