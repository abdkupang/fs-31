<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('admin');

$page_title = 'Laporan';

// Ambil statistik
$total_peserta = countRows('peserta_didik', 'status = ?', ['aktif']);
$total_penilaian = countRows('penilaian_kemampuan');
$total_validasi = countRows('hasil_klasifikasi', "validasi != 'belum'");
$total_peserta_validasi = countRows('hasil_klasifikasi');
$total_wali = countRows('user', 'role = ?', ['wali']);

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Laporan</li>
        </ol>
    </nav>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    
    <h2 class="mb-4">📊 Laporan</h2>
    
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-primary"><?= $total_peserta ?></h4>
                    <small class="text-muted">Total Peserta Aktif</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-success"><?= $total_penilaian ?></h4>
                    <small class="text-muted">Total Penilaian</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-warning"><?= $total_validasi ?></h4>
                    <small class="text-muted">Hasil Validasi</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-info"><?= $total_wali ?></h4>
                    <small class="text-muted">Total Wali</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Laporan 1: Data Peserta -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-users"></i> Laporan Data Peserta
                </div>
                <div class="card-body">
                    <p class="text-muted">Data lengkap semua peserta aktif beserta informasi pribadi dan kelas.</p>
                    <div class="btn-group w-100" role="group">
                        <a href="peserta_pdf" target="_blank" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                        <a href="peserta_excel" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Laporan 2: Penilaian Kemampuan -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-star"></i> Laporan Penilaian Kemampuan
                </div>
                <div class="card-body">
                    <p class="text-muted">Hasil penilaian teknik dan fisik untuk setiap peserta dari pelatih.</p>
                    <div class="btn-group w-100" role="group">
                        <a href="penilaian_pdf" target="_blank" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                        <a href="penilaian_excel" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Laporan 3: Klasifikasi K-Means -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <i class="fas fa-chart-pie"></i> Laporan Hasil Klasifikasi
                </div>
                <div class="card-body">
                    <p class="text-muted">Hasil pengelompokan peserta berdasarkan algoritma K-Means clustering.</p>
                    <div class="btn-group w-100" role="group">
                        <a href="klasifikasi_pdf" target="_blank" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                        <a href="klasifikasi_excel" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Laporan 4: Akurasi & Validasi -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-check-circle"></i> Laporan Akurasi Klasifikasi
                </div>
                <div class="card-body">
                    <p class="text-muted">Metrik evaluasi dan tingkat akurasi hasil klasifikasi K-Means.</p>
                    <div class="btn-group w-100" role="group">
                        <a href="akurasi_pdf" target="_blank" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                        <a href="akurasi_excel" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Laporan 5: Wali & Peserta -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <i class="fas fa-family"></i> Laporan Wali & Peserta
                </div>
                <div class="card-body">
                    <p class="text-muted">Data wali beserta daftar peserta yang menjadi anak didik mereka.</p>
                    <div class="btn-group w-100" role="group">
                        <a href="wali_pdf" target="_blank" class="btn btn-primary">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>
                        <a href="wali_excel" class="btn btn-success">
                            <i class="fas fa-file-excel"></i> Excel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
