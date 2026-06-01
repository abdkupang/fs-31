<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('pelatih');

$page_title = 'Tambah Penilaian';
$id_pelatih = getUserId();
$id_peserta_terpilih = $_GET['id'] ?? null;
$slug_peserta = $_GET['slug'] ?? null;

// Ambil daftar peserta aktif
$peserta_list = query("
    SELECT p.*, k.nama_kelas
    FROM peserta_didik p
    LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
    WHERE p.status = 'aktif'
    ORDER BY p.nama_lengkap
");
$peserta_aktif = null;

if ($id_peserta_terpilih || $slug_peserta) {
    if ($slug_peserta) {
        $peserta = query("
            SELECT p.*, k.nama_kelas
            FROM peserta_didik p
            LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
            WHERE LOWER(REPLACE(REPLACE(p.nama_lengkap, ' ', '-'), '''', '')) = LOWER(?)
              AND p.status = 'aktif'
            LIMIT 1
        ", [$slug_peserta]);
    } else {
        $peserta = query("
            SELECT p.*, k.nama_kelas
            FROM peserta_didik p
            LEFT JOIN kelas k ON p.id_kelas = k.id_kelas
            WHERE p.id_peserta = ?
              AND p.status = 'aktif'
            LIMIT 1
        ", [$id_peserta_terpilih]);
    }

    if (!empty($peserta)) {
        $peserta_aktif = $peserta[0];
    } else {
        redirect('lihat_penilaian', 'Peserta tidak valid atau tidak aktif', 'danger');
    }
}

// Fungsi konversi nilai huruf ke angka
function konversiNilai($huruf) {
    $mapping = [
        'A'  => 93,   // 86-100 → rata-rata 93
        'A-' => 82.5, // 80-85 → rata-rata 82.5
        'B+' => 77,   // 75-79 → rata-rata 77
        'B-' => 72,   // 70-74 → rata-rata 72
        'C+' => 67,   // 65-69 → rata-rata 67
        'C-' => 62,   // 60-64 → rata-rata 62
        'D'  => 54.5, // 50-59 → rata-rata 54.5
        'E'  => 40    // 0-49  → rata-rata 40
    ];
    return $mapping[$huruf] ?? 0;
}

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_peserta = $id_peserta_terpilih ?? ($_POST['id_peserta'] ?? null);
    $tanggal_penilaian = date('Y-m-d');
    
    // TEKNIK - Konversi nilai huruf ke angka
    $nilai_kontrol_bola = konversiNilai($_POST['nilai_kontrol_bola']);
    $nilai_melewati_lawan = konversiNilai($_POST['nilai_melewati_lawan']);
    $nilai_kelincahan_bola = konversiNilai($_POST['nilai_kelincahan_bola']);
    $skor_dribbling = ($nilai_kontrol_bola + $nilai_melewati_lawan + $nilai_kelincahan_bola) / 3;
    
    $nilai_umpan_pendek = konversiNilai($_POST['nilai_umpan_pendek']);
    $nilai_umpan_panjang = konversiNilai($_POST['nilai_umpan_panjang']);
    $nilai_timing = konversiNilai($_POST['nilai_timing']);
    $skor_passing = ($nilai_umpan_pendek + $nilai_umpan_panjang + $nilai_timing) / 3;
    
    $nilai_akurasi_tembakan = konversiNilai($_POST['nilai_akurasi_tembakan']);
    $nilai_power = konversiNilai($_POST['nilai_power']);
    $nilai_penyelesaian = konversiNilai($_POST['nilai_penyelesaian']);
    $skor_shooting = ($nilai_akurasi_tembakan + $nilai_power + $nilai_penyelesaian) / 3;
    
    // FISIK - Konversi nilai huruf ke angka
    $nilai_daya_tahan = konversiNilai($_POST['nilai_daya_tahan']);
    $nilai_pemulihan = konversiNilai($_POST['nilai_pemulihan']);
    $nilai_konsistensi = konversiNilai($_POST['nilai_konsistensi']);
    $skor_stamina = ($nilai_daya_tahan + $nilai_pemulihan + $nilai_konsistensi) / 3;
    
    $nilai_sprint = konversiNilai($_POST['nilai_sprint']);
    $nilai_akselerasi = konversiNilai($_POST['nilai_akselerasi']);
    $nilai_kecepatan_bola = konversiNilai($_POST['nilai_kecepatan_bola']);
    $skor_kecepatan = ($nilai_sprint + $nilai_akselerasi + $nilai_kecepatan_bola) / 3;
    
    $nilai_perubahan_arah = konversiNilai($_POST['nilai_perubahan_arah']);
    $nilai_balance = konversiNilai($_POST['nilai_balance']);
    $nilai_reaksi = konversiNilai($_POST['nilai_reaksi']);
    $skor_kelincahan = ($nilai_perubahan_arah + $nilai_balance + $nilai_reaksi) / 3;
    
    $catatan = sanitize($_POST['catatan']);
    
    $errors = [];
    
    // Validasi
    if (empty($id_peserta)) {
        $errors[] = "Pilih peserta didik terlebih dahulu";
    }
    
    // Jika tidak ada error, hitung dan simpan
    if (empty($errors)) {
        // Hitung skor rata-rata teknik
        $skor_teknik = ($skor_dribbling + $skor_passing + $skor_shooting) / 3;
        
        // Hitung skor rata-rata fisik
        $skor_fisik = ($skor_stamina + $skor_kecepatan + $skor_kelincahan) / 3;
        
        // Hitung skor total (teknik 60% + fisik 40%)
        $skor_total = ($skor_teknik * 0.6) + ($skor_fisik * 0.4);
        
        // Insert ke database
        $sql = "INSERT INTO penilaian_kemampuan (
            id_peserta, id_pelatih, tanggal_penilaian,
            skor_dribbling, skor_passing, skor_shooting,
            nilai_kontrol_bola, nilai_melewati_lawan, nilai_kelincahan_bola,
            nilai_umpan_pendek, nilai_umpan_panjang, nilai_timing,
            nilai_akurasi_tembakan, nilai_power, nilai_penyelesaian,
            skor_teknik, skor_stamina, skor_kecepatan,
            skor_kelincahan,
            nilai_daya_tahan, nilai_pemulihan, nilai_konsistensi,
            nilai_sprint, nilai_akselerasi, nilai_kecepatan_bola,
            nilai_perubahan_arah, nilai_balance, nilai_reaksi,
            skor_fisik, skor_total, catatan
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $id_peserta, $id_pelatih, $tanggal_penilaian,
            $skor_dribbling, $skor_passing, $skor_shooting,
            $nilai_kontrol_bola, $nilai_melewati_lawan, $nilai_kelincahan_bola,
            $nilai_umpan_pendek, $nilai_umpan_panjang, $nilai_timing,
            $nilai_akurasi_tembakan, $nilai_power, $nilai_penyelesaian,
            $skor_teknik, $skor_stamina, $skor_kecepatan,
            $skor_kelincahan,
            $nilai_daya_tahan, $nilai_pemulihan, $nilai_konsistensi,
            $nilai_sprint, $nilai_akselerasi, $nilai_kecepatan_bola,
            $nilai_perubahan_arah, $nilai_balance, $nilai_reaksi,
            $skor_fisik, $skor_total, $catatan
        ];
        
        if (execute($sql, $params)) {
            // Update skor_kemampuan di tabel peserta_didik
            execute("UPDATE peserta_didik SET skor_kemampuan = ? WHERE id_peserta = ?", 
                    [$skor_total, $id_peserta]);
            
            redirect('?id=' . $id_peserta, 
                    'Penilaian berhasil ditambahkan! Skor Total: ' . number_format($skor_total, 2), 
                    'success');
        } else {
            $errors[] = "Gagal menyimpan penilaian. Silakan coba lagi.";
        }
    }
}

include '../../includes/header.php';
?>


<?php include '../../includes/sidebar.php'; ?>

<div class="content-wrapper">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/pelatih/dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="/pelatih/penilaian/lihat_penilaian">Penilaian</a></li>
            <li class="breadcrumb-item active">Tambah Penilaian</li>
        </ol>
    </nav>
    
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <h2 class="mb-4">Tambah Penilaian Kemampuan</h2>
    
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
            <form method="POST" action="" id="formPenilaian">
                
                <!-- Pilih Peserta -->
                <h5 class="border-bottom pb-2 mb-3">
                    <i class="fas fa-user"></i> Data Peserta
                </h5>
                
                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Peserta Didik</label>
                        
                        <?php if ($peserta_aktif): ?>
                            <input type="hidden" name="id_peserta" value="<?= $peserta_aktif['id_peserta'] ?>">
                            <div class="form-control bg-light">
                                <strong><?= sanitize($peserta_aktif['nama_lengkap']) ?></strong>
                                <?php if ($peserta_aktif['usia']): ?>
                                    <span class="badge bg-secondary ms-1"><?= $peserta_aktif['usia'] ?> tahun</span>
                                <?php endif; ?>
                                <?php if ($peserta_aktif['jenis_kelamin']): ?>
                                    - <?= $peserta_aktif['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>
                                <?php endif; ?>
                                <?php if ($peserta_aktif['nama_kelas']): ?>
                                    (<?= sanitize($peserta_aktif['nama_kelas']) ?>)
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <select name="id_peserta" class="form-select" required>
                                <option value="">-- Pilih Peserta --</option>
                                <?php foreach ($peserta_list as $p): ?>
                                    <option value="<?= $p['id_peserta'] ?>">
                                        <?= sanitize($p['nama_lengkap']) ?><?= $p['usia'] ? ' (' . $p['usia'] . ' tahun)' : '' ?><?= $p['nama_kelas'] ? ' - ' . sanitize($p['nama_kelas']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- PENILAIAN TEKNIK -->
                <h5 class="border-bottom pb-2 mb-3 mt-4">
                    <i class="fas fa-futbol"></i> Penilaian Teknik (Bobot 60%)
                </h5>

                <!-- Legend Bobot Nilai -->
                <div class="bobot-legend mb-4">
                    <div class="fw-bold mb-2 text-muted" style="font-size:13px;">
                        <i class="fas fa-info-circle"></i> Keterangan Bobot Nilai:
                    </div>
                    <div>
                        <?php
                        $keterangan_nilai = [
                            'A'  => ['range'=>'86&ndash;100','bobot'=>93,   'bg'=>'#2E7D32','c'=>'white'],
                            'A-' => ['range'=>'80&ndash;85', 'bobot'=>82.5, 'bg'=>'#558B2F','c'=>'white'],
                            'B+' => ['range'=>'75&ndash;79', 'bobot'=>77,   'bg'=>'#9E9D24','c'=>'white'],
                            'B-' => ['range'=>'70&ndash;74', 'bobot'=>72,   'bg'=>'#F9A825','c'=>'#333'],
                            'C+' => ['range'=>'65&ndash;69', 'bobot'=>67,   'bg'=>'#EF6C00','c'=>'white'],
                            'C-' => ['range'=>'60&ndash;64', 'bobot'=>62,   'bg'=>'#E64A19','c'=>'white'],
                            'D'  => ['range'=>'50&ndash;59', 'bobot'=>54.5, 'bg'=>'#C62828','c'=>'white'],
                            'E'  => ['range'=>'0&ndash;49',  'bobot'=>40,   'bg'=>'#6A1B9A','c'=>'white'],
                        ];
                        foreach($keterangan_nilai as $huruf => $info): ?>
                            <span class="legend-item"
                                  style="background:<?= $info['bg'] ?>;color:<?= $info['c'] ?>;">
                                <strong><?= $huruf ?></strong>
                                <span style="font-weight:400;">(<?= $info['range'] ?> = <?= $info['bobot'] ?>)</span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Hidden fields untuk skor yang dihitung otomatis -->
                <input type="hidden" name="skor_dribbling_calculated" id="skor_dribbling_calculated">
                <input type="hidden" name="skor_passing_calculated" id="skor_passing_calculated">
                <input type="hidden" name="skor_shooting_calculated" id="skor_shooting_calculated">
                
                <!-- 1. DRIBBLING -->
                <div class="parameter-box">
                    <div class="parameter-label">
                        <i class="fas fa-circle text-primary"></i> 1. Dribbling
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Kontrol bola saat berlari</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_kontrol_bola" 
                                           id="kontrol_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="kontrol_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Kemampuan melewati lawan</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_melewati_lawan" 
                                           id="lewati_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="lewati_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Kelincahan dengan bola</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_kelincahan_bola" 
                                           id="lincah_bola_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="lincah_bola_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-primary mb-0 mt-2">
                        <strong>Skor Dribbling:</strong> <span id="display_dribbling" class="badge bg-primary">-</span>
                    </div>
                </div>
                
                <!-- 2. PASSING -->
                <div class="parameter-box">
                    <div class="parameter-label">
                        <i class="fas fa-circle text-warning"></i> 2. Passing
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Akurasi umpan pendek</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_umpan_pendek" 
                                           id="pendek_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="pendek_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Akurasi umpan panjang</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_umpan_panjang" 
                                           id="panjang_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="panjang_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Timing pemberian bola</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_timing" 
                                           id="timing_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="timing_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-warning mb-0 mt-2">
                        <strong>Skor Passing:</strong> <span id="display_passing" class="badge bg-warning">-</span>
                    </div>
                </div>
                
                <!-- 3. SHOOTING -->
                <div class="parameter-box">
                    <div class="parameter-label">
                        <i class="fas fa-circle text-danger"></i> 3. Shooting / Finishing
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Akurasi tembakan</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_akurasi_tembakan" 
                                           id="akurasi_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="akurasi_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Power tendangan</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_power" 
                                           id="power_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="power_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Penyelesaian peluang</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_penyelesaian" 
                                           id="selesai_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="selesai_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-danger mb-0 mt-2">
                        <strong>Skor Shooting:</strong> <span id="display_shooting" class="badge bg-danger">-</span>
                    </div>
                </div>
                
                <div class="alert alert-info mb-4">
                    <strong>Rata-rata Teknik:</strong> 
                    <span id="rata-teknik" class="badge bg-primary" style="font-size: 16px;">0.00</span>
                </div>
                
                <!-- PENILAIAN FISIK -->
                <h5 class="border-bottom pb-2 mb-3">
                    <i class="fas fa-running"></i> Penilaian Fisik (Bobot 40%)
                </h5>
                
                <!-- 1. STAMINA -->
                <div class="parameter-box">
                    <div class="parameter-label">
                        <i class="fas fa-circle text-success"></i> 1. Stamina
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Daya tahan 90 menit</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_daya_tahan" 
                                           id="tahan_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="tahan_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Pemulihan energi</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_pemulihan" 
                                           id="pulih_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="pulih_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Konsistensi performa</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_konsistensi" 
                                           id="konsisten_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="konsisten_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-success mb-0 mt-2">
                        <strong>Skor Stamina:</strong> <span id="display_stamina" class="badge bg-success">-</span>
                    </div>
                </div>
                
                <!-- 2. KECEPATAN -->
                <div class="parameter-box">
                    <div class="parameter-label">
                        <i class="fas fa-circle text-info"></i> 2. Kecepatan (Speed)
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Sprint maksimal</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_sprint" 
                                           id="sprint_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="sprint_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Akselerasi awal</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_akselerasi" 
                                           id="aksel_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="aksel_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Kecepatan dengan bola</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_kecepatan_bola" 
                                           id="cepat_bola_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="cepat_bola_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info mb-0 mt-2">
                        <strong>Skor Kecepatan:</strong> <span id="display_kecepatan" class="badge bg-info">-</span>
                    </div>
                </div>
                
                <!-- 3. KELINCAHAN -->
                <div class="parameter-box">
                    <div class="parameter-label">
                        <i class="fas fa-circle text-secondary"></i> 3. Kelincahan (Agility)
                    </div>
                    
                    <div class="row mb-2">
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Perubahan arah</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_perubahan_arah" 
                                           id="arah_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="arah_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Body balance</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_balance" 
                                           id="balance_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="balance_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block mb-1">Reaksi cepat</small>
                            <div class="btn-group w-100" role="group">
                                <?php foreach(['A','A-','B+','B-','C+','C-','D','E'] as $n): ?>
                                    <input type="radio" class="btn-check" name="nilai_reaksi" 
                                           id="reaksi_<?= $n ?>" value="<?= $n ?>" required>
                                    <label class="btn nilai-huruf nilai-<?= $n ?>" 
                                           for="reaksi_<?= $n ?>"><span class="nilai-label"><?= $n ?></span><span class="nilai-range"><?php echo ['A'=>'86-100','A-'=>'80-85','B+'=>'75-79','B-'=>'70-74','C+'=>'65-69','C-'=>'60-64','D'=>'50-59','E'=>'0-49'][$n]; ?></span></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-secondary mb-0 mt-2">
                        <strong>Skor Kelincahan:</strong> <span id="display_kelincahan" class="badge bg-secondary">-</span>
                    </div>
                </div>
                
                <div class="alert alert-success mb-4">
                    <strong>Rata-rata Fisik:</strong> 
                    <span id="rata-fisik" class="badge bg-success" style="font-size: 16px;">0.00</span>
                </div>
                
                <!-- Skor Total -->
                <div class="alert alert-primary mb-4">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h5 class="mb-0">
                                <i class="fas fa-star"></i> Skor Total (Teknik 60% + Fisik 40%):
                            </h5>
                        </div>
                        <div class="col-md-6 text-end">
                            <h2 class="mb-0">
                                <span id="skor-total" class="badge bg-primary" style="font-size: 32px;">0.00</span>
                            </h2>
                        </div>
                    </div>
                </div>
                
                <!-- Catatan -->
                <h5 class="border-bottom pb-2 mb-3">
                    <i class="fas fa-sticky-note"></i> Catatan Pelatih
                </h5>
                
                <div class="mb-3">
                    <textarea name="catatan" class="form-control" rows="4" 
                              placeholder="Tambahkan catatan penilaian (opsional)"><?= $_POST['catatan'] ?? '' ?></textarea>
                </div>
                
                <!-- Submit Button -->
                <div class="d-flex justify-content-between">
                    <a href="/pelatih/penilaian/lihat_penilaian" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Penilaian
                    </button>
                </div>
                
            </form>
        </div>
    </div>
</div>

<script>
// Mapping nilai huruf ke angka
const nilaiMap = {
    'A'  : 93,
    'A-' : 82.5,
    'B+' : 77,
    'B-' : 72,
    'C+' : 67,
    'C-' : 62,
    'D'  : 54.5,
    'E'  : 40
};

// Teknik sub-skill fields
const teknikFields = [
    'nilai_kontrol_bola', 'nilai_melewati_lawan', 'nilai_kelincahan_bola',
    'nilai_umpan_pendek', 'nilai_umpan_panjang', 'nilai_timing',
    'nilai_akurasi_tembakan', 'nilai_power', 'nilai_penyelesaian'
];

// Fisik sub-skill fields
const fisikFieldNames = [
    'nilai_daya_tahan', 'nilai_pemulihan', 'nilai_konsistensi',
    'nilai_sprint', 'nilai_akselerasi', 'nilai_kecepatan_bola',
    'nilai_perubahan_arah', 'nilai_balance', 'nilai_reaksi'
];

// Mapping: setiap fisik sub-skor di-derive dari teknik sub-skor yang berkaitan
// Stamina
//   Daya Tahan     ← Kontrol Bola + Melewati Lawan + Power (endurance butuh ball control & kekuatan)
//   Pemulihan      ← Umpan Pendek + Kelincahan Bola + Timing (recovery butuh composure)
//   Konsistensi    ← Kontrol Bola + Umpan Panjang + Penyelesaian (konsisten = teknik overall)
// Kecepatan
//   Sprint         ← Melewati Lawan + Kelincahan Bola + Akurasi Tembakan (speed = beating opponents)
//   Akselerasi     ← Kontrol Bola + Power + Penyelesaian (akselerasi = explosive control)
//   Kecepatan Bola ← Umpan Pendek + Umpan Panjang + Power (ball speed = passing & power)
// Kelincahan
//   Perubahan Arah ← Kelincahan Bola + Melewati Lawan + Kontrol Bola (agility = dribbling)
//   Balance        ← Kontrol Bola + Akurasi Tembakan + Penyelesaian (balance = control & finishing)
//   Reaksi         ← Timing + Umpan Pendek + Kelincahan Bola (reaction = quick decision)
const fisikDerivation = {
    'nilai_daya_tahan':     ['nilai_kontrol_bola', 'nilai_melewati_lawan', 'nilai_power'],
    'nilai_pemulihan':      ['nilai_umpan_pendek', 'nilai_kelincahan_bola', 'nilai_timing'],
    'nilai_konsistensi':    ['nilai_kontrol_bola', 'nilai_umpan_panjang', 'nilai_penyelesaian'],
    'nilai_sprint':         ['nilai_melewati_lawan', 'nilai_kelincahan_bola', 'nilai_akurasi_tembakan'],
    'nilai_akselerasi':     ['nilai_kontrol_bola', 'nilai_power', 'nilai_penyelesaian'],
    'nilai_kecepatan_bola': ['nilai_umpan_pendek', 'nilai_umpan_panjang', 'nilai_power'],
    'nilai_perubahan_arah': ['nilai_kelincahan_bola', 'nilai_melewati_lawan', 'nilai_kontrol_bola'],
    'nilai_balance':        ['nilai_kontrol_bola', 'nilai_akurasi_tembakan', 'nilai_penyelesaian'],
    'nilai_reaksi':         ['nilai_timing', 'nilai_umpan_pendek', 'nilai_kelincahan_bola']
};

// Reverse mapping: numeric value -> closest letter grade
const nilaiEntries = Object.entries(nilaiMap).sort((a, b) => b[1] - a[1]);
function angkaKeHuruf(angka) {
    let closest = nilaiEntries[0][0];
    let minDiff = Infinity;
    for (const [huruf, nilai] of nilaiEntries) {
        const diff = Math.abs(angka - nilai);
        if (diff < minDiff) {
            minDiff = diff;
            closest = huruf;
        }
    }
    return closest;
}

// Track if fisik fields have been manually changed
const manuallySet = {};

// Auto-fill fisik: setiap sub-skor fisik dihitung dari sub-skor teknik yang berkaitan
function autoFillFisik() {
    for (const [fisikName, teknikSources] of Object.entries(fisikDerivation)) {
        if (manuallySet[fisikName]) continue;
        
        let total = 0;
        let count = 0;
        for (const src of teknikSources) {
            const val = getNilai(src);
            if (val > 0) {
                total += val;
                count++;
            }
        }
        
        if (count === 0) continue;
        
        const avg = total / count;
        const huruf = angkaKeHuruf(avg);
        
        const targetRadio = document.querySelector(`input[name="${fisikName}"][value="${huruf}"]`);
        if (targetRadio) {
            targetRadio.checked = true;
            const group = targetRadio.closest('.btn-group');
            group.querySelectorAll('.nilai-huruf').forEach(btn => btn.classList.remove('active'));
            targetRadio.nextElementSibling.classList.add('active');
        }
    }
}

// Hitung otomatis saat ada perubahan
document.addEventListener('change', function(e) {
    if (e.target.type === 'radio') {
        const inputName = e.target.name;
        
        // Jika ini field teknik, auto-fill fisik yang berkaitan
        if (teknikFields.includes(inputName)) {
            autoFillFisik();
        }
        
        // Jika ini field fisik, tandai sebagai manual
        if (fisikFieldNames.includes(inputName)) {
            manuallySet[inputName] = true;
        }
        
        hitungSemua();
    }
});

function getNilai(name) {
    const checked = document.querySelector(`input[name="${name}"]:checked`);
    return checked ? nilaiMap[checked.value] : 0;
}

function hitungSemua() {
    // TEKNIK
    const dribbling = (getNilai('nilai_kontrol_bola') + getNilai('nilai_melewati_lawan') + getNilai('nilai_kelincahan_bola')) / 3;
    const passing = (getNilai('nilai_umpan_pendek') + getNilai('nilai_umpan_panjang') + getNilai('nilai_timing')) / 3;
    const shooting = (getNilai('nilai_akurasi_tembakan') + getNilai('nilai_power') + getNilai('nilai_penyelesaian')) / 3;
    
    // FISIK
    const stamina = (getNilai('nilai_daya_tahan') + getNilai('nilai_pemulihan') + getNilai('nilai_konsistensi')) / 3;
    const kecepatan = (getNilai('nilai_sprint') + getNilai('nilai_akselerasi') + getNilai('nilai_kecepatan_bola')) / 3;
    const kelincahan = (getNilai('nilai_perubahan_arah') + getNilai('nilai_balance') + getNilai('nilai_reaksi')) / 3;
    
    // Update display
    document.getElementById('display_dribbling').textContent = dribbling > 0 ? dribbling.toFixed(2) : '-';
    document.getElementById('display_passing').textContent = passing > 0 ? passing.toFixed(2) : '-';
    document.getElementById('display_shooting').textContent = shooting > 0 ? shooting.toFixed(2) : '-';
    document.getElementById('display_stamina').textContent = stamina > 0 ? stamina.toFixed(2) : '-';
    document.getElementById('display_kecepatan').textContent = kecepatan > 0 ? kecepatan.toFixed(2) : '-';
    document.getElementById('display_kelincahan').textContent = kelincahan > 0 ? kelincahan.toFixed(2) : '-';
    
    // Hitung rata-rata teknik & fisik
    const rataTeknik = (dribbling + passing + shooting) / 3;
    const rataFisik = (stamina + kecepatan + kelincahan) / 3;
    
    document.getElementById('rata-teknik').textContent = rataTeknik > 0 ? rataTeknik.toFixed(2) : '0.00';
    document.getElementById('rata-fisik').textContent = rataFisik > 0 ? rataFisik.toFixed(2) : '0.00';
    
    // Hitung skor total (60% teknik + 40% fisik)
    const skorTotal = (rataTeknik * 0.6) + (rataFisik * 0.4);
    document.getElementById('skor-total').textContent = skorTotal > 0 ? skorTotal.toFixed(2) : '0.00';
}

// Highlight active button
document.querySelectorAll('.btn-check').forEach(radio => {
    radio.addEventListener('change', function() {
        // Remove active from siblings
        const group = this.closest('.btn-group');
        group.querySelectorAll('.nilai-huruf').forEach(btn => btn.classList.remove('active'));
        
        // Add active to selected
        if (this.checked) {
            this.nextElementSibling.classList.add('active');
        }
    });
});
</script>

<?php include '../../includes/footer.php'; ?>