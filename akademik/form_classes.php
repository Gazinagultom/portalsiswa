<?php
$editId = $_GET['id'] ?? null;
$class = null;

if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM kelas WHERE id = ?");
    $stmt->execute([$editId]);
    $class = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'] ?? '';
    $tingkat = $_POST['tingkat'] ?? '';

    if (empty($nama) || empty($tingkat)) {
        $error = "Semua field harus diisi";
    } else {
        try {
            if ($editId) {
                $stmt = $pdo->prepare("UPDATE kelas SET nama = ?, tingkat = ? WHERE id = ?");
                $stmt->execute([$nama, $tingkat, $editId]);
                $success = "Kelas berhasil diperbarui";
            } else {
                $stmt = $pdo->prepare("INSERT INTO kelas (nama, tingkat) VALUES (?, ?)");
                $stmt->execute([$nama, $tingkat]);
                $success = "Kelas berhasil ditambahkan";
            }
            // Redirect after success
            header("Location: ?tab=classes");
            exit;
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<div class="bg-white rounded-lg shadow-md p-6">
    <h2 class="text-2xl font-bold mb-6"><?php echo $editId ? 'Edit' : 'Tambah'; ?> Kelas</h2>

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
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Kelas</label>
            <input type="text" name="nama" value="<?php echo htmlspecialchars($class['nama'] ?? ''); ?>" 
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                   placeholder="Contoh: IPA 1, IPS 2"
                   required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Tingkat</label>
            <select name="tingkat" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                <option value="">-- Pilih Tingkat --</option>
                <option value="10" <?php echo ($class['tingkat'] ?? '') === '10' ? 'selected' : ''; ?>>Kelas 10</option>
                <option value="11" <?php echo ($class['tingkat'] ?? '') === '11' ? 'selected' : ''; ?>>Kelas 11</option>
                <option value="12" <?php echo ($class['tingkat'] ?? '') === '12' ? 'selected' : ''; ?>>Kelas 12</option>
            </select>
        </div>

        <div class="flex space-x-3">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <?php echo $editId ? 'Update' : 'Tambah'; ?>
            </button>
            <a href="?tab=classes" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                Batal
            </a>
        </div>
    </form>
</div>
