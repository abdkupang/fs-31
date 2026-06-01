<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('admin');

$page_title = 'Profil Saya';
$id_user = getUserId();

// Ambil data user
$user = query("SELECT * FROM user WHERE id_user = ?", [$id_user]);
if (empty($user)) {
    redirect('dashboard', 'Data user tidak ditemukan!', 'danger');
}
$user = $user[0];

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profil'])) {
    $nama = sanitize($_POST['nama']);
    $no_hp = !empty($_POST['no_hp']) ? sanitize($_POST['no_hp']) : null;
    $errors = [];

    if (empty($nama)) {
        $errors[] = "Nama lengkap wajib diisi";
    }

    // Upload foto profil
    $foto_profil = $user['foto_profil'];
    if (isset($_POST['hapus_foto'])) {
        if (!empty($user['foto_profil'])) {
            $old = '../' . $user['foto_profil'];
            if (file_exists($old)) unlink($old);
        }
        $foto_profil = null;
    }
    if (!empty($_FILES['foto_profil']['name'])) {
        $res = uploadFile($_FILES['foto_profil'], '../uploads/foto_profil/', ['jpg','jpeg','png']);
        if ($res['success']) {
            if (!empty($user['foto_profil'])) {
                $old = '../' . $user['foto_profil'];
                if (file_exists($old)) unlink($old);
            }
            $foto_profil = 'uploads/foto_profil/' . $res['file_name'];
        }
    }

    if (empty($errors)) {
        $sql = "UPDATE user SET nama = ?, no_hp = ?, foto_profil = ? WHERE id_user = ?";
        if (execute($sql, [$nama, $no_hp, $foto_profil, $id_user])) {
            $_SESSION['nama'] = $nama;
            redirect('profil', 'Profil berhasil diperbarui!', 'success');
        } else {
            $errors[] = "Gagal memperbarui profil";
        }
    }
}

// Proses ubah password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_password'])) {
    $password_lama = $_POST['password_lama'];
    $password_baru = $_POST['password_baru'];
    $konfirmasi = $_POST['konfirmasi_password'];
    $errors_pw = [];

    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi)) {
        $errors_pw[] = "Semua field password wajib diisi";
    }
    if (!password_verify($password_lama, $user['password'])) {
        $errors_pw[] = "Password lama tidak sesuai";
    }
    if (strlen($password_baru) < 4) {
        $errors_pw[] = "Password baru minimal 4 karakter";
    }
    if ($password_baru !== $konfirmasi) {
        $errors_pw[] = "Konfirmasi password tidak cocok";
    }

    if (empty($errors_pw)) {
        $hash = password_hash($password_baru, PASSWORD_DEFAULT);
        if (execute("UPDATE user SET password = ? WHERE id_user = ?", [$hash, $id_user])) {
            redirect('profil', 'Password berhasil diubah!', 'success');
        } else {
            $errors_pw[] = "Gagal mengubah password";
        }
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Profil Saya</li>
        </ol>
    </nav>
    <button class="sidebar-toggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>

    <h2 class="mb-4">Profil Saya</h2>

    <?php showFlashMessage(); ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($errors_pw)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0"><?php foreach ($errors_pw as $e): ?><li><?= $e ?></li><?php endforeach; ?></ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Kolom Kiri: Info Profil -->
        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <?php if (!empty($user['foto_profil']) && file_exists('../' . $user['foto_profil'])): ?>
                            <img src="../<?= $user['foto_profil'] ?>" class="rounded-circle profil-foto" width="120" height="120" style="object-fit:cover; border: 3px solid #dee2e6;">
                        <?php else: ?>
                            <i class="fas fa-user-shield profil-foto" style="font-size: 100px; color: #6c757d;"></i>
                        <?php endif; ?>
                    </div>
                    <h4 class="mb-1"><?= sanitize($user['nama']) ?></h4>
                    <p class="text-muted mb-2"><i class="fas fa-at"></i> <?= sanitize($user['username']) ?></p>
                    <span class="badge bg-danger mb-3" style="font-size: 14px;">
                        <i class="fas fa-user-shield"></i> Administrator
                    </span>
                    <hr>
                    <div class="text-start">
                        <p class="mb-2"><i class="fas fa-phone text-muted"></i> <?= $user['no_hp'] ? sanitize($user['no_hp']) : '<span class="text-muted">-</span>' ?></p>
                        <p class="mb-0"><i class="fas fa-calendar text-muted"></i> Bergabung <?= formatTanggal($user['created_at']) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Edit Profil & Password -->
        <div class="col-md-8">
            <!-- Edit Profil -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-user-edit"></i> Edit Profil
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="update_profil" value="1">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama" class="form-control" value="<?= sanitize($user['nama']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. HP</label>
                                <input type="text" name="no_hp" class="form-control" value="<?= sanitize($user['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label"><i class="fas fa-camera"></i> Foto Profil</label>
                                <input type="file" name="foto_profil" class="form-control" accept="image/jpeg,image/png">
                                <small class="text-muted">JPG, JPEG, PNG. Max 5MB</small>
                                <?php if (!empty($user['foto_profil'])): ?>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="hapus_foto" id="hapus_foto">
                                        <label class="form-check-label text-danger" for="hapus_foto">
                                            <i class="fas fa-trash"></i> Hapus foto
                                        </label>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Ubah Password -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-key"></i> Ubah Password
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="ubah_password" value="1">
                        <div class="mb-3">
                            <label class="form-label">Password Lama <span class="text-danger">*</span></label>
                            <input type="password" name="password_lama" class="form-control" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                                <input type="password" name="password_baru" class="form-control" minlength="4" required>
                                <small class="text-muted">Minimal 4 karakter</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                                <input type="password" name="konfirmasi_password" class="form-control" minlength="4" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-key"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
