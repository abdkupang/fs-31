<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Jika sudah login, redirect ke dashboard sesuai role
if (isLoggedIn()) {
    redirectToDashboard();
}

$page_title = 'Login';
$errors = [];

// Proses login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    // Validasi input
    if (empty($username)) {
        $errors[] = "Username wajib diisi";
    }
    
    if (empty($password)) {
        $errors[] = "Password wajib diisi";
    }
    
    // Jika tidak ada error, cek ke database
    if (empty($errors)) {
        $user = query("SELECT * FROM user WHERE username = ?", [$username]);
        
        if (empty($user)) {
            $errors[] = "Username tidak ditemukan!";
        } else {
            $user = $user[0];
            
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Login berhasil - set session
                setUserSession($user);
                
                // Redirect sesuai role
                redirectToDashboard();
            } else {
                $errors[] = "Password salah!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | FS 31 Soccer School</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page-body">
    <div class="login-container">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <i class="fas fa-futbol"></i>
                <h3 class="mb-1">FS 31 Soccer School</h3>
                <p class="mb-0">Sistem Manajemen Kelas</p>
            </div>
            
            <!-- Body -->
            <div class="login-body">
                <h5 class="text-center mb-4">Silakan Login</h5>
                
                <!-- Error Messages -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle"></i>
                        <strong>Login Gagal!</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Flash Message dari redirect -->
                <?php showFlashMessage(); ?>
                
                <!-- Login Form -->
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" name="username" class="form-control" 
                                   placeholder="Masukkan username" 
                                   value="<?= $_POST['username'] ?? '' ?>" 
                                   required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" name="password" class="form-control" 
                                   placeholder="Masukkan password" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-login-submit w-100">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <!-- Demo Accounts Info -->
                <div class="mt-4 pt-3 border-top">
                    <small class="text-muted">
                        <strong>Demo Akun:</strong><br>
                        <i class="fas fa-user-shield"></i> Admin: <code>admin</code> / <code>password</code><br>
                        <i class="fas fa-user-tie"></i> Pelatih: Buat di menu User<br>
                        <i class="fas fa-user-friends"></i> Wali: Buat di menu User
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Back to Home Button -->
        <div class="text-center mt-4">
            <a href="landing-page" class="btn btn-outline-light rounded-pill px-4" style="background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.3); transition: all 0.3s; backdrop-filter: blur(5px);">
                <i class="fas fa-arrow-left me-2"></i>Kembali ke Halaman Utama
            </a>
        </div>
        
        <!-- Footer -->
        <div class="text-center mt-4 text-white" style="opacity: 0.8;">
            <small>&copy; 2025 FS 31 Soccer School. All rights reserved.</small>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-hide alert setelah 5 detik
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>