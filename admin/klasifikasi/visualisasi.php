<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

requireRole('admin');

$page_title = 'Visualisasi Hasil Klasifikasi';

// Ambil data hasil klasifikasi
$hasil = query("
    SELECT h.*, p.nama_lengkap
    FROM hasil_klasifikasi h
    INNER JOIN peserta_didik p ON h.id_peserta = p.id_peserta
    ORDER BY h.cluster
");

// Pisahkan data per cluster untuk Chart.js
$cluster_data = [
    1 => [],
    2 => [],
    3 => [],
    4 => []
];

foreach ($hasil as $h) {
    $cluster_data[$h['cluster']][] = [
        'x' => (float)$h['usia'],
        'y' => (float)$h['skor_kemampuan'],
        'label' => sanitize($h['nama_lengkap'])
    ];
}

include '../../includes/header.php';
include '../../includes/sidebar.php';
?>
<div class="content-wrapper">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="../dashboard">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="hasil">Hasil Klasifikasi</a></li>
            <li class="breadcrumb-item active">Visualisasi</li>
        </ol>
    </nav>
                        <button class="sidebar-toggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Visualisasi Hasil Klasifikasi</h2>
        <a href="hasil" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
    
    <?php showFlashMessage(); ?>
    
    <?php if (empty($hasil)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            Belum ada data untuk divisualisasikan. 
            <a href="proses_klasifikasi" class="alert-link">Jalankan K-Means terlebih dahulu</a>
        </div>
    <?php else: ?>
        
        <!-- Info -->
        <div class="alert alert-info mb-4">
            <h5><i class="fas fa-chart-scatter"></i> Scatter Plot 2D</h5>
            <p class="mb-0">
                Visualisasi hasil clustering berdasarkan <strong>usia (sumbu X)</strong> dan 
                <strong>skor kemampuan (sumbu Y)</strong>. 
                Setiap warna merepresentasikan cluster yang berbeda.
            </p>
        </div>
        
        <!-- Scatter Plot -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-scatter"></i> Scatter Plot: Usia vs Skor Kemampuan
            </div>
            <div class="card-body">
                <canvas id="scatterChart" height="80"></canvas>
            </div>
        </div>
        
        <!-- Legend -->
        <div class="row">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <strong>🔵 Cluster 1: U10</strong>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Jumlah:</strong> <?= count($cluster_data[1]) ?> peserta</p>
                        <p class="mb-2"><strong>Karakteristik:</strong> Usia 7-10 tahun</p>
                        <p class="mb-0"><small class="text-muted">Fokus pada fun games dan basic skills</small></p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <strong>🟡 Cluster 2: U13</strong>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Jumlah:</strong> <?= count($cluster_data[2]) ?> peserta</p>
                        <p class="mb-2"><strong>Karakteristik:</strong> Usia 11-13 tahun</p>
                        <p class="mb-0"><small class="text-muted">Teknik lanjutan dan taktik permainan</small></p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <strong>🟢 Cluster 3: U15</strong>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Jumlah:</strong> <?= count($cluster_data[3]) ?> peserta</p>
                        <p class="mb-2"><strong>Karakteristik:</strong> Usia 14-15 tahun</p>
                        <p class="mb-0"><small class="text-muted">Pengembangan taktik dan strategi</small></p>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <strong>🔴 Cluster 4: U17</strong>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Jumlah:</strong> <?= count($cluster_data[4]) ?> peserta</p>
                        <p class="mb-2"><strong>Karakteristik:</strong> Usia 16-17 tahun</p>
                        <p class="mb-0"><small class="text-muted">Persiapan kompetisi dan karir profesional</small></p>
                    </div>
                </div>
            </div>
        </div>
        
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>

<?php if (!empty($hasil)): ?>
<script>
// Data untuk scatter plot
const scatterData = {
    datasets: [
        {
            label: 'Cluster 1: U10 (7-10 tahun)',
            data: <?= json_encode($cluster_data[1]) ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.6)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8
        },
        {
            label: 'Cluster 2: U13 (11-13 tahun)',
            data: <?= json_encode($cluster_data[2]) ?>,
            backgroundColor: 'rgba(255, 206, 86, 0.6)',
            borderColor: 'rgba(255, 206, 86, 1)',
            borderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8
        },
        {
            label: 'Cluster 3: U15 (14-15 tahun)',
            data: <?= json_encode($cluster_data[3]) ?>,
            backgroundColor: 'rgba(75, 192, 92, 0.6)',
            borderColor: 'rgba(75, 192, 92, 1)',
            borderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8
        },
        {
            label: 'Cluster 4: U17 (16-17 tahun)',
            data: <?= json_encode($cluster_data[4]) ?>,
            backgroundColor: 'rgba(255, 99, 132, 0.6)',
            borderColor: 'rgba(255, 99, 132, 1)',
            borderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8
        }
    ]
};

// Config chart
const config = {
    type: 'scatter',
    data: scatterData,
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            title: {
                display: true,
                text: 'Hasil Clustering K-Means: Usia vs Skor Kemampuan',
                font: {
                    size: 16,
                    weight: 'bold'
                }
            },
            legend: {
                display: true,
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let label = context.dataset.label || '';
                        if (label) {
                            label += ': ';
                        }
                        const point = context.raw;
                        label += point.label + ' (Usia: ' + point.x + ', Skor: ' + point.y.toFixed(2) + ')';
                        return label;
                    }
                }
            }
        },
        scales: {
            x: {
                type: 'linear',
                position: 'bottom',
                title: {
                    display: true,
                    text: 'Usia (tahun)',
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                },
                min: 6,
                max: 19
            },
            y: {
                title: {
                    display: true,
                    text: 'Skor Kemampuan',
                    font: {
                        size: 14,
                        weight: 'bold'
                    }
                },
                min: 0,
                max: 100
            }
        }
    }
};

// Render chart
new Chart(document.getElementById('scatterChart'), config);
</script>
<?php endif; ?>