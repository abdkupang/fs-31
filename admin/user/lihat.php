<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Data User (Pelatih & Wali)';

// Filter berdasarkan role (default: semua)
$filter_role = $_GET['role'] ?? 'all';
$filter_nama = $_GET['nama'] ?? '';

$sql = "
    SELECT u.*, 
           COUNT(p.id_peserta) as jumlah_anak
    FROM user u
    LEFT JOIN peserta_didik p ON u.id_user = p.id_wali
    WHERE u.role IN ('pelatih', 'wali')
";

$params = [];

// Filter role
if ($filter_role !== 'all') {
    $sql .= " AND u.role = ?";
    $params[] = $filter_role;
}

// Filter nama (nama lengkap atau username)
if (!empty($filter_nama)) {
    $sql .= " AND (u.nama LIKE ? OR u.username LIKE ?)";
    $params[] = '%' . $filter_nama . '%';
    $params[] = '%' . $filter_nama . '%';
}

$sql .= "
    GROUP BY u.id_user
    ORDER BY u.created_at DESC
";

$users = query($sql, $params);


// Hitung statistik
$total_pelatih = countRows('user', 'role = ?', ['pelatih']);
$total_wali = countRows('user', 'role = ?', ['wali']);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Data User</li>
        </ol>
    </nav>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data User (Pelatih & Wali)</h2>
        <a href="tambah" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah User
        </a>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card stats-card primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Pelatih</h6>
                            <h2 class="mb-0"><?= $total_pelatih ?></h2>
                        </div>
                        <div class="text-primary" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card stats-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total Wali</h6>
                            <h2 class="mb-0"><?= $total_wali ?></h2>
                        </div>
                        <div class="text-success" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card stats-card warning">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Total User</h6>
                            <h2 class="mb-0"><?= $total_pelatih + $total_wali ?></h2>
                        </div>
                        <div class="text-warning" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-user-friends"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filter -->
    <div class="card mb-3">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <label class="form-label">Filter berdasarkan Role:</label>
                </div>
                <div class="col-md-9">
                    <div class="btn-group" role="group">
                        <a href="?role=all" class="btn btn-<?= $filter_role == 'all' ? 'primary' : 'outline-primary' ?>">
                            <i class="fas fa-users"></i> Semua User
                        </a>
                        <a href="?role=pelatih" class="btn btn-<?= $filter_role == 'pelatih' ? 'primary' : 'outline-primary' ?>">
                            <i class="fas fa-user-tie"></i> Pelatih
                        </a>
                        <a href="?role=wali" class="btn btn-<?= $filter_role == 'wali' ? 'primary' : 'outline-primary' ?>">
                            <i class="fas fa-user-friends"></i> Wali Peserta
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Filter Nama -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            
            <!-- Pertahankan filter role -->
            <input type="hidden" name="role" value="<?= htmlspecialchars($filter_role) ?>">

            <div class="col-md-9">
                <label class="form-label">Cari Nama / Username</label>
                <input type="text"
                       name="nama"
                       class="form-control"
                       placeholder="Masukkan nama lengkap atau username..."
                       value="<?= htmlspecialchars($filter_nama) ?>">
            </div>

            <div class="col-md-3 d-grid">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>

        </form>
    </div>
</div>

    <!-- Tabel User -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover datatable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Role</th>
                            <th>No HP</th>
                            <th>Jumlah Anak Didik</th>
                            <th>Terdaftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($users as $user): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <strong><?= sanitize($user['username']) ?></strong>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($user['foto_profil']) && file_exists('../../' . $user['foto_profil'])): ?>
                                            <img src="../../<?= $user['foto_profil'] ?>" class="rounded-circle" width="32" height="32" style="object-fit:cover;">
                                        <?php else: ?>
                                            <i class="fas fa-user-circle" style="font-size: 32px; color: #dee2e6;"></i>
                                        <?php endif; ?>
                                        <?= sanitize($user['nama']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['role'] == 'pelatih'): ?>
                                        <span class="badge bg-primary">
                                            <i class="fas fa-user-tie"></i> Pelatih
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">
                                            <i class="fas fa-user-friends"></i> Wali
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['no_hp']): ?>
                                        <a href="tel:<?= $user['no_hp'] ?>">
                                            <i class="fas fa-phone"></i> <?= sanitize($user['no_hp']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['role'] == 'wali' && $user['jumlah_anak'] > 0): ?>
                                        <span class="badge bg-info">
                                            <?= $user['jumlah_anak'] ?> Anak
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= formatTanggal($user['created_at']) ?>
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="detail?id=<?= $user['id_user'] ?>" 
                                           class="btn btn-info" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit?id=<?= $user['id_user'] ?>" 
                                           class="btn btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="hapus?id=<?= $user['id_user'] ?>" 
                                           class="btn btn-danger" 
                                           onclick="return confirmDelete('<?= sanitize($user['nama']) ?>')"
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
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>