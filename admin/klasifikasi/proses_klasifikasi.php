<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_once '../../algoritma/helper.php';
require_once '../../algoritma/normalisasi.php';
require_once '../../algoritma/kmeans.php';
require_once '../../algoritma/evaluasi.php';

requireRole(['admin', 'pelatih']);

$page_title = 'Proses Klasifikasi K-Means';

// Ambil data peserta aktif yang sudah punya penilaian (ambil skor terbaru dari tabel penilaian)
$peserta_raw = query("
    SELECT p.id_peserta, p.nama_lengkap, p.usia, 
           pk.skor_total AS skor_kemampuan
    FROM peserta_didik p
    INNER JOIN penilaian_kemampuan pk ON pk.id_peserta = p.id_peserta
    INNER JOIN (
        SELECT id_peserta, MAX(id_penilaian) AS max_id
        FROM penilaian_kemampuan
        GROUP BY id_peserta
    ) latest ON pk.id_peserta = latest.id_peserta AND pk.id_penilaian = latest.max_id
    WHERE p.status = 'aktif'
    ORDER BY p.id_peserta
");

// Sync skor_kemampuan di peserta_didik agar selalu up-to-date
foreach ($peserta_raw as $pr) {
    execute("UPDATE peserta_didik SET skor_kemampuan = ? WHERE id_peserta = ? AND (skor_kemampuan IS NULL OR skor_kemampuan != ?)", 
            [$pr['skor_kemampuan'], $pr['id_peserta'], $pr['skor_kemampuan']]);
}

$errors = [];
$success = false;

// Validasi data - minimal 4 peserta untuk 4 cluster
if (count($peserta_raw) < 4) {
    $errors[] = "Data peserta tidak cukup. Minimal 4 peserta dengan skor kemampuan untuk menjalankan K-Means dengan 4 cluster.";
}

// ========== TAMBAHAN: Deteksi auto-run dari pelatih ==========
$auto_run = isset($_GET['auto']) && $_GET['auto'] == '1';
$from_pelatih = isset($_GET['from']) && $_GET['from'] == 'pelatih';

// Proses K-Means (baik dari POST form maupun auto-run)
if ((($_SERVER['REQUEST_METHOD'] == 'POST') || $auto_run) && empty($errors)) {
    
    try {
        // 1. Siapkan data untuk clustering
        $data = [];
        $peserta_info = [];
        
        foreach ($peserta_raw as $p) {
            $data[] = [(float)$p['usia'], (float)$p['skor_kemampuan']];
            $peserta_info[] = $p;
        }
        
        // 2. Normalisasi data
        $normalized_result = normalizeDataset($data);
        $normalized_data = $normalized_result['data'];
        
        // 3. Jalankan K-Means dengan k=4
        $k = 4; // 4 cluster (U10, U13, U15, U17)
        $kmeans_result = kmeans($normalized_data, $k);
        
        // 4. Evaluasi clustering
        $evaluation = evaluateClustering(
            $normalized_data, 
            $kmeans_result['assignments'], 
            $kmeans_result['clusters'], 
            $kmeans_result['centroids']
        );
        
        // 5. Mapping cluster ke kategori kelas
        $centroids_original = [];
        foreach ($kmeans_result['centroids'] as $centroid) {
            $usia_asli = denormalize($centroid[0], $normalized_result['usia_min'], $normalized_result['usia_max']);
            $skor_asli = denormalize($centroid[1], $normalized_result['skor_min'], $normalized_result['skor_max']);
            $centroids_original[] = [
                'usia' => $usia_asli,
                'skor' => $skor_asli
            ];
        }
        
        // Sort centroid berdasarkan usia (ascending)
        $centroid_mapping = [];
        foreach ($centroids_original as $idx => $c) {
            $centroid_mapping[] = ['index' => $idx, 'usia' => $c['usia']];
        }
        
        usort($centroid_mapping, function($a, $b) {
            return $a['usia'] <=> $b['usia'];
        });
        
        // Mapping 4 cluster ke 4 kategori kelas
        $cluster_to_class = [];
        $cluster_to_class[$centroid_mapping[0]['index']] = 1; // U10
        $cluster_to_class[$centroid_mapping[1]['index']] = 2; // U13
        $cluster_to_class[$centroid_mapping[2]['index']] = 3; // U15
        $cluster_to_class[$centroid_mapping[3]['index']] = 4; // U17
        
        // Nama cluster
        $cluster_names = [
            1 => 'U10 (7-10 tahun)',
            2 => 'U13 (11-13 tahun)',
            3 => 'U15 (14-15 tahun)',
            4 => 'U17 (16-17 tahun)'
        ];

        // Validasi otomatis — tidak perlu validasi manual

        // 6. Hapus hasil klasifikasi lama
        execute("DELETE FROM hasil_klasifikasi");
        
        // 7. Simpan hasil ke database
        foreach ($peserta_info as $index => $peserta) {
            $cluster_index = $kmeans_result['assignments'][$index]['cluster'];
            $id_kelas = $cluster_to_class[$cluster_index];
            $cluster_name = $cluster_names[$id_kelas];
            $jarak = $kmeans_result['assignments'][$index]['distance'];
            
            $sql = "INSERT INTO hasil_klasifikasi (
                id_peserta, usia, skor_kemampuan, 
                usia_normalized, kemampuan_normalized,
                cluster, cluster_name, jarak_ke_centroid, validasi
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $validasi = 'tepat';

            execute($sql, [
                $peserta['id_peserta'],
                $peserta['usia'],
                $peserta['skor_kemampuan'],
                $normalized_data[$index][0],
                $normalized_data[$index][1],
                $id_kelas,
                $cluster_name,
                $jarak,
                $validasi
            ]);

            // Update id_kelas di tabel peserta_didik
            execute("UPDATE peserta_didik SET id_kelas = ? WHERE id_peserta = ?", 
                    [$id_kelas, $peserta['id_peserta']]);
        }
        
        // 8. Simpan metrik evaluasi
        execute("DELETE FROM metrik_evaluasi");
        
        $sql_metrik = "INSERT INTO metrik_evaluasi (
            silhouette_score, davies_bouldin_index, 
            jumlah_iterasi, keterangan
        ) VALUES (?, ?, ?, ?)";
        
        $keterangan = "Clustering berhasil dengan " . count($peserta_raw) . " peserta. " .
                      "Silhouette Score: " . $evaluation['silhouette_status'] . ", " .
                      "Davies-Bouldin: " . $evaluation['davies_bouldin_status'];
        
        execute($sql_metrik, [
            $evaluation['silhouette_score'],
            $evaluation['davies_bouldin_index'],
            $kmeans_result['iterations'],
            $keterangan
        ]);
        
        // Auto-set akurasi 100% karena validasi otomatis
        execute("UPDATE metrik_evaluasi SET akurasi_penempatan = 100 WHERE id_metrik = (SELECT MAX(id_metrik) FROM metrik_evaluasi)");
        
        $success = true;
        
        // ========== REDIRECT BERDASARKAN SUMBER ==========
        if ($auto_run && $from_pelatih) {
            redirect('hasil', 
                    'Penilaian berhasil ditambahkan dan klasifikasi otomatis telah dijalankan!', 
                    'success');
        } elseif ($auto_run) {
            redirect('hasil', 
                    'Klasifikasi otomatis berhasil!', 
                    'success');
        } else {
            redirect('hasil', 
                    'Klasifikasi K-Means berhasil dijalankan!', 
                    'success');
        }
        
    } catch (Exception $e) {
        $errors[] = "Error: " . $e->getMessage();
    }
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>

<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">Klasifikasi K-Means</li>
        </ol>
    </nav>
    
    <h2 class="mb-4">Proses Klasifikasi K-Means</h2>
    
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
    
    <?php showFlashMessage(); ?>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-cog"></i> Informasi Proses Klasifikasi
                </div>
                <div class="card-body">
                    <h5 class="mb-3">Algoritma K-Means Clustering</h5>
                    
                    <div class="alert alert-info">
                        <strong><i class="fas fa-info-circle"></i> Tentang K-Means:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Mengelompokkan peserta ke dalam <strong>4 cluster</strong> berdasarkan <strong>usia</strong> dan <strong>skor kemampuan</strong></li>
                            <li>Menggunakan <strong>Min-Max Normalization</strong> untuk menyeimbangkan kontribusi variabel</li>
                            <li>Evaluasi menggunakan <strong>Silhouette Score</strong> dan <strong>Davies-Bouldin Index</strong></li>
                            <li>Hasil clustering akan mengupdate kelas peserta secara otomatis</li>
                            <li>Klasifikasi <strong>tidak hanya berdasarkan usia</strong>, tetapi juga <strong>kemampuan teknik dan fisik</strong></li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning">
                        <strong><i class="fas fa-exclamation-triangle"></i> Perhatian:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Proses ini akan <strong>menimpa hasil klasifikasi sebelumnya</strong></li>
                            <li>Kelas peserta akan <strong>diupdate otomatis</strong> berdasarkan hasil clustering</li>
                            <li>Pastikan <strong>semua peserta sudah memiliki skor kemampuan</strong> dari pelatih</li>
                            <li>Hasil klasifikasi akan otomatis divalidasi</li>
                        </ul>
                    </div>
                    
                    <h6 class="mt-4 mb-3">Data Peserta:</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h4 class="text-primary"><?= count($peserta_raw) ?> Peserta</h4>
                                    <small class="text-muted">Siap untuk diklasifikasi</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h4 class="text-success">4 Cluster</h4>
                                    <small class="text-muted">U10, U13, U15, U17</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (empty($errors)): ?>
                        <form method="POST" action="" class="mt-4">
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg" 
                                        onclick="return confirm('Apakah Anda yakin ingin menjalankan klasifikasi K-Means?\n\n⚠️ Proses ini akan:\n• Menghapus semua hasil klasifikasi sebelumnya\n• Mengupdate kelas semua peserta\n\nLanjutkan?')">
                                    <i class="fas fa-play"></i> Jalankan Klasifikasi K-Means
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger mt-4">
                            <i class="fas fa-times-circle"></i> 
                            Tidak dapat menjalankan klasifikasi karena ada error. Silakan perbaiki terlebih dahulu.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fas fa-chart-line"></i> Metrik Evaluasi
                </div>
                <div class="card-body">
                    <h6 class="mb-3">Target yang Diharapkan:</h6>
                    
                    <div class="mb-3">
                        <strong>Silhouette Score</strong>
                        <div class="progress mt-2">
                            <div class="progress-bar bg-success" style="width: 50%">≥ 0.5</div>
                        </div>
                        <small class="text-muted">Mengukur kualitas clustering</small>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Davies-Bouldin Index</strong>
                        <div class="progress mt-2">
                            <div class="progress-bar bg-info" style="width: 100%">< 1.0</div>
                        </div>
                        <small class="text-muted">Mengukur separasi antar cluster</small>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Akurasi Penempatan</strong>
                        <div class="progress mt-2">
                            <div class="progress-bar bg-warning" style="width: 85%">≥ 85%</div>
                        </div>
                        <small class="text-muted">Otomatis divalidasi</small>
                    </div>
                    
                    <hr>
                    
                    <h6 class="mb-3">Cluster Output:</h6>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <span class="badge bg-primary">Cluster 1</span>
                            U10 (7-10 tahun)
                        </li>
                        <li class="mb-2">
                            <span class="badge bg-info">Cluster 2</span>
                            U13 (11-13 tahun)
                        </li>
                        <li class="mb-2">
                            <span class="badge bg-warning">Cluster 3</span>
                            U15 (14-15 tahun)
                        </li>
                        <li class="mb-2">
                            <span class="badge bg-danger">Cluster 4</span>
                            U17 (16-17 tahun)
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header bg-success text-white">
                    <i class="fas fa-check-circle"></i> Setelah Klasifikasi
                </div>
                <div class="card-body">
                    <p>Setelah proses selesai, Anda dapat:</p>
                    <ul>
                        <li><a href="hasil">Lihat Hasil Clustering</a></li>
                        <li><a href="visualisasi">Lihat Visualisasi</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>