<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Edit User';

// Ambil ID dari URL
$id_user = $_GET['id'] ?? 0;

// Ambil data user
$user = query("SELECT * FROM user WHERE id_user = ?", [$id_user]);

if (empty($user)) {
    redirect('lihat', 'Data user tidak ditemukan!', 'danger');
}

$user = $user[0];

// Tidak boleh edit admin
if ($user['role'] == 'admin') {
    redirect('lihat', 'Tidak dapat mengedit akun admin!', 'danger');
}

// Ambil daftar peserta aktif (yang belum punya wali ATAU sudah milik wali ini)
$peserta_list = query("
    SELECT p.*, k.nama_kelas
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE (p.id_wali IS NULL OR p.id_wali = 0 OR p.id_wali = ?)
    ORDER BY p.nama_lengkap
", [$id_user]);

// ID peserta yang sudah dimiliki wali ini
$peserta_wali_ids = [];
foreach ($peserta_list as $p) {
    if ((int)$p['id_wali'] === (int)$id_user) {
        $peserta_wali_ids[] = $p['id_peserta'];
    }
}

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $nama = sanitize($_POST['nama']);
    $role = $_POST['role'];
    $no_hp = sanitize($_POST['no_hp']);
    $ubah_password = isset($_POST['ubah_password']);
    $password_baru = $_POST['password_baru'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    
    $errors = [];
    
    // Validasi
    if (empty($username)) {
        $errors[] = "Username wajib diisi";
    }
    
    if (strlen($username) < 4) {
        $errors[] = "Username minimal 4 karakter";
    }
    
    // Cek username sudah dipakai user lain atau belum
    $cek_username = query("SELECT id_user FROM user WHERE username = ? AND id_user != ?", 
                          [$username, $id_user]);
    if (!empty($cek_username)) {
        $errors[] = "Username sudah digunakan oleh user lain";
    }
    
    if (empty($nama)) {
        $errors[] = "Nama lengkap wajib diisi";
    }
    
if (!in_array($role, ['admin', 'pelatih', 'wali'], true)) {
    $errors[] = "Role tidak valid";
}

    
    // Validasi password jika ingin diubah
    if ($ubah_password) {
        if (empty($password_baru)) {
            $errors[] = "Password baru wajib diisi";
        } elseif (strlen($password_baru) < 6) {
            $errors[] = "Password minimal 6 karakter";
        } elseif ($password_baru !== $password_confirm) {
            $errors[] = "Konfirmasi password tidak cocok";
        }
    }
    
    // Jika tidak ada error, update
    if (empty($errors)) {
        // Upload foto profil jika ada
        $foto_profil = $user['foto_profil']; // keep existing
        $hapus_foto = isset($_POST['hapus_foto']);
        
        if ($hapus_foto) {
            // Hapus file foto lama
            if (!empty($user['foto_profil'])) {
                $old_path = '../../' . $user['foto_profil'];
                if (file_exists($old_path)) unlink($old_path);
            }
            $foto_profil = null;
        }
        
        if (!empty($_FILES['foto_profil']['name'])) {
            $upload_dir = '../../uploads/foto_profil/';
            $result_foto = uploadFile($_FILES['foto_profil'], $upload_dir, ['jpg', 'jpeg', 'png']);
            if ($result_foto['success']) {
                // Hapus foto lama
                if (!empty($user['foto_profil'])) {
                    $old_path = '../../' . $user['foto_profil'];
                    if (file_exists($old_path)) unlink($old_path);
                }
                $foto_profil = 'uploads/foto_profil/' . $result_foto['file_name'];
            }
        }
        
        if ($ubah_password) {
            // Update dengan password baru
            $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $sql = "UPDATE user SET username = ?, password = ?, nama = ?, role = ?, no_hp = ?, foto_profil = ? 
                    WHERE id_user = ?";
            $params = [$username, $password_hash, $nama, $role, $no_hp, $foto_profil, $id_user];
        } else {
            // Update tanpa mengubah password
            $sql = "UPDATE user SET username = ?, nama = ?, role = ?, no_hp = ?, foto_profil = ? 
                    WHERE id_user = ?";
            $params = [$username, $nama, $role, $no_hp, $foto_profil, $id_user];
        }
        
        if (execute($sql, $params)) {
            // Handle peserta assignment jika role wali
            if ($role === 'wali') {
                $id_peserta_list = $_POST['id_peserta_list'] ?? [];
                // Hapus semua peserta dari wali ini dulu
                execute("UPDATE peserta_didik SET id_wali = NULL WHERE id_wali = ?", [$id_user]);
                // Assign peserta yang dipilih
                foreach ($id_peserta_list as $id_peserta) {
                    execute("UPDATE peserta_didik SET id_wali = ? WHERE id_peserta = ?", [$id_user, (int)$id_peserta]);
                }
            } else {
                // Jika role bukan wali, lepas semua peserta
                execute("UPDATE peserta_didik SET id_wali = NULL WHERE id_wali = ?", [$id_user]);
            }
            redirect('lihat', 'Data user berhasil diperbarui!', 'success');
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
            <li class="breadcrumb-item"><a href="lihat">Data User</a></li>
            <li class="breadcrumb-item active">Edit User</li>
        </ol>
    </nav>
                            <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <h2 class="mb-4">Edit Data User</h2>
    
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
    
    <div class="card">
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                
                <h5 class="border-bottom pb-2 mb-3">
                    <i class="fas fa-user-lock"></i> Data Login
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" 
                               value="<?= sanitize($user['username']) ?>" 
                               placeholder="Minimal 4 karakter" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
<select name="role" class="form-select" required>
    <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>
        Admin
    </option>
    <option value="pelatih" <?= $user['role'] == 'pelatih' ? 'selected' : '' ?>>
        Pelatih
    </option>
    <option value="wali" <?= $user['role'] == 'wali' ? 'selected' : '' ?>>
        Wali Peserta
    </option>
</select>

                    </div>
                </div>
                
                <!-- Checkbox untuk ubah password -->
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="ubah_password" 
                               id="ubah_password" onchange="togglePassword()">
                        <label class="form-check-label" for="ubah_password">
                            <strong>Ubah Password</strong>
                        </label>
                    </div>
                    <small class="text-muted">Centang jika ingin mengubah password</small>
                </div>
                
                <!-- Form password (hidden by default) -->
                <div id="form-password" style="display: none;">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="password_baru" class="form-control" 
                                   placeholder="Minimal 6 karakter">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="password_confirm" class="form-control" 
                                   placeholder="Ketik ulang password">
                        </div>
                    </div>
                </div>
                
                <h5 class="border-bottom pb-2 mb-3 mt-4">
                    <i class="fas fa-user"></i> Data Pribadi
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" 
                               value="<?= sanitize($user['nama']) ?>" 
                               placeholder="Nama lengkap sesuai KTP" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" 
                               value="<?= sanitize($user['no_hp']) ?>" 
                               placeholder="08xxxxxxxxxx">
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label"><i class="fas fa-camera"></i> Foto Profil</label>
                        <div class="mb-2 text-center">
                            <?php if (!empty($user['foto_profil']) && file_exists('../../' . $user['foto_profil'])): ?>
                                <img src="../../<?= $user['foto_profil'] ?>" class="rounded-circle mb-2" width="100" height="100" style="object-fit:cover; border: 3px solid #dee2e6;">
                            <?php else: ?>
                                <i class="fas fa-user-circle" style="font-size: 80px; color: #dee2e6;"></i>
                            <?php endif; ?>
                        </div>
                        <input type="file" name="foto_profil" class="form-control" accept="image/jpeg,image/png">
                        <small class="text-muted">Format: JPG, JPEG, PNG. Maksimal 5MB. Kosongkan jika tidak ingin mengubah.</small>
                        <?php if (!empty($user['foto_profil'])): ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="hapus_foto" id="hapus_foto">
                                <label class="form-check-label text-danger" for="hapus_foto">
                                    <i class="fas fa-trash"></i> Hapus foto profil
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Section Pilih Peserta (hanya untuk wali) -->
                <div id="peserta_section" style="display: none;">
                    <h5 class="border-bottom pb-2 mb-3 mt-4">
                        <i class="fas fa-child"></i> Pilih Peserta Didik
                    </h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Peserta yang akan diawasi</label>
                        
                        <!-- Search Filter -->
                        <div class="mb-2">
                            <input type="text" id="searchPeserta" class="form-control" placeholder="🔍 Cari nama peserta...">
                        </div>
                        <small class="text-muted mb-2 d-block">
                            <span id="selectedCount">0</span> peserta dipilih
                        </small>
                        
                        <div class="card">
                            <div class="card-body" style="max-height: 400px; overflow-y: auto;" id="pesertaListContainer">
                                <?php if (!empty($peserta_list)): ?>
                                    <div class="row" id="pesertaList">
                                        <?php foreach ($peserta_list as $p): ?>
                                            <div class="col-md-6 mb-2 peserta-item" data-nama="<?= strtolower($p['nama_lengkap']) ?>">
                                                <label for="peserta_<?= $p['id_peserta'] ?>" class="d-block p-2 rounded border" style="cursor:pointer; transition: background 0.15s;">
                                                    <div class="d-flex align-items-center">
                                                        <input class="form-check-input me-2 peserta-checkbox" type="checkbox" 
                                                               name="id_peserta_list[]" 
                                                               value="<?= $p['id_peserta'] ?>"
                                                               id="peserta_<?= $p['id_peserta'] ?>"
                                                               <?= in_array($p['id_peserta'], $peserta_wali_ids) ? 'checked' : '' ?>
                                                               style="min-width: 18px; min-height: 18px;">
                                                        <div>
                                                            <strong><?= sanitize($p['nama_lengkap']) ?></strong>
                                                            <?php if ($p['nama_kelas']): ?>
                                                                <br><small class="text-muted"><?= sanitize($p['nama_kelas']) ?></small>
                                                            <?php endif; ?>
                                                            <?php if ($p['status'] !== 'aktif'): ?>
                                                                <span class="badge bg-<?= $p['status'] === 'nonaktif' ? 'secondary' : 'dark' ?> ms-1"><?= $p['status'] ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div id="noResult" class="alert alert-warning mb-0" style="display:none;">
                                        <i class="fas fa-search"></i> Tidak ada peserta yang cocok
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-warning mb-0">
                                        <i class="fas fa-info-circle"></i> Tidak ada peserta yang tersedia.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <small class="text-muted">Centang peserta yang akan menjadi anak dari wali ini</small>
                    </div>
                </div>

                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Perhatian:</strong>
                    <ul class="mb-0 mt-2">
                        <li>Jika tidak ingin mengubah password, biarkan checkbox "Ubah Password" tidak tercentang</li>
                        <li>Jika mengubah username, pastikan tidak bentrok dengan user lain</li>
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

<script>
// Toggle form password visibility
function togglePassword() {
    const checkbox = document.getElementById('ubah_password');
    const formPassword = document.getElementById('form-password');
    if (checkbox.checked) {
        formPassword.style.display = 'block';
    } else {
        formPassword.style.display = 'none';
        document.querySelector('input[name="password_baru"]').value = '';
        document.querySelector('input[name="password_confirm"]').value = '';
    }
}

// Toggle peserta section based on role
const roleSelect = document.querySelector('select[name="role"]');
const pesertaSection = document.getElementById('peserta_section');

function togglePesertaSection() {
    pesertaSection.style.display = roleSelect.value === 'wali' ? 'block' : 'none';
}

roleSelect.addEventListener('change', togglePesertaSection);
window.addEventListener('load', togglePesertaSection);

// Search filter
const searchInput = document.getElementById('searchPeserta');
if (searchInput) {
    searchInput.addEventListener('input', function() {
        const keyword = this.value.toLowerCase();
        const items = document.querySelectorAll('.peserta-item');
        let visibleCount = 0;
        items.forEach(item => {
            const nama = item.getAttribute('data-nama');
            const match = nama.includes(keyword);
            item.style.display = match ? '' : 'none';
            if (match) visibleCount++;
        });
        const noResult = document.getElementById('noResult');
        if (noResult) noResult.style.display = visibleCount === 0 ? 'block' : 'none';
    });
}

// Update selected count
function updateCount() {
    const count = document.querySelectorAll('.peserta-checkbox:checked').length;
    const el = document.getElementById('selectedCount');
    if (el) el.textContent = count;
}
document.querySelectorAll('.peserta-checkbox').forEach(cb => {
    cb.addEventListener('change', updateCount);
});
updateCount();

// Highlight checked items
document.querySelectorAll('.peserta-item label').forEach(label => {
    const cb = label.querySelector('input[type="checkbox"]');
    function updateStyle() {
        label.style.background = cb.checked ? '#e8f4fd' : '';
        label.style.borderColor = cb.checked ? '#0d6efd' : '';
    }
    cb.addEventListener('change', updateStyle);
    updateStyle();
});
</script>

<?php include '../../includes/footer.php'; ?>