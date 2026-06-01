<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$id_peserta = $_GET['id'] ?? 0;

// Validasi ID
if (!$id_peserta) {
    redirect('lihat', 'ID peserta tidak valid!', 'danger');
}

// Cek data
$peserta = query(
    "SELECT nama_lengkap FROM peserta_didik WHERE id_peserta = ?",
    [$id_peserta]
);

if (empty($peserta)) {
    redirect('lihat', 'Data peserta tidak ditemukan!', 'danger');
}

$nama_peserta = $peserta[0]['nama_lengkap'];

// HARD DELETE
$sql = "DELETE FROM peserta_didik WHERE id_peserta = ?";

if (execute($sql, [$id_peserta])) {
    redirect('lihat', "Data peserta <b>$nama_peserta</b> berhasil dihapus permanen!", 'success');
} else {
    redirect('lihat', 'Gagal menghapus data peserta!', 'danger');
}
