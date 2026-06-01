<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('pelatih');

$id_pelatih = getUserId();
$id_penilaian = $_GET['id'] ?? 0;

// Cek apakah penilaian ada dan milik pelatih ini
$penilaian = query("
    SELECT pn.*, p.nama_lengkap, p.id_peserta
    FROM penilaian_kemampuan pn
    INNER JOIN peserta_didik p ON pn.id_peserta = p.id_peserta
    WHERE pn.id_penilaian = ? AND pn.id_pelatih = ?
", [$id_penilaian, $id_pelatih]);

if (empty($penilaian)) {
    redirect('lihat_penilaian', 'Data penilaian tidak ditemukan!', 'danger');
}

$penilaian = $penilaian[0];
$id_peserta = $penilaian['id_peserta'];
$nama_peserta = $penilaian['nama_lengkap'];

// Hapus penilaian
$sql = "DELETE FROM penilaian_kemampuan WHERE id_penilaian = ? AND id_pelatih = ?";

if (execute($sql, [$id_penilaian, $id_pelatih])) {
    // Update skor_kemampuan di peserta_didik dengan nilai terbaru (jika masih ada penilaian lain)
    $latest = query("
        SELECT skor_total 
        FROM penilaian_kemampuan 
        WHERE id_peserta = ? 
        ORDER BY tanggal_penilaian DESC 
        LIMIT 1
    ", [$id_peserta]);
    
    if (!empty($latest)) {
        // Ada penilaian lain, update dengan nilai terbaru
        $update_sql = "UPDATE peserta_didik SET skor_kemampuan = ? WHERE id_peserta = ?";
        execute($update_sql, [$latest[0]['skor_total'], $id_peserta]);
    } else {
        // Tidak ada penilaian lain, set NULL
        $update_sql = "UPDATE peserta_didik SET skor_kemampuan = NULL WHERE id_peserta = ?";
        execute($update_sql, [$id_peserta]);
    }
    
    redirect('lihat_penilaian', "Penilaian untuk '$nama_peserta' berhasil dihapus!", 'success');
} else {
    redirect('lihat_penilaian', 'Gagal menghapus data penilaian!', 'danger');
}
?>