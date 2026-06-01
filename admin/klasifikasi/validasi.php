<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('admin');

$page_title = 'Validasi Hasil Klasifikasi';

// Proses validasi semua sekaligus
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['validasi_semua'])) {
    $status = $_POST['validasi_semua']; // 'tepat' atau 'tidak_tepat'
    
    $sql = "UPDATE hasil_klasifikasi SET validasi = ?";
    
    if (execute($sql, [$status])) {
        // Hitung akurasi terbaru
        $total = countRows('hasil_klasifikasi');
        $tepat = countRows('hasil_klasifikasi', "validasi = 'tepat'");
        $akurasi = ($total > 0) ? ($tepat / $total) * 100 : 0;
        
        // Update metrik evaluasi
        execute("UPDATE metrik_evaluasi 
                 SET akurasi_penempatan = ? 
                 WHERE id_metrik = (SELECT MAX(id_metrik) FROM metrik_evaluasi)", 
                [$akurasi]);
        
        $msg = $status == 'tepat' ? 'Semua hasil klasifikasi telah divalidasi sebagai TEPAT!' : 'Semua hasil klasifikasi telah divalidasi sebagai TIDAK TEPAT!';
        redirect('hasil', $msg, 'success');
    }
}

// Proses validasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['validasi'])) {
    $id_hasil = $_POST['id_hasil'];
    $validasi = $_POST['validasi']; // 'tepat' atau 'tidak_tepat'
    
    $sql = "UPDATE hasil_klasifikasi 
            SET validasi = ? 
            WHERE id_hasil = ?";
    
    if (execute($sql, [$validasi, $id_hasil])) {
        // Hitung akurasi terbaru
        $total = countRows('hasil_klasifikasi');
        $tepat = countRows('hasil_klasifikasi', "validasi = 'tepat'");
        $akurasi = ($tepat / $total) * 100;
        
        // Update metrik evaluasi dengan akurasi
        execute("UPDATE metrik_evaluasi 
                 SET akurasi_penempatan = ? 
                 WHERE id_metrik = (SELECT MAX(id_metrik) FROM metrik_evaluasi)", 
                [$akurasi]);
        
        redirect('hasil', 'Validasi berhasil disimpan!', 'success');
    }
}

// Ambil data hasil klasifikasi
$hasil = query("
    SELECT h.*, p.nama_lengkap, p.posisi, k.nama_kelas
    FROM hasil_klasifikasi h
    INNER JOIN peserta_didik p ON h.id_peserta = p.id_peserta
    LEFT JOIN kelas k ON h.cluster = k.id_kelas
    ORDER BY h.cluster, p.nama_lengkap
");

// Hitung progress validasi
$total = count($hasil);
$sudah_validasi = countRows('hasil_klasifikasi', "validasi != 'belum'");
$tepat = countRows('hasil_klasifikasi', "validasi = 'tepat'");
$tidak_tepat = countRows('hasil_klasifikasi', "validasi = 'tidak_tepat'");
$belum = $total - $sudah_validasi;

$progress = $total > 0 ? ($sudah_validasi / $total) * 100 : 0;
$akurasi = $sudah_validasi > 0 ? ($tepat / $total) * 100 : 0;

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="hasil">Hasil Klasifikasi</a></li>
            <li class="breadcrumb-item active">Validasi</li>
        </ol>
    </nav>
                    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Validasi Hasil Klasifikasi</h2>
        <div>
            <form method="POST" style="display: inline-block;" onsubmit="return confirm('Anda yakin ingin memvalidasi SEMUA hasil sebagai TEPAT?')">
                <button type="submit" name="validasi_semua" value="tepat" class="btn btn-success">
                    <i class="fas fa-check-double"></i> Validasi Semua Tepat
                </button>
            </form>
            <a href="hasil" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <?php if (empty($hasil)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            Belum ada hasil klasifikasi untuk divalidasi. 
            <a href="proses_klasifikasi" class="alert-link">Jalankan K-Means terlebih dahulu</a>
        </div>
    <?php else: ?>
        
        <!-- Progress Card -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="mb-3">Progress Validasi</h5>
                        
                        <div class="progress mb-3" style="height: 30px;">
                            <div class="progress-bar bg-success" style="width: <?= $progress ?>%">
                                <?= number_format($progress, 1) ?>% (<?= $sudah_validasi ?>/<?= $total ?>)
                            </div>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body py-2">
                                        <h4 class="mb-0 text-primary"><?= $total ?></h4>
                                        <small class="text-muted">Total Peserta</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body py-2">
                                        <h4 class="mb-0 text-success"><?= $tepat ?></h4>
                                        <small class="text-muted">✅ Tepat</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body py-2">
                                        <h4 class="mb-0 text-danger"><?= $tidak_tepat ?></h4>
                                        <small class="text-muted">❌ Tidak Tepat</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body py-2">
                                        <h4 class="mb-0 text-secondary"><?= $belum ?></h4>
                                        <small class="text-muted">⏳ Belum Divalidasi</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Akurasi Saat Ini:</h5>
                                <h2 class="mb-0">
                                    <span class="badge bg-<?= $akurasi >= 85 ? 'success' : 'warning' ?>" style="font-size: 24px;">
                                        <?= number_format($akurasi, 1) ?>%
                                    </span>
                                </h2>
                                <small class="text-muted">
                                    <?= $akurasi >= 85 ? '✅ Memenuhi target (≥ 85%)' : '⚠️ Belum memenuhi target (≥ 85%)' ?>
                                </small>
                            </div>
                            <div class="col-md-6 text-end">
                                <?php if ($belum > 0): ?>
                                    <div class="alert alert-warning mb-0">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        Masih ada <strong><?= $belum ?> peserta</strong> yang belum divalidasi
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-success mb-0">
                                        <i class="fas fa-check-circle"></i>
                                        Semua peserta sudah divalidasi!
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Info Box -->
        <div class="alert alert-info mb-4">
            <h5><i class="fas fa-info-circle"></i> Panduan Validasi:</h5>
            <ul class="mb-0">
                <li>Klik <strong class="text-success">✅ Tepat</strong> jika peserta sudah ditempatkan pada cluster yang sesuai dengan usia dan kemampuannya</li>
                <li>Klik <strong class="text-danger">❌ Tidak Tepat</strong> jika peserta seharusnya berada di cluster lain</li>
                <li>Pertimbangkan kedua faktor: <strong>usia</strong> dan <strong>skor kemampuan</strong></li>
                <li>Peserta dengan kemampuan sangat tinggi/rendah mungkin tepat ditempatkan di cluster berbeda dari usianya</li>
            </ul>
        </div>
        
        <!-- Tabel Validasi -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-clipboard-check"></i> Validasi Per Peserta
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">No</th>
                                <th>Nama Peserta</th>
                                <th>Usia</th>
                                <th>Skor</th>
                                <th>Posisi</th>
                                <th>Cluster</th>
                                <th width="250">Validasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $cluster_badges = [1 => 'primary', 2 => 'warning', 3 => 'danger'];
                            foreach ($hasil as $h): 
                            ?>
                                <tr class="<?= ($h['validasi'] ?? null) == 'belum' ? 'table-warning' : '' ?>">
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <strong><?= sanitize($h['nama_lengkap']) ?></strong>
                                    </td>
                                    <td><?= $h['usia'] ?> tahun</td>
                                    <td>
                                        <span class="badge bg-success">
                                            <?= formatDesimal($h['skor_kemampuan']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($h['posisi']): ?>
                                            <span class="badge bg-info"><?= sanitize($h['posisi']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $cluster_badges[$h['cluster']] ?>">
                                            Cluster <?= $h['cluster'] ?>
                                        </span><br>
                                        <small class="text-muted"><?= sanitize($h['cluster_name']) ?></small>
                                    </td>
                                    <td>
                                        <?php if ($h['validasi'] == 'tepat'): ?>
                                            <span class="badge bg-success mb-2">✅ Sudah Divalidasi: TEPAT</span><br>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="id_hasil" value="<?= $h['id_hasil'] ?>">
                                                <button type="submit" name="validasi" value="tidak_tepat" 
                                                        class="btn btn-sm btn-outline-danger">
                                                    Ubah ke Tidak Tepat
                                                </button>
                                            </form>
                                        <?php elseif ($h['validasi'] == 'tidak_tepat'): ?>
                                            <span class="badge bg-danger mb-2">❌ Sudah Divalidasi: TIDAK TEPAT</span><br>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="id_hasil" value="<?= $h['id_hasil'] ?>">
                                                <button type="submit" name="validasi" value="tepat" 
                                                        class="btn btn-sm btn-outline-success">
                                                    Ubah ke Tepat
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="id_hasil" value="<?= $h['id_hasil'] ?>">
                                                <button type="submit" name="validasi" value="tepat" 
                                                        class="btn btn-sm btn-success me-1">
                                                    ✅ Tepat
                                                </button>
                                                <button type="submit" name="validasi" value="tidak_tepat" 
                                                        class="btn btn-sm btn-danger">
                                                    ❌ Tidak Tepat
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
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