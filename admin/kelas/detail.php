<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Detail Kelas';

// Ambil ID dari URL
$id_kelas = $_GET['id'] ?? 0;

// Ambil data kelas
$kelas = query("SELECT * FROM kelas WHERE id_kelas = ?", [$id_kelas]);

if (empty($kelas)) {
    redirect('lihat', 'Data kelas tidak ditemukan!', 'danger');
}

$kelas = $kelas[0];

// Ambil peserta di kelas ini
$peserta = query("
    SELECT p.*
    FROM peserta_didik p
    WHERE p.id_kelas = ? AND p.status = 'aktif'
    ORDER BY p.nama_lengkap
", [$id_kelas]);

// Hitung statistik
$jumlah_peserta = count($peserta);
$peserta_punya_skor = array_filter($peserta, function($p) {
    return $p['skor_kemampuan'] !== null;
});
$jumlah_sudah_dinilai = count($peserta_punya_skor);
$jumlah_belum_dinilai = $jumlah_peserta - $jumlah_sudah_dinilai;

// Hitung rata-rata skor
$rata_skor = 0;
if ($jumlah_sudah_dinilai > 0) {
    $total_skor = array_sum(array_column($peserta_punya_skor, 'skor_kemampuan'));
    $rata_skor = $total_skor / $jumlah_sudah_dinilai;
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lihat">Data Kelas</a></li>
            <li class="breadcrumb-item active">Detail Kelas</li>
        </ol>
    </nav>
                    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><?= sanitize($kelas['nama_kelas']) ?></h2>
        <div>
            <a href="edit?id=<?= $id_kelas ?>" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit Kelas
            </a>
            <a href="lihat" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <!-- Info Kelas -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <h6 class="text-muted">Kategori</h6>
                            <h5>
                                <span class="badge bg-primary">
                                    <?= sanitize($kelas['kategori']) ?>
                                </span>
                            </h5>
                        </div>
                        <div class="col-md-3">
                            <h6 class="text-muted">Rentang Usia</h6>
                            <h5>
                                <span class="badge bg-secondary">
                                    <?= sanitize($kelas['rentang_usia']) ?>
                                </span>
                            </h5>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Deskripsi</h6>
                            <p class="mb-0"><?= sanitize($kelas['deskripsi']) ?: '-' ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistik -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stats-card primary">
                <div class="card-body text-center">
                    <h2 class="mb-1"><?= $jumlah_peserta ?></h2>
                    <p class="text-muted mb-0">Total Peserta</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card success">
                <div class="card-body text-center">
                    <h2 class="mb-1"><?= $jumlah_sudah_dinilai ?></h2>
                    <p class="text-muted mb-0">Sudah Dinilai</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card warning">
                <div class="card-body text-center">
                    <h2 class="mb-1"><?= $jumlah_belum_dinilai ?></h2>
                    <p class="text-muted mb-0">Belum Dinilai</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card info">
                <div class="card-body text-center">
                    <h2 class="mb-1">
                        <?= $rata_skor > 0 ? formatDesimal($rata_skor) : '-' ?>
                    </h2>
                    <p class="text-muted mb-0">Rata-rata Skor</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Daftar Peserta -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-users"></i> Daftar Peserta di Kelas Ini</span>
            <span class="badge bg-primary"><?= $jumlah_peserta ?> Peserta</span>
        </div>
        <div class="card-body">
            <?php if (empty($peserta)): ?>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle"></i> 
                    Belum ada peserta didik di kelas ini
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>Usia</th>
                                <th>No HP</th>
                                <th>Posisi</th>
                                <th>Skor Kemampuan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($peserta as $p): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= sanitize($p['nama_lengkap']) ?></strong></td>
                                    <td><?= $p['usia'] ?> tahun</td>
                                    <td>
                                        <?php if ($p['no_hp']): ?>
                                            <a href="tel:<?= $p['no_hp'] ?>">
                                                <?= sanitize($p['no_hp']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($p['posisi']): ?>
                                            <span class="badge bg-info"><?= sanitize($p['posisi']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($p['skor_kemampuan']): ?>
                                            <span class="badge bg-success">
                                                <?= formatDesimal($p['skor_kemampuan']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Belum dinilai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="../peserta/detail/<?= createSlug($p['nama_lengkap'] ?: $p['id_peserta']) ?>" 
                                           class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> Detail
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

<?php include '../../includes/footer.php'; ?>