<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('pelatih');

$page_title = 'Edit Penilaian';
$id_pelatih = getUserId();

// Ambil ID dari URL
$id_penilaian = $_GET['id'] ?? 0;

// Ambil data penilaian
$penilaian = query("
    SELECT pn.*, p.nama_lengkap, p.usia, k.nama_kelas
    FROM penilaian_kemampuan pn
    INNER JOIN peserta_didik p ON pn.id_peserta = p.id_peserta
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE pn.id_penilaian = ?
", [$id_penilaian]);

if (empty($penilaian)) {
    redirect('lihat_penilaian', 'Data penilaian tidak ditemukan!', 'danger');
}

$penilaian = $penilaian[0];

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tanggal_penilaian = $_POST['tanggal_penilaian'];
    
    // Skor Teknik
    $skor_dribbling = (int)$_POST['skor_dribbling'];
    $skor_passing = (int)$_POST['skor_passing'];
    $skor_shooting = (int)$_POST['skor_shooting'];
    
    // Skor Fisik
    $skor_stamina = (int)$_POST['skor_stamina'];
    $skor_kecepatan = (int)$_POST['skor_kecepatan'];
    $skor_kelincahan = (int)$_POST['skor_kelincahan'];
    
    $catatan = sanitize($_POST['catatan']);
    
    $errors = [];
    
    // Validasi
    if (empty($tanggal_penilaian)) {
        $errors[] = "Tanggal penilaian wajib diisi";
    }
    
    // Validasi rentang skor (1-100)
    $skor_array = [
        'Dribbling' => $skor_dribbling,
        'Passing' => $skor_passing,
        'Shooting' => $skor_shooting,
        'Stamina' => $skor_stamina,
        'Kecepatan' => $skor_kecepatan,
        'Kelincahan' => $skor_kelincahan
    ];
    
    foreach ($skor_array as $nama => $nilai) {
        if ($nilai < 1 || $nilai > 100) {
            $errors[] = "Skor $nama harus antara 1-100";
        }
    }
    
    // Jika tidak ada error, hitung dan update
    if (empty($errors)) {
        // Hitung skor rata-rata teknik
        $skor_teknik = ($skor_dribbling + $skor_passing + $skor_shooting) / 3;
        
        // Hitung skor rata-rata fisik
        $skor_fisik = ($skor_stamina + $skor_kecepatan + $skor_kelincahan) / 3;
        
        // Hitung skor total (teknik 60% + fisik 40%)
        $skor_total = ($skor_teknik * 0.6) + ($skor_fisik * 0.4);
        
        // Update ke database
        $sql = "UPDATE penilaian_kemampuan SET 
            skor_dribbling = ?, skor_passing = ?, skor_shooting = ?, skor_teknik = ?,
            skor_stamina = ?, skor_kecepatan = ?, skor_kelincahan = ?, skor_fisik = ?,
            skor_total = ?, tanggal_penilaian = ?, catatan = ?
            WHERE id_penilaian = ?";
        
        $params = [
            $skor_dribbling, $skor_passing, $skor_shooting, $skor_teknik,
            $skor_stamina, $skor_kecepatan, $skor_kelincahan, $skor_fisik,
            $skor_total, $tanggal_penilaian, $catatan,
            $id_penilaian
        ];
        
        if (execute($sql, $params)) {
            // Update skor_kemampuan di tabel peserta_didik (ambil nilai terbaru)
            $latest = query("
                SELECT skor_total 
                FROM penilaian_kemampuan 
                WHERE id_peserta = ? 
                ORDER BY tanggal_penilaian DESC 
                LIMIT 1
            ", [$penilaian['id_peserta']]);
            
            if (!empty($latest)) {
                $update_sql = "UPDATE peserta_didik SET skor_kemampuan = ? WHERE id_peserta = ?";
                execute($update_sql, [$latest[0]['skor_total'], $penilaian['id_peserta']]);
            }
            
            redirect('lihat_penilaian', 'Penilaian berhasil diperbarui!', 'success');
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
            <li class="breadcrumb-item"><a href="/pelatih/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="/pelatih/penilaian/lihat_penilaian">Penilaian Kemampuan</a></li>
            <li class="breadcrumb-item active">Edit Penilaian</li>
        </ol>
    </nav>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <h2 class="mb-4">Edit Penilaian Kemampuan</h2>
    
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
            <form method="POST" action="">
                
                <!-- Data Peserta (Read-only) -->
                <h5 class="border-bottom pb-2 mb-3">
                    <i class="fas fa-user"></i> Data Peserta
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama Peserta</label>
                        <input type="text" class="form-control" 
                               value="<?= sanitize($penilaian['nama_lengkap']) ?><?= $penilaian['usia'] ? ' (' . $penilaian['usia'] . ' tahun)' : '' ?>" 
                               disabled readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal Penilaian <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_penilaian" class="form-control" 
                               value="<?= $penilaian['tanggal_penilaian'] ?>" 
                               max="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                
                <!-- Penilaian Teknik -->
                <h5 class="border-bottom pb-2 mb-3 mt-4">
                    <i class="fas fa-futbol"></i> Penilaian Teknik (Bobot 60%)
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Dribbling (1-100) <span class="text-danger">*</span></label>
                        <input type="number" name="skor_dribbling" class="form-control skor-teknik" 
                               min="1" max="100" value="<?= $penilaian['skor_dribbling'] ?>" required>
                        <small class="text-muted">Kemampuan menggiring bola</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Passing (1-100) <span class="text-danger">*</span></label>
                        <input type="number" name="skor_passing" class="form-control skor-teknik" 
                               min="1" max="100" value="<?= $penilaian['skor_passing'] ?>" required>
                        <small class="text-muted">Ketepatan mengoper bola</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Shooting (1-100) <span class="text-danger">*</span></label>
                        <input type="number" name="skor_shooting" class="form-control skor-teknik" 
                               min="1" max="100" value="<?= $penilaian['skor_shooting'] ?>" required>
                        <small class="text-muted">Kemampuan menendang ke gawang</small>
                    </div>
                </div>
                
                <div class="alert alert-info mb-4">
                    <strong>Rata-rata Teknik:</strong> 
                    <span id="rata-teknik" class="badge bg-primary" style="font-size: 14px;">
                        <?= formatDesimal($penilaian['skor_teknik']) ?>
                    </span>
                </div>
                
                <!-- Penilaian Fisik -->
                <h5 class="border-bottom pb-2 mb-3">
                    <i class="fas fa-running"></i> Penilaian Fisik (Bobot 40%)
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Stamina (1-100) <span class="text-danger">*</span></label>
                        <input type="number" name="skor_stamina" class="form-control skor-fisik" 
                               min="1" max="100" value="<?= $penilaian['skor_stamina'] ?>" required>
                        <small class="text-muted">Daya tahan tubuh</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kecepatan (1-100) <span class="text-danger">*</span></label>
                        <input type="number" name="skor_kecepatan" class="form-control skor-fisik" 
                               min="1" max="100" value="<?= $penilaian['skor_kecepatan'] ?>" required>
                        <small class="text-muted">Kemampuan berlari cepat</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kelincahan (1-100) <span class="text-danger">*</span></label>
                        <input type="number" name="skor_kelincahan" class="form-control skor-fisik" 
                               min="1" max="100" value="<?= $penilaian['skor_kelincahan'] ?>" required>
                        <small class="text-muted">Kemampuan mengubah arah</small>
                    </div>
                </div>
                
                <div class="alert alert-success mb-4">
                    <strong>Rata-rata Fisik:</strong> 
                    <span id="rata-fisik" class="badge bg-success" style="font-size: 14px;">
                        <?= formatDesimal($penilaian['skor_fisik']) ?>
                    </span>
                </div>
                
                <!-- Skor Total -->
                <div class="alert alert-primary mb-4">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h5 class="mb-0">
                                <i class="fas fa-calculator"></i> Skor Total (Teknik 60% + Fisik 40%)
                            </h5>
                        </div>
                        <div class="col-md-6 text-end">
                            <h2 class="mb-0">
                                <span id="skor-total" class="badge bg-primary" style="font-size: 24px;">
                                    <?= formatDesimal($penilaian['skor_total']) ?>
                                </span>
                            </h2>
                        </div>
                    </div>
                </div>
                
                <!-- Catatan -->
                <div class="mb-3">
                    <label class="form-label">Catatan (Opsional)</label>
                    <textarea name="catatan" class="form-control" rows="3" 
                              placeholder="Catatan tambahan tentang performa peserta..."><?= sanitize($penilaian['catatan']) ?></textarea>
                </div>
                
                <div class="d-flex justify-content-between mt-4">
                    <a href="/pelatih/penilaian/lihat_penilaian" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Penilaian
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<script>
// Auto-calculate skor and auto-fill fisik from teknik
document.addEventListener('DOMContentLoaded', function() {
    const skorTeknik = document.querySelectorAll('.skor-teknik');
    const skorFisik = document.querySelectorAll('.skor-fisik');
    
    // Mapping: setiap fisik sub-skor di-derive dari teknik sub-skor yang berkaitan
    const fisikDerivation = {
        'skor_stamina':    ['skor_dribbling', 'skor_passing', 'skor_shooting'],   // stamina = avg semua teknik utama
        'skor_kecepatan':  ['skor_dribbling', 'skor_shooting'],                    // kecepatan = dribbling + shooting
        'skor_kelincahan': ['skor_dribbling', 'skor_passing']                      // kelincahan = dribbling + passing
    };
    
    // Track if fisik fields have been manually edited
    const manuallyEdited = {};
    
    // Listen for fisik manual changes
    skorFisik.forEach(input => {
        input.addEventListener('focus', function() {
            manuallyEdited[this.name] = true;
        });
    });
    
    // Auto-fill: setiap fisik = rata-rata teknik yang berkaitan
    function autoFillFisik() {
        for (const [fisikName, teknikSources] of Object.entries(fisikDerivation)) {
            if (manuallyEdited[fisikName]) continue;
            
            let total = 0;
            let count = 0;
            for (const src of teknikSources) {
                const input = document.querySelector(`input[name="${src}"]`);
                const val = input ? (parseFloat(input.value) || 0) : 0;
                if (val > 0) {
                    total += val;
                    count++;
                }
            }
            
            if (count === 0) continue;
            const avg = Math.round(total / count);
            
            const targetInput = document.querySelector(`input[name="${fisikName}"]`);
            if (targetInput) {
                targetInput.value = avg;
            }
        }
    }
    
    function hitungSkor() {
        let totalTeknik = 0;
        let countTeknik = 0;
        skorTeknik.forEach(input => {
            const nilai = parseFloat(input.value) || 0;
            if (nilai > 0) {
                totalTeknik += nilai;
                countTeknik++;
            }
        });
        const rataTeknik = countTeknik > 0 ? totalTeknik / countTeknik : 0;
        
        let totalFisik = 0;
        let countFisik = 0;
        skorFisik.forEach(input => {
            const nilai = parseFloat(input.value) || 0;
            if (nilai > 0) {
                totalFisik += nilai;
                countFisik++;
            }
        });
        const rataFisik = countFisik > 0 ? totalFisik / countFisik : 0;
        
        const skorTotal = (rataTeknik * 0.6) + (rataFisik * 0.4);
        
        document.getElementById('rata-teknik').textContent = rataTeknik.toFixed(2);
        document.getElementById('rata-fisik').textContent = rataFisik.toFixed(2);
        document.getElementById('skor-total').textContent = skorTotal.toFixed(2);
    }
    
    skorTeknik.forEach(input => {
        input.addEventListener('input', function() {
            autoFillFisik();
            hitungSkor();
        });
    });
    
    skorFisik.forEach(input => {
        input.addEventListener('input', hitungSkor);
    });
    
    hitungSkor();
});
</script>