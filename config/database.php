<?php
/**
 * Konfigurasi Koneksi Database
 * Sistem Manajemen Kelas Sepak Bola FS 31 Soccer School
 */

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'fs31_soccer');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Opsi PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Koneksi Database menggunakan PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Set timezone (opsional, sesuaikan dengan timezone Anda)
    $conn->exec("SET time_zone = '+08:00'"); // WITA (Makassar)
    
} catch (PDOException $e) {
    // Jangan tampilkan error detail di production!
    // Log error ke file
    error_log("Database Connection Error: " . $e->getMessage());
    
    // Tampilkan pesan user-friendly
    die("
        <div style='font-family: Arial; padding: 50px; text-align: center;'>
            <h2 style='color: #dc3545;'>⚠️ Koneksi Database Gagal</h2>
            <p>Maaf, sistem sedang mengalami gangguan. Silakan hubungi administrator.</p>
            <p style='font-size: 12px; color: #666; margin-top: 20px;'>
                Error Code: DB_CONNECTION_FAILED
            </p>
        </div>
    ");
}

/**
 * Fungsi Helper untuk Query
 */

// Fungsi untuk menjalankan query SELECT
function query($sql, $params = []) {
    global $conn;
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage());
        return false;
    }
}

// Fungsi untuk menjalankan query INSERT/UPDATE/DELETE
function execute($sql, $params = []) {
    global $conn;
    try {
        $stmt = $conn->prepare($sql);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Execute Error: " . $e->getMessage());
        return false;
    }
}

// Fungsi untuk mendapatkan ID terakhir yang di-insert
function lastInsertId() {
    global $conn;
    return $conn->lastInsertId();
}

// Fungsi untuk menghitung jumlah baris
function countRows($table, $where = '', $params = []) {
    global $conn;
    try {
        $sql = "SELECT COUNT(*) as total FROM $table";
        if ($where) {
            $sql .= " WHERE $where";
        }
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result['total'];
    } catch (PDOException $e) {
        error_log("Count Error: " . $e->getMessage());
        return 0;
    }
}

// Fungsi untuk escape string (untuk keamanan)
function escape($string) {
    global $conn;
    return $conn->quote($string);
}

/**
 * Fungsi untuk mengecek koneksi database
 * (untuk testing)
 */
function testConnection() {
    global $conn;
    try {
        $stmt = $conn->query("SELECT 1");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
?>