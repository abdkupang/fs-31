<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Data Kelas';

// Ambil semua kelas dengan jumlah peserta
$kelas_list = query("
    SELECT k.*, 
           COUNT(p.id_peserta) as jumlah_peserta,
           AVG(p.skor_kemampuan) as rata_skor
    FROM kelas k
    LEFT JOIN peserta_didik p ON k.id_kelas = p.id_kelas AND p.status = 'aktif'
    GROUP BY k.id_kelas
    ORDER BY k.id_kelas
");

// Total semua peserta
$total_peserta = countRows('peserta_didik', 'status = ?', ['aktif']);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Data Kelas</li>
        </ol>
    </nav>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data Kelas</h2>
        <div class="badge bg-primary" style="font-size: 16px;">
            <i class="fas fa-users"></i> Total: <?= $total_peserta ?> Peserta
        </div>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <!-- Stats Cards -->
    <div class="row mb-4">
        <?php 
        $badge_colors = ['primary', 'warning', 'danger'];
        $icons = ['fas fa-child', 'fas fa-running', 'fas fa-trophy'];
        $index = 0;
        foreach ($kelas_list as $kelas): 
        ?>
            <div class="col-md-4">
                <div class="card stats-card <?= $badge_colors[$index] ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted"><?= sanitize($kelas['nama_kelas']) ?></h6>
                                <h2 class="mb-0"><?= $kelas['jumlah_peserta'] ?> Peserta</h2>
                                <?php if ($kelas['rata_skor']): ?>
                                    <small class="text-muted">
                                        Rata-rata: <?= formatDesimal($kelas['rata_skor']) ?>
                                    </small>
                                <?php else: ?>
                                    <small class="text-muted">Belum ada penilaian</small>
                                <?php endif; ?>
                            </div>
                            <div class="text-<?= $badge_colors[$index] ?>" style="font-size: 48px; opacity: 0.3;">
                                <i class="<?= $icons[$index] ?>"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php 
            $index++;
        endforeach; 
        ?>
    </div>
    
    <!-- Tabel Kelas -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-chalkboard"></i> Daftar Kelas
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="60">No</th>
                            <th>Nama Kelas</th>
                            <th>Kategori</th>
                            <th>Rentang Usia</th>
                            <th>Jumlah Peserta</th>
                            <th>Rata-rata Skor</th>
                            <th>Deskripsi</th>
                            <th width="200">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        $badge_class = ['primary', 'warning', 'danger'];
                        $idx = 0;
                        foreach ($kelas_list as $k): 
                        ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <strong><?= sanitize($k['nama_kelas']) ?></strong>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $badge_class[$idx] ?>">
                                        <?= sanitize($k['kategori']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?= sanitize($k['rentang_usia']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($k['jumlah_peserta'] > 0): ?>
                                        <span class="badge bg-success" style="font-size: 14px;">
                                            <?= $k['jumlah_peserta'] ?> Peserta
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Kosong</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($k['rata_skor']): ?>
                                        <span class="badge bg-info">
                                            <?= formatDesimal($k['rata_skor']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= sanitize($k['deskripsi']) ?: '-' ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail?id=<?= $k['id_kelas'] ?>" 
                                           class="btn btn-info" title="Detail & Peserta">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                        <a href="edit?id=<?= $k['id_kelas'] ?>" 
                                           class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php 
                            $idx++;
                        endforeach; 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Info Box -->
    <div class="alert alert-info mt-3">
        <i class="fas fa-info-circle"></i>
        <strong>Informasi:</strong>
        <ul class="mb-0 mt-2">
            <li><strong>U10 (7-10 tahun):</strong> Usia 7-10 tahun, fokus pada fun games dan basic skills</li>
            <li><strong>U13 (11-13 tahun):</strong> Usia 11-13 tahun, mulai teknik lanjutan dan taktik</li>
            <li><strong>U15 (14-15 tahun):</strong> Usia 14-15 tahun, pengembangan taktik dan strategi permainan</li>
            <li><strong>U17 (16-17 tahun):</strong> Usia 16-17 tahun, persiapan kompetisi dan karir profesional</li>
        </ul>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>