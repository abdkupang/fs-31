<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Edit Kelas';

// Ambil ID dari URL
$id_kelas = $_GET['id'] ?? 0;

// Ambil data kelas
$kelas = query("SELECT * FROM kelas WHERE id_kelas = ?", [$id_kelas]);

if (empty($kelas)) {
    redirect('lihat', 'Data kelas tidak ditemukan!', 'danger');
}

$kelas = $kelas[0];

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_kelas = sanitize($_POST['nama_kelas']);
    $deskripsi = sanitize($_POST['deskripsi']);
    
    $errors = [];
    
    // Validasi
    if (empty($nama_kelas)) {
        $errors[] = "Nama kelas wajib diisi";
    }
    
    // Jika tidak ada error, update
    if (empty($errors)) {
        $sql = "UPDATE kelas SET nama_kelas = ?, deskripsi = ? WHERE id_kelas = ?";
        $params = [$nama_kelas, $deskripsi, $id_kelas];
        
        if (execute($sql, $params)) {
            redirect('lihat', 'Data kelas berhasil diperbarui!', 'success');
        } else {
            $errors[] = "Gagal memperbarui data";
        }
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lihat">Data Kelas</a></li>
            <li class="breadcrumb-item active">Edit Kelas</li>
        </ol>
    </nav>
                    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <h2 class="mb-4">Edit Data Kelas</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>❌ Error!</strong>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= $error ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="">
                        
                        <div class="mb-3">
                            <label class="form-label">Nama Kelas <span class="text-danger">*</span></label>
                            <input type="text" name="nama_kelas" class="form-control" 
                                   value="<?= sanitize($kelas['nama_kelas']) ?>" 
                                   placeholder="Contoh: U10" required>
                            <small class="text-muted">Nama singkat kelas</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <input type="text" class="form-control" 
                                   value="<?= sanitize($kelas['kategori']) ?>" 
                                   disabled readonly>
                            <small class="text-muted">Kategori tidak dapat diubah</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rentang Usia</label>
                            <input type="text" class="form-control" 
                                   value="<?= sanitize($kelas['rentang_usia']) ?>" 
                                   disabled readonly>
                            <small class="text-muted">Rentang usia tidak dapat diubah</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="4" 
                                      placeholder="Deskripsi singkat tentang kelas ini"><?= sanitize($kelas['deskripsi']) ?></textarea>
                            <small class="text-muted">Opsional, untuk keterangan tambahan</small>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Perhatian:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Kategori dan rentang usia tidak dapat diubah karena sudah disesuaikan dengan standar SSB</li>
                                <li>Perubahan nama kelas tidak akan mempengaruhi klasifikasi otomatis</li>
                            </ul>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="lihat" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Data
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <i class="fas fa-info-circle"></i> Informasi Kelas
                </div>
                <div class="card-body">
                    <h6 class="mb-3">Data yang Dapat Diubah:</h6>
                    <ul>
                        <li>✅ Nama Kelas</li>
                        <li>✅ Deskripsi</li>
                    </ul>
                    
                    <hr>
                    
                    <h6 class="mb-3">Data yang TIDAK Dapat Diubah:</h6>
                    <ul>
                        <li>❌ Kategori (U10/U13/U15/U17)</li>
                        <li>❌ Rentang Usia</li>
                    </ul>
                    
                    <div class="alert alert-info mt-3 mb-0">
                        <small>
                            <i class="fas fa-lightbulb"></i>
                            Kategori dan rentang usia di-lock karena digunakan oleh algoritma K-Means untuk klasifikasi otomatis.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>