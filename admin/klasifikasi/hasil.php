<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole(['admin', 'pelatih']);

$page_title = 'Hasil Klasifikasi';
$filter_nama = $_GET['nama'] ?? '';
$filter_jk   = $_GET['jk'] ?? 'all'; // all | L | P

$sql = "
    SELECT h.*, 
           p.nama_lengkap, 
           p.jenis_kelamin,
           k.nama_kelas
    FROM hasil_klasifikasi h
    INNER JOIN peserta_didik p ON h.id_peserta = p.id_peserta
    LEFT JOIN kelas k ON h.cluster = k.id_kelas
    WHERE 1=1
";

$params = [];

// Filter nama peserta
if (!empty($filter_nama)) {
    $sql .= " AND p.nama_lengkap LIKE ?";
    $params[] = '%' . $filter_nama . '%';
}

// Filter jenis kelamin
if ($filter_jk !== 'all') {
    $sql .= " AND p.jenis_kelamin = ?";
    $params[] = $filter_jk;
}

$sql .= " ORDER BY h.cluster, p.nama_lengkap";

$hasil = query($sql, $params);


// Ambil metrik evaluasi
$metrik = query("SELECT * FROM metrik_evaluasi ORDER BY tanggal_evaluasi DESC LIMIT 1");
$metrik = !empty($metrik) ? $metrik[0] : null;

// Hitung statistik per cluster
$stats_cluster = query("
    SELECT 
        cluster,
        cluster_name,
        COUNT(*) as jumlah,
        AVG(usia) as avg_usia,
        AVG(skor_kemampuan) as avg_skor
    FROM hasil_klasifikasi
    GROUP BY cluster, cluster_name
    ORDER BY cluster
");

// Hitung akurasi
$total_hasil = countRows('hasil_klasifikasi');
$validasi_tepat = countRows('hasil_klasifikasi', "validasi = 'tepat'");
$akurasi = $total_hasil > 0 ? ($validasi_tepat / $total_hasil) * 100 : 100;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Hasil Klasifikasi</li>
        </ol>
    </nav>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Hasil Klasifikasi K-Means</h2>
        <div>
            <a href="visualisasi" class="btn btn-info">
                <i class="fas fa-chart-scatter"></i> Visualisasi
            </a>
            <a href="proses_klasifikasi" class="btn btn-primary">
                <i class="fas fa-redo"></i> Jalankan Ulang
            </a>
        </div>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <?php if (empty($hasil)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            Belum ada hasil klasifikasi. 
            <a href="proses_klasifikasi" class="alert-link">Jalankan K-Means terlebih dahulu</a>
        </div>
    <?php else: ?>
        
        <!-- Metrik Evaluasi -->
        <?php if ($metrik): ?>
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stats-card <?= $metrik['silhouette_score'] >= 0.5 ? 'success' : 'warning' ?>">
                        <div class="card-body text-center">
                            <h6 class="text-muted">Silhouette Score</h6>
                            <h2 class="mb-1"><?= number_format($metrik['silhouette_score'], 4) ?></h2>
                            <small class="badge bg-<?= $metrik['silhouette_score'] >= 0.5 ? 'success' : 'warning' ?>">
                                <?= $metrik['silhouette_score'] >= 0.5 ? '✅ BAIK (≥ 0.5)' : '⚠️ KURANG BAIK' ?>
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card stats-card <?= $metrik['davies_bouldin_index'] < 1.0 ? 'success' : 'warning' ?>">
                        <div class="card-body text-center">
                            <h6 class="text-muted">Davies-Bouldin Index</h6>
                            <h2 class="mb-1"><?= number_format($metrik['davies_bouldin_index'], 4) ?></h2>
                            <small class="badge bg-<?= $metrik['davies_bouldin_index'] < 1.0 ? 'success' : 'warning' ?>">
                                <?= $metrik['davies_bouldin_index'] < 1.0 ? '✅ OPTIMAL (< 1.0)' : '⚠️ KURANG OPTIMAL' ?>
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card stats-card info">
                        <div class="card-body text-center">
                            <h6 class="text-muted">Jumlah Iterasi</h6>
                            <h2 class="mb-1"><?= $metrik['jumlah_iterasi'] ?></h2>
                            <small class="text-muted">Iterasi hingga konvergen</small>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card stats-card success">
                        <div class="card-body text-center">
                            <h6 class="text-muted">Akurasi Penempatan</h6>
                            <h2 class="mb-1"><?= number_format($akurasi, 1) ?>%</h2>
                            <small class="badge bg-<?= $akurasi >= 85 ? 'success' : 'warning' ?>">
                                <?= $akurasi >= 85 ? '✅ MEMENUHI (≥ 85%)' : '⚠️ BELUM MEMENUHI' ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Statistik Per Cluster -->
        <div class="row mb-4">
            <?php 
            $badge_colors = ['primary', 'warning', 'danger'];
            foreach ($stats_cluster as $idx => $stat): 
            ?>
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-<?= $badge_colors[$idx] ?> text-white">
                            <strong>Cluster <?= $stat['cluster'] ?>: <?= sanitize($stat['cluster_name']) ?></strong>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-4">
                                    <h4 class="mb-0"><?= $stat['jumlah'] ?></h4>
                                    <small class="text-muted">Peserta</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="mb-0"><?= number_format($stat['avg_usia'], 1) ?></h4>
                                    <small class="text-muted">Avg Usia</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="mb-0"><?= number_format($stat['avg_skor'], 1) ?></h4>
                                    <small class="text-muted">Avg Skor</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <!-- Filter Nama & Jenis Kelamin -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">

            <div class="col-md-5">
                <label class="form-label">Cari Nama Peserta</label>
                <input type="text"
                       name="nama"
                       class="form-control"
                       placeholder="Masukkan nama peserta..."
                       value="<?= htmlspecialchars($filter_nama) ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">Jenis Kelamin</label>
                <select name="jk" class="form-select">
                    <option value="all" <?= $filter_jk === 'all' ? 'selected' : '' ?>>Semua</option>
                    <option value="L" <?= $filter_jk === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= $filter_jk === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>

            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Terapkan Filter
                </button>
            </div>

        </form>
    </div>
</div>

        <!-- Tabel Hasil -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-table"></i> Detail Hasil Klasifikasi (<?= count($hasil) ?> Peserta)
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Peserta</th>
                                <th>Jenis Kelamin</th>

                                <th>Usia</th>
                                <th>Skor</th>
                                <th>Cluster</th>
                                <th>Jarak ke Centroid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($hasil as $h): 
                                $cluster_badges = [
                                    1 => 'primary',
                                    2 => 'warning',
                                    3 => 'danger'
                                ];
                                $badge = $cluster_badges[$h['cluster']] ?? 'secondary';
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= sanitize($h['nama_lengkap']) ?></strong></td>
                                    <td><?= !empty($h['jenis_kelamin']) ? $h['jenis_kelamin'] : '-' ?></td>

                                    <td><?= $h['usia'] ?> tahun</td>
                                    <td>
                                        <span class="badge bg-success">
                                            <?= formatDesimal($h['skor_kemampuan']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $badge ?>">
                                            Cluster <?= $h['cluster'] ?>
                                        </span><br>
                                        <small class="text-muted"><?= sanitize($h['cluster_name']) ?></small>
                                    </td>
                                    <td><?= number_format($h['jarak_ke_centroid'], 4) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>