<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Tambah Peserta Didik';

$kelas_list = query("SELECT * FROM kelas ORDER BY id_kelas");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $errors = [];

    $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');
    $jenis_kelamin = !empty($_POST['jenis_kelamin']) ? $_POST['jenis_kelamin'] : null;
    $tempat_lahir = sanitize($_POST['tempat_lahir'] ?? '');
    $tanggal_lahir = $_POST['tanggal_lahir'] ?? null;

    $nisn = sanitize($_POST['nisn'] ?? '');
    $nik = sanitize($_POST['nik'] ?? '');
    $no_kk = sanitize($_POST['no_kk'] ?? '');
    $agama = sanitize($_POST['agama'] ?? '');
    $alamat = sanitize($_POST['alamat'] ?? '');
    $no_hp = sanitize($_POST['no_hp'] ?? '');

    $nama_ayah = sanitize($_POST['nama_ayah'] ?? '');
    $nama_ibu = sanitize($_POST['nama_ibu'] ?? '');

    $asal_sd = sanitize($_POST['asal_sd'] ?? '');
    $asal_smp = sanitize($_POST['asal_smp'] ?? '');
    $asal_sma = sanitize($_POST['asal_sma'] ?? '');
    $perguruan_tinggi = sanitize($_POST['perguruan_tinggi'] ?? '');

    $no_punggung = sanitize($_POST['no_punggung'] ?? '');
    $posisi = sanitize($_POST['posisi'] ?? '');

    $tinggi_badan = isset($_POST['tinggi_badan']) && $_POST['tinggi_badan'] !== ''
        ? (int) $_POST['tinggi_badan']
        : null;

    $berat_badan = isset($_POST['berat_badan']) && $_POST['berat_badan'] !== ''
        ? (int) $_POST['berat_badan']
        : null;

    $pengalaman_kompetisi = sanitize($_POST['pengalaman_kompetisi'] ?? '');

    if ($nama_lengkap === '') {
        $errors[] = "Nama lengkap wajib diisi";
    }

    if (empty($tanggal_lahir)) {
        $errors[] = "Tanggal lahir wajib diisi";
    }

    if (empty($errors)) {

$usia = hitungUsia($tanggal_lahir);
$tahun_kelahiran = (int) date('Y', strtotime($tanggal_lahir));

// Peserta baru belum memiliki kelas sampai ada hasil klasifikasi K-Means
$id_kelas = null;

$status = 'aktif';

        try {

            // Upload foto profil jika ada
            $foto_profil = null;
            if (!empty($_FILES['foto_profil']['name'])) {
                $upload_dir = '../../uploads/foto_profil/';
                $result_foto = uploadFile($_FILES['foto_profil'], $upload_dir, ['jpg', 'jpeg', 'png']);
                if ($result_foto['success']) {
                    $foto_profil = 'uploads/foto_profil/' . $result_foto['file_name'];
                }
            }

            $sql = "INSERT INTO peserta_didik (
                nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, tahun_kelahiran, usia,
                nisn, nik, no_kk, agama, alamat, no_hp,
                nama_ayah, nama_ibu, asal_sd, asal_smp, asal_sma, perguruan_tinggi,
                no_punggung, posisi, tinggi_badan, berat_badan, pengalaman_kompetisi,
                id_kelas, status, foto_profil
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?
            )";

            $params = [
                $nama_lengkap,
                $jenis_kelamin,
                $tempat_lahir,
                $tanggal_lahir,
                $tahun_kelahiran,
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
                $foto_profil
            ];

            if (execute($sql, $params)) {
                redirect('lihat', 'Data peserta berhasil ditambahkan', 'success');
            } else {
                $errors[] = "Gagal menyimpan data peserta didik";
            }

        } catch (Throwable $e) {
            $errors[] = "Error sistem: " . $e->getMessage();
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
            <li class="breadcrumb-item active">Tambah Peserta</li>
        </ol>
    </nav>
                    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <h2 class="mb-4">Tambah Peserta Didik</h2>
    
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
    
    <!-- Debug Info (hapus setelah selesai) -->
    <?php if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($usia)): ?>
        <div class="alert alert-info">
            <strong>Debug Info:</strong><br>
            Usia: <?= $usia ?> tahun<br>
            Tahun Kelahiran: <?= $tahun_kelahiran ?><br>
            ID Kelas: <?= $id_kelas ?? 'Tidak dapat ditentukan' ?>
        </div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                
                <!-- Data Pribadi -->
                <h5 class="border-bottom pb-2 mb-3">
                    <i class="fas fa-user"></i> Data Pribadi
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama_lengkap" class="form-control" 
                               value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-3">
    <label class="form-label">Jenis Kelamin</label>
    <select name="jenis_kelamin" class="form-select">
        <option value="">-</option>
        <option value="L" <?= ($_POST['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
        <option value="P" <?= ($_POST['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
    </select>
</div>

                    <div class="col-md-3">
                        <label class="form-label">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" class="form-control" 
                               value="<?= htmlspecialchars($_POST['tempat_lahir'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_lahir" class="form-control" 
                               value="<?= htmlspecialchars($_POST['tanggal_lahir'] ?? '') ?>" required>
                        <small class="text-muted">Usia harus 7-18 tahun</small>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">NISN</label>
                        <input type="text" name="nisn" class="form-control" 
                               value="<?= htmlspecialchars($_POST['nisn'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">NIK</label>
                        <input type="text" name="nik" class="form-control" 
                               value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. KK</label>
                        <input type="text" name="no_kk" class="form-control" 
                               value="<?= htmlspecialchars($_POST['no_kk'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Agama</label>
                        <select name="agama" class="form-select">
                            <option value="">-- Pilih Agama --</option>
                            <option value="Islam" <?= ($_POST['agama'] ?? '') == 'Islam' ? 'selected' : '' ?>>Islam</option>
                            <option value="Kristen" <?= ($_POST['agama'] ?? '') == 'Kristen' ? 'selected' : '' ?>>Kristen</option>
                            <option value="Katolik" <?= ($_POST['agama'] ?? '') == 'Katolik' ? 'selected' : '' ?>>Katolik</option>
                            <option value="Hindu" <?= ($_POST['agama'] ?? '') == 'Hindu' ? 'selected' : '' ?>>Hindu</option>
                            <option value="Buddha" <?= ($_POST['agama'] ?? '') == 'Buddha' ? 'selected' : '' ?>>Buddha</option>
                            <option value="Konghucu" <?= ($_POST['agama'] ?? '') == 'Konghucu' ? 'selected' : '' ?>>Konghucu</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" 
                               value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="1"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-camera"></i> Foto Profil</label>
                        <input type="file" name="foto_profil" class="form-control" accept="image/jpeg,image/png">
                        <small class="text-muted">Format: JPG, JPEG, PNG. Maksimal 5MB</small>
                    </div>
                    <div class="col-md-6 d-flex align-items-center">
                        <div class="text-center w-100">
                            <i class="fas fa-user-circle" style="font-size: 80px; color: #dee2e6;"></i>
                            <br><small class="text-muted">Preview akan muncul setelah disimpan</small>
                        </div>
                    </div>
                </div>
                
                <!-- Data Orang Tua -->
                <h5 class="border-bottom pb-2 mb-3 mt-4">
                    <i class="fas fa-users"></i> Data Orang Tua
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Ayah</label>
                        <input type="text" name="nama_ayah" class="form-control" 
                               value="<?= htmlspecialchars($_POST['nama_ayah'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Ibu</label>
                        <input type="text" name="nama_ibu" class="form-control" 
                               value="<?= htmlspecialchars($_POST['nama_ibu'] ?? '') ?>">
                    </div>
                </div>
                
                <!-- Riwayat Pendidikan -->
                <h5 class="border-bottom pb-2 mb-3 mt-4">
                    <i class="fas fa-graduation-cap"></i> Riwayat Pendidikan
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Asal SD</label>
                        <input type="text" name="asal_sd" class="form-control" 
                               value="<?= htmlspecialchars($_POST['asal_sd'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Asal SMP</label>
                        <input type="text" name="asal_smp" class="form-control" 
                               value="<?= htmlspecialchars($_POST['asal_smp'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Asal SMA</label>
                        <input type="text" name="asal_sma" class="form-control" 
                               value="<?= htmlspecialchars($_POST['asal_sma'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Perguruan Tinggi</label>
                        <input type="text" name="perguruan_tinggi" class="form-control" 
                               value="<?= htmlspecialchars($_POST['perguruan_tinggi'] ?? '') ?>">
                    </div>
                </div>
                
                <!-- Data Sepak Bola -->
                <h5 class="border-bottom pb-2 mb-3 mt-4">
                    <i class="fas fa-futbol"></i> Data Sepak Bola
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label">No. Punggung</label>
                        <input type="text" name="no_punggung" class="form-control" 
                               value="<?= htmlspecialchars($_POST['no_punggung'] ?? '') ?>" placeholder="99">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Posisi</label>
                        <select name="posisi" class="form-select">
                            <option value="">-- Pilih Posisi --</option>
                            <option value="Kiper" <?= ($_POST['posisi'] ?? '') == 'Kiper' ? 'selected' : '' ?>>Kiper</option>
                            <option value="Bek" <?= ($_POST['posisi'] ?? '') == 'Bek' ? 'selected' : '' ?>>Bek</option>
                            <option value="Gelandang" <?= ($_POST['posisi'] ?? '') == 'Gelandang' ? 'selected' : '' ?>>Gelandang</option>
                            <option value="Penyerang" <?= ($_POST['posisi'] ?? '') == 'Penyerang' ? 'selected' : '' ?>>Penyerang</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tinggi Badan (cm)</label>
                        <input type="number" name="tinggi_badan" class="form-control" 
                               value="<?= htmlspecialchars($_POST['tinggi_badan'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Berat Badan (kg)</label>
                        <input type="number" name="berat_badan" class="form-control" 
                               value="<?= htmlspecialchars($_POST['berat_badan'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Pengalaman Kompetisi</label>
                    <textarea name="pengalaman_kompetisi" class="form-control" rows="3" 
                              placeholder="Contoh: Juara 1 Liga Pelajar 2023, Peserta Piala Walikota 2024"><?= htmlspecialchars($_POST['pengalaman_kompetisi'] ?? '') ?></textarea>
                    <small class="text-muted">Kosongkan jika belum pernah mengikuti kompetisi</small>
                </div>
                
                <!-- Info Otomatis -->
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Informasi:</strong> Kelas akan ditentukan secara otomatis berdasarkan usia peserta.
                </div>
                
                <!-- Tombol -->
                <div class="d-flex justify-content-between mt-4">
                    <a href="lihat" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>