<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('pelatih');

$page_title = 'Daftar Peserta Per Kelas';

// Filter kelas
$filter_kelas = $_GET['kelas'] ?? 'all';
$filter_nama = $_GET['nama'] ?? '';
$filter_jk   = $_GET['jk'] ?? 'all'; // all | L | P

// Ambil data kelas
$kelas_list = query("SELECT * FROM kelas ORDER BY id_kelas");

$sql = "
    SELECT p.*, k.nama_kelas, k.kategori,
        (SELECT pn.id_penilaian FROM penilaian_kemampuan pn WHERE pn.id_peserta = p.id_peserta ORDER BY pn.tanggal_penilaian DESC, pn.id_penilaian DESC LIMIT 1) as last_penilaian_id,
        (SELECT pn.skor_total FROM penilaian_kemampuan pn WHERE pn.id_peserta = p.id_peserta ORDER BY pn.tanggal_penilaian DESC, pn.id_penilaian DESC LIMIT 1) as last_skor_total
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.status = 'aktif'
";

$params = [];

// Filter kelas
if ($filter_kelas !== 'all') {
    $sql .= " AND p.id_kelas = ?";
    $params[] = $filter_kelas;
}

// Filter nama
if (!empty($filter_nama)) {
    $sql .= " AND p.nama_lengkap LIKE ?";
    $params[] = '%' . $filter_nama . '%';
}

// Filter jenis kelamin
if ($filter_jk !== 'all') {
    $sql .= " AND p.jenis_kelamin = ?";
    $params[] = $filter_jk;
}

$sql .= " ORDER BY k.id_kelas, p.nama_lengkap";

$peserta = query($sql, $params);


include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Daftar Peserta</li>
        </ol>
    </nav>
    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

    <h2 class="mb-4">Daftar Peserta Per Kelas</h2>
    
    <?php showFlashMessage(); ?>
    
    <!-- Filter -->
    <div class="card mb-3">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <label class="form-label">Filter Kelas:</label>
                </div>
                <div class="col-md-9">
                    <div class="btn-group" role="group">
                        <a href="?kelas=all" class="btn btn-<?= $filter_kelas == 'all' ? 'primary' : 'outline-primary' ?>">
                            <i class="fas fa-users"></i> Semua Kelas
                        </a>
                        <?php foreach ($kelas_list as $k): ?>
                            <a href="?kelas=<?= $k['id_kelas'] ?>" 
                               class="btn btn-<?= $filter_kelas == $k['id_kelas'] ? 'primary' : 'outline-primary' ?>">
                                <?= sanitize($k['nama_kelas']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Filter Nama & Jenis Kelamin -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            
            <!-- Pertahankan filter kelas -->
            <input type="hidden" name="kelas" value="<?= htmlspecialchars($filter_kelas) ?>">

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

    <!-- Tabel Peserta -->
    <div class="card">
        <div class="card-body">
            <?php if (empty($peserta)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> Tidak ada peserta di kelas yang dipilih.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover datatable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Lengkap</th>
                                <th>Jenis Kelamin</th>
                                <th>Usia</th>
                                <th>Kelas</th>
                                <th>Posisi</th>
                                <th>Skor Kemampuan</th>
                                <th>No HP</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($peserta as $p): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= sanitize($p['nama_lengkap']) ?></strong></td>
<td><?= !empty($p['jenis_kelamin']) ? $p['jenis_kelamin'] : '-' ?></td>
                                    <td><?= $p['usia'] ?> tahun</td>
                                    <td>
                                        <?php if ($p['nama_kelas']): ?>
                                            <span class="badge bg-primary">
                                                <?= sanitize($p['nama_kelas']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($p['posisi']): ?>
                                            <span class="badge bg-info"><?= sanitize($p['posisi']) ?></span>
                                        <?php else: ?>
                                            -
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
                                        <?php if ($p['no_hp']): ?>
                                            <a href="tel:<?= $p['no_hp'] ?>">
                                                <?= sanitize($p['no_hp']) ?>
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="../penilaian/tambah_penilaian/<?= createSlug($p['nama_lengkap'] ?: $p['id_peserta']) ?>" 
                                           class="btn btn-sm btn-primary" title="Beri Penilaian">
                                            <i class="fas fa-clipboard-check"></i> Nilai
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