<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('pelatih');

$page_title = 'Data Penilaian Kemampuan';
$id_pelatih = getUserId();
$filter_nama = $_GET['nama'] ?? '';
$filter_jk   = $_GET['jk'] ?? 'all'; // all | L | P

$sql = "
    SELECT pn.*, p.nama_lengkap, p.jenis_kelamin, k.nama_kelas
    FROM penilaian_kemampuan pn
    INNER JOIN peserta_didik p ON pn.id_peserta = p.id_peserta
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE pn.id_pelatih = ?
";

$params = [$id_pelatih];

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

$sql .= " ORDER BY pn.tanggal_penilaian DESC";

$penilaian = query($sql, $params);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Penilaian Kemampuan</li>
        </ol>
    </nav>
        <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data Penilaian Kemampuan</h2>
        <a href="tambah_penilaian" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Penilaian
        </a>
    </div>
    
    <?php showFlashMessage(); ?>
    <!-- Filter Nama & Jenis Kelamin -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">

            <div class="col-md-5">
                <label class="form-label">Cari Nama Peserta</label>
                <input type="text" name="nama" class="form-control"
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

    <div class="card">
        <div class="card-body">
            <?php if (empty($penilaian)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    Belum ada penilaian yang dibuat. 
                    <a href="tambah_penilaian" class="alert-link">Buat penilaian pertama</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Nama Peserta</th>
                                <th>Kelas</th>
                                <th>Skor Teknik</th>
                                <th>Skor Fisik</th>
                                <th>Skor Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($penilaian as $pn): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= formatTanggal($pn['tanggal_penilaian']) ?></td>
                                    <td><strong><?= sanitize($pn['nama_lengkap']) ?></strong></td>
                                    <td>
                                        <?php if ($pn['nama_kelas']): ?>
                                            <span class="badge bg-primary">
                                                <?= sanitize($pn['nama_kelas']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?= formatDesimal($pn['skor_teknik']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">
                                            <?= formatDesimal($pn['skor_fisik']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary" style="font-size: 14px;">
                                            <?= formatDesimal($pn['skor_total']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit_penilaian/<?= $pn['id_penilaian'] ?>" 
                                               class="btn btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="hapus_penilaian/<?= $pn['id_penilaian'] ?>" 
                                               class="btn btn-danger" 
                                               onclick="return confirmDelete('penilaian untuk <?= sanitize($pn['nama_lengkap']) ?>')"
                                               title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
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