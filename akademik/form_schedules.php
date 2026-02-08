<?php
$editId = $_GET['id'] ?? null;
$schedule = null;

if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM academic_schedules WHERE id = ?");
    $stmt->execute([$editId]);
    $schedule = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kelas_id = $_POST['kelas_id'] ?? '';
    $mata_pelajaran_id = $_POST['mata_pelajaran_id'] ?? '';
    $teacher_id = $_POST['teacher_id'] ?? '';
    $day = $_POST['day'] ?? '';
    $time_start = $_POST['time_start'] ?? '';
    $time_end = $_POST['time_end'] ?? '';
    $ruangan = $_POST['ruangan'] ?? '';
    $semester = $_POST['semester'] ?? '';
    $tahun_ajaran = $_POST['tahun_ajaran'] ?? '';

    if (empty($kelas_id) || empty($mata_pelajaran_id) || empty($teacher_id) || empty($day) || empty($time_start) || empty($time_end)) {
        $error = "Field yang wajib diisi harus lengkap";
    } else {
        try {
            if ($editId) {
                $stmt = $pdo->prepare("UPDATE academic_schedules SET kelas_id = ?, mata_pelajaran_id = ?, teacher_id = ?, day = ?, time_start = ?, time_end = ?, ruangan = ?, semester = ?, tahun_ajaran = ? WHERE id = ?");
                $stmt->execute([$kelas_id, $mata_pelajaran_id, $teacher_id, $day, $time_start, $time_end, $ruangan, $semester, $tahun_ajaran, $editId]);
                $success = "Jadwal berhasil diperbarui";
            } else {
                $stmt = $pdo->prepare("INSERT INTO academic_schedules (kelas_id, mata_pelajaran_id, teacher_id, day, time_start, time_end, ruangan, semester, tahun_ajaran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$kelas_id, $mata_pelajaran_id, $teacher_id, $day, $time_start, $time_end, $ruangan, $semester, $tahun_ajaran]);
                $success = "Jadwal berhasil ditambahkan";
            }
            // Redirect after success
            header("Location: ?tab=schedules");
            exit;
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Get data for dropdowns
$kelas_stmt = $pdo->query("SELECT id, nama FROM kelas ORDER BY tingkat, nama");
$kelas_list = $kelas_stmt->fetchAll();

$mapel_stmt = $pdo->query("SELECT id, nama FROM mata_pelajaran ORDER BY nama");
$mapel_list = $mapel_stmt->fetchAll();

$teacher_stmt = $pdo->query("SELECT t.id, u.full_name FROM teachers t JOIN users u ON t.user_id = u.id ORDER BY u.full_name");
$teacher_list = $teacher_stmt->fetchAll();

$days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
?>

<div class="bg-white rounded-lg shadow-md p-6">
    <h2 class="text-2xl font-bold mb-6"><?php echo $editId ? 'Edit' : 'Tambah'; ?> Jadwal</h2>

    <?php if (isset($error)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Kelas *</label>
                <select name="kelas_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach($kelas_list as $k): ?>
                        <option value="<?php echo $k['id']; ?>" <?php echo ($schedule['kelas_id'] ?? '') == $k['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($k['nama']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Mata Pelajaran *</label>
                <select name="mata_pelajaran_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    <?php foreach($mapel_list as $m): ?>
                        <option value="<?php echo $m['id']; ?>" <?php echo ($schedule['mata_pelajaran_id'] ?? '') == $m['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($m['nama']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Guru *</label>
                <select name="teacher_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    <option value="">-- Pilih Guru --</option>
                    <?php foreach($teacher_list as $t): ?>
                        <option value="<?php echo $t['id']; ?>" <?php echo ($schedule['teacher_id'] ?? '') == $t['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($t['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Hari *</label>
                <select name="day" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    <option value="">-- Pilih Hari --</option>
                    <?php foreach($days as $num => $name): ?>
                        <option value="<?php echo $num; ?>" <?php echo ($schedule['day'] ?? '') == $num ? 'selected' : ''; ?>>
                            <?php echo $name; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Jam Mulai *</label>
                <input type="time" name="time_start" value="<?php echo htmlspecialchars($schedule['time_start'] ?? ''); ?>" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Jam Selesai *</label>
                <input type="time" name="time_end" value="<?php echo htmlspecialchars($schedule['time_end'] ?? ''); ?>" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Ruangan</label>
                <input type="text" name="ruangan" value="<?php echo htmlspecialchars($schedule['ruangan'] ?? ''); ?>" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                       placeholder="Contoh: Lab A, Kelas 1">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Semester</label>
                <select name="semester" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="1" <?php echo ($schedule['semester'] ?? '1') == '1' ? 'selected' : ''; ?>>Semester 1</option>
                    <option value="2" <?php echo ($schedule['semester'] ?? '') == '2' ? 'selected' : ''; ?>>Semester 2</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tahun Ajaran</label>
                <input type="text" name="tahun_ajaran" value="<?php echo htmlspecialchars($schedule['tahun_ajaran'] ?? ''); ?>" 
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                       placeholder="Contoh: 2024/2025">
            </div>
        </div>

        <div class="flex space-x-3 pt-4">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <?php echo $editId ? 'Update' : 'Tambah'; ?>
            </button>
            <a href="?tab=schedules" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                Batal
            </a>
        </div>
    </form>
</div>
