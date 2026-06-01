<?php
/* ==============================
   DETEKSI ROOT URL (AMAN)
================================ */
$uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($uriPath, '/'));
$currentFile   = end($segments);
$currentFolder = $segments[0] ?? '';

$role = $_SESSION['role'] ?? null;
?>
<div class="sidebar">
    <!-- Logo -->
    <div class="logo">
        <i class="fas fa-futbol"></i>
        <h5>FS 31 Soccer School</h5>
        <small>Sistem Manajemen Kelas</small>
    </div>
    
    <!-- User Info -->
    <?php
    $sidebar_foto = null;
    $sidebar_nama = 'User';
    $sidebar_role_text = 'Pengguna';
    $sidebar_profil_url = '#';

    if ($role == 'admin') {
        $sidebar_user = query("SELECT foto_profil, nama FROM user WHERE id_user = ?", [$_SESSION['user_id'] ?? 0]);
        $sidebar_foto = $sidebar_user[0]['foto_profil'] ?? null;
        $sidebar_nama = $sidebar_user[0]['nama'] ?? ($_SESSION['nama'] ?? 'Admin');
        $sidebar_role_text = 'Administrator';
        $sidebar_profil_url = '/admin/profil';
    } elseif ($role == 'pelatih') {
        $sidebar_user = query("SELECT foto_profil FROM user WHERE id_user = ?", [getUserId()]);
        $sidebar_foto = $sidebar_user[0]['foto_profil'] ?? null;
        $sidebar_nama = getFullName();
        $sidebar_role_text = 'Pelatih';
        $sidebar_profil_url = '/pelatih/profil';
    } elseif ($role == 'wali') {
        $sidebar_user = query("SELECT foto_profil FROM user WHERE id_user = ?", [getUserId()]);
        $sidebar_foto = $sidebar_user[0]['foto_profil'] ?? null;
        $sidebar_nama = getFullName();
        $sidebar_role_text = 'Wali Peserta';
        $sidebar_profil_url = '/wali/profil';
    }
    ?>
    <a href="<?= $sidebar_profil_url ?>" style="text-decoration: none; color: inherit; display: block;">
        <div class="sidebar-profile">
            <?php if (!empty($sidebar_foto) && file_exists(__DIR__ . '/../' . $sidebar_foto)): ?>
                <img src="/<?= $sidebar_foto ?>" alt="Profil">
            <?php else: ?>
                <?php if ($role == 'admin'): ?>
                    <i class="fas fa-user-shield"></i>
                <?php elseif ($role == 'pelatih'): ?>
                    <i class="fas fa-user-tie"></i>
                <?php else: ?>
                    <i class="fas fa-user-friends"></i>
                <?php endif; ?>
            <?php endif; ?>
            <div class="sidebar-profile-info">
                <strong><?= htmlspecialchars($sidebar_nama) ?></strong>
                <small><?= $sidebar_role_text ?></small>
            </div>
        </div>
    </a>
    
    <!-- Menu Navigation -->
    <nav>
        <?php if ($role == 'admin'): ?>
            <a href="/admin/dashboard" class="<?= strpos($uriPath, '/dashboard') !== false ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            
            <div class="sidebar-dropdown <?= strpos($uriPath, '/peserta/') !== false ? 'open' : '' ?>">
                <a href="javascript:void(0)" class="dropdown-toggle">
                    <div class="menu-left">
                        <i class="fas fa-users"></i>
                        <span>Peserta Didik</span>
                    </div>
                </a>
                <div class="dropdown-menu">
                    <a href="/admin/peserta/lihat" class="<?= (strpos($uriPath, '/peserta/lihat') !== false && strpos($uriPath, 'lihat_') === false) ? 'active' : '' ?>">Peserta Aktif</a>
                    <a href="/admin/peserta/lihat_nonaktif" class="<?= strpos($uriPath, '/peserta/lihat_nonaktif') !== false ? 'active' : '' ?>">Peserta Nonaktif</a>
                    <a href="/admin/peserta/lihat_alumni" class="<?= strpos($uriPath, '/peserta/lihat_alumni') !== false ? 'active' : '' ?>">Alumni</a>
                </div>
            </div>

            <a href="/admin/user/lihat" class="<?= strpos($uriPath, '/user/') !== false ? 'active' : '' ?>">
                <i class="fas fa-user-friends"></i> Kelola User
            </a>
            
            <a href="/admin/kelas/lihat" class="<?= strpos($uriPath, '/kelas/') !== false ? 'active' : '' ?>">
                <i class="fas fa-chalkboard"></i> Kelola Kelas
            </a>
            
            <a href="/admin/klasifikasi/hasil" class="<?= strpos($uriPath, '/klasifikasi/') !== false ? 'active' : '' ?>">
                <i class="fas fa-chart-bar"></i> Klasifikasi K-Means
            </a>
            
            <a href="/admin/laporan/index" class="<?= strpos($uriPath, '/laporan/') !== false ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i> Laporan
            </a>

        <?php elseif ($role == 'pelatih'): ?>
            <a href="/pelatih/dashboard" class="<?= strpos($uriPath, '/dashboard') !== false ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="/pelatih/penilaian/lihat_penilaian" class="<?= strpos($uriPath, '/penilaian/') !== false ? 'active' : '' ?>">
                <i class="fas fa-clipboard-check"></i> Penilaian Kemampuan
            </a>
            <a href="/pelatih/kelas/lihat_peserta" class="<?= strpos($uriPath, '/kelas/') !== false ? 'active' : '' ?>">
                <i class="fas fa-users"></i> Lihat Peserta
            </a>
            <a href="/pelatih/klasifikasi/proses_klasifikasi" class="<?= strpos($uriPath, '/klasifikasi/') !== false ? 'active' : '' ?>">
                <i class="fas fa-project-diagram"></i> Klasifikasi K-Means
            </a>

        <?php elseif ($role == 'wali'): ?>
            <a href="/wali/dashboard" class="<?= strpos($uriPath, '/dashboard') !== false ? 'active' : '' ?>">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="/wali/lihat_anak" class="<?= strpos($uriPath, '/lihat_anak') !== false ? 'active' : '' ?>">
                <i class="fas fa-child"></i> Data Anak Saya
            </a>
        <?php endif; ?>
        
        <hr style="border-color: rgba(255,255,255,0.2); margin: 20px 10px;">
        
        <a href="/logout" class="text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>
<div class="sidebar-overlay"></div>
<script>
function toggleSidebar(forceClose = false) {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');

    if (!sidebar || !overlay) {
        return;
    }

    if (forceClose) {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        return;
    }

    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

/* Klik di luar sidebar = tutup */
document.addEventListener('click', function (event) {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const overlay = document.querySelector('.sidebar-overlay');

    if (!sidebar || !overlay) {
        return;
    }

    if (
        sidebar.classList.contains('show') &&
        !sidebar.contains(event.target) &&
        (!toggleBtn || !toggleBtn.contains(event.target))
    ) {
        toggleSidebar(true);
    }
});

document.querySelectorAll('.sidebar-dropdown .dropdown-toggle').forEach(toggle => {
    toggle.addEventListener('click', function () {
        const parent = this.closest('.sidebar-dropdown');

        document.querySelectorAll('.sidebar-dropdown').forEach(dd => {
            if (dd !== parent) {
                dd.classList.remove('open');
            }
        });

        parent.classList.toggle('open');
    });
});

// Fitur Mengingat Posisi Scroll Sidebar
document.addEventListener("DOMContentLoaded", function() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        const scrollPos = sessionStorage.getItem('sidebarScrollPos');
        if (scrollPos) {
            sidebar.scrollTop = scrollPos;
        }

        sidebar.addEventListener('scroll', function() {
            sessionStorage.setItem('sidebarScrollPos', sidebar.scrollTop);
        });
    }
});
</script>
