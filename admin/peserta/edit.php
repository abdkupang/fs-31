<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Edit Peserta Didik';

// Ambil ID dari URL
$id_peserta = $_GET['id'] ?? 0;

// Ambil data peserta
$peserta = query("SELECT * FROM peserta_didik WHERE id_peserta = ?", [$id_peserta]);

if (empty($peserta)) {
    redirect('lihat', 'Data peserta tidak ditemukan!', 'danger');
}

$peserta = $peserta[0];

// ==============================================================
// PROSES HAPUS DOKUMEN
// ==============================================================
if (isset($_GET['hapus_dokumen'])) {
    $id_dokumen = (int)$_GET['hapus_dokumen'];
    $dok = query("SELECT * FROM dokumen_peserta WHERE id_dokumen = ? AND id_peserta = ?", [$id_dokumen, $id_peserta]);
    if (!empty($dok)) {
        $file_path = '../../' . $dok[0]['path_file'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        execute("DELETE FROM dokumen_peserta WHERE id_dokumen = ?", [$id_dokumen]);
        redirect("edit?id=$id_peserta", 'Dokumen berhasil dihapus!', 'success');
    } else {
        redirect("edit?id=$id_peserta", 'Dokumen tidak ditemukan!', 'danger');
    }
}

// ==============================================================
// PROSES UPLOAD DOKUMEN
// ==============================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_dokumen'])) {
    $upload_errors = [];
    $upload_success = 0;
    
    $jenis_dokumen = $_POST['jenis_dokumen'] ?? 'sertifikat';
    $judul_docs = $_POST['judul_dokumen'] ?? [];
    $deskripsi_docs = $_POST['deskripsi_dokumen'] ?? [];
    $periode_docs = $_POST['periode_dokumen'] ?? [];
    $tanggal_terbit_docs = $_POST['tanggal_terbit_dokumen'] ?? [];
    
    $upload_dir = '../../uploads/dokumen_peserta/';
    
    if (!empty($_FILES['file_dokumen']['name'][0])) {
        $file_count = count($_FILES['file_dokumen']['name']);
        
        for ($i = 0; $i < $file_count; $i++) {
            if ($_FILES['file_dokumen']['error'][$i] === UPLOAD_ERR_OK) {
                $file = [
                    'name'     => $_FILES['file_dokumen']['name'][$i],
                    'tmp_name' => $_FILES['file_dokumen']['tmp_name'][$i],
                    'size'     => $_FILES['file_dokumen']['size'][$i],
                    'error'    => $_FILES['file_dokumen']['error'][$i],
                ];
                
                $result = uploadFile($file, $upload_dir, ['jpg', 'jpeg', 'png', 'pdf']);
                
                if ($result['success']) {
                    $judul = !empty($judul_docs[$i]) ? sanitize($judul_docs[$i]) : pathinfo($file['name'], PATHINFO_FILENAME);
                    $deskripsi = !empty($deskripsi_docs[$i]) ? sanitize($deskripsi_docs[$i]) : null;
                    $periode = !empty($periode_docs[$i]) ? sanitize($periode_docs[$i]) : null;
                    $tanggal_terbit = !empty($tanggal_terbit_docs[$i]) ? $tanggal_terbit_docs[$i] : null;
                    $tipe_file = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $uploaded_by = $_SESSION['user_id'] ?? null;
                    
                    $sql_dok = "INSERT INTO dokumen_peserta 
                        (id_peserta, jenis_dokumen, judul, deskripsi, nama_file, path_file, tipe_file, ukuran_file, periode, tanggal_terbit, uploaded_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    $params_dok = [
                        $id_peserta,
                        $jenis_dokumen,
                        $judul,
                        $deskripsi,
                        $file['name'],
                        'uploads/dokumen_peserta/' . $result['file_name'],
                        $tipe_file,
                        $file['size'],
                        $periode,
                        $tanggal_terbit,
                        $uploaded_by
                    ];
                    
                    if (execute($sql_dok, $params_dok)) {
                        $upload_success++;
                    } else {
                        $upload_errors[] = "Gagal menyimpan data dokumen: {$file['name']}";
                    }
                } else {
                    $upload_errors[] = "Gagal upload '{$file['name']}': " . ($result['message'] ?? 'Error tidak diketahui');
                }
            }
        }
    } else {
        $upload_errors[] = "Tidak ada file yang dipilih";
    }
    
    if ($upload_success > 0) {
        $msg = "$upload_success dokumen berhasil diupload!";
        if (!empty($upload_errors)) {
            $msg .= " (" . count($upload_errors) . " gagal)";
        }
        redirect("edit?id=$id_peserta", $msg, empty($upload_errors) ? 'success' : 'warning');
    } elseif (!empty($upload_errors)) {
        redirect("edit?id=$id_peserta", implode('<br>', $upload_errors), 'danger');
    }
}

// Proses form submit (hanya untuk update data peserta, bukan upload dokumen)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['upload_dokumen'])) {
    // Sanitasi semua input
    $nama_lengkap = sanitize($_POST['nama_lengkap']);
    $jenis_kelamin = !empty($_POST['jenis_kelamin']) ? $_POST['jenis_kelamin'] : null;

    $tempat_lahir = sanitize($_POST['tempat_lahir']);
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $nisn = !empty($_POST['nisn']) ? sanitize($_POST['nisn']) : null;
    $nik = !empty($_POST['nik']) ? sanitize($_POST['nik']) : null;
    $no_kk = !empty($_POST['no_kk']) ? sanitize($_POST['no_kk']) : null;
    $agama = !empty($_POST['agama']) ? sanitize($_POST['agama']) : null;
    $alamat = !empty($_POST['alamat']) ? sanitize($_POST['alamat']) : null;
    $no_hp = !empty($_POST['no_hp']) ? sanitize($_POST['no_hp']) : null;
    $nama_ayah = !empty($_POST['nama_ayah']) ? sanitize($_POST['nama_ayah']) : null;
    $nama_ibu = !empty($_POST['nama_ibu']) ? sanitize($_POST['nama_ibu']) : null;
    $asal_sd = !empty($_POST['asal_sd']) ? sanitize($_POST['asal_sd']) : null;
    $asal_smp = !empty($_POST['asal_smp']) ? sanitize($_POST['asal_smp']) : null;
    $asal_sma = !empty($_POST['asal_sma']) ? sanitize($_POST['asal_sma']) : null;
    $perguruan_tinggi = !empty($_POST['perguruan_tinggi']) ? sanitize($_POST['perguruan_tinggi']) : null;
    $no_punggung = !empty($_POST['no_punggung']) ? sanitize($_POST['no_punggung']) : null;
    $posisi = !empty($_POST['posisi']) ? sanitize($_POST['posisi']) : null;
    $tinggi_badan = !empty($_POST['tinggi_badan']) ? (int)$_POST['tinggi_badan'] : null;
    $berat_badan = !empty($_POST['berat_badan']) ? (int)$_POST['berat_badan'] : null;
    $pengalaman_kompetisi = !empty($_POST['pengalaman_kompetisi']) ? sanitize($_POST['pengalaman_kompetisi']) : null;
    $status = $_POST['status'];
    
    // Hitung ulang usia
$usia = hitungUsia($tanggal_lahir);
$tahun_kelahiran = (int)date('Y', strtotime($tanggal_lahir));

// Tentukan kelas HANYA jika usia masih dalam rentang kelas
$id_kelas = null;
if ($usia !== null && $usia >= 7 && $usia <= 18) {
    $id_kelas = tentukanKelas($usia);
}

    $errors = [];
    
    // Validasi
    if (empty($nama_lengkap)) {
        $errors[] = "Nama lengkap wajib diisi";
    }
    
    if (empty($tanggal_lahir)) {
        $errors[] = "Tanggal lahir wajib diisi";
    }
    
if ($usia === null || $usia < 5) {
    $errors[] = "Usia tidak valid (Usia saat ini: $usia tahun)";
}

/*
    CATATAN:
    - Usia > 18 → BOLEH
    - id_kelas NULL → BOLEH
    - status aktif → BOLEH
*/


    
    if (empty($errors)) {
        // Upload foto profil jika ada
        $foto_profil = $peserta['foto_profil']; // keep existing
        $hapus_foto = isset($_POST['hapus_foto_peserta']);
        
        if ($hapus_foto) {
            if (!empty($peserta['foto_profil'])) {
                $old_path = '../../' . $peserta['foto_profil'];
                if (file_exists($old_path)) unlink($old_path);
            }
            $foto_profil = null;
        }
        
        if (!empty($_FILES['foto_profil']['name'])) {
            $upload_dir = '../../uploads/foto_profil/';
            $result_foto = uploadFile($_FILES['foto_profil'], $upload_dir, ['jpg', 'jpeg', 'png']);
            if ($result_foto['success']) {
                if (!empty($peserta['foto_profil'])) {
                    $old_path = '../../' . $peserta['foto_profil'];
                    if (file_exists($old_path)) unlink($old_path);
                }
                $foto_profil = 'uploads/foto_profil/' . $result_foto['file_name'];
            }
        }

        // Query UPDATE dengan urutan yang SESUAI dengan struktur tabel
        $sql = "UPDATE peserta_didik SET 
            tahun_kelahiran = ?,
            nama_lengkap = ?,
            jenis_kelamin = ?,

            tempat_lahir = ?,
            tanggal_lahir = ?,
            usia = ?,
            nisn = ?,
            nik = ?,
            no_kk = ?,
            agama = ?,
            alamat = ?,
            no_hp = ?,
            nama_ayah = ?,
            nama_ibu = ?,
            asal_sd = ?,
            asal_smp = ?,
            asal_sma = ?,
            perguruan_tinggi = ?,
            no_punggung = ?,
            posisi = ?,
            tinggi_badan = ?,
            berat_badan = ?,
            pengalaman_kompetisi = ?,
            id_kelas = ?,
            status = ?,
            foto_profil = ?
            WHERE id_peserta = ?";
        
        // Array params dengan urutan yang SAMA persis dengan query
$params = [
    $tahun_kelahiran,
    $nama_lengkap,
    $jenis_kelamin,
    $tempat_lahir,
    $tanggal_lahir,
    $usia,
    $nisn,
    $nik,
    $no_kk,
    $agama,
    $alamat,
    $no_hp,
    $nama_ayah,
    $nama_ibu,
    $asal_sd,
    $asal_smp,
    $asal_sma,
    $perguruan_tinggi,
    $no_punggung,
    $posisi,
    $tinggi_badan,
    $berat_badan,
    $pengalaman_kompetisi,
    $id_kelas,
    $status,
    $foto_profil,
    $id_peserta
];

        
        try {
            global $conn;
            
            // Log untuk debugging (bisa dihapus setelah berhasil)
            error_log("=== DEBUG UPDATE PESERTA ID: $id_peserta ===");
            error_log("Nama: $nama_lengkap");
            error_log("Tanggal Lahir: $tanggal_lahir");
            error_log("Tahun Kelahiran: $tahun_kelahiran");
            error_log("Usia: $usia");
            error_log("ID Kelas: $id_kelas");
            
            $stmt = $conn->prepare($sql);
            $result = $stmt->execute($params);
            
            if ($result) {
                $rowCount = $stmt->rowCount();
                error_log("Rows affected: $rowCount");
                
                if ($rowCount > 0) {
                    redirect('lihat', 'Data peserta berhasil diperbarui!', 'success');
                } else {
                    // Tidak ada perubahan data (data sama persis)
                    redirect('lihat', 'Tidak ada perubahan pada data', 'info');
                }
            } else {
                $errorInfo = $stmt->errorInfo();
                $errors[] = "Gagal memperbarui data. SQLSTATE: {$errorInfo[0]}, Error Code: {$errorInfo[1]}, Message: {$errorInfo[2]}";
                error_log("SQL Error: " . print_r($errorInfo, true));
            }
        } catch (PDOException $e) {
            $errors[] = "Database Error: " . $e->getMessage();
            error_log("PDO Exception: " . $e->getMessage());
            error_log("Error Code: " . $e->getCode());
            error_log("File: " . $e->getFile() . " Line: " . $e->getLine());
        }
    }
}

// ==============================================================
// AMBIL DATA DOKUMEN PESERTA
// ==============================================================
$dokumen_list = query("SELECT * FROM dokumen_peserta WHERE id_peserta = ? AND status = 'aktif' ORDER BY jenis_dokumen, created_at DESC", [$id_peserta]);
if ($dokumen_list === false) $dokumen_list = [];

$sertifikat_list = array_filter($dokumen_list, fn($d) => $d['jenis_dokumen'] === 'sertifikat');
$raport_list = array_filter($dokumen_list, fn($d) => $d['jenis_dokumen'] === 'raport');

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="lihat">Peserta Didik</a></li>
            <li class="breadcrumb-item active">Edit Peserta</li>
        </ol>
    </nav>
                        <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <h2 class="mb-4">Edit Peserta Didik</h2>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>❌ Error!</strong>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- DEBUG INFO - Hapus setelah berhasil -->
    <div class="alert alert-info alert-dismissible fade show">
        <strong>ℹ️ Info Kelas:</strong><br>
        <strong>Tanggal Lahir:</strong> <?= formatTanggalLengkap($peserta['tanggal_lahir']) ?><br>
        <strong>Usia Saat Ini:</strong> <?= hitungUsia($peserta['tanggal_lahir']) ?> tahun<br>
        <strong>Kelas Saat Ini:</strong> <?= $peserta['id_kelas'] ? namaKelas($peserta['id_kelas']) : 'Belum ditentukan' ?><br>
        <strong>Kelas yang Akan Diset:</strong> <?= tentukanKelas(hitungUsia($peserta['tanggal_lahir'])) !== null ? namaKelas(tentukanKelas(hitungUsia($peserta['tanggal_lahir']))) : 'Tidak valid' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    
    <div class="card">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                
                <h5 class="border-bottom pb-2 mb-3"><i class="fas fa-user"></i> Data Pribadi</h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama_lengkap" class="form-control" 
                               value="<?= htmlspecialchars($peserta['nama_lengkap']) ?>" required>
                    </div>
                    <div class="col-md-3">
    <label class="form-label">Jenis Kelamin</label>
    <select name="jenis_kelamin" class="form-select">
        <option value="">-</option>
        <option value="L" <?= ($peserta['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
        <option value="P" <?= ($peserta['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
    </select>
</div>

                    <div class="col-md-3">
                        <label class="form-label">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" class="form-control" 
                               value="<?= htmlspecialchars($peserta['tempat_lahir'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_lahir" class="form-control" 
                               value="<?= $peserta['tanggal_lahir'] ?>" required>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">NISN</label>
                        <input type="text" name="nisn" class="form-control" 
                               value="<?= htmlspecialchars($peserta['nisn'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">NIK</label>
                        <input type="text" name="nik" class="form-control" 
                               value="<?= htmlspecialchars($peserta['nik'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. KK</label>
                        <input type="text" name="no_kk" class="form-control" 
                               value="<?= htmlspecialchars($peserta['no_kk'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Agama</label>
                        <select name="agama" class="form-select">
                            <option value="">-- Pilih Agama --</option>
                            <?php 
                            $agama_list = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                            foreach ($agama_list as $agama_opt): 
                            ?>
                                <option value="<?= $agama_opt ?>" 
                                    <?= ($peserta['agama'] ?? '') == $agama_opt ? 'selected' : '' ?>>
                                    <?= $agama_opt ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" 
                               value="<?= htmlspecialchars($peserta['no_hp'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
<select name="status" class="form-select" required>
    <option value="aktif" <?= ($peserta['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
    <option value="nonaktif" <?= ($peserta['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
    <option value="alumni" <?= ($peserta['status'] ?? '') === 'alumni' ? 'selected' : '' ?>>Alumni</option>
</select>

                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($peserta['alamat'] ?? '') ?></textarea>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-camera"></i> Foto Profil</label>
                        <div class="mb-2 text-center">
                            <?php if (!empty($peserta['foto_profil']) && file_exists('../../' . $peserta['foto_profil'])): ?>
                                <img src="../../<?= $peserta['foto_profil'] ?>" class="rounded-circle mb-2" width="100" height="100" style="object-fit:cover; border: 3px solid #dee2e6;">
                            <?php else: ?>
                                <i class="fas fa-user-circle" style="font-size: 80px; color: #dee2e6;"></i>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="foto_profil" class="form-control" accept="image/jpeg,image/png">
                        <small class="text-muted">Format: JPG, JPEG, PNG. Maksimal 5MB. Kosongkan jika tidak ingin mengubah.</small>
                        <?php if (!empty($peserta['foto_profil'])): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="hapus_foto_peserta" id="hapus_foto_peserta">
                                <label class="form-check-label text-danger" for="hapus_foto_peserta">
                                    <i class="fas fa-trash"></i> Hapus foto profil
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-users"></i> Data Orang Tua</h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Ayah</label>
                        <input type="text" name="nama_ayah" class="form-control" 
                               value="<?= htmlspecialchars($peserta['nama_ayah'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Ibu</label>
                        <input type="text" name="nama_ibu" class="form-control" 
                               value="<?= htmlspecialchars($peserta['nama_ibu'] ?? '') ?>">
                    </div>
                </div>
                
                <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-graduation-cap"></i> Riwayat Pendidikan</h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Asal SD</label>
                        <input type="text" name="asal_sd" class="form-control" 
                               value="<?= htmlspecialchars($peserta['asal_sd'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Asal SMP</label>
                        <input type="text" name="asal_smp" class="form-control" 
                               value="<?= htmlspecialchars($peserta['asal_smp'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Asal SMA</label>
                        <input type="text" name="asal_sma" class="form-control" 
                               value="<?= htmlspecialchars($peserta['asal_sma'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Perguruan Tinggi</label>
                        <input type="text" name="perguruan_tinggi" class="form-control" 
                               value="<?= htmlspecialchars($peserta['perguruan_tinggi'] ?? '') ?>">
                    </div>
                </div>
                
                <h5 class="border-bottom pb-2 mb-3 mt-4"><i class="fas fa-futbol"></i> Data Sepak Bola</h5>
                
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label">No. Punggung</label>
                        <input type="text" name="no_punggung" class="form-control" 
                               value="<?= htmlspecialchars($peserta['no_punggung'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Posisi</label>
                        <select name="posisi" class="form-select">
                            <option value="">-- Pilih Posisi --</option>
                            <?php 
                            $posisi_list = ['Kiper', 'Bek', 'Gelandang', 'Penyerang'];
                            foreach ($posisi_list as $pos): 
                            ?>
                                <option value="<?= $pos ?>" 
                                    <?= ($peserta['posisi'] ?? '') == $pos ? 'selected' : '' ?>>
                                    <?= $pos ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tinggi Badan (cm)</label>
                        <input type="number" name="tinggi_badan" class="form-control" 
                               value="<?= $peserta['tinggi_badan'] ?? '' ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Berat Badan (kg)</label>
                        <input type="number" name="berat_badan" class="form-control" 
                               value="<?= $peserta['berat_badan'] ?? '' ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Pengalaman Kompetisi</label>
                    <textarea name="pengalaman_kompetisi" class="form-control" rows="3"><?= htmlspecialchars($peserta['pengalaman_kompetisi'] ?? '') ?></textarea>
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

    <!-- ======================================================= -->
    <!-- SECTION: UPLOAD DOKUMEN SERTIFIKAT & RAPORT              -->
    <!-- ======================================================= -->
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-file-upload"></i> Upload Dokumen Peserta</h5>
            <span class="badge bg-light text-primary"><?= count($dokumen_list) ?> dokumen</span>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" id="formUploadDokumen">
                <input type="hidden" name="upload_dokumen" value="1">
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Jenis Dokumen <span class="text-danger">*</span></label>
                        <select name="jenis_dokumen" class="form-select" required>
                            <option value="sertifikat">📜 Sertifikat</option>
                            <option value="raport">📋 Raport Penilaian</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Pilih File <span class="text-danger">*</span></label>
                        <input type="file" name="file_dokumen[]" class="form-control" 
                               accept=".jpg,.jpeg,.png,.pdf" multiple required
                               id="inputFileDokumen">
                        <small class="text-muted">Format: JPG, PNG, PDF | Maks: 5MB per file | Bisa pilih beberapa file sekaligus</small>
                    </div>
                </div>
                
                <!-- Container detail per file (diisi oleh JS) -->
                <div id="detailDokumenContainer"></div>
                
                <div class="text-end" id="btnUploadWrapper" style="display:none;">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-cloud-upload-alt"></i> Upload Dokumen
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- SECTION: DAFTAR DOKUMEN SERTIFIKAT                       -->
    <!-- ======================================================= -->
    <?php if (!empty($sertifikat_list)): ?>
    <div class="card mt-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="fas fa-certificate"></i> Sertifikat (<?= count($sertifikat_list) ?>)</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($sertifikat_list as $dok): ?>
                <div class="col-md-4 col-sm-6 mb-3">
                    <div class="card h-100 shadow-sm border">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start mb-2">
                                <?php if (in_array($dok['tipe_file'], ['jpg','jpeg','png'])): ?>
                                    <i class="fas fa-file-image fa-2x text-info me-2"></i>
                                <?php else: ?>
                                    <i class="fas fa-file-pdf fa-2x text-danger me-2"></i>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0 text-truncate" title="<?= htmlspecialchars($dok['judul']) ?>">
                                        <?= htmlspecialchars($dok['judul']) ?>
                                    </h6>
                                    <small class="text-muted"><?= htmlspecialchars($dok['nama_file']) ?></small>
                                </div>
                            </div>
                            <?php if ($dok['periode']): ?>
                                <small class="d-block text-muted"><i class="fas fa-calendar"></i> <?= htmlspecialchars($dok['periode']) ?></small>
                            <?php endif; ?>
                            <?php if ($dok['tanggal_terbit']): ?>
                                <small class="d-block text-muted"><i class="fas fa-clock"></i> <?= formatTanggal($dok['tanggal_terbit']) ?></small>
                            <?php endif; ?>
                            <?php if ($dok['deskripsi']): ?>
                                <small class="d-block text-muted mt-1"><?= htmlspecialchars($dok['deskripsi']) ?></small>
                            <?php endif; ?>
                            <small class="d-block text-muted"><i class="fas fa-hdd"></i> <?= number_format($dok['ukuran_file'] / 1024, 1) ?> KB</small>
                        </div>
                        <div class="card-footer bg-transparent p-2 d-flex gap-1">
                            <a href="../../<?= $dok['path_file'] ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                <i class="fas fa-eye"></i> Lihat
                            </a>
                            <a href="../../<?= $dok['path_file'] ?>" download="<?= htmlspecialchars($dok['nama_file']) ?>" class="btn btn-sm btn-outline-success flex-grow-1">
                                <i class="fas fa-download"></i> Unduh
                            </a>
                            <a href="edit?id=<?= $id_peserta ?>&hapus_dokumen=<?= $dok['id_dokumen'] ?>" 
                               class="btn btn-sm btn-outline-danger" 
                               onclick="return confirm('Yakin ingin menghapus dokumen ini?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ======================================================= -->
    <!-- SECTION: DAFTAR DOKUMEN RAPORT                           -->
    <!-- ======================================================= -->
    <?php if (!empty($raport_list)): ?>
    <div class="card mt-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="fas fa-book"></i> Raport Penilaian (<?= count($raport_list) ?>)</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($raport_list as $dok): ?>
                <div class="col-md-4 col-sm-6 mb-3">
                    <div class="card h-100 shadow-sm border">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-start mb-2">
                                <?php if (in_array($dok['tipe_file'], ['jpg','jpeg','png'])): ?>
                                    <i class="fas fa-file-image fa-2x text-info me-2"></i>
                                <?php else: ?>
                                    <i class="fas fa-file-pdf fa-2x text-danger me-2"></i>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <h6 class="mb-0 text-truncate" title="<?= htmlspecialchars($dok['judul']) ?>">
                                        <?= htmlspecialchars($dok['judul']) ?>
                                    </h6>
                                    <small class="text-muted"><?= htmlspecialchars($dok['nama_file']) ?></small>
                                </div>
                            </div>
                            <?php if ($dok['periode']): ?>
                                <small class="d-block text-muted"><i class="fas fa-calendar"></i> <?= htmlspecialchars($dok['periode']) ?></small>
                            <?php endif; ?>
                            <?php if ($dok['tanggal_terbit']): ?>
                                <small class="d-block text-muted"><i class="fas fa-clock"></i> <?= formatTanggal($dok['tanggal_terbit']) ?></small>
                            <?php endif; ?>
                            <?php if ($dok['deskripsi']): ?>
                                <small class="d-block text-muted mt-1"><?= htmlspecialchars($dok['deskripsi']) ?></small>
                            <?php endif; ?>
                            <small class="d-block text-muted"><i class="fas fa-hdd"></i> <?= number_format($dok['ukuran_file'] / 1024, 1) ?> KB</small>
                        </div>
                        <div class="card-footer bg-transparent p-2 d-flex gap-1">
                            <a href="../../<?= $dok['path_file'] ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                <i class="fas fa-eye"></i> Lihat
                            </a>
                            <a href="../../<?= $dok['path_file'] ?>" download="<?= htmlspecialchars($dok['nama_file']) ?>" class="btn btn-sm btn-outline-success flex-grow-1">
                                <i class="fas fa-download"></i> Unduh
                            </a>
                            <a href="edit?id=<?= $id_peserta ?>&hapus_dokumen=<?= $dok['id_dokumen'] ?>" 
                               class="btn btn-sm btn-outline-danger" 
                               onclick="return confirm('Yakin ingin menghapus dokumen ini?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($dokumen_list)): ?>
    <div class="card mt-4">
        <div class="card-body text-center text-muted py-4">
            <i class="fas fa-folder-open fa-3x mb-3"></i>
            <p class="mb-0">Belum ada dokumen yang diupload untuk peserta ini.</p>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- JavaScript: Dynamic form fields per file -->
<script>
document.getElementById('inputFileDokumen').addEventListener('change', function() {
    const container = document.getElementById('detailDokumenContainer');
    const btnWrapper = document.getElementById('btnUploadWrapper');
    container.innerHTML = '';
    
    if (this.files.length === 0) {
        btnWrapper.style.display = 'none';
        return;
    }
    
    btnWrapper.style.display = 'block';
    
    for (let i = 0; i < this.files.length; i++) {
        const file = this.files[i];
        const fileSize = (file.size / 1024).toFixed(1);
        const isImage = file.type.startsWith('image/');
        const icon = isImage ? 'fa-file-image text-info' : 'fa-file-pdf text-danger';
        
        const html = `
        <div class="card mb-3 border-start border-4 border-primary">
            <div class="card-body p-3">
                <div class="d-flex align-items-center mb-2">
                    <i class="fas ${icon} fa-lg me-2"></i>
                    <strong class="text-truncate">${file.name}</strong>
                    <small class="text-muted ms-2">(${fileSize} KB)</small>
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="judul_dokumen[]" class="form-control form-control-sm" 
                               placeholder="Judul dokumen" value="${file.name.replace(/\.[^/.]+$/, '')}">
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="periode_dokumen[]" class="form-control form-control-sm" 
                               placeholder="Periode (cth: Semester 1 2025/2026)">
                    </div>
                    <div class="col-md-2">
                        <input type="date" name="tanggal_terbit_dokumen[]" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="deskripsi_dokumen[]" class="form-control form-control-sm" 
                               placeholder="Deskripsi singkat (opsional)">
                    </div>
                </div>
            </div>
        </div>`;
        
        container.insertAdjacentHTML('beforeend', html);
    }
});
</script>

<?php include '../../includes/footer.php'; ?>