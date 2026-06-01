<?php
/**
 * Authentication Helper Functions
 * Fungsi untuk manajemen login, session, dan akses
 */

/**
 * Cek apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Cek role user yang sedang login
 */
function getUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get user ID yang sedang login
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get username yang sedang login
 */
function getUsername() {
    return $_SESSION['username'] ?? null;
}

/**
 * Get nama lengkap user yang sedang login
 */
function getFullName() {
    return $_SESSION['nama'] ?? null;
}

/**
 * Redirect ke login jika belum login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('/login', 'Silakan login terlebih dahulu!', 'warning');
    }
}

/**
 * Cek apakah user punya role tertentu
 * Jika tidak, redirect ke halaman sesuai role-nya
 */
function requireRole($allowed_roles) {
    // Pastikan sudah login dulu
    requireLogin();
    
    // Konversi ke array jika string
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    $user_role = getUserRole();
    
    // Jika role tidak sesuai, redirect
    if (!in_array($user_role, $allowed_roles)) {
        // Redirect ke dashboard sesuai role
        switch ($user_role) {
            case 'admin':
                redirect('/admin/dashboard', 'Anda tidak memiliki akses ke halaman tersebut!', 'danger');
                break;
            case 'pelatih':
                redirect('/pelatih/dashboard', 'Anda tidak memiliki akses ke halaman tersebut!', 'danger');
                break;
            case 'wali':
                redirect('/wali/dashboard', 'Anda tidak memiliki akses ke halaman tersebut!', 'danger');
                break;
            default:
                redirect('/login', 'Session tidak valid!', 'danger');
        }
    }
}

/**
 * Set session setelah login berhasil
 */
function setUserSession($user) {
    $_SESSION['user_id'] = $user['id_user'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
}

/**
 * Hapus session saat logout
 */
function destroyUserSession() {
    session_unset();
    session_destroy();
}

/**
 * Redirect ke dashboard sesuai role
 */
function redirectToDashboard() {
    $role = getUserRole();
    
    switch ($role) {
        case 'admin':
            redirect('/admin/dashboard');
            break;
        case 'pelatih':
            redirect('/pelatih/dashboard');
            break;
        case 'wali':
            redirect('/wali/dashboard');
            break;
        default:
            redirect('/login', 'Role tidak valid!', 'danger');
    }
}
?>