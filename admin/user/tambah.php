<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$page_title = 'Tambah User';

// Ambil daftar peserta aktif yang belum memiliki wali
$peserta_list = query("
    SELECT p.*, k.nama_kelas
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.status = 'aktif' AND (p.id_wali IS NULL OR p.id_wali = 0)
    ORDER BY p.nama_lengkap
");

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $nama = sanitize($_POST['nama'] ?? '');
    $role = $_POST['role'] ?? '';
    $no_hp = sanitize($_POST['no_hp'] ?? '');
    $id_peserta_list = $_POST['id_peserta_list'] ?? [];

    $errors = [];

    // Validasi username
    if (empty($username)) {
        $errors[] = "Username wajib diisi";
    } elseif (strlen($username) < 4) {
        $errors[] = "Username minimal 4 karakter";
    } else {
        $cek_username = query(
            "SELECT id_user FROM user WHERE username = ?",
            [$username]
        );
        if (!empty($cek_username)) {
            $errors[] = "Username sudah digunakan, pilih username lain";
        }
    }

    // Validasi password
    if (empty($password)) {
        $errors[] = "Password wajib diisi";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter";
    } elseif ($password !== $password_confirm) {
        $errors[] = "Konfirmasi password tidak cocok";
    }

    // Validasi nama
    if (empty($nama)) {
        $errors[] = "Nama lengkap wajib diisi";
    }

    // Validasi role (DITAMBAHKAN admin)
    if (!in_array($role, ['admin', 'pelatih', 'wali'], true)) {
        $errors[] = "Role tidak valid";
    }

    // Validasi peserta hanya untuk wali
    if ($role === 'wali' && empty($id_peserta_list)) {
        $errors[] = "Pilih minimal satu peserta didik untuk wali";
    }

    // Simpan data
    if (empty($errors)) {

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Upload foto profil jika ada
        $foto_profil = null;
        if (!empty($_FILES['foto_profil']['name'])) {
            $upload_dir = '../../uploads/foto_profil/';
            $result_foto = uploadFile($_FILES['foto_profil'], $upload_dir, ['jpg', 'jpeg', 'png']);
            if ($result_foto['success']) {
                $foto_profil = 'uploads/foto_profil/' . $result_foto['file_name'];
            }
        }

        $sql = "
            INSERT INTO user (username, password, nama, role, no_hp, foto_profil)
            VALUES (?, ?, ?, ?, ?, ?)
        ";

        $params = [
            $username,
            $password_hash,
            $nama,
            $role,
            $no_hp,
            $foto_profil
        ];

        if (execute($sql, $params)) {

            // Ambil ID user baru
            $new_user = query(
                "SELECT id_user FROM user WHERE username = ?",
                [$username]
            );

            if (!empty($new_user)) {
                $id_user_baru = (int)$new_user[0]['id_user'];

                // Assign peserta hanya jika role wali
                if ($role === 'wali') {
                    foreach ($id_peserta_list as $id_peserta) {
                        execute(
                            "UPDATE peserta_didik SET id_wali = ? WHERE id_peserta = ?",
                            [$id_user_baru, (int)$id_peserta]
                        );
                    }
                }
            }

            redirect('lihat', 'User berhasil ditambahkan!', 'success');
        } else {
            $errors[] = "Gagal menyimpan data ke database";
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
            <li class="breadcrumb-item active">Tambah User</li>
        </ol>
    </nav>
                    <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <h2 class="mb-4">Tambah User Baru</h2>
    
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
                               value="<?= $_POST['username'] ?? '' ?>" 
                               placeholder="Minimal 4 karakter" required>
                        <small class="text-muted">Username digunakan untuk login</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="pelatih" <?= ($_POST['role'] ?? '') === 'pelatih' ? 'selected' : '' ?>>Pelatih</option>
                            <option value="wali" <?= ($_POST['role'] ?? '') === 'wali' ? 'selected' : '' ?>>Wali Peserta</option>
                        </select>
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" 
                               placeholder="Minimal 6 karakter" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirm" class="form-control" 
                               placeholder="Ketik ulang password" required>
                    </div>
                </div>
                
                <h5 class="border-bottom pb-2 mb-3 mt-4">
                    <i class="fas fa-user"></i> Data Pribadi
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" 
                               value="<?= $_POST['nama'] ?? '' ?>" 
                               placeholder="Nama lengkap sesuai KTP" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" 
                               value="<?= $_POST['no_hp'] ?? '' ?>" 
                               placeholder="08xxxxxxxxxx">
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
                
                <!-- Section Pilih Peserta (hanya untuk wali) -->
                <div id="peserta_section" style="display: none;">
                    <h5 class="border-bottom pb-2 mb-3 mt-4">
                        <i class="fas fa-child"></i> Pilih Peserta Didik
                    </h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Peserta yang akan diawasi <span class="text-danger">*</span></label>
                        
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
                                                               <?= in_array($p['id_peserta'], $_POST['id_peserta_list'] ?? []) ? 'checked' : '' ?>
                                                               style="min-width: 18px; min-height: 18px;">
                                                        <div>
                                                            <strong><?= sanitize($p['nama_lengkap']) ?></strong>
                                                            <?php if ($p['nama_kelas']): ?>
                                                                <br><small class="text-muted"><?= sanitize($p['nama_kelas']) ?></small>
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
                                        <i class="fas fa-info-circle"></i> Tidak ada peserta yang tersedia untuk ditambahkan ke wali.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <small class="text-muted">Centang peserta yang akan menjadi anak dari wali ini</small>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Informasi:</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>Pelatih:</strong> Dapat menilai kemampuan peserta dan melihat data kelas</li>
                        <li><strong>Wali:</strong> Dapat melihat data dan perkembangan anak mereka</li>
                    </ul>
                </div>
                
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

<script>
    // Toggle tampilan peserta section berdasarkan role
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