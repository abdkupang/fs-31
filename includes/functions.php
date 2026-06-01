<?php
/**
 * File Helper Functions
 * Fungsi-fungsi bantuan yang sering digunakan
 */

/**
 * Hitung usia dari tanggal lahir
 */
function hitungUsia($tanggal_lahir) {
    if (!$tanggal_lahir) return null;
    
    $lahir = new DateTime($tanggal_lahir);
    $sekarang = new DateTime();
    $umur = $sekarang->diff($lahir);
    return $umur->y;
}

/**
 * Format tanggal Indonesia
 */
function formatTanggal($tanggal, $format = 'd/m/Y') {
    if (!$tanggal) return '-';
    return date($format, strtotime($tanggal));
}

/**
 * Format tanggal lengkap Indonesia
 */
function formatTanggalLengkap($tanggal) {
    if (!$tanggal) return '-';
    
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $split = explode('-', date('Y-n-j', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

/**
 * Format angka dengan pemisah ribuan
 */
function formatAngka($angka) {
    return number_format($angka, 0, ',', '.');
}

/**
 * Format desimal
 */
function formatDesimal($angka, $digit = 2) {
    return number_format($angka, $digit, ',', '.');
}

/**
 * Sanitasi input string
 */
function sanitize($string) {
    return htmlspecialchars(strip_tags(trim($string ?? '')), ENT_QUOTES, 'UTF-8');
}

/**
 * Cek apakah user sudah login (nanti diaktifkan setelah ada sistem login)
 */
function cekLogin() {
    // Sementara dinonaktifkan
    // if (!isset($_SESSION['user_id'])) {
    //     header('Location: ');
    //     exit;
    // }
}

/**
 * Cek role user (nanti diaktifkan setelah ada sistem login)
 */
function cekRole($role_required) {
    // Sementara dinonaktifkan
    // if (!isset($_SESSION['role']) || $_SESSION['role'] != $role_required) {
    //     header('Location: ');
    //     exit;
    // }
}

/**
 * Tentukan kelas berdasarkan usia
 */
function tentukanKelas($usia) {
    if ($usia >= 7 && $usia <= 10) {
        return 1; // U10
    } elseif ($usia >= 11 && $usia <= 13) {
        return 2; // U13
    } elseif ($usia >= 14 && $usia <= 15) {
        return 3; // U15
    } elseif ($usia >= 16 && $usia <= 18) {
        return 4; // U17
    } else {
        return null; // Di luar rentang usia
    }
}

/**
 * Nama kelas berdasarkan ID
 */
function namaKelas($id_kelas) {
    $kelas = [
        1 => 'U10 (7-10 tahun)',
        2 => 'U13 (11-13 tahun)',
        3 => 'U15 (14-15 tahun)',
        4 => 'U17 (16-17 tahun)'
    ];
    return $kelas[$id_kelas] ?? '-';
}

/**
 * Generate alert Bootstrap
 */
function alert($type, $message) {
    $icons = [
        'success' => '✅',
        'danger' => '❌',
        'warning' => '⚠️',
        'info' => 'ℹ️'
    ];
    
    echo "
    <div class='alert alert-$type alert-dismissible fade show' role='alert'>
        <strong>{$icons[$type]}</strong> $message
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>
    ";
}

/**
 * Redirect dengan pesan
 */
function redirect($url, $message = '', $type = 'success') {
    if ($message) {
        $_SESSION['flash_message'] = $message;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: $url");
    exit;
}

/**
 * Tampilkan flash message (untuk redirect)
 */
function showFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        alert($_SESSION['flash_type'], $_SESSION['flash_message']);
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
    }
}

/**
 * Upload file
 */
function uploadFile($file, $folder = 'uploads/', $allowed_types = ['jpg', 'jpeg', 'png', 'pdf']) {
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    
    // Cek error
    if ($file_error !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error upload file'];
    }
    
    // Cek ukuran (max 5MB)
    if ($file_size > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'File terlalu besar (max 5MB)'];
    }
    
    // Cek extension
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    if (!in_array($file_ext, $allowed_types)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan'];
    }
    
    // Generate nama file unik
    $new_file_name = uniqid('', true) . '.' . $file_ext;
    $upload_path = $folder . $new_file_name;
    
    // Upload
    if (!file_exists($folder)) {
        mkdir($folder, 0777, true);
    }
    
    if (move_uploaded_file($file_tmp, $upload_path)) {
        return ['success' => true, 'file_name' => $new_file_name, 'path' => $upload_path];
    }
    
    return ['success' => false, 'message' => 'Gagal upload file'];
}

/**
 * Generate URL slug from text
 */
function generateSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = strtolower($text);
    return $text;
}

/**
 * Create URL slug from string (simpler version)
 */
function createSlug($string) {
    $string = strtolower($string);
    $string = str_replace(' ', '-', $string);
    $string = preg_replace('/[^a-z0-9\-]/', '', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}
?>
