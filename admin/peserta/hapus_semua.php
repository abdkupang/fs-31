<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'ID peserta tidak valid.'
    ];
    header('Location: lihat');
    exit;
}

$id_peserta = (int) $_GET['id'];

try {
    // Ambil status peserta terlebih dahulu
    $stmt = $conn->prepare("
        SELECT status, nama_lengkap
        FROM peserta_didik
        WHERE id_peserta = ?
        LIMIT 1
    ");
    $stmt->execute([$id_peserta]);
    $peserta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$peserta) {
        throw new Exception('Data peserta tidak ditemukan.');
    }

    if ($peserta['status'] === 'aktif') {
        // Jika masih aktif → NONAKTIFKAN
        $stmt = $conn->prepare("
            UPDATE peserta_didik
            SET status = 'nonaktif'
            WHERE id_peserta = ?
        ");
        $stmt->execute([$id_peserta]);

        $_SESSION['flash'] = [
            'type' => 'warning',
            'message' => 'Peserta "' . sanitize($peserta['nama_lengkap']) . '" dinonaktifkan.'
        ];
    } else {
        // Jika sudah nonaktif → HAPUS PERMANEN
        $stmt = $conn->prepare("
            DELETE FROM peserta_didik
            WHERE id_peserta = ?
        ");
        $stmt->execute([$id_peserta]);

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Peserta "' . sanitize($peserta['nama_lengkap']) . '" dihapus permanen.'
        ];
    }

} catch (Exception $e) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'message' => 'Terjadi kesalahan: ' . $e->getMessage()
    ];
}

header('Location: lihat');
exit;
