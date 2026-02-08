<?php
$editId = $_GET['id'] ?? null;
$subject = null;

if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM mata_pelajaran WHERE id = ?");
    $stmt->execute([$editId]);
    $subject = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = $_POST['nama'] ?? '';
    $kode = $_POST['kode'] ?? '';

    if (empty($nama) || empty($kode)) {
        $error = "Semua field harus diisi";
    } else {
        try {
            if ($editId) {
                $stmt = $pdo->prepare("UPDATE mata_pelajaran SET nama = ?, kode = ? WHERE id = ?");
                $stmt->execute([$nama, $kode, $editId]);
                $success = "Mata Pelajaran berhasil diperbarui";
            } else {
                $stmt = $pdo->prepare("INSERT INTO mata_pelajaran (nama, kode) VALUES (?, ?)");
                $stmt->execute([$nama, $kode]);
                $success = "Mata Pelajaran berhasil ditambahkan";
            }
            // Redirect after success
            header("Location: ?tab=subjects");
            exit;
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>

<div class="bg-white rounded-lg shadow-md p-6">
    <h2 class="text-2xl font-bold mb-6"><?php echo $editId ? 'Edit' : 'Tambah'; ?> Mata Pelajaran</h2>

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
            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Mata Pelajaran</label>
            <input type="text" name="nama" value="<?php echo htmlspecialchars($subject['nama'] ?? ''); ?>" 
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                   required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Kode Mata Pelajaran</label>
            <input type="text" name="kode" value="<?php echo htmlspecialchars($subject['kode'] ?? ''); ?>" 
                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" 
                   required>
        </div>

        <div class="flex space-x-3">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                <?php echo $editId ? 'Update' : 'Tambah'; ?>
            </button>
            <a href="?tab=subjects" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400">
                Batal
            </a>
        </div>
    </form>
</div>
