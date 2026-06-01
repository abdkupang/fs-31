<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Detail User';

// Ambil ID dari URL
$id_user = $_GET['id'] ?? 0;

// Ambil data user
$user = query("SELECT * FROM user WHERE id_user = ?", [$id_user]);

if (empty($user)) {
    redirect('lihat', 'Data user tidak ditemukan!', 'danger');
}

$user = $user[0];

// Jika role = wali, ambil data anak didiknya (semua status)
$anak_didik = [];
if ($user['role'] == 'wali') {
    $anak_didik = query("
        SELECT p.*, k.nama_kelas, k.kategori
        FROM peserta_didik p
        LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
        WHERE p.id_wali = ?
        ORDER BY FIELD(p.status, 'aktif', 'alumni', 'nonaktif'), p.nama_lengkap
    ", [$id_user]);
}

// Jika role = pelatih, ambil jumlah penilaian yang sudah dibuat
$jumlah_penilaian = 0;
if ($user['role'] == 'pelatih') {
    $result = query("SELECT COUNT(*) as total FROM penilaian_kemampuan WHERE id_pelatih = ?", [$id_user]);
    $jumlah_penilaian = $result[0]['total'] ?? 0;
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lihat">Data User</a></li>
            <li class="breadcrumb-item active">Detail User</li>
        </ol>
    </nav>
                        <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Detail User</h2>
        <div>
            <a href="edit?id=<?= $id_user ?>" class="btn btn-warning">
                <i class="fas fa-edit"></i> Edit Data
            </a>
            <a href="lihat" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <div class="row">
        <!-- Kolom Kiri -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <?php if (!empty($user['foto_profil']) && file_exists('../../' . $user['foto_profil'])): ?>
                            <img src="../../<?= $user['foto_profil'] ?>" class="rounded-circle" width="120" height="120" style="object-fit:cover; border: 3px solid #dee2e6;">
                        <?php elseif ($user['role'] == 'pelatih'): ?>
                            <i class="fas fa-user-tie" style="font-size: 120px; color: #007bff;"></i>
                        <?php else: ?>
                            <i class="fas fa-user-friends" style="font-size: 120px; color: #28a745;"></i>
                        <?php endif; ?>
                    </div>
                    
                    <h4 class="mb-1"><?= sanitize($user['nama']) ?></h4>
                    <p class="text-muted mb-2">
                        <i class="fas fa-at"></i> <?= sanitize($user['username']) ?>
                    </p>
                    
                    <?php if ($user['role'] == 'pelatih'): ?>
                        <span class="badge bg-primary mb-3" style="font-size: 14px;">
                            <i class="fas fa-user-tie"></i> Pelatih
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success mb-3" style="font-size: 14px;">
                            <i class="fas fa-user-friends"></i> Wali Peserta
                        </span>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <!-- Quick Info -->
                    <?php if ($user['role'] == 'wali'): ?>
                        <div class="row text-center">
                            <div class="col-12">
                                <h5 class="mb-0"><?= count($anak_didik) ?></h5>
                                <small class="text-muted">Jumlah Anak Didik</small>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="row text-center">
                            <div class="col-12">
                                <h5 class="mb-0"><?= $jumlah_penilaian ?></h5>
                                <small class="text-muted">Total Penilaian</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Kolom Kanan -->
        <div class="col-md-8">
            <!-- Data Akun -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-user-lock"></i> Informasi Akun
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Username</div>
                        <div class="col-md-8">
                            <strong><?= sanitize($user['username']) ?></strong>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Role</div>
                        <div class="col-md-8">
                            <?php if ($user['role'] == 'pelatih'): ?>
                                <span class="badge bg-primary">Pelatih</span>
                            <?php elseif ($user['role'] == 'wali'): ?>
                                <span class="badge bg-success">Wali Peserta</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Administrator</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Terdaftar Sejak</div>
                        <div class="col-md-8">
                            <?= formatTanggalLengkap($user['created_at']) ?>
                            <small class="text-muted">(<?= formatTanggal($user['created_at']) ?>)</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Data Pribadi -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-user"></i> Data Pribadi
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Nama Lengkap</div>
                        <div class="col-md-8"><strong><?= sanitize($user['nama']) ?></strong></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">No. HP</div>
                        <div class="col-md-8">
                            <?php if ($user['no_hp']): ?>
                                <a href="tel:<?= $user['no_hp'] ?>">
                                    <i class="fas fa-phone"></i> <?= sanitize($user['no_hp']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Daftar Anak Didik (Khusus Wali) -->
            <?php if ($user['role'] == 'wali'): ?>
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-users"></i> Daftar Anak Didik</span>
                        <?php if (!empty($anak_didik)): ?>
                            <span class="badge bg-success"><?= count($anak_didik) ?> Anak</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($anak_didik)): ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle"></i> 
                                Belum ada peserta didik yang terdaftar dengan wali ini
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php $no = 1; foreach ($anak_didik as $anak): ?>
                                    <?php
                                    $status = $anak['status'] ?? 'aktif';
                                    $statusBadge = match($status) {
                                        'aktif' => '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Aktif</span>',
                                        'alumni' => '<span class="badge bg-warning text-dark"><i class="fas fa-user-graduate"></i> Alumni</span>',
                                        default => '<span class="badge bg-danger"><i class="fas fa-times-circle"></i> Nonaktif</span>',
                                    };
                                    ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card border-light h-100" style="background-color: #f8f9fa;">
                                            <div class="card-body">
                                                <div class="d-flex align-items-center mb-3">
                                                    <?php if (!empty($anak['foto_profil']) && file_exists('../../' . $anak['foto_profil'])): ?>
                                                        <img src="../../<?= $anak['foto_profil'] ?>" class="rounded-circle me-3" width="50" height="50" style="object-fit:cover; border: 2px solid #dee2e6;">
                                                    <?php else: ?>
                                                        <i class="fas fa-user-circle text-primary me-3" style="font-size: 50px;"></i>
                                                    <?php endif; ?>
                                                    <div class="flex-grow-1">
                                                        <h6 class="card-title mb-1">
                                                            <?= sanitize($anak['nama_lengkap']) ?>
                                                        </h6>
                                                        <?= $statusBadge ?>
                                                    </div>
                                                    <span class="badge bg-primary">#<?= $no ?></span>
                                                </div>
                                                
                                                <div style="font-size: 13px;">
                                                    <div class="row mb-1">
                                                        <div class="col-5 text-muted"><i class="fas fa-birthday-cake"></i> Usia</div>
                                                        <div class="col-7"><strong><?= $anak['usia'] ?> tahun</strong></div>
                                                    </div>
                                                    <?php if (!empty($anak['jenis_kelamin'])): ?>
                                                    <div class="row mb-1">
                                                        <div class="col-5 text-muted"><i class="fas fa-venus-mars"></i> Jenis Kelamin</div>
                                                        <div class="col-7"><?= $anak['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="row mb-1">
                                                        <div class="col-5 text-muted"><i class="fas fa-chalkboard"></i> Kelas</div>
                                                        <div class="col-7">
                                                            <?php if ($anak['nama_kelas']): ?>
                                                                <span class="badge bg-info text-dark"><?= sanitize($anak['nama_kelas']) ?></span>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                    <?php if (!empty($anak['posisi'])): ?>
                                                    <div class="row mb-1">
                                                        <div class="col-5 text-muted"><i class="fas fa-futbol"></i> Posisi</div>
                                                        <div class="col-7"><span class="badge bg-secondary"><?= sanitize($anak['posisi']) ?></span></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($anak['no_punggung'])): ?>
                                                    <div class="row mb-1">
                                                        <div class="col-5 text-muted"><i class="fas fa-tshirt"></i> No. Punggung</div>
                                                        <div class="col-7"><strong><?= $anak['no_punggung'] ?></strong></div>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($anak['tinggi_badan']) || !empty($anak['berat_badan'])): ?>
                                                    <div class="row mb-1">
                                                        <div class="col-5 text-muted"><i class="fas fa-ruler-vertical"></i> Fisik</div>
                                                        <div class="col-7">
                                                            <?= $anak['tinggi_badan'] ? $anak['tinggi_badan'] . ' cm' : '-' ?> / 
                                                            <?= $anak['berat_badan'] ? $anak['berat_badan'] . ' kg' : '-' ?>
                                                        </div>
                                                    </div>
                                                    <?php endif; ?>
                                                    <div class="row mb-1">
                                                        <div class="col-5 text-muted"><i class="fas fa-star"></i> Skor</div>
                                                        <div class="col-7">
                                                            <?php if ($anak['skor_kemampuan']): ?>
                                                                <strong class="text-success">
                                                                    <i class="fas fa-star text-warning"></i>
                                                                    <?= formatDesimal($anak['skor_kemampuan'], 2) ?>
                                                                </strong>
                                                            <?php else: ?>
                                                                <span class="badge bg-warning text-dark">
                                                                    <i class="fas fa-clock"></i> Belum dinilai
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <div class="d-grid mt-2">
                                                    <a href="../peserta/detail/<?= createSlug($anak['nama_lengkap'] ?: $anak['id_peserta']) ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-arrow-right"></i> Lihat Detail
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php $no++; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Statistik Penilaian (Khusus Pelatih) -->
            <?php if ($user['role'] == 'pelatih'): ?>
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-line"></i> Statistik Penilaian
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-12">
                                <h3 class="text-primary"><?= $jumlah_penilaian ?></h3>
                                <p class="text-muted">Total Penilaian yang Telah Dibuat</p>
                            </div>
                        </div>
                        
                        <?php if ($jumlah_penilaian == 0): ?>
                            <div class="alert alert-info mb-0">
                                <i class="fas fa-info-circle"></i> 
                                Belum ada penilaian yang dibuat oleh pelatih ini
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>