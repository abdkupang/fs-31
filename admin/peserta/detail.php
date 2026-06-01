<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Detail Peserta Didik';

// Ambil Slug (atau ID) dari parameter
$identifier = $_GET['slug'] ?? ($_GET['id'] ?? '');

// Ambil data peserta. Regex/String replacement query untuk cocokan dengan createSlug PHP
// Idealnya menggunakan field slug di DB, tapi kita manipulasi string di SQL demi kebutuhan.
// Kita ubah spasinya dan jadikan lowercase untuk membandingkan.
$peserta = query("
    SELECT p.*, k.nama_kelas, k.kategori, k.rentang_usia,
           u.nama as nama_wali, u.no_hp as hp_wali
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    LEFT JOIN user u ON p.id_wali = u.id_user
    WHERE LOWER(REPLACE(REPLACE(p.nama_lengkap, ' ', '-'), '''', '')) = ? OR p.id_peserta = ?
", [$identifier, $identifier]);

if (empty($peserta)) {
    redirect('lihat', 'Data peserta tidak ditemukan!', 'danger');
}

$peserta = $peserta[0];
$id_peserta = $peserta['id_peserta'];

// Ambil riwayat penilaian
$penilaian = query("
    SELECT pn.*, u.nama as nama_pelatih
    FROM penilaian_kemampuan pn
    LEFT JOIN user u ON pn.id_pelatih = u.id_user
    WHERE pn.id_peserta = ?
    ORDER BY pn.tanggal_penilaian DESC
", [$id_peserta]);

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

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lihat">Peserta Didik</a></li>
            <li class="breadcrumb-item active">Detail Peserta</li>
        </ol>
    </nav>
                    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Detail Peserta Didik</h2>
        <div>
            <a href="cetak_peserta?id=<?= $id_peserta ?>" class="btn btn-primary" target="_blank">
                <i class="fas fa-print"></i> Cetak PDF
            </a>
            <a href="cetak_peserta_excel?id=<?= $id_peserta ?>" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Download Excel
            </a>
            <a href="edit?id=<?= $id_peserta ?>" class="btn btn-warning">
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
            <!-- Card Foto & Info Utama -->
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <?php if (!empty($peserta['foto_profil']) && file_exists('../../' . $peserta['foto_profil'])): ?>
                            <img src="../../<?= $peserta['foto_profil'] ?>" class="rounded-circle" width="120" height="120" style="object-fit:cover; border: 3px solid #dee2e6;">
                        <?php else: ?>
                            <i class="fas fa-user-circle" style="font-size: 120px; color: #6c757d;"></i>
                        <?php endif; ?>
                    </div>
                    <h4 class="mb-1"><?= sanitize($peserta['nama_lengkap']) ?></h4>
                    <p class="text-muted mb-2">
                        <i class="fas fa-id-card"></i> 
                        ID: <?= str_pad($peserta['id_peserta'], 4, '0', STR_PAD_LEFT) ?>
                    </p>
                    
<?php
$status = $peserta['status'] ?? 'aktif';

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
        <i class="fas fa-times-circle"></i> Non-Aktif
    </span>
<?php endif; ?>

                    <hr>
                    
                    <!-- Quick Stats -->
                    <div class="row text-center">
                        <div class="col-4">
                            <h5 class="mb-0"><?= $peserta['usia'] ?? '-' ?></h5>
                            <small class="text-muted">Usia</small>
                        </div>
                        <div class="col-4">
                            <h5 class="mb-0"><?= $peserta['no_punggung'] ?? '-' ?></h5>
                            <small class="text-muted">No. Punggung</small>
                        </div>
                        <div class="col-4">
                            <h5 class="mb-0">
                                <?php if ($peserta['skor_kemampuan']): ?>
                                    <?= formatDesimal($peserta['skor_kemampuan']) ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </h5>
                            <small class="text-muted">Skor</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Card Kelas -->
            <div class="card mt-3">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chalkboard"></i> Informasi Kelas
                </div>
                <div class="card-body">
                    <?php if ($peserta['nama_kelas']): ?>
                        <h5 class="mb-2"><?= sanitize($peserta['nama_kelas']) ?></h5>
                        <p class="text-muted mb-1">
                            <i class="fas fa-tag"></i> <?= sanitize($peserta['kategori']) ?>
                        </p>
                        <p class="text-muted mb-0">
                            <i class="fas fa-users"></i> <?= sanitize($peserta['rentang_usia']) ?>
                        </p>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Belum terdaftar di kelas manapun
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Kolom Kanan -->
        <div class="col-md-8">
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
                                <?= sanitize($peserta['tempat_lahir']) ?? '-' ?>, 
                                <?= formatTanggalLengkap($peserta['tanggal_lahir']) ?>
                            </strong>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Tahun Kelahiran</div>
                        <div class="col-md-8"><strong><?= $peserta['tahun_kelahiran'] ?? '-' ?></strong></div>
                    </div>
                    <div class="row mb-2">
    <div class="col-md-4 text-muted">Jenis Kelamin</div>
    <div class="col-md-8">
        <strong><?= !empty($peserta['jenis_kelamin']) ? $peserta['jenis_kelamin'] : '-' ?></strong>
    </div>
</div>

                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">NISN</div>
                        <div class="col-md-8"><?= sanitize($peserta['nisn']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">NIK</div>
                        <div class="col-md-8"><?= sanitize($peserta['nik']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">No. KK</div>
                        <div class="col-md-8"><?= sanitize($peserta['no_kk']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Agama</div>
                        <div class="col-md-8"><?= sanitize($peserta['agama']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Alamat</div>
                        <div class="col-md-8"><?= sanitize($peserta['alamat']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">No. HP</div>
                        <div class="col-md-8">
                            <?php if ($peserta['no_hp']): ?>
                                <a href="tel:<?= $peserta['no_hp'] ?>">
                                    <i class="fas fa-phone"></i> <?= sanitize($peserta['no_hp']) ?>
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Data Orang Tua -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-users"></i> Data Orang Tua / Wali
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Nama Ayah</div>
                       <div class="col-md-8"><?= sanitize($peserta['nama_ayah']) ?: '-' ?></div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Nama Ibu</div>
                        <div class="col-md-8"><?= sanitize($peserta['nama_ibu']) ?: '-' ?></div>
                    </div>
                    <?php if ($peserta['nama_wali']): ?>
                        <hr>
                        <div class="row mb-2">
                            <div class="col-md-4 text-muted">Wali di Sistem</div>
                            <div class="col-md-8">
                                <strong><?= sanitize($peserta['nama_wali']) ?></strong>
                                <?php if ($peserta['hp_wali']): ?>
                                    <br><small class="text-muted">
                                        <i class="fas fa-phone"></i> <?= sanitize($peserta['hp_wali']) ?>
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Riwayat Pendidikan -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-graduation-cap"></i> Riwayat Pendidikan
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-md-3 text-muted">SD</div>
                        <div class="col-md-9"><?= sanitize($peserta['asal_sd']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-3 text-muted">SMP</div>
                        <div class="col-md-9"><?= sanitize($peserta['asal_smp']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-3 text-muted">SMA</div>
                        <div class="col-md-9"><?= sanitize($peserta['asal_sma']) ?: '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-3 text-muted">Perguruan Tinggi</div>
                        <div class="col-md-9"><?= sanitize($peserta['perguruan_tinggi']) ?: '-' ?></div>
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
                            <?php if ($peserta['posisi']): ?>
                                <span class="badge bg-info"><?= sanitize($peserta['posisi']) ?></span>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Tinggi Badan</div>
                        <div class="col-md-8"><?= $peserta['tinggi_badan'] ? $peserta['tinggi_badan'] . ' cm' : '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Berat Badan</div>
                        <div class="col-md-8"><?= $peserta['berat_badan'] ? $peserta['berat_badan'] . ' kg' : '-' ?></div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4 text-muted">Pengalaman Kompetisi</div>
                        <div class="col-md-8">
                            <?php if ($peserta['pengalaman_kompetisi']): ?>
                                <?= nl2br(sanitize($peserta['pengalaman_kompetisi'])) ?>
                            <?php else: ?>
                                <em class="text-muted">Belum ada pengalaman kompetisi</em>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Riwayat Penilaian -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-chart-line"></i> Riwayat Penilaian Kemampuan</span>
                        <!-- <a href="../../pelatih/penilaian/tambah_penilaian?id=<?= $id_peserta ?>" 
                        class="btn btn-sm btn-primary">
                            <i class="fas fa-plus"></i> Tambah Penilaian
                        </a> -->
                </div>
                <div class="card-body">
                    <?php if (empty($penilaian)): ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle"></i> Belum ada penilaian untuk peserta ini
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Pelatih</th>
                                        <th>Teknik</th>
                                        <th>Fisik</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($penilaian as $nilai): ?>
                                        <tr>
                                            <td><?= formatTanggal($nilai['tanggal_penilaian']) ?></td>
                                            <td><?= sanitize($nilai['nama_pelatih']) ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?= formatDesimal($nilai['skor_teknik']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-success">
                                                    <?= formatDesimal($nilai['skor_fisik']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?= formatDesimal($nilai['skor_total']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dokumen Peserta -->
            <div class="card mt-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-file-alt"></i> Dokumen Peserta</span>
                    <a href="edit?id=<?= $id_peserta ?>#dokumenSection" class="btn btn-sm btn-primary">
                        <i class="fas fa-upload"></i> Upload Dokumen
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($dokumen)): ?>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle"></i> Belum ada dokumen yang diupload untuk peserta ini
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
                                            <small class="d-block text-muted"><i class="fas fa-calendar"></i> Diupload: <?= formatTanggal($dok['created_at']) ?></small>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent p-2 d-flex gap-1">
                                        <a href="../../<?= $dok['path_file'] ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="../../<?= $dok['path_file'] ?>" download="<?= sanitize($dok['nama_file']) ?>" class="btn btn-sm btn-outline-success flex-grow-1">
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
                                            <small class="d-block text-muted"><i class="fas fa-calendar"></i> Diupload: <?= formatTanggal($dok['created_at']) ?></small>
                                        </div>
                                    </div>
                                    <div class="card-footer bg-transparent p-2 d-flex gap-1">
                                        <a href="../../<?= $dok['path_file'] ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                        <a href="../../<?= $dok['path_file'] ?>" download="<?= sanitize($dok['nama_file']) ?>" class="btn btn-sm btn-outline-success flex-grow-1">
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

<?php include '../../includes/footer.php'; ?>