<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    require_once 'includes/functions.php';
    
    if (login($username, $password)) {
        // Redirect berdasarkan role
        switch($_SESSION['role']) {
            case 'siswa':
                redirect(APP_URL . '/siswa/dashboard.php');
                break;
            case 'guru':
                redirect(APP_URL . '/guru/dashboard.php');
                break;
            case 'admin':
                redirect(APP_URL . '/admin/dashboard.php');
                break;
            default:
                redirect(APP_URL . '/public/home.php');
        }
    } else {
        $error = 'Username atau password salah';
    }
}

// Jika sudah login, redirect ke halaman yang sesuai
if (isLoggedIn()) {
    switch(getUserRole()) {
        case 'siswa':
            redirect(APP_URL . '/siswa/dashboard.php');
            break;
        case 'guru':
            redirect(APP_URL . '/guru/dashboard.php');
            break;
        case 'admin':
            redirect(APP_URL . '/admin/dashboard.php');
            break;
        default:
            redirect(APP_URL . '/public/home.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal Siswa SMA Negeri 1 Kualuh Hulu</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1F7A4D 0%, #145233 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <div class="container mx-auto px-4">
        <div class="max-w-md mx-auto">
            <div class="login-card p-8">
                <!-- Logo & Title -->
                <div class="text-center mb-8">
                    <div class="inline-block p-4 mb-4">
                        <img src="assets/images/logo.png" alt="Logo SMA Negeri 1 Kualuh Hulu" class="h-20 w-auto mx-auto drop-shadow-md">
                    </div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">Portal Siswa</h1>
                    <p class="text-gray-600">SMA Negeri 1 Kualuh Hulu</p>
                </div>
                
                <!-- Error Message -->
                <?php if ($error): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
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
                
                <!-- Login Form -->
                <form method="POST" action="" class="space-y-6">
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user mr-2"></i>Username atau Email
                        </label>
                        <input type="text" id="username" name="username" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D] transition"
                            placeholder="Masukkan username atau email">
                    </div>
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-lock mr-2"></i>Password
                        </label>
                        <input type="password" id="password" name="password" required
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#1F7A4D] focus:border-[#1F7A4D] transition"
                            placeholder="Masukkan password">
                    </div>
                    

                    
                    <button type="submit"
                        class="w-full bg-[#1F7A4D] text-white py-3 px-4 rounded-lg font-semibold hover:bg-[#145233] transition duration-300 transform hover:-translate-y-1">
                        <i class="fas fa-sign-in-alt mr-2"></i>Masuk ke Portal
                    </button>
                    
                    <a href="public/home.php" class="block w-full text-center border-2 border-gray-200 text-gray-600 py-3 px-4 rounded-lg font-semibold hover:bg-gray-50 hover:text-[#1F7A4D] hover:border-[#1F7A4D] transition duration-300">
                        <i class="fas fa-arrow-left mr-2"></i>Kembali ke Beranda
                    </a>
                </form>               
                <!-- Footer -->
                <div class="mt-8 text-center text-gray-500 text-sm">
                    <p>© <?php echo date('Y'); ?> SMA Negeri 1 Kualuh Hulu. All rights reserved.</p>
                    <p class="mt-1">v1.0.0</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>