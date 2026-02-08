<?php
require_once '../config.php';
require_once '../includes/functions.php';

// Cek login dan role admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('../login.php');
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
}

switch ($action) {
    case 'add_album':
        addAlbum();
        break;
    case 'edit_album':
        editAlbum();
        break;
    case 'delete_album':
        deleteAlbum();
        break;
    case 'upload_photos':
        uploadPhotos();
        break;
    case 'delete_photo':
        deletePhoto();
        break;
    case 'set_cover':
        setCoverPhoto();
        break;
    default:
        redirect('galeri.php');
}

function addAlbum() {
    global $pdo;
    
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $created_by = $_SESSION['user_id'];
    
    // Handle Cover Image Upload
    $cover_image = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['cover_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../assets/uploads/gallery/';
            
            if (!file_exists($upload_path)) {
                mkdir($upload_path, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_path . $new_filename)) {
                $cover_image = $new_filename;
            }
        }
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO albums (title, description, cover_image, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $description, $cover_image, $created_by]);
        
        $_SESSION['success'] = "Album berhasil dibuat!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal membuat album: " . $e->getMessage();
    }
    
    redirect('galeri.php');
}

function editAlbum() {
    global $pdo;
    
    $id = $_POST['id'];
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    
    // Get current album to check cover
    $stmt = $pdo->prepare("SELECT cover_image FROM albums WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    $cover_image = $current['cover_image'];
    
    // Handle New Cover Image Upload
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = $_FILES['cover_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../assets/uploads/gallery/';
            
            if (!file_exists($upload_path)) {
                mkdir($upload_path, 0777, true);
            }
            
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_path . $new_filename)) {
                // Delete old cover if exists
                if ($cover_image && file_exists($upload_path . $cover_image)) {
                    unlink($upload_path . $cover_image);
                }
                $cover_image = $new_filename;
            }
        }
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE albums SET title = ?, description = ?, cover_image = ? WHERE id = ?");
        $stmt->execute([$title, $description, $cover_image, $id]);
        
        $_SESSION['success'] = "Album berhasil diperbarui!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal memperbarui album: " . $e->getMessage();
    }
    
    redirect('galeri.php');
}

function deleteAlbum() {
    global $pdo;
    
    $id = $_GET['id'];
    
    // Fetch album to delete images first
    $stmt = $pdo->prepare("SELECT cover_image FROM albums WHERE id = ?");
    $stmt->execute([$id]);
    $album = $stmt->fetch();
    
    // Delete cover image
    if ($album && $album['cover_image']) {
        $path = '../assets/uploads/gallery/' . $album['cover_image'];
        if (file_exists($path)) unlink($path);
    }
    
    // Delete photos in album
    $stmt = $pdo->prepare("SELECT image_path FROM gallery_photos WHERE album_id = ?");
    $stmt->execute([$id]);
    $photos = $stmt->fetchAll();
    
    foreach ($photos as $photo) {
        $path = '../assets/uploads/gallery/' . $photo['image_path'];
        if (file_exists($path)) unlink($path);
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM albums WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['success'] = "Album dan seluruh isinya berhasil dihapus!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus album: " . $e->getMessage();
    }
    
    redirect('galeri.php');
}

function uploadPhotos() {
    global $pdo;
    
    $album_id = $_POST['album_id'];
    $success_count = 0;
    
    if (isset($_FILES['photos'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $upload_path = '../assets/uploads/gallery/';
        
        if (!file_exists($upload_path)) {
            mkdir($upload_path, 0777, true);
        }
        
        $total = count($_FILES['photos']['name']);
        
        for ($i = 0; $i < $total; $i++) {
            if ($_FILES['photos']['error'][$i] == 0) {
                $filename = $_FILES['photos']['name'][$i];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    $new_filename = uniqid() . '_' . $i . '.' . $ext;
                    
                    if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $upload_path . $new_filename)) {
                        try {
                            $stmt = $pdo->prepare("INSERT INTO gallery_photos (album_id, image_path, caption) VALUES (?, ?, ?)");
                            $stmt->execute([$album_id, $new_filename, $filename]);
                            $success_count++;
                        } catch (PDOException $e) {
                            // Continue
                        }
                    }
                }
            }
        }
    }
    
    if ($success_count > 0) {
        $_SESSION['success'] = "$success_count foto berhasil diupload!";
    } else {
        $_SESSION['error'] = "Tidak ada foto yang diupload.";
    }
    
    redirect("galeri-foto.php?id=$album_id");
}

function deletePhoto() {
    global $pdo;
    
    $id = $_GET['id'];
    $album_id = $_GET['album_id'];
    
    // Get photo path
    $stmt = $pdo->prepare("SELECT image_path FROM gallery_photos WHERE id = ?");
    $stmt->execute([$id]);
    $photo = $stmt->fetch();
    
    if ($photo) {
        $path = '../assets/uploads/gallery/' . $photo['image_path'];
        if (file_exists($path)) unlink($path);
        
        try {
            $stmt = $pdo->prepare("DELETE FROM gallery_photos WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "Foto berhasil dihapus!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal menghapus foto dari database.";
        }
    }
    
    redirect("galeri-foto.php?id=$album_id");
}

function setCoverPhoto() {
    global $pdo;
    
    $id = $_GET['id'];
    $album_id = $_GET['album_id'];
    
    // Get photo info
    $stmt = $pdo->prepare("SELECT image_path FROM gallery_photos WHERE id = ?");
    $stmt->execute([$id]);
    $photo = $stmt->fetch();
    
    if ($photo) {
        // Update album cover
        try {
            $stmt = $pdo->prepare("UPDATE albums SET cover_image = ? WHERE id = ?");
            $stmt->execute([$photo['image_path'], $album_id]);
            $_SESSION['success'] = "Sampul album diperbarui!";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Gagal memperbarui sampul.";
        }
    }
    
    redirect("galeri-foto.php?id=$album_id");
}
?>
