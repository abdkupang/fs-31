<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Cek login dan role pelatih
requireRole('pelatih');

$page_title = 'Dashboard Pelatih';
$id_pelatih = getUserId();

// Statistik penilaian yang sudah dibuat
$total_penilaian = countRows('penilaian_kemampuan', 'id_pelatih = ?', [$id_pelatih]);

// Total peserta aktif
$total_peserta = countRows('peserta_didik', 'status = ?', ['aktif']);

// Peserta yang sudah dinilai
$peserta_dinilai = query("
    SELECT COUNT(DISTINCT id_peserta) as total 
    FROM penilaian_kemampuan 
    WHERE id_pelatih = ?
", [$id_pelatih])[0]['total'] ?? 0;

// Peserta belum dinilai
$peserta_belum_dinilai = $total_peserta - $peserta_dinilai;

// Penilaian terbaru (5 terakhir)
$penilaian_terbaru = query("
    SELECT pn.*, p.nama_lengkap, k.nama_kelas
    FROM penilaian_kemampuan pn
    INNER JOIN peserta_didik p ON pn.id_peserta = p.id_peserta
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE pn.id_pelatih = ?
    ORDER BY pn.tanggal_penilaian DESC
    LIMIT 5
", [$id_pelatih]);

// Statistik per kelas
$stats_kelas = query("
    SELECT k.nama_kelas, k.kategori, COUNT(p.id_peserta) as jumlah
    FROM kelas k
    LEFT JOIN peserta_didik p ON k.id_kelas = p.id_kelas AND p.status = 'aktif'
    GROUP BY k.id_kelas
    ORDER BY k.id_kelas
");

// Data user pelatih (untuk foto profil)
$user_pelatih = query("SELECT foto_profil FROM user WHERE id_user = ?", [$id_pelatih]);
$foto_pelatih = $user_pelatih[0]['foto_profil'] ?? null;

include '../includes/header.php';
include '../includes/sidebar.php'; // ← SUDAH BENAR, tidak perlu ganti
?>
<div class="content-wrapper">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><i class="fas fa-home"></i> Dashboard</li>
        </ol>
    </nav>
    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <h2 class="mb-4">Dashboard Pelatih</h2>
    
    <?php showFlashMessage(); ?>
    
    <!-- Welcome Card -->
    <div class="alert alert-primary mb-4">
        <div class="d-flex align-items-center">
            <div class="me-3">
                <?php if (!empty($foto_pelatih) && file_exists('../' . $foto_pelatih)): ?>
                    <img src="../<?= $foto_pelatih ?>" class="rounded-circle" width="64" height="64" style="object-fit:cover; border: 2px solid rgba(255,255,255,0.5);">
                <?php else: ?>
                    <i class="fas fa-user-tie" style="font-size: 48px;"></i>
                <?php endif; ?>
            </div>
            <div>
                <h5 class="mb-1"><i class="fas fa-hand-sparkles"></i> Selamat Datang, <?= getFullName() ?>!</h5>
                <p class="mb-0">Anda login sebagai <strong>Pelatih</strong>. Gunakan menu di samping untuk mengelola penilaian kemampuan peserta didik.</p>
            </div>
        </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Penilaian</h6>
                            <h2 class="mb-0"><?= formatAngka($total_penilaian) ?></h2>
                        </div>
                        <div class="text-primary" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-clipboard-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stats-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Sudah Dinilai</h6>
                            <h2 class="mb-0"><?= $peserta_dinilai ?></h2>
                        </div>
                        <div class="text-success" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stats-card warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Belum Dinilai</h6>
                            <h2 class="mb-0"><?= $peserta_belum_dinilai ?></h2>
                        </div>
                        <div class="text-warning" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stats-card info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Peserta Aktif</h6>
                            <h2 class="mb-0"><?= formatAngka($total_peserta) ?></h2>
                        </div>
                        <div class="text-info" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chart-pie"></i> Distribusi Peserta Per Kelas
                </div>
                <div class="card-body">
                    <canvas id="chartKelas" height="200"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-info-circle"></i> Akses Menu Pelatih
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="penilaian/lihat_penilaian" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><i class="fas fa-clipboard-check text-primary"></i> Penilaian Kemampuan</h6>
                                <small class="text-muted"><?= $total_penilaian ?> penilaian</small>
                            </div>
                            <p class="mb-1 small">Input dan kelola penilaian teknik & fisik peserta didik</p>
                        </a>
                        <a href="kelas/lihat_peserta" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1"><i class="fas fa-users text-success"></i> Lihat Peserta</h6>
                                <small class="text-muted"><?= $total_peserta ?> peserta</small>
                            </div>
                            <p class="mb-1 small">Lihat daftar dan detail peserta didik per kelas</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Penilaian Terbaru -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-history"></i> Penilaian Terbaru</span>
            <a href="penilaian/lihat_penilaian" class="btn btn-sm btn-primary">
                Lihat Semua <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <div class="card-body">
            <?php if (empty($penilaian_terbaru)): ?>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle"></i> Belum ada penilaian yang dibuat. 
                    <a href="penilaian/tambah_penilaian" class="alert-link">Buat penilaian pertama</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama Peserta</th>
                                <th>Kelas</th>
                                <th>Skor Teknik</th>
                                <th>Skor Fisik</th>
                                <th>Skor Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penilaian_terbaru as $pn): ?>
                                <tr>
                                    <td><?= formatTanggal($pn['tanggal_penilaian']) ?></td>
                                    <td><strong><?= sanitize($pn['nama_lengkap']) ?></strong></td>
                                    <td>
                                        <?php if ($pn['nama_kelas']): ?>
                                            <span class="badge bg-primary"><?= sanitize($pn['nama_kelas']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-info"><?= formatDesimal($pn['skor_teknik']) ?></span></td>
                                    <td><span class="badge bg-success"><?= formatDesimal($pn['skor_fisik']) ?></span></td>
                                    <td><span class="badge bg-primary"><?= formatDesimal($pn['skor_total']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
// Chart Kelas
const dataKelas = {
    labels: <?= json_encode(array_column($stats_kelas, 'nama_kelas')) ?>,
    datasets: [{
        data: <?= json_encode(array_column($stats_kelas, 'jumlah')) ?>,
        backgroundColor: [
            'rgba(54, 162, 235, 0.7)',
            'rgba(255, 206, 86, 0.7)',
            'rgba(255, 99, 132, 0.7)'
        ]
    }]
};

new Chart(document.getElementById('chartKelas'), {
    type: 'pie',
    data: dataKelas,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>