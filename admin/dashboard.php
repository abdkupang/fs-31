<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
requireRole('admin');

// Set page title
$page_title = 'Dashboard Admin';

// Ambil statistik
$total_peserta = countRows('peserta_didik', 'status = ?', ['aktif']);
$total_kelas = countRows('kelas');
$total_pelatih = countRows('user', 'role = ?', ['pelatih']);
$peserta_belum_dinilai = countRows('peserta_didik', 'skor_kemampuan IS NULL AND status = ?', ['aktif']);

// Statistik per kelas
$stats_kelas = query("
    SELECT k.nama_kelas, k.kategori, COUNT(p.id_peserta) as jumlah
    FROM kelas k
    LEFT JOIN peserta_didik p ON k.id_kelas = p.id_kelas AND p.status = 'aktif'
    GROUP BY k.id_kelas
    ORDER BY k.id_kelas
");

// Peserta terbaru (5 terakhir)
$peserta_terbaru = query("
    SELECT p.*, k.nama_kelas
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.status = 'aktif'
    ORDER BY p.created_at DESC
    LIMIT 5
");

// Data untuk chart (distribusi usia)
$distribusi_usia = query("
    SELECT 
        CASE 
            WHEN usia <= 8 THEN '≤8 tahun'
            WHEN usia BETWEEN 9 AND 11 THEN '9-11 tahun'
            WHEN usia BETWEEN 12 AND 14 THEN '12-14 tahun'
            WHEN usia >= 15 THEN '≥15 tahun'
        END as kelompok_usia,
        CASE 
            WHEN usia <= 8 THEN 1
            WHEN usia BETWEEN 9 AND 11 THEN 2
            WHEN usia BETWEEN 12 AND 14 THEN 3
            WHEN usia >= 15 THEN 4
        END as urutan,
        COUNT(*) as jumlah
    FROM peserta_didik
    WHERE status = 'aktif'
    GROUP BY kelompok_usia, urutan
    ORDER BY urutan
");

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<!-- Content Wrapper -->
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
    
    <h2 class="mb-4">Dashboard Admin</h2>
    
    <?php showFlashMessage(); ?>
    
    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Peserta Aktif</h6>
                            <h2 class="mb-0"><?= formatAngka($total_peserta) ?></h2>
                        </div>
                        <div class="text-primary" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-users"></i>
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
                            <h6 class="text-muted">Total Kelas</h6>
                            <h2 class="mb-0"><?= $total_kelas ?></h2>
                        </div>
                        <div class="text-success" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-chalkboard"></i>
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
                            <h6 class="text-muted">Total Pelatih</h6>
                            <h2 class="mb-0"><?= $total_pelatih ?></h2>
                        </div>
                        <div class="text-warning" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stats-card danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Belum Dinilai</h6>
                            <h2 class="mb-0"><?= $peserta_belum_dinilai ?></h2>
                        </div>
                        <div class="text-danger" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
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
                    <i class="fas fa-chart-bar"></i> Distribusi Usia Peserta
                </div>
                <div class="card-body">
                    <canvas id="chartUsia" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-users"></i> Peserta Didik Terbaru</span>
                    <a href="peserta/lihat" class="btn btn-sm btn-primary">
                        Lihat Semua <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($peserta_terbaru)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Belum ada data peserta didik
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nama Lengkap</th>
                                        <th>Usia</th>
                                        <th>Kelas</th>
                                        <th>Tanggal Daftar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($peserta_terbaru as $p): ?>
                                        <tr>
                                            <td>
                                                <strong><?= sanitize($p['nama_lengkap']) ?></strong>
                                            </td>
                                            <td><?= $p['usia'] ?? '-' ?> tahun</td>
                                            <td>
                                                <?php if ($p['nama_kelas']): ?>
                                                    <span class="badge bg-primary">
                                                        <?= sanitize($p['nama_kelas']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Belum ada kelas</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= formatTanggal($p['created_at']) ?></td>
                                            <td>
                                                <a href="peserta/detail/<?= createSlug($p['nama_lengkap'] ?: $p['id_peserta']) ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
// Register datalabels plugin
Chart.register(ChartDataLabels);

// Data untuk Chart Kelas
const dataKelas = {
    labels: <?= json_encode(array_column($stats_kelas, 'nama_kelas')) ?>,
    datasets: [{
        label: 'Jumlah Peserta',
        data: <?= json_encode(array_column($stats_kelas, 'jumlah')) ?>,
        backgroundColor: [
            'rgba(54, 162, 235, 0.7)',
            'rgba(255, 206, 86, 0.7)',
            'rgba(255, 99, 132, 0.7)'
        ],
        borderColor: [
            'rgba(54, 162, 235, 1)',
            'rgba(255, 206, 86, 1)',
            'rgba(255, 99, 132, 1)'
        ],
        borderWidth: 2
    }]
};

new Chart(document.getElementById('chartKelas'), {
    type: 'bar',
    data: dataKelas,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        },
        plugins: {
            legend: { display: false },
            datalabels: {
                anchor: function(ctx) {
                    var max = ctx.chart.scales.y.max;
                    return ctx.dataset.data[ctx.dataIndex] > max * 0.3 ? 'center' : 'end';
                },
                align: function(ctx) {
                    var max = ctx.chart.scales.y.max;
                    return ctx.dataset.data[ctx.dataIndex] > max * 0.3 ? 'center' : 'top';
                },
                font: { weight: 'bold', size: 14 },
                color: function(ctx) {
                    var max = ctx.chart.scales.y.max;
                    return ctx.dataset.data[ctx.dataIndex] > max * 0.3 ? '#fff' : '#333';
                }
            }
        }
    }
});

// Data untuk Chart Usia
const dataUsia = {
    labels: <?= json_encode(array_column($distribusi_usia, 'kelompok_usia')) ?>,
    datasets: [{
        label: 'Jumlah Peserta',
        data: <?= json_encode(array_column($distribusi_usia, 'jumlah')) ?>,
        backgroundColor: [
            'rgba(75, 192, 192, 0.7)',
            'rgba(54, 162, 235, 0.7)',
            'rgba(255, 206, 86, 0.7)',
            'rgba(255, 99, 132, 0.7)'
        ],
        borderColor: [
            'rgba(75, 192, 192, 1)',
            'rgba(54, 162, 235, 1)',
            'rgba(255, 206, 86, 1)',
            'rgba(255, 99, 132, 1)'
        ],
        borderWidth: 2
    }]
};

new Chart(document.getElementById('chartUsia'), {
    type: 'bar',
    data: dataUsia,
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        },
        plugins: {
            legend: { display: false },
            datalabels: {
                anchor: function(ctx) {
                    var max = ctx.chart.scales.y.max;
                    return ctx.dataset.data[ctx.dataIndex] > max * 0.3 ? 'center' : 'end';
                },
                align: function(ctx) {
                    var max = ctx.chart.scales.y.max;
                    return ctx.dataset.data[ctx.dataIndex] > max * 0.3 ? 'center' : 'top';
                },
                font: { weight: 'bold', size: 14 },
                color: function(ctx) {
                    var max = ctx.chart.scales.y.max;
                    return ctx.dataset.data[ctx.dataIndex] > max * 0.3 ? '#fff' : '#333';
                }
            }
        }
    }
});
</script>