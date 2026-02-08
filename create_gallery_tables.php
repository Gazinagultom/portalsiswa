<?php
require_once 'config.php';

try {
    // Create albums table
    $sql1 = "CREATE TABLE IF NOT EXISTS albums (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        cover_image VARCHAR(255),
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql1);
    echo "Table 'albums' created or already exists.\n";

    // Create gallery_photos table
    $sql2 = "CREATE TABLE IF NOT EXISTS gallery_photos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        album_id INT NOT NULL,
        image_path VARCHAR(255) NOT NULL,
        caption VARCHAR(255),
        is_cover BOOLEAN DEFAULT 0,
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql2);
    echo "Table 'gallery_photos' created or already exists.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
