<?php
/**
 * AJAX Endpoint: Ambil dokumen peserta berdasarkan id_peserta
 * Returns JSON array of dokumen_peserta records
 */
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

$id_peserta = isset($_GET['id_peserta']) ? (int)$_GET['id_peserta'] : 0;

if ($id_peserta <= 0) {
    echo json_encode([]);
    exit;
}

$dokumen = query(
    "SELECT * FROM dokumen_peserta WHERE id_peserta = ? AND status = 'aktif' ORDER BY jenis_dokumen, created_at DESC",
    [$id_peserta]
);

echo json_encode($dokumen ?: []);
