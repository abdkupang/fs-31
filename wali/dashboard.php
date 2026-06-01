<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Cek login dan role wali
requireRole('wali');

$page_title = 'Dashboard Wali';
$id_wali = getUserId();

// Ambil data anak-anak wali ini
$anak_didik = query("
    SELECT p.*, k.nama_kelas, k.kategori
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.id_wali = ?
    ORDER BY p.nama_lengkap
", [$id_wali]);

$jumlah_anak = count($anak_didik);

// Data user wali (untuk foto profil)
$user_wali = query("SELECT foto_profil FROM user WHERE id_user = ?", [$id_wali]);
$foto_wali = $user_wali[0]['foto_profil'] ?? null;

include '../includes/header.php';
include '../includes/sidebar.php'; // ← SUDAH BENAR, tidak perlu ganti
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item active"><i class="fas fa-home"></i> Dashboard</li>
        </ol>
    </nav>
<button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>


<div class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <h2 class="mb-4">Dashboard Wali</h2>
    
    <?php showFlashMessage(); ?>
    
    <!-- Welcome Card -->
    <div class="alert alert-success mb-4">
        <div class="d-flex align-items-center">
            <div class="me-3">
                <?php if (!empty($foto_wali) && file_exists('../' . $foto_wali)): ?>
                    <img src="../<?= $foto_wali ?>" class="rounded-circle" width="64" height="64" style="object-fit:cover; border: 2px solid rgba(255,255,255,0.5);">
                <?php else: ?>
                    <i class="fas fa-user-friends" style="font-size: 48px;"></i>
                <?php endif; ?>
            </div>
            <div>
                <h5 class="mb-1"><i class="fas fa-hand-sparkles"></i> Selamat Datang, <?= getFullName() ?>!</h5>
                <p class="mb-0">Anda dapat melihat data dan perkembangan anak Anda di FS 31 Soccer School.</p>
            </div>
        </div>
    </div>
    
    <!-- Stats -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card stats-card success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted">Jumlah Anak Terdaftar</h6>
                            <h2 class="mb-0"><?= $jumlah_anak ?> Anak</h2>
                        </div>
                        <div class="text-success" style="font-size: 48px; opacity: 0.3;">
                            <i class="fas fa-child"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Daftar Anak -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-users"></i> Data Anak Saya
        </div>
        <div class="card-body">
            <?php if (empty($anak_didik)): ?>
                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle"></i> 
                    Belum ada anak yang terdaftar dengan akun Anda. Silakan hubungi admin untuk mendaftarkan anak Anda.
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($anak_didik as $anak): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-start">
                                        <div class="me-3">
                                            <?php if (!empty($anak['foto_profil']) && file_exists('../' . $anak['foto_profil'])): ?>
                                                <img src="../<?= $anak['foto_profil'] ?>" class="rounded-circle" width="64" height="64" style="object-fit:cover;">
                                            <?php else: ?>
                                                <i class="fas fa-user-circle" style="font-size: 64px; color: #6c757d;"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1"><?= sanitize($anak['nama_lengkap']) ?></h5>
                                            <div class="mb-2">
                                                <?php if ($anak['status'] === 'aktif'): ?>
                                                    <span class="badge bg-success"><i class="fas fa-check-circle"></i> Aktif</span>
                                                <?php elseif ($anak['status'] === 'alumni'): ?>
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-user-graduate"></i> Alumni</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger"><i class="fas fa-times-circle"></i> Nonaktif</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">Usia:</small>
                                                <strong><?= $anak['usia'] ?> tahun</strong>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">Kelas:</small><br>
                                                <?php if ($anak['nama_kelas']): ?>
                                                    <span class="badge bg-primary">
                                                        <?= sanitize($anak['nama_kelas']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Belum ada kelas</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="mb-2">
                                                <small class="text-muted">Skor Kemampuan:</small><br>
                                                <?php if ($anak['skor_kemampuan']): ?>
                                                    <span class="badge bg-success">
                                                        <?= formatDesimal($anak['skor_kemampuan']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">Belum dinilai</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="mt-3">
                                                <a href="lihat_anak/<?= createSlug($anak['nama_lengkap'] ?: $anak['id_peserta']) ?>" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> Lihat Detail
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>