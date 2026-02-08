<?php
require_once 'config.php';

/**
 * Auth Class - Handle all authentication and authorization
 */
class Auth {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Login user
     */
    public function login($identifier, $password) {
        // Check if identifier is email or username
        $stmt = $this->pdo->prepare("
            SELECT u.*, 
                   s.id as student_id, 
                   t.id as teacher_id,
                   s.kelas_id,
                   t.nip
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN teachers t ON u.id = t.user_id
            WHERE (u.username = ? OR u.email = ?) 
            AND u.is_active = 1
        ");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Set session data
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['avatar'] = $user['avatar'];
            
            // Set additional session data based on role
            if ($user['role'] == 'siswa' && $user['student_id']) {
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['kelas_id'] = $user['kelas_id'];
            } elseif ($user['role'] == 'guru' && $user['teacher_id']) {
                $_SESSION['teacher_id'] = $user['teacher_id'];
                $_SESSION['nip'] = $user['nip'];
            }
            
            // Update last login
            $this->updateLastLogin($user['id']);
            
            // Log activity
            $this->logActivity($user['id'], 'login', 'User logged in');
            
            // Set login token for remember me
            if (isset($_POST['remember'])) {
                $this->setRememberToken($user['id']);
            }
            
            return true;
        }
        
        // Log failed attempt
        $this->logFailedAttempt($identifier);
        
        return false;
    }
    
    /**
     * Register new user
     */
    public function register($data) {
        $required = ['username', 'email', 'password', 'full_name', 'role'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Field $field is required");
            }
        }
        
        // Check if username or email exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$data['username'], $data['email']]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("Username or email already exists");
        }
        
        // Hash password
        $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $stmt = $this->pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name, role, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        
        $this->pdo->beginTransaction();
        
        try {
            $stmt->execute([
                $data['username'],
                $data['email'],
                $password_hash,
                $data['full_name'],
                $data['role']
            ]);
            
            $userId = $this->pdo->lastInsertId();
            
            // Create role-specific record
            if ($data['role'] == 'siswa') {
                $this->createStudentRecord($userId, $data);
            } elseif ($data['role'] == 'guru') {
                $this->createTeacherRecord($userId, $data);
            }
            
            $this->pdo->commit();
            
            // Log activity
            $this->logActivity($userId, 'register', 'New user registered');
            
            // Auto login if requested
            if (isset($data['auto_login']) && $data['auto_login']) {
                $_SESSION['user_id'] = $userId;
                $_SESSION['username'] = $data['username'];
                $_SESSION['full_name'] = $data['full_name'];
                $_SESSION['role'] = $data['role'];
            }
            
            return $userId;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    /**
     * Create student record
     */
    private function createStudentRecord($userId, $data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO students (user_id, nis, kelas_id, tahun_ajaran, jenis_kelamin)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $data['nis'] ?? '',
            $data['kelas_id'] ?? null,
            $data['tahun_ajaran'] ?? date('Y') . '/' . (date('Y') + 1),
            $data['jenis_kelamin'] ?? 'L'
        ]);
    }
    
    /**
     * Create teacher record
     */
    private function createTeacherRecord($userId, $data) {
        $stmt = $this->pdo->prepare("
            INSERT INTO teachers (user_id, nip, jabatan, mata_pelajaran)
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $data['nip'] ?? '',
            $data['jabatan'] ?? 'Guru Mapel',
            $data['mata_pelajaran'] ?? ''
        ]);
    }
    
    /**
     * Update last login
     */
    private function updateLastLogin($userId) {
        $stmt = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
    }
    
    /**
     * Set remember me token
     */
    private function setRememberToken($userId) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $stmt = $this->pdo->prepare("
            UPDATE users 
            SET remember_token = ?, token_expires = ?
            WHERE id = ?
        ");
        $stmt->execute([$token, $expires, $userId]);
        
        // Set cookie
        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');
        setcookie('user_id', $userId, time() + (30 * 24 * 60 * 60), '/');
    }
    
    /**
     * Check remember token
     */
    public function checkRememberToken() {
        if (!isset($_COOKIE['remember_token']) || !isset($_COOKIE['user_id'])) {
            return false;
        }
        
        $stmt = $this->pdo->prepare("
            SELECT * FROM users 
            WHERE id = ? 
            AND remember_token = ? 
            AND token_expires > NOW()
            AND is_active = 1
        ");
        
        $stmt->execute([$_COOKIE['user_id'], $_COOKIE['remember_token']]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Login user
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            // Update last login
            $this->updateLastLogin($user['id']);
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Logout user
     */
    public function logout() {
        // Clear remember token if exists
        if (isset($_COOKIE['remember_token'])) {
            $this->clearRememberToken($_SESSION['user_id']);
            setcookie('remember_token', '', time() - 3600, '/');
            setcookie('user_id', '', time() - 3600, '/');
        }
        
        // Log activity
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        
        // Clear session
        session_unset();
        session_destroy();
    }
    
    /**
     * Clear remember token
     */
    private function clearRememberToken($userId) {
        $stmt = $this->pdo->prepare("
            UPDATE users 
            SET remember_token = NULL, token_expires = NULL
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        // Verify current password
        $stmt = $this->pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            throw new Exception("Current password is incorrect");
        }
        
        // Validate new password
        if (strlen($newPassword) < 6) {
            throw new Exception("New password must be at least 6 characters");
        }
        
        // Update password
        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$newPasswordHash, $userId]);
        
        // Log activity
        $this->logActivity($userId, 'password_change', 'Password changed');
        
        return true;
    }
    
    /**
     * Reset password (admin function)
     */
    public function resetPassword($userId) {
        $newPassword = '123456'; // Default password
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $stmt = $this->pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$passwordHash, $userId]);
        
        // Log activity
        $this->logActivity($userId, 'password_reset', 'Password reset by admin');
        
        return $newPassword;
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission($requiredRole) {
        if (!isset($_SESSION['role'])) {
            return false;
        }
        
        $roleHierarchy = [
            'admin' => ['admin', 'guru', 'siswa'],
            'guru' => ['guru', 'siswa'],
            'siswa' => ['siswa']
        ];
        
        return in_array($_SESSION['role'], $roleHierarchy[$requiredRole] ?? [$requiredRole]);
    }
    
    /**
     * Require specific role
     */
    public function requireRole($requiredRole) {
        if (!$this->hasPermission($requiredRole)) {
            header('Location: ' . APP_URL . '/index.php?error=unauthorized');
            exit();
        }
    }
    
    /**
     * Log activity
     */
    private function logActivity($userId, $action, $description) {
        $stmt = $this->pdo->prepare("
            INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }
    
    /**
     * Log failed login attempt
     */
    private function logFailedAttempt($identifier) {
        $stmt = $this->pdo->prepare("
            INSERT INTO login_attempts (identifier, ip_address, user_agent)
            VALUES (?, ?, ?)
        ");
        
        $stmt->execute([
            $identifier,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        // Check if too many attempts
        $this->checkBruteForce($_SERVER['REMOTE_ADDR']);
    }
    
    /**
     * Check for brute force attacks
     */
    private function checkBruteForce($ipAddress) {
        $timeAgo = date('Y-m-d H:i:s', strtotime('-15 minutes'));
        
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as attempts 
            FROM login_attempts 
            WHERE ip_address = ? 
            AND created_at > ?
        ");
        $stmt->execute([$ipAddress, $timeAgo]);
        $result = $stmt->fetch();
        
        if ($result['attempts'] > 5) {
            // Block IP temporarily
            $this->blockIP($ipAddress);
        }
    }
    
    /**
     * Block IP address
     */
    private function blockIP($ipAddress) {
        $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));
        
        $stmt = $this->pdo->prepare("
            INSERT INTO blocked_ips (ip_address, expires_at) 
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE expires_at = ?
        ");
        
        $stmt->execute([$ipAddress, $expires, $expires]);
    }
    
    /**
     * Check if IP is blocked
     */
    public function isIPBlocked($ipAddress) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as blocked 
            FROM blocked_ips 
            WHERE ip_address = ? 
            AND expires_at > NOW()
        ");
        $stmt->execute([$ipAddress]);
        $result = $stmt->fetch();
        
        return $result['blocked'] > 0;
    }
    
    /**
     * Get user data
     */
    public function getUserData($userId = null) {
        $userId = $userId ?? $_SESSION['user_id'];
        
        $stmt = $this->pdo->prepare("
            SELECT u.*, 
                   s.id as student_id, s.nis, s.kelas_id, s.tahun_ajaran,
                   t.id as teacher_id, t.nip, t.jabatan, t.mata_pelajaran
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN teachers t ON u.id = t.user_id
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        
        return $stmt->fetch();
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        $allowedFields = ['full_name', 'email', 'avatar'];
        $updateFields = [];
        $params = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateFields[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($updateFields)) {
            return false;
        }
        
        $params[] = $userId;
        $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        // Update session if current user
        if ($userId == $_SESSION['user_id']) {
            foreach ($data as $key => $value) {
                if (in_array($key, $allowedFields)) {
                    $_SESSION[$key] = $value;
                }
            }
        }
        
        // Log activity
        $this->logActivity($userId, 'profile_update', 'Profile updated');
        
        return true;
    }
    
    /**
     * Generate password reset token
     */
    public function generateResetToken($email) {
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $stmt = $this->pdo->prepare("
            UPDATE users 
            SET reset_token = ?, reset_expires = ?
            WHERE id = ?
        ");
        $stmt->execute([$token, $expires, $user['id']]);
        
        return [
            'user_id' => $user['id'],
            'token' => $token,
            'expires' => $expires
        ];
    }
    
    /**
     * Reset password with token
     */
    public function resetPasswordWithToken($token, $newPassword) {
        $stmt = $this->pdo->prepare("
            SELECT id FROM users 
            WHERE reset_token = ? 
            AND reset_expires > NOW()
            AND is_active = 1
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception("Invalid or expired reset token");
        }
        
        // Update password
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("
            UPDATE users 
            SET password_hash = ?, reset_token = NULL, reset_expires = NULL
            WHERE id = ?
        ");
        $stmt->execute([$passwordHash, $user['id']]);
        
        // Log activity
        $this->logActivity($user['id'], 'password_reset_token', 'Password reset via token');
        
        return true;
    }
}

// Initialize auth object
$auth = new Auth($pdo);

// Check if user should be auto-logged in via remember token
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $auth->checkRememberToken();
}

// Check if IP is blocked
if ($auth->isIPBlocked($_SERVER['REMOTE_ADDR'])) {
    die("Access temporarily blocked due to too many failed login attempts. Please try again later.");
}
?>