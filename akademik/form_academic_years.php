<?php
$editYear = $_GET['tahun_ajaran'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tahun_ajaran = $_POST['tahun_ajaran'] ?? '';
    $old_tahun_ajaran = $_POST['old_tahun_ajaran'] ?? '';

    if (empty($tahun_ajaran)) {
        $error = "Tahun ajaran harus diisi";
    } else {
        try {
            if ($editYear && $old_tahun_ajaran) {
                // Update tahun ajaran in all related tables
                $pdo->prepare("UPDATE kelas SET tahun_ajaran = ? WHERE tahun_ajaran = ?")->execute([$tahun_ajaran, $old_tahun_ajaran]);
                $pdo->prepare("UPDATE students SET tahun_ajaran = ? WHERE tahun_ajaran = ?")->execute([$tahun_ajaran, $old_tahun_ajaran]);
                $pdo->prepare("UPDATE grades SET tahun_ajaran = ? WHERE tahun_ajaran = ?")->execute([$tahun_ajaran, $old_tahun_ajaran]);
                $pdo->prepare("UPDATE academic_schedules SET tahun_ajaran = ? WHERE tahun_ajaran = ?")->execute([$tahun_ajaran, $old_tahun_ajaran]);
                $success = "Tahun ajaran berhasil diperbarui";
            } else {
                // Check if tahun ajaran already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM kelas WHERE tahun_ajaran = ?");
                $stmt->execute([$tahun_ajaran]);
                $result = $stmt->fetch();
                
                if ($result['cnt'] > 0) {
                    $error = "Tahun ajaran sudah ada";
                } else {
                    // Insert a default class for new academic year
                    $pdo->prepare("INSERT INTO kelas (nama, tingkat, tahun_ajaran) VALUES (?, ?, ?)")
                        ->execute(['Contoh Kelas', 10, $tahun_ajaran]);
                    $success = "Tahun ajaran berhasil ditambahkan";
                }
            }
            // Show success message (redirect handled by JavaScript in template)
            if (isset($success)) {
                echo "<script>
                    setTimeout(function() {
                        window.location.href = '?tab=academic_years';
                    }, 1500);
                </script>";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<div class="bg-white rounded-lg shadow-md p-6">
    <h2 class="text-2xl font-bold mb-6"><?php echo $editYear ? 'Edit' : 'Tambah'; ?> Tahun Ajaran</h2>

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
        <?php if ($editYear): ?>
            <input type="hidden" name="old_tahun_ajaran" value="<?php echo htmlspecialchars($editYear); ?>">
        <?php endif; ?>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Tahun Ajaran *</label>
            <input type="text" name="tahun_ajaran" 
                   value="<?php echo htmlspecialchars($editYear ?? ''); ?>" 
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                   placeholder="Contoh: 2024/2025"
                   pattern="\d{4}/\d{4}"
                   required>
            <p class="text-xs text-gray-500 mt-1">Format: YYYY/YYYY (contoh: 2024/2025)</p>
        </div>

        <div class="flex space-x-3 pt-4">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <?php echo $editYear ? 'Update' : 'Tambah'; ?>
            </button>
            <a href="?tab=academic_years" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                Batal
            </a>
        </div>
    </form>
</div>
