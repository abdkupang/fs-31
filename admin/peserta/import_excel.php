<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

// Pindahkan require dan use ke sini (paling atas)
require '../../vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

$page_title = 'Import Data Peserta dari Excel';

// Proses Upload Excel
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_excel'])) {
    
    $file = $_FILES['file_excel'];
    $allowed_ext = ['xls', 'xlsx'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    $errors = [];
    $success_count = 0;
    
    // Validasi file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Error upload file";
    } elseif (!in_array($file_ext, $allowed_ext)) {
        $errors[] = "File harus berformat Excel (.xls atau .xlsx)";
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $errors[] = "Ukuran file maksimal 5MB";
    }
    
    if (empty($errors)) {
        try {
            // Load Excel
            $spreadsheet = IOFactory::load($file['tmp_name']);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();
            
            // Skip header (baris pertama)
            array_shift($rows);
            
            // Loop data
            foreach ($rows as $row) {
                // Format Excel: Nama | Tempat Lahir | Tanggal Lahir | NISN | NIK | No HP | Agama | Alamat
                
                if (empty($row[0])) continue; // Skip baris kosong
                
                $nama_lengkap = sanitize($row[0]);
                $tempat_lahir = sanitize($row[1] ?? '');
                $tanggal_lahir = $row[2] ?? null;
                $nisn = sanitize($row[3] ?? '');
                $nik = sanitize($row[4] ?? '');
                $no_hp = sanitize($row[5] ?? '');
                $agama = sanitize($row[6] ?? '');
                $alamat = sanitize($row[7] ?? '');
                
                // Konversi tanggal Excel ke format MySQL
                if ($tanggal_lahir) {
                    if (is_numeric($tanggal_lahir)) {
                        // Excel date format
                        $tanggal_lahir = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggal_lahir)->format('Y-m-d');
                    } else {
                        // Manual format
                        $tanggal_lahir = date('Y-m-d', strtotime($tanggal_lahir));
                    }
                }
                
                // Hitung usia
                $usia = hitungUsia($tanggal_lahir);
                $tahun_kelahiran = date('Y', strtotime($tanggal_lahir));
                // Peserta baru belum memiliki kelas sampai ada hasil klasifikasi K-Means
                $id_kelas = null;
                
                // Skip jika usia tidak valid
                if ($usia < 7 || $usia > 18) {
                    continue;
                }
                
                // Insert ke database
                $sql = "INSERT INTO peserta_didik (
                    nama_lengkap, tempat_lahir, tanggal_lahir, tahun_kelahiran, usia,
                    nisn, nik, no_hp, agama, alamat, id_kelas, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif')";
                
                $params = [
                    $nama_lengkap, $tempat_lahir, $tanggal_lahir, $tahun_kelahiran, $usia,
                    $nisn, $nik, $no_hp, $agama, $alamat, $id_kelas
                ];
                
                if (execute($sql, $params)) {
                    $success_count++;
                }
            }
            
            if ($success_count > 0) {
                redirect('lihat', "Berhasil import $success_count data peserta!", 'success');
            } else {
                $errors[] = "Tidak ada data yang berhasil diimport";
            }
            
        } catch (Exception $e) {
            $errors[] = "Error membaca file Excel: " . $e->getMessage();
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
            <li class="breadcrumb-item"><a href="lihat">Peserta Didik</a></li>
            <li class="breadcrumb-item active">Import Excel</li>
        </ol>
    </nav>
    
    <h2 class="mb-4">Import Data Peserta dari Excel</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <strong>❌ Error!</strong>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= $error ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-file-excel"></i> Upload File Excel
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        
                        <div class="alert alert-info">
                            <strong><i class="fas fa-info-circle"></i> Format Excel yang dibutuhkan:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Kolom 1: Nama Lengkap <span class="text-danger">*</span></li>
                                <li>Kolom 2: Tempat Lahir</li>
                                <li>Kolom 3: Tanggal Lahir (format: YYYY-MM-DD) <span class="text-danger">*</span></li>
                                <li>Kolom 4: NISN</li>
                                <li>Kolom 5: NIK</li>
                                <li>Kolom 6: No HP</li>
                                <li>Kolom 7: Agama</li>
                                <li>Kolom 8: Alamat</li>
                            </ul>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Pilih File Excel <span class="text-danger">*</span></label>
                            <input type="file" name="file_excel" class="form-control" 
                                   accept=".xls,.xlsx" required>
                            <small class="text-muted">
                                Format: .xls atau .xlsx (Maksimal 5MB)
                            </small>
                        </div>
                        
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Perhatian:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Pastikan format tanggal sesuai (YYYY-MM-DD)</li>
                                <li>Usia peserta harus antara 7-18 tahun</li>
                                <li>Baris pertama (header) akan di-skip</li>
                                <li>Kelas akan ditentukan setelah klasifikasi K-Means dijalankan</li>
                            </ul>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="lihat" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-upload"></i> Upload & Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-download"></i> Download Template
                </div>
                <div class="card-body">
                    <p>Download template Excel untuk memudahkan input data:</p>
                    <a href="download_template" 
                    class="btn btn-success btn-block w-100">
                        <i class="fas fa-file-excel"></i> Download Template CSV
                    </a>
                    
                    <hr>
                    
                    <h6>Contoh Data:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered" style="font-size: 11px;">
                            <tr>
                                <th>Nama</th>
                                <th>Tempat Lahir</th>
                                <th>Tanggal Lahir</th>
                            </tr>
                            <tr>
                                <td>Ahmad Rifai</td>
                                <td>Makassar</td>
                                <td>2015-05-10</td>
                            </tr>
                            <tr>
                                <td>Budi Santoso</td>
                                <td>Jakarta</td>
                                <td>2012-08-22</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>