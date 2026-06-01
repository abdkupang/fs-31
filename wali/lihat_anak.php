<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('wali');

$page_title = 'Data Anak Saya';
$id_wali = getUserId();

// Ambil ID atau slug anak dari URL (opsional - untuk multi anak)
$id_peserta = $_GET['id'] ?? null;
$slug_peserta = $_GET['slug'] ?? null;

// Jika ada ID atau slug, ambil data anak tersebut
// Jika tidak, ambil anak pertama
if ($slug_peserta || $id_peserta) {
    if ($slug_peserta) {
        $anak = query("
            SELECT p.*, k.nama_kelas, k.kategori, k.rentang_usia
            FROM peserta_didik p
            LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
            WHERE LOWER(REPLACE(REPLACE(p.nama_lengkap, ' ', '-'), '''', '')) = LOWER(?) AND p.id_wali = ?
        ", [$slug_peserta, $id_wali]);
    } else {
        $anak = query("
            SELECT p.*, k.nama_kelas, k.kategori, k.rentang_usia
            FROM peserta_didik p
            LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
            WHERE p.id_peserta = ? AND p.id_wali = ?
        ", [$id_peserta, $id_wali]);
    }
} else {
    // Ambil anak pertama jika tidak ada ID
    $anak = query("
        SELECT p.*, k.nama_kelas, k.kategori, k.rentang_usia
        FROM peserta_didik p
        LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
        WHERE p.id_wali = ?
        ORDER BY p.nama_lengkap
        LIMIT 1
    ", [$id_wali]);
}

if (empty($anak)) {
    // Jika tidak ada anak, redirect ke dashboard
    redirect('dashboard', 'Belum ada anak yang terdaftar dengan akun Anda.', 'info');
}

$anak = $anak[0];
$id_peserta = $anak['id_peserta'];

// Ambil semua anak wali ini (untuk dropdown jika punya lebih dari 1 anak)
$semua_anak = query("
    SELECT id_peserta, nama_lengkap, status
    FROM peserta_didik
    WHERE id_wali = ?
    ORDER BY nama_lengkap
", [$id_wali]);

// Ambil riwayat penilaian anak ini
$riwayat_penilaian = query("
    SELECT pn.*, u.nama as nama_pelatih
    FROM penilaian_kemampuan pn
    LEFT JOIN user u ON pn.id_pelatih = u.id_user
    WHERE pn.id_peserta = ?
    ORDER BY pn.tanggal_penilaian DESC
", [$id_peserta]);

// Hitung rata-rata dari semua penilaian
$avg_scores = query("
    SELECT 
        AVG(skor_teknik) as avg_teknik,
        AVG(skor_fisik) as avg_fisik,
        AVG(skor_total) as avg_total
    FROM penilaian_kemampuan
    WHERE id_peserta = ?
", [$id_peserta]);

$avg = $avg_scores[0] ?? ['avg_teknik' => 0, 'avg_fisik' => 0, 'avg_total' => 0];

// Ambil penilaian terakhir dengan detail pelatih
$penilaian_terakhir = null;
if (!empty($riwayat_penilaian)) {
    $penilaian_terakhir = $riwayat_penilaian[0]; // Sudah ORDER BY DESC
}

// Ambil dokumen peserta
$dokumen = query("
    SELECT * FROM dokumen_peserta 
    WHERE id_peserta = ? AND status = 'aktif'
    ORDER BY jenis_dokumen, created_at DESC
", [$id_peserta]);

// Kelompokkan dokumen
$sertifikat = [];
$raport = [];
if ($dokumen) {
    foreach ($dokumen as $dok) {
        if ($dok['jenis_dokumen'] === 'sertifikat') {
            $sertifikat[] = $dok;
        } else {
            $raport[] = $dok;
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/wali/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Data Anak</li>
        </ol>
    </nav>
        <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data & Perkembangan Anak</h2>
        
        <!-- Dropdown untuk switch anak (jika punya lebih dari 1) -->
        <?php if (count($semua_anak) > 1): ?>
            <div class="dropdown">
                <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-child"></i> Pilih Anak
                </button>
                <ul class="dropdown-menu">
                    <?php foreach ($semua_anak as $child): ?>
                        <li>
                            <a class="dropdown-item <?= $child['id_peserta'] == $id_peserta ? 'active' : '' ?>" 
                               href="/wali/lihat_anak/<?= createSlug($child['nama_lengkap'] ?: $child['id_peserta']) ?>">
                                <?= sanitize($child['nama_lengkap']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <div class="row">
        <!-- Kolom Kiri - Profile -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <?php if (!empty($anak['foto_profil']) && file_exists('../' . $anak['foto_profil'])): ?>
                            <img src="/<?= $anak['foto_profil'] ?>" class="rounded-circle" width="120" height="120" style="object-fit:cover; border: 3px solid #dee2e6;">
                        <?php else: ?>
                            <i class="fas fa-user-circle" style="font-size: 120px; color: #6c757d;"></i>
                        <?php endif; ?>
                    </div>
                    <h4 class="mb-1"><?= sanitize($anak['nama_lengkap']) ?></h4>
                    <p class="text-muted mb-2">
                        <i class="fas fa-id-card"></i> 
                        ID: <?= str_pad($anak['id_peserta'], 4, '0', STR_PAD_LEFT) ?>
                    </p>
                    
                    <?php
                    $status = $anak['status'] ?? 'aktif';
                    if ($status === 'aktif'): ?>
                        <span class="badge bg-success mb-3" style="font-size: 14px;">
                            <i class="fas fa-check-circle"></i> Aktif
                        </span>
                    <?php elseif ($status === 'alumni'): ?>
                        <span class="badge bg-warning text-dark mb-3" style="font-size: 14px;">
                            <i class="fas fa-user-graduate"></i> Alumni
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger mb-3" style="font-size: 14px;">
                            <i class="fas fa-times-circle"></i> Nonaktif
                        </span>
                    <?php endif; ?>
                    
                    <hr>
                    
                    <!-- Quick Stats -->
                    <div class="row text-center">
                        <div class="col-4">
                            <h5 class="mb-0"><?= $anak['usia'] ?></h5>
                            <small class="text-muted">Tahun</small>
                        </div>
                        <div class="col-4">
                            <h5 class="mb-0"><?= $anak['no_punggung'] ?: '-' ?></h5>
                            <small class="text-muted">No. Punggung</small>
                        </div>
                        <div class="col-4">
                            <h5 class="mb-0">
                                <?= $anak['skor_kemampuan'] ? formatDesimal($anak['skor_kemampuan']) : '-' ?>
                            </h5>
                            <small class="text-muted">Skor</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Kelas Info -->
            <div class="card mt-3">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chalkboard"></i> Informasi Kelas
                </div>
                <div class="card-body">
                    <?php if ($anak['nama_kelas']): ?>
                        <h5 class="mb-2"><?= sanitize($anak['nama_kelas']) ?></h5>
                        <p class="text-muted mb-1">
                            <i class="fas fa-tag"></i> <?= sanitize($anak['kategori']) ?>
                        </p>
                        <p class="text-muted mb-0">
                            <i class="fas fa-users"></i> <?= sanitize($anak['rentang_usia']) ?>
                        </p>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Belum terdaftar di kelas
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Kolom Kanan - Detail & Perkembangan -->
        <div class="col-md-8">
            <!-- Rata-rata Kemampuan -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-chart-line"></i> Rata-rata Kemampuan
                </div>
                <div class="card-body">
                    <?php if (empty($riwayat_penilaian)): ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle"></i> Belum ada penilaian dari pelatih
                        </div>
                    <?php else: ?>
                        <div class="row text-center">
                            <div class="col-md-4">
                                <div class="card stats-card info">
                                    <div class="card-body">
                                        <h6 class="text-muted">Rata-rata Teknik</h6>
                                        <h2 class="mb-0 text-primary">
                                            <?= formatDesimal($avg['avg_teknik']) ?>
                                        </h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card stats-card success">
                                    <div class="card-body">
                                        <h6 class="text-muted">Rata-rata Fisik</h6>
                                        <h2 class="mb-0 text-success">
                                            <?= formatDesimal($avg['avg_fisik']) ?>
                                        </h2>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card stats-card primary">
                                    <div class="card-body">
                                        <h6 class="text-muted">Rata-rata Total</h6>
                                        <h2 class="mb-0 text-warning">
                                            <?= formatDesimal($avg['avg_total']) ?>
                                        </h2>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Penilaian Terakhir (Detail Sub-Skor) -->
            <?php if ($penilaian_terakhir): ?>
            <div class="card mb-3">
                <div class="card-header bg-warning text-dark">
                    <i class="fas fa-star"></i> Penilaian Terakhir
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-1"><strong><i class="fas fa-user-tie"></i> Pelatih:</strong> 
                                <?= sanitize($penilaian_terakhir['nama_pelatih']) ?>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1"><strong><i class="fas fa-calendar-alt"></i> Tanggal:</strong> 
                                <?= formatTanggalLengkap($penilaian_terakhir['tanggal_penilaian']) ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Sub-Skor Teknik -->
                    <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-futbol text-primary"></i> Teknik (Bobot 60%)</h6>
                    
                    <!-- Dribbling -->
                    <div class="card bg-light mb-2">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>Dribbling</strong>
                                <span class="badge bg-info"><?= formatDesimal($penilaian_terakhir['skor_dribbling']) ?></span>
                            </div>
                            <div class="progress mb-1" style="height: 5px;">
                                <div class="progress-bar bg-info" style="width: <?= $penilaian_terakhir['skor_dribbling'] ?>%"></div>
                            </div>
                            <?php if ($penilaian_terakhir['nilai_kontrol_bola']): ?>
                                <div class="row mt-1">
                                    <div class="col-4"><small class="text-muted">Kontrol Bola: <strong><?= formatDesimal($penilaian_terakhir['nilai_kontrol_bola']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Melewati Lawan: <strong><?= formatDesimal($penilaian_terakhir['nilai_melewati_lawan']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Kelincahan Bola: <strong><?= formatDesimal($penilaian_terakhir['nilai_kelincahan_bola']) ?></strong></small></div>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Kontrol Bola, Melewati Lawan, Kelincahan Bola</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Passing -->
                    <div class="card bg-light mb-2">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>Passing</strong>
                                <span class="badge bg-info"><?= formatDesimal($penilaian_terakhir['skor_passing']) ?></span>
                            </div>
                            <div class="progress mb-1" style="height: 5px;">
                                <div class="progress-bar bg-info" style="width: <?= $penilaian_terakhir['skor_passing'] ?>%"></div>
                            </div>
                            <?php if ($penilaian_terakhir['nilai_umpan_pendek']): ?>
                                <div class="row mt-1">
                                    <div class="col-4"><small class="text-muted">Umpan Pendek: <strong><?= formatDesimal($penilaian_terakhir['nilai_umpan_pendek']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Umpan Panjang: <strong><?= formatDesimal($penilaian_terakhir['nilai_umpan_panjang']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Timing: <strong><?= formatDesimal($penilaian_terakhir['nilai_timing']) ?></strong></small></div>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Umpan Pendek, Umpan Panjang, Timing</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Shooting -->
                    <div class="card bg-light mb-3">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>Shooting</strong>
                                <span class="badge bg-info"><?= formatDesimal($penilaian_terakhir['skor_shooting']) ?></span>
                            </div>
                            <div class="progress mb-1" style="height: 5px;">
                                <div class="progress-bar bg-info" style="width: <?= $penilaian_terakhir['skor_shooting'] ?>%"></div>
                            </div>
                            <?php if ($penilaian_terakhir['nilai_akurasi_tembakan']): ?>
                                <div class="row mt-1">
                                    <div class="col-4"><small class="text-muted">Akurasi Tembakan: <strong><?= formatDesimal($penilaian_terakhir['nilai_akurasi_tembakan']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Power: <strong><?= formatDesimal($penilaian_terakhir['nilai_power']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Penyelesaian: <strong><?= formatDesimal($penilaian_terakhir['nilai_penyelesaian']) ?></strong></small></div>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Akurasi Tembakan, Power, Penyelesaian</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="alert alert-primary py-2 mb-3">
                        <strong>Rata-rata Teknik:</strong> 
                        <span class="badge bg-primary"><?= formatDesimal($penilaian_terakhir['skor_teknik']) ?></span>
                    </div>
                    
                    <!-- Sub-Skor Fisik -->
                    <h6 class="border-bottom pb-2 mb-3"><i class="fas fa-running text-success"></i> Fisik (Bobot 40%)</h6>
                    
                    <!-- Stamina -->
                    <div class="card bg-light mb-2">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>Stamina</strong>
                                <span class="badge bg-success"><?= formatDesimal($penilaian_terakhir['skor_stamina']) ?></span>
                            </div>
                            <div class="progress mb-1" style="height: 5px;">
                                <div class="progress-bar bg-success" style="width: <?= $penilaian_terakhir['skor_stamina'] ?>%"></div>
                            </div>
                            <?php if ($penilaian_terakhir['nilai_daya_tahan']): ?>
                                <div class="row mt-1">
                                    <div class="col-4"><small class="text-muted">Daya Tahan: <strong><?= formatDesimal($penilaian_terakhir['nilai_daya_tahan']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Pemulihan: <strong><?= formatDesimal($penilaian_terakhir['nilai_pemulihan']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Konsistensi: <strong><?= formatDesimal($penilaian_terakhir['nilai_konsistensi']) ?></strong></small></div>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Daya Tahan, Pemulihan, Konsistensi</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Kecepatan -->
                    <div class="card bg-light mb-2">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>Kecepatan</strong>
                                <span class="badge bg-success"><?= formatDesimal($penilaian_terakhir['skor_kecepatan']) ?></span>
                            </div>
                            <div class="progress mb-1" style="height: 5px;">
                                <div class="progress-bar bg-success" style="width: <?= $penilaian_terakhir['skor_kecepatan'] ?>%"></div>
                            </div>
                            <?php if ($penilaian_terakhir['nilai_sprint']): ?>
                                <div class="row mt-1">
                                    <div class="col-4"><small class="text-muted">Sprint: <strong><?= formatDesimal($penilaian_terakhir['nilai_sprint']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Akselerasi: <strong><?= formatDesimal($penilaian_terakhir['nilai_akselerasi']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Kecepatan Bola: <strong><?= formatDesimal($penilaian_terakhir['nilai_kecepatan_bola']) ?></strong></small></div>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Sprint, Akselerasi, Kecepatan Bola</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Kelincahan -->
                    <div class="card bg-light mb-3">
                        <div class="card-body py-2 px-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>Kelincahan</strong>
                                <span class="badge bg-success"><?= formatDesimal($penilaian_terakhir['skor_kelincahan']) ?></span>
                            </div>
                            <div class="progress mb-1" style="height: 5px;">
                                <div class="progress-bar bg-success" style="width: <?= $penilaian_terakhir['skor_kelincahan'] ?>%"></div>
                            </div>
                            <?php if ($penilaian_terakhir['nilai_perubahan_arah']): ?>
                                <div class="row mt-1">
                                    <div class="col-4"><small class="text-muted">Perubahan Arah: <strong><?= formatDesimal($penilaian_terakhir['nilai_perubahan_arah']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Balance: <strong><?= formatDesimal($penilaian_terakhir['nilai_balance']) ?></strong></small></div>
                                    <div class="col-4"><small class="text-muted">Reaksi: <strong><?= formatDesimal($penilaian_terakhir['nilai_reaksi']) ?></strong></small></div>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Perubahan Arah, Balance, Reaksi</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="alert alert-success py-2 mb-3">
                        <strong>Rata-rata Fisik:</strong> 
                        <span class="badge bg-success"><?= formatDesimal($penilaian_terakhir['skor_fisik']) ?></span>
                    </div>
                    
                    <!-- Skor Total -->
                    <div class="alert alert-warning py-2 mb-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong><i class="fas fa-trophy"></i> Skor Total (Teknik 60% + Fisik 40%):</strong>
                            <span class="badge bg-warning text-dark" style="font-size: 18px;">
                                <?= formatDesimal($penilaian_terakhir['skor_total']) ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if ($penilaian_terakhir['catatan']): ?>
                        <div class="mt-3">
                            <strong><i class="fas fa-sticky-note"></i> Catatan Pelatih:</strong>
                            <p class="text-muted mt-1 mb-0"><?= nl2br(sanitize($penilaian_terakhir['catatan'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Data Pribadi -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-user"></i> Data Pribadi
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Tempat, Tanggal Lahir</div>
                        <div class="col-md-8">
                            <strong>
                                <?= sanitize($anak['tempat_lahir']) ?: '-' ?>, 
                                <?= formatTanggalLengkap($anak['tanggal_lahir']) ?>
                            </strong>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Usia</div>
                        <div class="col-md-8"><strong><?= $anak['usia'] ?> tahun</strong></div>
                    </div>
                    <div class="row mb-2">
    <div class="col-md-4 text-muted">Jenis Kelamin</div>
    <div class="col-md-8">
        <strong>
            <?php
            if ($anak['jenis_kelamin'] === 'L') {
                echo 'Laki-laki';
            } elseif ($anak['jenis_kelamin'] === 'P') {
                echo 'Perempuan';
            } else {
                echo '-';
            }
            ?>
        </strong>
    </div>
</div>

                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">NISN</div>
                        <div class="col-md-8"><?= sanitize($anak['nisn']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Alamat</div>
                        <div class="col-md-8"><?= sanitize($anak['alamat']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">No. HP</div>
                        <div class="col-md-8">
                            <?php if ($anak['no_hp']): ?>
                                <a href="tel:<?= $anak['no_hp'] ?>">
                                    <i class="fas fa-phone"></i> <?= sanitize($anak['no_hp']) ?>
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Data Sepak Bola -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-futbol"></i> Data Sepak Bola
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Posisi</div>
                        <div class="col-md-8">
                            <?php if ($anak['posisi']): ?>
                                <span class="badge bg-info"><?= sanitize($anak['posisi']) ?></span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Tinggi / Berat Badan</div>
                        <div class="col-md-8">
                            <?= $anak['tinggi_badan'] ? $anak['tinggi_badan'] . ' cm' : '-' ?> / 
                            <?= $anak['berat_badan'] ? $anak['berat_badan'] . ' kg' : '-' ?>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Pengalaman Kompetisi</div>
                        <div class="col-md-8">
                            <?php if ($anak['pengalaman_kompetisi']): ?>
                                <?= nl2br(sanitize($anak['pengalaman_kompetisi'])) ?>
                            <?php else: ?>
                                <em class="text-muted">Belum ada pengalaman kompetisi</em>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Riwayat Penilaian -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history"></i> Riwayat Penilaian Kemampuan
                </div>
                <div class="card-body">
                    <?php if (empty($riwayat_penilaian)): ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle"></i> Belum ada penilaian dari pelatih
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Pelatih</th>
                                        <th>Dribbling</th>
                                        <th>Passing</th>
                                        <th>Shooting</th>
                                        <th>Teknik</th>
                                        <th>Stamina</th>
                                        <th>Kecepatan</th>
                                        <th>Kelincahan</th>
                                        <th>Fisik</th>
                                        <th>Total</th>
                                        <th>Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayat_penilaian as $pn): ?>
                                        <tr>
                                            <td><?= formatTanggal($pn['tanggal_penilaian']) ?></td>
                                            <td><?= sanitize($pn['nama_pelatih']) ?></td>
                                            <td><span class="badge bg-info"><?= formatDesimal($pn['skor_dribbling']) ?></span></td>
                                            <td><span class="badge bg-info"><?= formatDesimal($pn['skor_passing']) ?></span></td>
                                            <td><span class="badge bg-info"><?= formatDesimal($pn['skor_shooting']) ?></span></td>
                                            <td><span class="badge bg-primary"><?= formatDesimal($pn['skor_teknik']) ?></span></td>
                                            <td><span class="badge bg-success"><?= formatDesimal($pn['skor_stamina']) ?></span></td>
                                            <td><span class="badge bg-success"><?= formatDesimal($pn['skor_kecepatan']) ?></span></td>
                                            <td><span class="badge bg-success"><?= formatDesimal($pn['skor_kelincahan']) ?></span></td>
                                            <td><span class="badge bg-success"><?= formatDesimal($pn['skor_fisik']) ?></span></td>
                                            <td><span class="badge bg-warning text-dark"><?= formatDesimal($pn['skor_total']) ?></span></td>
                                            <td>
                                                <?php if ($pn['catatan']): ?>
                                                    <small><?= htmlspecialchars($pn['catatan']) ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dokumen Anak -->
            <div class="card mt-3">
                <div class="card-header">
                    <i class="fas fa-file-alt"></i> Dokumen Anak
                </div>
                <div class="card-body">
                    <?php if (empty($dokumen)): ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle"></i> Belum ada dokumen yang diupload untuk anak ini
                        </div>
                    <?php else: ?>

                        <!-- Sertifikat -->
                        <?php if (!empty($sertifikat)): ?>
                        <h6 class="mb-3">
                            <i class="fas fa-certificate text-success"></i> 
                            Sertifikat <span class="badge bg-success"><?= count($sertifikat) ?></span>
                        </h6>
                        <div class="row g-3 mb-4">
                            <?php foreach ($sertifikat as $dok): ?>
                            <div class="col-md-6">
                                <div class="card border h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-start mb-2">
                                            <?php
                                            $isImage = in_array($dok['tipe_file'], ['jpg','jpeg','png']);
                                            $iconClass = $isImage ? 'fa-file-image text-info' : 'fa-file-pdf text-danger';
                                            ?>
                                            <i class="fas <?= $iconClass ?> fa-2x me-2 mt-1"></i>
                                            <div class="flex-grow-1 overflow-hidden">
                                                <h6 class="mb-0 text-truncate"><?= sanitize($dok['judul']) ?></h6>
                                                <small class="text-muted"><?= sanitize($dok['nama_file']) ?></small>
                                            </div>
                                        </div>
                                        <?php if (!empty($dok['deskripsi'])): ?>
                                            <p class="mb-1 small"><i class="fas fa-info-circle text-muted"></i> <?= nl2br(sanitize($dok['deskripsi'])) ?></p>
                                        <?php endif; ?>
                                        <div class="mt-2">
                                            <?php if (!empty($dok['periode'])): ?>
                                                <small class="d-block text-muted"><i class="fas fa-calendar-alt"></i> Periode: <?= sanitize($dok['periode']) ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($dok['tanggal_terbit'])): ?>
                                                <small class="d-block text-muted"><i class="fas fa-clock"></i> Tanggal: <?= formatTanggal($dok['tanggal_terbit']) ?></small>
                                            <?php endif; ?>
                                            <small class="d-block text-muted"><i class="fas fa-hdd"></i> <?= number_format($dok['ukuran_file'] / 1024, 1) ?> KB</small>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent p-2 d-flex gap-1">
                                        <a href="/<?= $dok['path_file'] ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="/<?= $dok['path_file'] ?>" download="<?= sanitize($dok['nama_file']) ?>" class="btn btn-sm btn-outline-success flex-grow-1">
                                            <i class="fas fa-download"></i> Unduh
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Raport -->
                        <?php if (!empty($raport)): ?>
                        <h6 class="mb-3">
                            <i class="fas fa-book text-warning"></i> 
                            Raport Penilaian <span class="badge bg-warning text-dark"><?= count($raport) ?></span>
                        </h6>
                        <div class="row g-3">
                            <?php foreach ($raport as $dok): ?>
                            <div class="col-md-6">
                                <div class="card border h-100">
                                    <div class="card-body p-3">
                                        <div class="d-flex align-items-start mb-2">
                                            <?php
                                            $isImage = in_array($dok['tipe_file'], ['jpg','jpeg','png']);
                                            $iconClass = $isImage ? 'fa-file-image text-info' : 'fa-file-pdf text-danger';
                                            ?>
                                            <i class="fas <?= $iconClass ?> fa-2x me-2 mt-1"></i>
                                            <div class="flex-grow-1 overflow-hidden">
                                                <h6 class="mb-0 text-truncate"><?= sanitize($dok['judul']) ?></h6>
                                                <small class="text-muted"><?= sanitize($dok['nama_file']) ?></small>
                                            </div>
                                        </div>
                                        <?php if (!empty($dok['deskripsi'])): ?>
                                            <p class="mb-1 small"><i class="fas fa-info-circle text-muted"></i> <?= nl2br(sanitize($dok['deskripsi'])) ?></p>
                                        <?php endif; ?>
                                        <div class="mt-2">
                                            <?php if (!empty($dok['periode'])): ?>
                                                <small class="d-block text-muted"><i class="fas fa-calendar-alt"></i> Periode: <?= sanitize($dok['periode']) ?></small>
                                            <?php endif; ?>
                                            <?php if (!empty($dok['tanggal_terbit'])): ?>
                                                <small class="d-block text-muted"><i class="fas fa-clock"></i> Tanggal: <?= formatTanggal($dok['tanggal_terbit']) ?></small>
                                            <?php endif; ?>
                                            <small class="d-block text-muted"><i class="fas fa-hdd"></i> <?= number_format($dok['ukuran_file'] / 1024, 1) ?> KB</small>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent p-2 d-flex gap-1">
                                        <a href="/<?= $dok['path_file'] ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="/<?= $dok['path_file'] ?>" download="<?= sanitize($dok['nama_file']) ?>" class="btn btn-sm btn-outline-success flex-grow-1">
                                            <i class="fas fa-download"></i> Unduh
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>